<?php

namespace App\Services\Reports;

use App\Models\Ingredient;
use App\Models\Payment;
use App\Models\StockMutation;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public const ZONE = 'Asia/Makassar';

    // Kelompokkan status terakhir pada waktu kejadiannya. Tunggu memakai waktu pembuatan.
    private const EVENT = "CASE payment_status
        WHEN 'cancelled' THEN COALESCE(cancelled_at, confirmed_at, created_at)
        WHEN 'paid' THEN COALESCE(confirmed_at, created_at)
        ELSE created_at END";

    private function bounds(string $from, string $to): array
    {
        $zone = config('app.timezone');

        return [
            CarbonImmutable::parse($from, self::ZONE)->startOfDay()->setTimezone($zone),
            CarbonImmutable::parse($to, self::ZONE)->startOfDay()->addDay()->setTimezone($zone),
        ];
    }

    private function payments(string $from, string $to): Builder
    {
        [$start, $end] = $this->bounds($from, $to);

        return Payment::query()->whereRaw(self::EVENT.' >= ? AND '.self::EVENT.' < ?', [$start, $end]);
    }

    public function summary(string $from, string $to): array
    {
        $empty = ['paid_count' => 0, 'paid_total' => 0, 'pending_count' => 0,
            'pending_total' => 0, 'cancelled_count' => 0, 'cancelled_total' => 0];
        $methods = ['cash' => $empty, 'qris_manual' => $empty];
        $groups = $this->payments($from, $to)
            ->selectRaw('payment_method, payment_status, COUNT(*) as entries, SUM(amount) as subtotal')
            ->groupBy('payment_method', 'payment_status')->get();
        foreach ($groups as $row) {
            $methods[$row->payment_method][$row->payment_status.'_count'] = (int) $row->entries;
            $methods[$row->payment_method][$row->payment_status.'_total'] = (int) $row->subtotal;
        }

        return [
            'period' => compact('from', 'to'),
            'by_method' => $methods,
            'grand_total_paid' => [
                'count' => array_sum(array_column($methods, 'paid_count')),
                'amount' => array_sum(array_column($methods, 'paid_total')),
            ],
        ];
    }

    private function inventory(string $from, string $to)
    {
        [$start, $end] = $this->bounds($from, $to);
        // Mundur dari saldo kini, termasuk ketika periode yang dipilih tanpa mutasi.
        $movement = StockMutation::query()->where('created_at', '>=', $start)
            ->select('ingredient_id')
            ->selectRaw('SUM(CASE WHEN created_at >= ? THEN delta ELSE 0 END) AS later_delta', [$end]);
        foreach (['usage', 'cancel_correction', 'adjustment'] as $kind) {
            $movement->selectRaw("SUM(CASE WHEN created_at < ? AND mutation_type = ? THEN delta ELSE 0 END) AS {$kind}_delta", [$end, $kind]);
        }
        $totals = $movement->groupBy('ingredient_id')->get()->keyBy('ingredient_id');

        return Ingredient::orderBy('code')->get()->map(function ($ingredient) use ($totals) {
            $sum = $totals->get($ingredient->id);
            // Hitung sebagai perseratus satuan agar pembulatan tidak mengubah status ambang.
            $units = static fn ($v) => (int) round(100 * (float) $v);
            $usage = -$units($sum?->usage_delta);
            $correction = $units($sum?->cancel_correction_delta);
            $adjustment = $units($sum?->adjustment_delta);
            $closing = $units($ingredient->current_stock) - $units($sum?->later_delta);
            $opening = $closing + $usage - $correction - $adjustment;
            $threshold = $units($ingredient->min_threshold);

            return [
                'ingredient_code' => $ingredient->code, 'name' => $ingredient->name, 'unit' => $ingredient->unit,
                'opening' => $opening / 100, 'usage' => $usage / 100, 'correction' => $correction / 100,
                'adjustment' => $adjustment / 100, 'closing' => $closing / 100,
                'min_threshold' => $threshold / 100, 'alert_active' => $closing <= $threshold,
                'condition' => match ($closing <=> $threshold) {
                    -1 => 'below_threshold', 0 => 'at_threshold', 1 => 'safe',
                },
            ];
        });
    }

    public function dashboard(string $from, string $to, array $filters): array
    {
        return DB::transaction(function () use ($from, $to, $filters) {
            $summary = $this->summary($from, $to);
            $stock = $this->inventory($from, $to);
            $payments = $this->payments($from, $to)
                ->select('payments.*')->selectRaw(self::EVENT.' AS event_time')
                ->with(['order:id,client_order_id,total_amount', 'stockMutations.ingredient:id,code,name,unit'])
                ->when($filters['method'] ?? null, fn ($q, $v) => $q->where('payment_method', $v))
                ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('payment_status', $v))
                ->orderByDesc('event_time')->orderByDesc('payments.id')
                ->paginate(10, ['*'], 'page')->withQueryString()->fragment('riwayat');
            $selected = $stock->firstWhere('ingredient_code', $filters['bahan'] ?? '');
            $mutations = null;
            if ($selected) {
                [$start, $end] = $this->bounds($from, $to);
                $mutations = StockMutation::query()
                    ->whereHas('ingredient', fn ($q) => $q->where('code', $selected['ingredient_code']))
                    ->where('created_at', '>=', $start)->where('created_at', '<', $end)
                    ->with('payment:id,transaction_code,order_id', 'payment.order:id,client_order_id')
                    ->orderByDesc('created_at')->orderByDesc('id')
                    ->paginate(10, ['*'], 'mutasi')->withQueryString()->fragment('mutasi');
            }

            return compact('summary', 'stock', 'payments', 'selected', 'mutations', 'filters');
        });
    }
}
