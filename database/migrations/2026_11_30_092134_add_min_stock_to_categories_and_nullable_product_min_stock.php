<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->integer('min_stock')->default(10)->after('description');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->integer('min_stock')->nullable()->default(null)->change();
        });

        // Backfill category min_stock from existing products' average min_stock (or 10 default)
        $categories = DB::table('categories')->get();
        foreach ($categories as $category) {
            $avgMin = DB::table('products')
                ->where('category_id', $category->id)
                ->whereNotNull('min_stock')
                ->where('min_stock', '>', 0)
                ->avg('min_stock');

            if ($avgMin !== null) {
                DB::table('categories')
                    ->where('id', $category->id)
                    ->update(['min_stock' => (int) round($avgMin)]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('products')->whereNull('min_stock')->update(['min_stock' => 0]);

        Schema::table('products', function (Blueprint $table) {
            $table->integer('min_stock')->nullable(false)->default(0)->change();
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('min_stock');
        });
    }
};
