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
        if (Schema::hasTable('crm_whatsapp_auto_replies') && !Schema::hasColumn('crm_whatsapp_auto_replies', 'deleted_at')) {
            Schema::table('crm_whatsapp_auto_replies', function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('crm_whatsapp_auto_replies') && Schema::hasColumn('crm_whatsapp_auto_replies', 'deleted_at')) {
            Schema::table('crm_whatsapp_auto_replies', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};
