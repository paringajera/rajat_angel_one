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
        if (!Schema::hasColumn('angel_ipos', 'category')) {
            Schema::table('angel_ipos', function (Blueprint $table) {
                $table->json('category')->nullable()->after('ipo_type_tag');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('angel_ipos', 'category')) {
            Schema::table('angel_ipos', function (Blueprint $table) {
                $table->dropColumn('category');
            });
        }
    }
};
