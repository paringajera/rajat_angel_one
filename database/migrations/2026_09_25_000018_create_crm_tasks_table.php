<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('crm_tasks')) {
            Schema::create('crm_tasks', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('lead_id')->nullable()->constrained('crm_leads')->cascadeOnDelete();
                $table->foreignId('client_id')->nullable()->constrained('crm_clients')->cascadeOnDelete();
                $table->foreignId('partner_id')->nullable()->constrained('crm_partners')->cascadeOnDelete();
                $table->string('priority')->default('Medium');
                $table->date('due_date')->nullable()->index();
                $table->string('status')->default('Pending')->index();
                $table->text('description')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_tasks');
    }
};
