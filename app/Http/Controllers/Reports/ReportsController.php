<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\Reports\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportsController extends Controller
{
    public function index(Request $request, ReportService $reports): View
    {
        [$from, $to] = $this->period($request);
        $filters = $request->validate([
            'bahan' => ['nullable', 'string', 'exists:ingredients,code'],
            'method' => ['nullable', 'in:cash,qris_manual'],
            'status' => ['nullable', 'in:paid,pending,cancelled'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'mutasi' => ['sometimes', 'integer', 'min:1'],
        ]);

        return view('owner.dashboard', $reports->dashboard($from, $to, $filters));
    }

    public function summary(Request $request, ReportService $reports): JsonResponse
    {
        [$from, $to] = $this->period($request);

        return response()->json([
            'success' => true,
            'message' => 'Rekap penjualan berhasil dimuat dari transaksi terkonfirmasi.',
            'data' => $reports->summary($from, $to),
        ]);
    }

    private function period(Request $request): array
    {
        $input = $request->validate([
            'from' => ['required_with:to', 'date_format:Y-m-d'],
            'to' => ['required_with:from', 'date_format:Y-m-d', 'after_or_equal:from'],
        ], [
            'required_with' => 'Isi kedua tanggal periode.',
            'date_format' => 'Gunakan tanggal yang valid.',
            'to.after_or_equal' => 'Tanggal akhir harus sama atau sesudah tanggal awal.',
        ]);
        $today = now(ReportService::ZONE)->toDateString();

        return [$input['from'] ?? $today, $input['to'] ?? $today];
    }
}
