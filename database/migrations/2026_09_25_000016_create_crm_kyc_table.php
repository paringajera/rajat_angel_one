<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('crm_kyc')) {
            Schema::create('crm_kyc', function (Blueprint $table) {
                $table->id();
                $table->foreignId('client_id')->unique()->constrained('crm_clients')->cascadeOnDelete();
                $table->string('kyc_status')->default('Pending')->index();
                $table->string('pan_status')->default('Pending');
                $table->string('address_status')->default('Pending');
                $table->string('bank_status')->default('Pending');
                $table->string('risk_profile')->default('Moderate');
                $table->dateTime('verification_date')->nullable();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('remarks')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_kyc');
    }
};
