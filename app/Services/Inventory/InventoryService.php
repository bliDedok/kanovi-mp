<?php

namespace App\Services\Inventory;

use App\Models\Ingredient;
use App\Models\Payment;
use App\Models\StockMutation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    private function hundredths($value): int
    {
        return (int) round(100 * (float) $value);
    }

    public function deductForTransaction(Payment $payment, User $actor): void
    {
        $this->move($payment, $actor, 'usage');
    }

    public function recordCancellationCorrection(Payment $payment, User $actor): void
    {
        $this->move($payment, $actor, 'cancel_correction');
    }

    private function move(Payment $payment, User $actor, string $type): void
    {
        DB::transaction(function () use ($payment, $actor, $type) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);
            $usage = $type === 'usage';
            if ($payment->payment_status !== ($usage ? 'paid' : 'cancelled') ||
                $payment->stockMutations()->where('mutation_type', $type)->lockForUpdate()->first()) {
                return;
            }
            $deltas = [];
            if ($usage) {
                foreach ($payment->order->items()->with('menu.recipes')->get() as $item) {
                    if ($item->menu->recipes->isEmpty()) {
                        throw ValidationException::withMessages(['items' => 'Resep '.$item->menu_name_snapshot.' belum tersedia.']);
                    }
                    foreach ($item->menu->recipes as $recipe) {
                        $id = $recipe->ingredient_id;
                        $deltas[$id] = ($deltas[$id] ?? 0) - $this->hundredths($recipe->quantity_required) * $item->qty;
                    }
                }
            } else {
                // Gunakan pemakaian asli walaupun resep telah berubah.
                foreach ($payment->stockMutations()->where('mutation_type', 'usage')->lockForUpdate()->get() as $row) {
                    $deltas[$row->ingredient_id] = -$this->hundredths($row->delta);
                }
            }
            // Semua kasir mengunci baris dengan urutan yang sama.
            ksort($deltas);
            foreach ($deltas as $id => $delta) {
                $ingredient = Ingredient::lockForUpdate()->findOrFail($id);
                $before = $this->hundredths($ingredient->current_stock);
                $after = $before + $delta;
                if ($after < 0) {
                    throw ValidationException::withMessages(['items' => "Stok {$ingredient->name} tidak cukup. Periksa pesanan."]);
                }
                $ingredient->update(['current_stock' => $after / 100]);
                StockMutation::create([
                    'ingredient_id' => $id, 'payment_id' => $payment->id,
                    'mutation_key' => "{$payment->transaction_code}:{$id}:{$type}",
                    'mutation_type' => $type, 'actor_id' => $actor->id,
                    'balance_before' => $before / 100, 'delta' => $delta / 100, 'balance_after' => $after / 100, 'created_at' => now(),
                ]);
            }
        });
    }
}
