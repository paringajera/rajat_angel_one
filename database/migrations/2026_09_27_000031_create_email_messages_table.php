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
        if (!Schema::hasTable('email_messages')) {
            Schema::create('email_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('email_account_id')->constrained('email_accounts')->onDelete('cascade');
                $table->string('message_uid')->index();
                $table->string('thread_id')->nullable()->index();
                $table->string('folder')->default('INBOX')->index();
                $table->string('sender')->nullable();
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
                $table->boolean('is_starred')->default(false);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_messages');
    }
};
