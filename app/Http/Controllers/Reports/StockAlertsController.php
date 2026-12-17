<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;

class StockAlertsController extends Controller
{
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
