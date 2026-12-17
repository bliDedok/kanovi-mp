<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class MenuCatalogController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['category' => ['nullable', 'string', 'max:80'], 'q' => ['nullable', 'string', 'max:100']]);
        $selectedCategory = $request->query('category');
        $search = trim((string) $request->query('q', ''));

        $allCategories = Menu::query()
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        // Filter tablet bekerja tanpa memuat ulang halaman atau mengosongkan keranjang.
        $menus = $this->loadCatalogMenus(null, '');

        return view('cashier.catalog', [
            'menus' => $menus,
            'categories' => $allCategories,
            'selectedCategory' => $selectedCategory,
            'search' => $search,
        ]);
    }

    public function apiIndex(Request $request): JsonResponse
    {
        $request->validate(['category' => ['nullable', 'string', 'max:80'], 'q' => ['nullable', 'string', 'max:100']]);
        $selectedCategory = $request->query('category');
        $search = trim((string) $request->query('q', ''));

        $menus = $this->loadCatalogMenus($selectedCategory, $search);

        return response()->json([
            'success' => true,
            'message' => 'Katalog menu operasional berhasil dimuat.',
            'data' => $menus->values(),
        ]);
    }

    /**
     * Memuat katalog menu beserta status ketersediaan efektif
     * (aktif pada master menu DAN stok seluruh bahan resep mencukupi minimal 1 porsi).
     */
    private function loadCatalogMenus(?string $category, string $search): Collection
    {
        $query = Menu::query()
            ->with('recipes.ingredient')
            ->orderBy('code');

        if ($category && $category !== 'Semua') {
            $query->where('category', $category);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        return $query->get()->map(function (Menu $menu) {
            $hasEnoughIngredients = $menu->recipes->isNotEmpty() && $menu->recipes->every(function ($recipe) {
                return $recipe->ingredient !== null
                    && (float) $recipe->ingredient->current_stock >= (float) $recipe->quantity_required;
            });

            $effectivelyAvailable = (bool) $menu->is_available && $hasEnoughIngredients;

            return [
                'id' => $menu->id,
                'code' => $menu->code,
                'name' => $menu->name,
                'category' => $menu->category,
                'price' => $menu->price,
                'price_formatted' => 'Rp '.number_format($menu->price, 0, ',', '.'),
                'is_available' => (bool) $menu->is_available,
                'has_enough_ingredients' => $hasEnoughIngredients,
                'effectively_available' => $effectivelyAvailable,
                'availability_label' => $effectivelyAvailable ? 'Tersedia' : 'Habis',
            ];
        });
    }
}
