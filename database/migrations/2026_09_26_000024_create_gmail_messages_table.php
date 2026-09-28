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
        if (!Schema::hasTable('gmail_messages')) {
            Schema::create('gmail_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('gmail_account_id')->constrained('gmail_accounts')->onDelete('cascade');
                $table->string('gmail_thread_id')->index();
                $table->string('gmail_message_id')->unique();
                $table->text('sender')->nullable();
                $table->string('sender_name')->nullable();
                $table->text('recipients')->nullable();
                $table->text('cc')->nullable();
                $table->text('bcc')->nullable();
                $table->text('subject')->nullable();
                $table->longText('body_text')->nullable();
                $table->longText('body_html')->nullable();
                $table->text('snippet')->nullable();
                $table->timestamp('message_date')->nullable();
                $table->boolean('is_read')->default(false);
                $table->json('label_ids')->nullable();
                $table->string('internal_date')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gmail_messages');
    }
};
