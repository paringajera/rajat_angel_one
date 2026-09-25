<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('crm_prospects')) {
            Schema::create('crm_prospects', function (Blueprint $table) {
                $table->id();
                $table->string('prospect_number')->unique();
                $table->foreignId('lead_id')->nullable()->constrained('crm_leads')->nullOnDelete();
                $table->string('name');
                $table->string('mobile')->index();
                $table->string('email')->nullable();
                $table->foreignId('partner_id')->nullable()->constrained('crm_partners')->nullOnDelete();
                $table->foreignId('rm_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('product_id')->nullable()->constrained('crm_products')->nullOnDelete();
                $table->decimal('investment_capacity', 15, 2)->default(0.00);
                $table->string('risk_profile')->default('Moderate');
                $table->decimal('expected_investment', 15, 2)->default(0.00);
                $table->date('expected_closing_date')->nullable();
                $table->string('pipeline_stage')->default('New')->index();
                $table->dateTime('next_followup_date')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_prospects');
    }
};
