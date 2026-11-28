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
        if (Schema::connection('pgsql_companies')->hasTable('sales_invoices')) {
            Schema::connection('pgsql_companies')->table('sales_invoices', function (Blueprint $table) {
                if (!Schema::connection('pgsql_companies')->hasColumn('sales_invoices', 'reward_point_id')) {
                    $table->integer('reward_point_id')->nullable()->default(null);
                }
                if (!Schema::connection('pgsql_companies')->hasColumn('sales_invoices', 'point_applied')) {
                    $table->decimal('point_applied', 50, 5)->nullable()->default(0);
                }
                if (!Schema::connection('pgsql_companies')->hasColumn('sales_invoices', 'point_discount_value')) {
                    $table->decimal('point_discount_value', 50, 5)->nullable()->default(null);
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */ 
    public function down(): void
    {   
        if (Schema::connection('pgsql_companies')->hasTable('sales_invoices')) {
            Schema::connection('pgsql_companies')->table('sales_invoices', function (Blueprint $table) {
                if (Schema::connection('pgsql_companies')->hasColumn('sales_invoices', 'reward_point_id')) {
                    $table->dropColumn('reward_point_id');
                }
                if (Schema::connection('pgsql_companies')->hasColumn('sales_invoices', 'point_applied')) {
                    $table->dropColumn('point_applied');
                }
                if (Schema::connection('pgsql_companies')->hasColumn('sales_invoices', 'point_discount_value')) {
                    $table->dropColumn('point_discount_value');
                }
            });
        }
    }
};
