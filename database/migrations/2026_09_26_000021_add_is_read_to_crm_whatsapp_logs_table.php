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
        Schema::table('crm_whatsapp_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('crm_whatsapp_logs', 'is_read')) {
                $table->boolean('is_read')->default(0)->after('whatsapp_msg_template_id');
            }
            if (!Schema::hasColumn('crm_whatsapp_logs', 'read_at')) {
                $table->timestamp('read_at')->nullable()->after('is_read');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('crm_whatsapp_logs', function (Blueprint $table) {
            if (Schema::hasColumn('crm_whatsapp_logs', 'is_read')) {
                $table->dropColumn('is_read');
            }
            if (Schema::hasColumn('crm_whatsapp_logs', 'read_at')) {
                $table->dropColumn('read_at');
            }
        });
    }
};
