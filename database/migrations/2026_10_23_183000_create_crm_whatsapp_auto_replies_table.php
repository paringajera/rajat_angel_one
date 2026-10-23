<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('crm_whatsapp_auto_replies')) {
            Schema::create('crm_whatsapp_auto_replies', function (Blueprint $table) {
                $table->id();
                $table->string('keyword')->index();
                $table->string('match_type', 30)->default('contains'); // 'contains', 'exact', 'starts_with'
                $table->text('reply_message');
                $table->boolean('is_active')->default(true)->index();
                $table->integer('priority')->default(0);
                $table->unsignedBigInteger('hits_count')->default(0);
                $table->timestamps();
            });

            // Seed default rules requested by user
            DB::table('crm_whatsapp_auto_replies')->insert([
                [
                    'keyword' => 'more info',
                    'match_type' => 'contains',
                    'reply_message' => "Matsya finance will contact you soon..\nor you can call on +91 8866044154 for more information",
                    'is_active' => true,
                    'priority' => 10,
                    'hits_count' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'keyword' => 'hiii',
                    'match_type' => 'contains',
                    'reply_message' => "Hello! How are you? How can Matsya Financial Services assist you today?",
                    'is_active' => true,
                    'priority' => 5,
                    'hits_count' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'keyword' => 'hi',
                    'match_type' => 'exact',
                    'reply_message' => "Hello! Welcome to Matsya Financial Services. How can we help you today?",
                    'is_active' => true,
                    'priority' => 1,
                    'hits_count' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('crm_whatsapp_auto_replies');
    }
};
