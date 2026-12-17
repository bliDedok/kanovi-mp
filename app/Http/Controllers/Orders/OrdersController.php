<?php

namespace App\Http\Controllers\Orders;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Orders\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrdersController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_order_id' => ['required', 'string', 'max:64'],
            'location_code' => ['nullable', 'string', 'max:32'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_code' => ['required', 'string', 'max:32'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
        ], [
            'items.required' => 'Pesanan tidak boleh kosong.',
            'items.min' => 'Pesanan tidak boleh kosong.',
            'items.*.qty.min' => 'Jumlah item minimal 1.',
        ]);

        $result = $this->orderService->createOrReplay($request->user(), $validated);
        $order = $result['order'];
        $replay = $result['idempotent_replay'];

        return response()->json([
            'success' => true,
            'message' => $replay
                ? 'Pesanan sudah tercatat sebelumnya; tidak ada duplikasi yang dibuat.'
                : 'Pesanan berhasil disimpan dan siap dilanjutkan ke pembayaran.',
            'data' => $this->formatOrder($order),
            'meta' => [
                'idempotent_replay' => $replay,
            ],
        ], $replay ? 200 : 201);
    }

    public function show(string $orderCode): JsonResponse
    {
        $order = Order::where('client_order_id', $orderCode)
            ->with(['items.menu', 'location'])
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'message' => 'Detail pesanan berhasil dimuat.',
            'data' => $this->formatOrder($order),
        ]);
    }

    public function updateItems(Request $request, string $orderCode): JsonResponse
    {
        $order = Order::where('client_order_id', $orderCode)->firstOrFail();

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_code' => ['required', 'string', 'max:32'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
        ], [
            'items.required' => 'Pesanan tidak boleh kosong.',
            'items.min' => 'Pesanan tidak boleh kosong.',
            'items.*.qty.min' => 'Jumlah item minimal 1.',
        ]);

        $updated = $this->orderService->updateItems($request->user(), $order, $validated['items']);

        return response()->json([
            'success' => true,
            'message' => 'Rincian item dan total pesanan berhasil diperbarui.',
            'data' => $this->formatOrder($updated),
        ]);
    }

    /** @return array<string, mixed> */
    private function formatOrder(Order $order): array
    {
        return [
            'order_code' => $order->client_order_id,
            'location_code' => $order->location?->code,
            'order_status' => $order->order_status,
            'total_amount' => $order->total_amount,
            'items' => $order->items->map(fn ($item) => [
                'menu_code' => $item->menu?->code,
                'name' => $item->menu_name_snapshot,
                'qty' => $item->qty,
                'unit_price' => $item->unit_price_snapshot,
                'subtotal' => $item->subtotal,
            ])->values()->all(),
        ];
    }
}
