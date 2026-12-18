<?php

namespace Database\Seeders;

use App\Models\ProductCategory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ProductCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Kopi Kenangan',
                'description' => 'Kategori minuman kopi kekinian dengan berbagai pilihan espresso-based, kopi susu gula aren, dan minuman signature.',
            ],
            [
                'name' => 'Fore Coffee',
                'description' => 'Kategori minuman specialty coffee modern dengan pilihan espresso, latte, americano, dan minuman berbasis kopi lainnya.',
            ],
            [
                'name' => 'Janji Jiwa',
                'description' => 'Kategori minuman kopi dan non-kopi dengan racikan khas, termasuk kopi susu, matcha, dan minuman segar.',
            ],
            [
                'name' => 'Tuku',
                'description' => 'Kategori kopi lokal dengan cita rasa khas, seperti Es Kopi Susu Tetangga dan berbagai varian kopi pilihan.',
            ],
            [
                'name' => 'Tomoro Coffee',
                'description' => 'Kategori minuman kopi modern dengan pilihan espresso, latte, frappuccino-style, dan minuman signature.',
            ],
            [
                'name' => 'Point Coffee',
                'description' => 'Kategori minuman kopi praktis dengan pilihan kopi panas, kopi dingin, dan minuman non-kopi.',
            ],
            [
                'name' => 'Roti O',
                'description' => 'Kategori makanan ringan dan bakery dengan pilihan roti aroma kopi, pastry, dan camilan pendamping minuman.',
            ],
            [
                'name' => 'J.CO Donuts',
                'description' => 'Kategori makanan dessert dengan berbagai pilihan donat, yogurt, dan produk pastry.',
            ],
            [
                'name' => 'Chatime',
                'description' => 'Kategori minuman teh kekinian dengan berbagai varian milk tea, fruit tea, dan topping tambahan.',
            ],
            [
                'name' => 'Kopi Soe',
                'description' => 'Kategori minuman kopi lokal dengan berbagai racikan kopi susu, minuman cokelat, dan varian signature.',
            ],
        ];

        foreach ($categories as $category) {
            ProductCategory::updateOrCreate(
                ['name' => $category['name']],
                ['description' => $category['description']]
            );
        }
    }
}
