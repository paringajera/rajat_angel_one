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
        Schema::create('whatsapp_templates', function (Blueprint $table) {
            $table->id();
            $table->string('gupshup_template_id')->index();
            $table->string('app_id')->nullable()->index();
            $table->string('template_name')->index();
            $table->string('category')->nullable()->index();
            $table->string('language')->nullable();
            $table->string('language_code')->nullable();
            $table->string('template_type')->nullable();
            $table->string('status')->default('PENDING')->index();
            $table->string('quality')->nullable();
            $table->json('header')->nullable();
            $table->text('body')->nullable();
            $table->text('footer')->nullable();
            $table->json('buttons')->nullable();
            $table->json('variables')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->json('gupshup_response')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['gupshup_template_id', 'app_id'], 'unique_template_app');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_templates');
    }
};
