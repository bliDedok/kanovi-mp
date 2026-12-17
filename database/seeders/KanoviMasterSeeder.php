<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\Location;
use App\Models\Menu;
use App\Models\MenuRecipe;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class KanoviMasterSeeder extends Seeder
{
    /**
     * Memuat data contoh publik sesuai docs/katalog-skenario-penerimaan.md (#3).
     */
    public function run(): void
    {
        // 1. Dua lokasi operasional
        $restart = Location::updateOrCreate(
            ['code' => 'LOC-RESTART'],
            ['name' => 'Cafe Kanovi Restart', 'type' => 'cashier_point', 'is_active' => true]
        );

        $pusat = Location::updateOrCreate(
            ['code' => 'LOC-PUSAT'],
            ['name' => 'Cafe Kanovi Pusat', 'type' => 'production_hub', 'is_active' => true]
        );

        // 2. Tiga pengguna uji (kredensial contoh khusus lingkungan uji)
        User::updateOrCreate(
            ['username' => 'kasir_restart'],
            [
                'location_id' => $restart->id,
                'name' => 'Kasir Uji Restart',
                'email' => 'kasir.uji@kanovi.local',
                'password' => Hash::make('kanovi123'),
                'role' => 'kasir',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['username' => 'barista_pusat'],
            [
                'location_id' => $pusat->id,
                'name' => 'Barista Uji Pusat',
                'email' => 'barista.uji@kanovi.local',
                'password' => Hash::make('kanovi123'),
                'role' => 'barista',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['username' => 'owner_kanovi'],
            [
                'location_id' => null,
                'name' => 'Pemilik Uji Kanovi',
                'email' => 'owner.uji@kanovi.local',
                'password' => Hash::make('kanovi123'),
                'role' => 'pemilik',
                'is_active' => true,
            ]
        );

        // 3. Enam bahan baku + saldo awal + ambang peringatan
        $ingredientRows = [
            ['code' => 'BHN-01', 'name' => 'Biji Kopi Espresso', 'unit' => 'g', 'current_stock' => 1000.00, 'min_threshold' => 500.00],
            ['code' => 'BHN-02', 'name' => 'Susu Fresh Milk', 'unit' => 'ml', 'current_stock' => 4000.00, 'min_threshold' => 1000.00],
            ['code' => 'BHN-03', 'name' => 'Sirup Gula Aren', 'unit' => 'ml', 'current_stock' => 1000.00, 'min_threshold' => 500.00],
            ['code' => 'BHN-04', 'name' => 'Bubuk Matcha', 'unit' => 'g', 'current_stock' => 300.00, 'min_threshold' => 210.00],
            ['code' => 'BHN-05', 'name' => 'Cup Plastik 16oz', 'unit' => 'pcs', 'current_stock' => 50.00, 'min_threshold' => 25.00],
            ['code' => 'BHN-06', 'name' => 'Butter Croissant (Siap Saji)', 'unit' => 'pcs', 'current_stock' => 20.00, 'min_threshold' => 10.00],
        ];

        $ingredientsByCode = [];
        foreach ($ingredientRows as $row) {
            $ingredientsByCode[$row['code']] = Ingredient::updateOrCreate(
                ['code' => $row['code']],
                $row
            );
        }

        // 4. Enam menu operasional + harga + resep
        $menuRows = [
            [
                'code' => 'MNU-01', 'name' => 'Americano Iced', 'category' => 'Kopi', 'price' => 20000,
                'recipe' => ['BHN-01' => 18, 'BHN-05' => 1],
            ],
            [
                'code' => 'MNU-02', 'name' => 'Kopi Susu Gula Aren', 'category' => 'Kopi', 'price' => 25000,
                'recipe' => ['BHN-01' => 18, 'BHN-02' => 150, 'BHN-03' => 25, 'BHN-05' => 1],
            ],
            [
                'code' => 'MNU-03', 'name' => 'Caffe Latte Iced', 'category' => 'Kopi', 'price' => 28000,
                'recipe' => ['BHN-01' => 18, 'BHN-02' => 180, 'BHN-05' => 1],
            ],
            [
                'code' => 'MNU-04', 'name' => 'Matcha Latte Iced', 'category' => 'Non-Kopi', 'price' => 30000,
                'recipe' => ['BHN-04' => 15, 'BHN-02' => 180, 'BHN-05' => 1],
            ],
            [
                'code' => 'MNU-05', 'name' => 'Butter Croissant', 'category' => 'Makanan', 'price' => 22000,
                'recipe' => ['BHN-06' => 1],
            ],
            [
                'code' => 'MNU-06', 'name' => 'Espresso Single', 'category' => 'Kopi', 'price' => 15000,
                'recipe' => ['BHN-01' => 18, 'BHN-05' => 1],
            ],
        ];

        foreach ($menuRows as $row) {
            $menu = Menu::updateOrCreate(
                ['code' => $row['code']],
                [
                    'name' => $row['name'],
                    'category' => $row['category'],
                    'price' => $row['price'],
                    'is_available' => true,
                ]
            );

            foreach ($row['recipe'] as $ingCode => $qty) {
                MenuRecipe::updateOrCreate(
                    [
                        'menu_id' => $menu->id,
                        'ingredient_id' => $ingredientsByCode[$ingCode]->id,
                    ],
                    ['quantity_required' => $qty]
                );
            }
        }
    }
}
