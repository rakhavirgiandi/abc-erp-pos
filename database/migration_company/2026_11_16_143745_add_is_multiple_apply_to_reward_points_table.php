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
        if (!Schema::connection('pgsql_companies')->hasColumn('reward_points', 'is_multiple_apply')) {
            Schema::connection('pgsql_companies')->table('reward_points', function (Blueprint $table) {
                $table->integer('is_multiple_apply')->nullable()->default(0);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::connection('pgsql_companies')->hasColumn('reward_points', 'is_multiple_apply')) {
            Schema::connection('pgsql_companies')->table('reward_points', function (Blueprint $table) {
                $table->dropColumn('is_multiple_apply');
            });
        }
    }
};
