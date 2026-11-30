<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\Models\FinanceCategory;
use App\Enums\FinanceCategoryType;

class FinanceCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            // Income
            [
                'name' => 'Product Sales',
                'type' => FinanceCategoryType::Income,
                'description' => 'Automatic income recorded from completed store sales.',
            ],
            [
                'name' => 'Other Income',
                'type' => FinanceCategoryType::Income,
                'description' => 'Miscellaneous store income outside direct product sales.',
            ],

            // Operating Expenses (External & Overhead)
            [
                'name' => 'Shop & House Rent',
                'type' => FinanceCategoryType::Expense,
                'description' => 'Monthly shop, warehouse, or house rent payments.',
            ],
            [
                'name' => 'Staff Salaries & Wages',
                'type' => FinanceCategoryType::Expense,
                'description' => 'Monthly salaries, commissions, and allowances paid to staff.',
            ],
            [
                'name' => 'Transportation & Delivery',
                'type' => FinanceCategoryType::Expense,
                'description' => 'Fuel, loading/unloading, taxi/bajaj transport, and delivery fees.',
            ],
            [
                'name' => 'Electricity, Water & Utilities',
                'type' => FinanceCategoryType::Expense,
                'description' => 'Monthly electricity, water, and municipal utility bills.',
            ],
            [
                'name' => 'Internet & Telecom',
                'type' => FinanceCategoryType::Expense,
                'description' => 'Wi-Fi, mobile data, and phone airtime expenses.',
            ],
            [
                'name' => 'Shop Supplies & Maintenance',
                'type' => FinanceCategoryType::Expense,
                'description' => 'Packaging bags, cleaning supplies, and shop repairs.',
            ],
            [
                'name' => 'Taxes & Licenses',
                'type' => FinanceCategoryType::Expense,
                'description' => 'Business license renewals, VAT, and municipal taxes.',
            ],
            [
                'name' => 'Other Operating Expenses',
                'type' => FinanceCategoryType::Expense,
                'description' => 'Any other external shop operating expenses.',
            ],
            [
                'name' => 'Product Purchases',
                'type' => FinanceCategoryType::Expense,
                'description' => 'System-recorded inventory stock purchases (COGS).',
            ],
        ];

        foreach ($categories as $category) {
            FinanceCategory::firstOrCreate(
                ['slug' => Str::slug($category['name'])],
                [
                    'name' => $category['name'],
                    'type' => $category['type'],
                    'description' => $category['description'],
                ]
            );
        }
    }
}
