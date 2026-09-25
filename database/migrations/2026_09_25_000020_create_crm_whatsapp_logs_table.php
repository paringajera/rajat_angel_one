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
        Schema::create('crm_whatsapp_logs', function (Blueprint $table) {
            $table->id();
            $table->string('mobile_number')->nullable()->index();
            $table->json('request')->nullable();
            $table->json('responce_send')->nullable();
            $table->string('whatsapp_msg_template_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crm_whatsapp_logs');
    }
};
