<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Payments\PaymentService;
use Illuminate\Http\Request;

class PaymentsController extends Controller
{
    public function history(Request $request)
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:64'], 'status' => ['nullable', 'in:pending,paid,cancelled']]);
        $payments = Payment::with(['order.items', 'order.cashier'])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('payment_status', $status))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($query) => $query->where('transaction_code', 'like', "%$term%")->orWhereHas('order', fn ($orders) => $orders->where('client_order_id', 'like', "%$term%"))))
            ->latest('id')->paginate(16)->withQueryString();

        return view('cashier.history', compact('payments', 'filters'));
    }

    public function confirm(Request $request, string $code, PaymentService $payments)
    {
        return $this->result($request, $payments->transition($request->user(), $code), 'Pembayaran terkonfirmasi.');
    }

    public function cancel(Request $request, string $code, PaymentService $payments)
    {
        $input = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        return $this->result($request, $payments->transition($request->user(), $code, $input['reason']), 'Transaksi dibatalkan.');
    }

    private function result(Request $request, array $result, string $message)
    {
        $p = $result['payment'];
        if (! $request->expectsJson()) {
            return back()->with('status', $message);
        }

        return response()->json(['success' => true, 'message' => $message, 'data' => PaymentService::details($p) + [
            'order_code' => $p->order->client_order_id, 'order_status' => $p->order->order_status, 'total_amount' => $p->amount,
        ], 'meta' => ['idempotent_replay' => $result['idempotent_replay']]]);
    }
}
