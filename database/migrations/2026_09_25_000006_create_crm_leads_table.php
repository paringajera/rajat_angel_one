<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('crm_leads')) {
            Schema::create('crm_leads', function (Blueprint $table) {
                $table->id();
                $table->string('lead_number')->unique();
                $table->string('name');
                $table->string('mobile')->index();
                $table->string('alternate_mobile')->nullable();
                $table->string('email')->nullable()->index();
                $table->string('gender')->nullable();
                $table->date('dob')->nullable();
                $table->string('city')->nullable();
                $table->string('state')->nullable();
                $table->text('address')->nullable();
                $table->string('pincode')->nullable();
                $table->string('source')->default('Website');
                $table->foreignId('campaign_id')->nullable()->constrained('crm_campaigns')->nullOnDelete();
                $table->foreignId('product_id')->nullable()->constrained('crm_products')->nullOnDelete();
                $table->decimal('investment_capacity', 15, 2)->default(0.00);
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('partner_id')->nullable()->constrained('crm_partners')->nullOnDelete();
                $table->string('priority')->default('Medium');
                $table->string('status')->default('New')->index();
                $table->dateTime('next_followup_date')->nullable();
                $table->dateTime('last_contact_date')->nullable();
                $table->text('remarks')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_leads');
    }
};
