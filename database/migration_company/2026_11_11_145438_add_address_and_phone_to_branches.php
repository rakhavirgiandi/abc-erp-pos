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
        if (!Schema::connection('pgsql_companies')->hasColumn('branches', 'phone')) {
            Schema::connection('pgsql_companies')->table('branches', function (Blueprint $table) {
                $table->string('phone')->nullable();
            });
        }

        if (!Schema::connection('pgsql_companies')->hasColumn('branches', 'address')) {
            Schema::connection('pgsql_companies')->table('branches', function (Blueprint $table) {
                $table->longText('address')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::connection('pgsql_companies')->hasColumn('branches', 'phone')) {
            Schema::connection('pgsql_companies')->table('branches', function (Blueprint $table) {
                $table->dropColumn('phone');
            });
        }

        if (Schema::connection('pgsql_companies')->hasColumn('branches', 'address')) {
            Schema::connection('pgsql_companies')->table('branches', function (Blueprint $table) {
                $table->dropColumn('address');
            });
        }
    }
};
