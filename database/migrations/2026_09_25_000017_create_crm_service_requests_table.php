<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('crm_service_requests')) {
            Schema::create('crm_service_requests', function (Blueprint $table) {
                $table->id();
                $table->string('ticket_number')->unique();
                $table->foreignId('client_id')->constrained('crm_clients')->cascadeOnDelete();
                $table->foreignId('partner_id')->nullable()->constrained('crm_partners')->nullOnDelete();
                $table->string('category');
                $table->string('priority')->default('Medium');
                $table->string('subject');
                $table->text('description')->nullable();
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status')->default('New')->index();
                $table->date('sla_due_date')->nullable();
                $table->text('resolution')->nullable();
                $table->dateTime('closed_date')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_service_requests');
    }
};
