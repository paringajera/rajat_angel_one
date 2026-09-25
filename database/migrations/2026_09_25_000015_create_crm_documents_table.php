<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('crm_documents')) {
            Schema::create('crm_documents', function (Blueprint $table) {
                $table->id();
                $table->string('document_type');
                $table->string('title');
                $table->foreignId('client_id')->nullable()->constrained('crm_clients')->cascadeOnDelete();
                $table->foreignId('application_id')->nullable()->constrained('crm_applications')->cascadeOnDelete();
                $table->foreignId('partner_id')->nullable()->constrained('crm_partners')->cascadeOnDelete();
                $table->string('file_path');
                $table->string('file_name');
                $table->integer('file_size')->nullable();
                $table->string('status')->default('Uploaded')->index();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('verification_date')->nullable();
                $table->text('remarks')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_documents');
    }
};
