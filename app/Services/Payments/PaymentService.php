<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Inventory\InventoryService;
use App\Services\Orders\OrderService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(private OrderService $orders, private InventoryService $stock) {}

    public function checkout(User $actor, array $input): array
    {
        $save = function () use ($actor, $input) {
            $result = $this->orders->createOrReplay($actor, $input);
            $order = Order::lockForUpdate()->findOrFail($result['order']->id);
            $order->load(['items.menu', 'location']);
            $payment = $order->payment()->lockForUpdate()->first();
            $cash = $input['payment_method'] === 'cash' ? (int) $input['cash_received'] : null;
            if ($result['idempotent_replay']) {
                $lines = collect($input['items'])->groupBy('menu_code')->map(fn ($rows) => $rows->sum('qty'))->sortKeys()->all();
                $saved = $order->items->mapWithKeys(fn ($line) => [$line->menu->code => $line->qty])->sortKeys()->all();
                abort_if($order->cashier_id !== $actor->id || $order->location->code !== ($input['location_code'] ?? 'LOC-RESTART') ||
                    $lines !== $saved || ($payment && ($payment->payment_method !== $input['payment_method'] || $payment->cash_received !== $cash)),
                    409, 'ID sudah digunakan. Periksa riwayat sebelum membuat pesanan baru.');
                if ($payment) {
                    return ['order' => $order->setRelation('payment', $payment), 'idempotent_replay' => true];
                }
            }
            abort_unless($order->order_status === 'pending_payment', 409, 'Pesanan sudah diproses.');
            if ($cash !== null && $cash < $order->total_amount) {
                throw ValidationException::withMessages(['cash_received' => 'Uang tunai kurang dari total pesanan.']);
            }
            $payment = $order->payment()->create([
                'transaction_code' => 'TRX-'.Str::ulid(),
                'payment_method' => $input['payment_method'], 'amount' => $order->total_amount,
                'payment_status' => 'pending', 'cash_received' => $cash, 'change_amount' => $cash === null ? null : $cash - $order->total_amount,
            ]);
            AuditLogger::log($actor, 'payment.create', 'payment', $payment->transaction_code, ['order' => $order->client_order_id, 'method' => $payment->payment_method, 'amount' => $payment->amount]);
            if ($cash !== null) {
                $this->pay($actor, $order, $payment);
            }

            return ['order' => $order->setRelation('payment', $payment), 'idempotent_replay' => false];
        };
        try {
            return DB::transaction($save, 3);
        } catch (UniqueConstraintViolationException $e) {
            // Dua tablet bisa mengirim ID yang sama sebelum transaksi pertama selesai.
            if (! Order::where('client_order_id', $input['client_order_id'])->exists()) {
                throw $e;
            }

            return DB::transaction($save, 3);
        }
    }

    private function pay(User $actor, Order $order, Payment $payment): void
    {
        $now = now();
        $payment->update(['payment_status' => 'paid', 'confirmed_at' => $now, 'confirmed_by' => $actor->id]);
        $this->stock->deductForTransaction($payment, $actor);
        $order->update(['order_status' => 'received', 'queued_at' => $now]);
        AuditLogger::log($actor, 'payment.confirm', 'payment', $payment->transaction_code, ['order' => $order->client_order_id, 'amount' => $payment->amount]);
    }

    public function transition(User $actor, string $code, ?string $reason = null): array
    {
        $id = Payment::where('transaction_code', $code)->firstOrFail()->order_id;

        return DB::transaction(function () use ($actor, $id, $reason) {
            $order = Order::lockForUpdate()->findOrFail($id);
            $payment = $order->payment()->lockForUpdate()->firstOrFail();
            abort_if($payment->payment_status === 'cancelled', 409, 'Transaksi ini sudah dibatalkan.');
            $replay = false;
            if ($reason !== null) {
                $paid = $payment->payment_status === 'paid';
                $payment->update(['payment_status' => 'cancelled', 'cancelled_by' => $actor->id, 'cancelled_at' => now(), 'cancel_reason' => $reason]);
                if ($paid) {
                    $this->stock->recordCancellationCorrection($payment, $actor);
                }
                $order->update(['order_status' => 'cancelled', 'cancelled_at' => now()]);
                AuditLogger::log($actor, 'payment.cancel', 'payment', $payment->transaction_code, ['reason' => $reason, 'order' => $order->client_order_id]);
            } elseif ($payment->payment_status === 'paid') {
                $replay = true;
            } else {
                $this->pay($actor, $order, $payment);
            }

            return ['payment' => $payment->setRelation('order', $order), 'idempotent_replay' => $replay];
        }, 3);
    }

    public static function details(Payment $payment): array
    {
        return $payment->only(['transaction_code', 'payment_method', 'payment_status', 'amount', 'cash_received', 'change_amount', 'confirmed_at', 'cancelled_at', 'cancel_reason']);
    }
}
