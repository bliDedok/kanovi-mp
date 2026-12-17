<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockAlertsController extends Controller
{
    public function threshold(Request $request, string $code)
    {
        $value = $request->validate(['min_threshold' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99']])['min_threshold'];
        DB::transaction(function () use ($request, $code, $value) {
            $item = Ingredient::where('code', $code)->lockForUpdate()->firstOrFail();
            $old = $item->min_threshold;
            $item->update(['min_threshold' => $value]);
            AuditLogger::log($request->user(), 'inventory.threshold', 'ingredient', $code, ['old' => $old, 'new' => $item->min_threshold]);
        });
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Batas minimum diperbarui.']);
        }

        return back()->with('status', 'Batas minimum diperbarui.');
    }

    public function __invoke()
    {
        $alerts = Ingredient::orderBy('code')->get()->filter(fn ($i) => $i->isLowStock())->map(fn ($i) => [
            'ingredient_code' => $i->code, 'name' => $i->name, 'unit' => $i->unit,
            'current_stock' => (float) $i->current_stock, 'min_threshold' => (float) $i->min_threshold,
            'alert_active' => true, 'condition' => $i->current_stock === $i->min_threshold ? 'at_threshold' : 'below_threshold',
        ])->values();

        return response()->json(['success' => true, 'message' => 'Peringatan persediaan terkini.', 'data' => $alerts])->header('Cache-Control', 'private, no-store');
    }
}
