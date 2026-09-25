<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('crm_clients')) {
            Schema::create('crm_clients', function (Blueprint $table) {
                $table->id();
                $table->string('client_code')->unique();
                $table->string('name');
                $table->string('mobile')->index();
                $table->string('email')->nullable()->index();
                $table->string('gender')->nullable();
                $table->date('dob')->nullable();
                $table->string('pan')->nullable()->index();
                $table->string('aadhaar_last4')->nullable();
                $table->string('city')->nullable();
                $table->string('state')->nullable();
                $table->text('address')->nullable();
                $table->string('pincode')->nullable();
                $table->foreignId('partner_id')->nullable()->constrained('crm_partners')->nullOnDelete();
                $table->foreignId('rm_id')->nullable()->constrained('users')->nullOnDelete();
                
                $table->string('trading_client_code')->nullable();
                $table->string('dp_id')->nullable();
                $table->string('demat_account_no')->nullable();
                
                $table->string('bank_name')->nullable();
                $table->string('bank_account_no')->nullable();
                $table->string('bank_ifsc')->nullable();
                
                $table->string('occupation')->nullable();
                $table->string('annual_income')->nullable();
                $table->string('risk_profile')->default('Moderate');
                $table->decimal('total_aum', 15, 2)->default(0.00);
                
                $table->string('kyc_status')->default('Pending');
                $table->string('status')->default('Active')->index();
                $table->dateTime('last_activity_date')->nullable();
                $table->dateTime('next_followup_date')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_clients');
    }
};
