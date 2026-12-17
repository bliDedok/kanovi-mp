<?php

namespace App\Http\Controllers\Receipts;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class ReceiptsController extends Controller
{
    public function show(Request $request, string $code)
    {
        $payment = Payment::where('transaction_code', $code)->with(['order.items', 'order.cashier', 'order.location'])->firstOrFail();
        if ($payment->payment_status !== 'paid') {
            $message = 'Struk hanya tersedia untuk transaksi lunas yang belum dibatalkan.';
            if ($request->routeIs('receipts.show')) {
                abort(409, $message);
            }

            return response()->json(['success' => false, 'message' => $message], 409);
        }
        $order = $payment->order;
        $reprint = $request->isMethod('post');
        $receipt = [
            'transaction_code' => $payment->transaction_code, 'order_code' => $order->client_order_id,
            'origin_location' => $order->location->code, 'cashier' => $order->cashier->username,
            'confirmed_at' => $payment->confirmed_at->timezone('Asia/Makassar')->toIso8601String(),
            'printed_at' => $reprint ? now('Asia/Makassar')->toIso8601String() : null,
            'is_reprint' => $reprint, 'payment_method' => $payment->payment_method, 'payment_status' => $payment->payment_status,
            'total_amount' => $payment->amount, 'cash_received' => $payment->cash_received, 'change_amount' => $payment->change_amount,
            'items' => $order->items->map(fn ($i) => ['name' => $i->menu_name_snapshot, 'qty' => $i->qty, 'unit_price' => $i->unit_price_snapshot, 'subtotal' => $i->subtotal]),
        ];

        if ($reprint) {
            AuditLogger::log($request->user(), 'receipt.reprint', 'payment', $code, ['order' => $order->client_order_id]);
        }
        if ($request->routeIs('receipts.show')) {
            return response()->view('cashier.receipt', compact('receipt'))->header('Cache-Control', 'private, no-store');
        }

        return response()->json(['success' => true, 'message' => 'Struk tersedia.', 'data' => $receipt])->header('Cache-Control', 'private, no-store');
    }
}
