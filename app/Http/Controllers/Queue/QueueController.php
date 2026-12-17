<?php

namespace App\Http\Controllers\Queue;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QueueController extends Controller
{
    private const NEXT = ['received' => 'in_progress', 'in_progress' => 'ready'];

    private const LABEL = ['received' => 'Diterima', 'in_progress' => 'Diproses', 'ready' => 'Siap diambil', 'cancelled' => 'Dibatalkan'];

    public function index(Request $request)
    {
        $request->validate(['location' => ['sometimes', 'in:LOC-PUSAT']]);
        $start = now('Asia/Makassar')->startOfDay()->setTimezone(config('app.timezone'));
        $orders = Order::whereHas('payment', fn ($p) => $p->where('payment_status', 'paid'))
            ->whereHas('location', fn ($l) => $l->where('code', 'LOC-RESTART'))
            ->where(fn ($q) => $q->whereIn('order_status', array_keys(self::NEXT))
                ->orWhere(fn ($done) => $done->where('order_status', 'ready')->where('ready_at', '>=', $start)))
            ->with(['location', 'items.menu'])->orderBy('queued_at')->orderBy('id')->get();

        if ($request->routeIs('barista.index')) {
            // Tetap perlihatkan pembatalan hari ini di filter terpisah, tanpa tombol proses.
            $cancelled = Order::where('order_status', 'cancelled')->whereNotNull('queued_at')
                ->where('cancelled_at', '>=', $start)
                ->whereHas('location', fn ($l) => $l->where('code', 'LOC-RESTART'))
                ->whereHas('payment', fn ($p) => $p->where('payment_status', 'cancelled'))
                ->with(['location', 'items.menu'])->orderByDesc('cancelled_at')->get();
            $orders = $orders->concat($cancelled);

            return view('barista.queue', ['orders' => $orders, 'labels' => self::LABEL, 'next' => self::NEXT]);
        }

        return response()->json(['success' => true, 'message' => 'Daftar antrean berhasil dimuat.',
            'data' => $orders->map(fn ($o) => [
                'order_code' => $o->client_order_id, 'origin_location' => $o->location->code, 'order_status' => $o->order_status,
                'queued_at' => $o->queued_at?->timezone('Asia/Makassar')->toIso8601String(),
                'items' => $o->items->map(fn ($item) => ['menu_code' => $item->menu->code, 'name' => $item->menu_name_snapshot, 'qty' => $item->qty]),
            ]),
            'meta' => ['count' => $orders->count(), 'server_time' => now('Asia/Makassar')->toIso8601String()]]);
    }

    public function update(Request $request, string $orderCode)
    {
        $next = $request->validate(['order_status' => ['required', 'in:in_progress,ready']])['order_status'];
        $result = DB::transaction(function () use ($orderCode, $next, $request) {
            $order = Order::where('client_order_id', $orderCode)->lockForUpdate()->firstOrFail();
            $previous = $order->order_status;
            if ((self::NEXT[$previous] ?? null) !== $next || $order->payment?->payment_status !== 'paid') {
                return null;
            }
            $order->update(['order_status' => $next, 'ready_at' => $next === 'ready' ? now() : null]);
            $data = ['order_code' => $orderCode, 'previous_status' => $previous, 'order_status' => $next,
                'updated_by' => $request->user()->username, 'updated_at' => now('Asia/Makassar')->toIso8601String()];
            AuditLogger::log($request->user(), 'queue.update', 'order', $orderCode, $data);

            return $data;
        }, 3);
        $message = $result ? 'Status diperbarui.' : 'Pesanan berubah atau dibatalkan. Periksa antrean terbaru.';
        if (! $request->expectsJson()) {
            return redirect()->route('barista.index')->with('status', $message);
        }

        return response()->json(['success' => (bool) $result, 'message' => $message, 'data' => $result], $result ? 200 : 409);
    }
}
