<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('crm_activities')) {
            Schema::create('crm_activities', function (Blueprint $table) {
                $table->id();
                $table->string('activity_type');
                $table->string('subject');
                $table->text('description')->nullable();
                
                $table->foreignId('lead_id')->nullable()->constrained('crm_leads')->cascadeOnDelete();
                $table->foreignId('prospect_id')->nullable()->constrained('crm_prospects')->cascadeOnDelete();
                $table->foreignId('client_id')->nullable()->constrained('crm_clients')->cascadeOnDelete();
                $table->foreignId('partner_id')->nullable()->constrained('crm_partners')->cascadeOnDelete();
                $table->foreignId('application_id')->nullable()->constrained('crm_applications')->cascadeOnDelete();
                
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->date('due_date')->nullable()->index();
                $table->string('due_time')->nullable();
                $table->string('priority')->default('Medium');
                $table->string('status')->default('Pending')->index();
                $table->text('outcome')->nullable();
                $table->dateTime('next_followup')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_activities');
    }
};
