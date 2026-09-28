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
        if (!Schema::hasTable('gmail_threads')) {
            Schema::create('gmail_threads', function (Blueprint $table) {
                $table->id();
                $table->foreignId('gmail_account_id')->constrained('gmail_accounts')->onDelete('cascade');
                $table->string('gmail_thread_id')->index();
                $table->text('subject')->nullable();
                $table->text('snippet')->nullable();
                $table->timestamp('last_message_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gmail_threads');
    }
};
