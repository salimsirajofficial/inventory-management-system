<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();

        $canonical = [
            'Shop & House Rent' => 'Monthly shop, warehouse, or house rent payments.',
            'Staff Salaries & Wages' => 'Monthly salaries, lunch allowances, and wages paid to staff.',
            'Transportation & Delivery' => 'Fuel, loading/unloading, taxi/bajaj transport, and delivery fees.',
            'Electricity & Water Utilities' => 'Monthly electricity, water, generator fuel, and utility bills.',
            'Internet & Telecom' => 'Wi-Fi, POS data, and phone airtime expenses.',
            'Shop Supplies & Maintenance' => 'Packaging bags, cleaning supplies, and shop repairs.',
            'Taxes & Licenses' => 'Business license renewals, VAT, and municipal taxes.',
            'Other Operating Expenses' => 'Any other external shop operating expenses.',
        ];

        $canonicalIds = [];
        foreach ($canonical as $name => $description) {
            $slug = Str::slug($name);
            $existing = DB::table('finance_categories')
                ->where('slug', $slug)
                ->orWhere('name', $name)
                ->first();

            if ($existing) {
                $canonicalIds[$name] = $existing->id;
            } else {
                $canonicalIds[$name] = DB::table('finance_categories')->insertGetId([
                    'name' => $name,
                    'slug' => $slug,
                    'type' => 'expense',
                    'description' => $description,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Merge duplicate / legacy demo categories into canonical ones without losing transactions
        $merges = [
            'Store Rent' => 'Shop & House Rent',
            'Sewa Gedung' => 'Shop & House Rent',
            'Cashier Lunch & Allowance' => 'Staff Salaries & Wages',
            'Gaji Karyawan' => 'Staff Salaries & Wages',
            'Transportasi & Logistik' => 'Transportation & Delivery',
            'Electricity & Utilities' => 'Electricity & Water Utilities',
            'Listrik & Air' => 'Electricity & Water Utilities',
            'Internet & POS Communications' => 'Internet & Telecom',
            'Internet & Telepon' => 'Internet & Telecom',
            'Packaging & Bag Supplies' => 'Shop Supplies & Maintenance',
            'Perawatan & Perbaikan' => 'Shop Supplies & Maintenance',
        ];

        foreach ($merges as $oldName => $targetName) {
            $old = DB::table('finance_categories')->where('name', $oldName)->first();
            $targetId = $canonicalIds[$targetName] ?? null;

            if ($old && $targetId && $old->id !== $targetId) {
                DB::table('finance_transactions')
                    ->where('finance_category_id', $old->id)
                    ->update(['finance_category_id' => $targetId]);

                DB::table('finance_categories')->where('id', $old->id)->delete();
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Data cleanup migration; no destructive rollback needed.
    }
};
