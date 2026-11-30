<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Support\Str;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Grains, Teff & Flour',
                'min_stock' => 10,
                'description' => 'White and sergegna teff, wheat flour, barley, corn, and lentils (እህል እና ዱቄት)'
            ],
            [
                'name' => 'Edible Oil & Essentials',
                'min_stock' => 12,
                'description' => 'Sunflower oil, palm oil, salt, Ethiopian spices, and berbere (የምግብ ዘይት እና ማጣፈጫ)'
            ],
            [
                'name' => 'Beverages & Soft Drinks',
                'min_stock' => 24,
                'description' => 'Ambo mineral water, soft drinks, packed juices, and bottled water (መጠጦች)'
            ],
            [
                'name' => 'Ethiopian Coffee & Tea',
                'min_stock' => 10,
                'description' => 'Roasted Harar/Yirgacheffe coffee beans, ground coffee, and highland tea (ቡና እና ሻይ)'
            ],
            [
                'name' => 'Dairy & Bakery',
                'min_stock' => 12,
                'description' => 'Fresh milk, butter, cheese, bread, and pastries (የወተት ተዋጽኦ እና ዳቦ)'
            ],
            [
                'name' => 'Personal Care & Hygiene',
                'min_stock' => 15,
                'description' => 'Bath soaps, laundry bars, toothpaste, shampoos, and sanitizers (የግል ንፅህና)'
            ],
            [
                'name' => 'Cleaning & Household Goods',
                'min_stock' => 12,
                'description' => 'Detergents, floor cleaners, kitchenware, thermos, and storage (የቤት እቃዎች)'
            ],
            [
                'name' => 'Snacks & Confectionery',
                'min_stock' => 15,
                'description' => 'Biscuits, chocolates, candies, and packaged nuts (ብስኩት እና ከረሜላ)'
            ],
            [
                'name' => 'Stationery & General Goods',
                'min_stock' => 10,
                'description' => 'Notebooks, pens, batteries, and store counter supplies (የጽህፈት መሳሪያዎች)'
            ],
        ];

        foreach ($categories as $cat) {
            Category::firstOrCreate(
                ['slug' => Str::slug($cat['name'])],
                [
                    'name' => $cat['name'],
                    'min_stock' => $cat['min_stock'],
                    'description' => $cat['description'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
}
