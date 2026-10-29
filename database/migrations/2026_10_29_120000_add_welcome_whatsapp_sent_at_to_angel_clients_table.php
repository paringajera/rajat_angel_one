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
        Schema::table('angel_clients', function (Blueprint $table) {
            $table->timestamp('welcome_whatsapp_sent_at')->nullable()->after('mobile')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('angel_clients', function (Blueprint $table) {
            $table->dropColumn('welcome_whatsapp_sent_at');
        });
    }
};
