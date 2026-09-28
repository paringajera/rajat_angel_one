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
        if (!Schema::hasTable('gmail_attachments')) {
            Schema::create('gmail_attachments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('gmail_message_id')->constrained('gmail_messages')->onDelete('cascade');
                $table->string('gmail_attachment_id')->nullable();
                $table->string('filename')->nullable();
                $table->string('mime_type')->nullable();
                $table->unsignedBigInteger('size')->default(0);
                $table->string('storage_path')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gmail_attachments');
    }
};
