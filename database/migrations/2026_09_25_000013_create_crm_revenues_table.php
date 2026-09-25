<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('crm_revenues')) {
            Schema::create('crm_revenues', function (Blueprint $table) {
                $table->id();
                $table->foreignId('transaction_id')->nullable()->constrained('crm_transactions')->nullOnDelete();
                $table->foreignId('client_id')->constrained('crm_clients')->cascadeOnDelete();
                $table->foreignId('partner_id')->nullable()->constrained('crm_partners')->nullOnDelete();
                $table->foreignId('employee_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('product_id')->constrained('crm_products')->cascadeOnDelete();
                $table->decimal('gross_amount', 15, 2)->default(0.00);
                $table->decimal('revenue_amount', 15, 2)->default(0.00);
                $table->date('revenue_date')->index();
                $table->string('status')->default('Realized');
                $table->text('remarks')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_revenues');
    }
};
