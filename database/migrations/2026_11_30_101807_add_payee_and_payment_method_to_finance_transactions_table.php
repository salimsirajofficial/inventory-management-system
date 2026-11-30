<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('finance_transactions', function (Blueprint $table) {
            $table->string('payee', 150)->nullable()->after('description');
            $table->string('payment_method', 30)->default('cash')->after('payee');
            $table->foreignId('staff_id')->nullable()->after('payment_method')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('finance_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('staff_id');
            $table->dropColumn(['payee', 'payment_method']);
        });
    }
};
