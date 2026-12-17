<?php

namespace App\Services\Orders;

use App\Models\Location;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * Validasi daftar item dan hitung subtotal per baris serta total pesanan.
     *
     * @param  array<int, array{menu_code: string, qty: int}>  $rawItems
     * @return array{lines: array<int, array<string, mixed>>, total_amount: int}
     */
    public function calculateLines(array $rawItems): array
    {
        if (empty($rawItems)) {
            throw ValidationException::withMessages([
                'items' => ['Pesanan tidak boleh kosong. Minimal pilih 1 menu.'],
            ]);
        }

        // Gabungkan jumlah jika menu_code yang sama muncul lebih dari sekali
        $groupedQty = [];
        foreach ($rawItems as $index => $row) {
            $code = (string) ($row['menu_code'] ?? '');
            $qty = (int) ($row['qty'] ?? 0);

            if ($qty < 1) {
                throw ValidationException::withMessages([
                    "items.{$index}.qty" => ['Jumlah item minimal 1.'],
                ]);
            }

            $groupedQty[$code] = ($groupedQty[$code] ?? 0) + $qty;
        }

        $menus = Menu::query()
            ->whereIn('code', array_keys($groupedQty))
            ->with('recipes.ingredient')
            ->get()
            ->keyBy('code');

        $lines = [];
        $totalAmount = 0;

        foreach ($groupedQty as $code => $qty) {
            /** @var Menu|null $menu */
            $menu = $menus->get($code);

            if (! $menu) {
                throw ValidationException::withMessages([
                    'items' => ["Menu dengan kode {$code} tidak ditemukan."],
                ]);
            }

            if (! $menu->is_available) {
                throw ValidationException::withMessages([
                    'items' => ["Menu {$menu->name} ({$menu->code}) sedang habis dan tidak dapat ditambahkan."],
                ]);
            }

            foreach ($menu->recipes as $recipe) {
                $needed = (float) $recipe->quantity_required * $qty;
                if (! $recipe->ingredient || (float) $recipe->ingredient->current_stock < $needed) {
                    throw ValidationException::withMessages([
                        'items' => ["Stok bahan untuk {$menu->name} tidak mencukupi untuk jumlah {$qty}."],
                    ]);
                }
            }

            $subtotal = $menu->price * $qty;
            $totalAmount += $subtotal;

            $lines[] = [
                'menu_id' => $menu->id,
                'menu_code' => $menu->code,
                'menu_name_snapshot' => $menu->name,
                'qty' => $qty,
                'unit_price_snapshot' => $menu->price,
                'subtotal' => $subtotal,
            ];
        }

        return [
            'lines' => $lines,
            'total_amount' => $totalAmount,
        ];
    }

    /**
     * Buat pesanan baru dengan ID tetap (client_order_id), atau kembalikan pesanan
     * yang sudah tercatat bila terjadi pengiriman ulang (idempoten).
     *
     * @param  array{client_order_id: string, location_code?: string, items: array<int, array{menu_code: string, qty: int}>}  $payload
     * @return array{order: Order, idempotent_replay: bool}
     */
    public function createOrReplay(User $cashier, array $payload): array
    {
        $clientOrderId = trim($payload['client_order_id']);

        $existing = Order::query()
            ->where('client_order_id', $clientOrderId)
            ->with(['items.menu', 'location'])
            ->first();

        if ($existing) {
            return [
                'order' => $existing,
                'idempotent_replay' => true,
            ];
        }

        $locationCode = $payload['location_code'] ?? 'LOC-RESTART';
        $location = Location::where('code', $locationCode)->first();
        if (! $location) {
            throw ValidationException::withMessages([
                'location_code' => ["Lokasi {$locationCode} tidak ditemukan."],
            ]);
        }

        $calculated = $this->calculateLines($payload['items']);

        $order = DB::transaction(function () use ($cashier, $clientOrderId, $location, $calculated) {
            $order = Order::create([
                'client_order_id' => $clientOrderId,
                'location_id' => $location->id,
                'cashier_id' => $cashier->id,
                'order_status' => 'pending_payment',
                'total_amount' => $calculated['total_amount'],
            ]);

            foreach ($calculated['lines'] as $line) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'menu_id' => $line['menu_id'],
                    'menu_name_snapshot' => $line['menu_name_snapshot'],
                    'qty' => $line['qty'],
                    'unit_price_snapshot' => $line['unit_price_snapshot'],
                    'subtotal' => $line['subtotal'],
                ]);
            }

            AuditLogger::log($cashier, 'order.create', 'order', $order->client_order_id, [
                'location_code' => $location->code,
                'item_count' => count($calculated['lines']),
                'total_amount' => $calculated['total_amount'],
            ]);

            return $order->load(['items.menu', 'location']);
        });

        return [
            'order' => $order,
            'idempotent_replay' => false,
        ];
    }

    /**
     * Ubah jumlah atau hapus item pada pesanan yang belum dibayar (pending_payment).
     *
     * @param  array<int, array{menu_code: string, qty: int}>  $rawItems
     */
    public function updateItems(User $cashier, Order $order, array $rawItems): Order
    {
        if ($order->order_status !== 'pending_payment') {
            abort(409, "Pesanan {$order->client_order_id} tidak dapat diubah karena sudah berstatus {$order->order_status}.");
        }

        $calculated = $this->calculateLines($rawItems);

        return DB::transaction(function () use ($cashier, $order, $calculated) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            abort_if($order->order_status !== 'pending_payment' || $order->payment()->exists(), 409, 'Pembayaran sudah tercatat. Pesanan tidak dapat diubah.');
            $previousTotal = $order->total_amount;

            $order->items()->delete();
            foreach ($calculated['lines'] as $line) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'menu_id' => $line['menu_id'],
                    'menu_name_snapshot' => $line['menu_name_snapshot'],
                    'qty' => $line['qty'],
                    'unit_price_snapshot' => $line['unit_price_snapshot'],
                    'subtotal' => $line['subtotal'],
                ]);
            }

            $order->update(['total_amount' => $calculated['total_amount']]);

            AuditLogger::log($cashier, 'order.update_items', 'order', $order->client_order_id, [
                'previous_total' => $previousTotal,
                'new_total' => $calculated['total_amount'],
                'item_count' => count($calculated['lines']),
            ]);

            return $order->fresh(['items.menu', 'location']);
        });
    }
}
