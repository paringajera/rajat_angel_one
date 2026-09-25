<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('crm_transactions')) {
            Schema::create('crm_transactions', function (Blueprint $table) {
                $table->id();
                $table->string('transaction_number')->unique();
                $table->foreignId('client_id')->constrained('crm_clients')->cascadeOnDelete();
                $table->foreignId('partner_id')->nullable()->constrained('crm_partners')->nullOnDelete();
                $table->foreignId('employee_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('product_id')->constrained('crm_products')->cascadeOnDelete();
                $table->foreignId('application_id')->nullable()->constrained('crm_applications')->nullOnDelete();
                
                $table->string('transaction_type');
                $table->decimal('amount', 15, 2)->default(0.00);
                $table->decimal('quantity', 15, 4)->default(0.0000);
                $table->date('transaction_date')->index();
                $table->string('reference_number')->nullable();
                $table->string('status')->default('Completed')->index();
                $table->decimal('revenue_amount', 15, 2)->default(0.00);
                $table->decimal('commission_amount', 15, 2)->default(0.00);
                $table->text('remarks')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_transactions');
    }
};
