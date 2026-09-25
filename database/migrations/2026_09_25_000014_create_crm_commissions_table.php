<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('crm_commissions')) {
            Schema::create('crm_commissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('transaction_id')->nullable()->constrained('crm_transactions')->nullOnDelete();
                $table->foreignId('client_id')->nullable()->constrained('crm_clients')->nullOnDelete();
                $table->foreignId('partner_id')->nullable()->constrained('crm_partners')->nullOnDelete();
                $table->foreignId('product_id')->nullable()->constrained('crm_products')->nullOnDelete();
                $table->string('commission_type')->default('Percentage');
                $table->decimal('commission_rate', 10, 2)->default(0.00);
                $table->decimal('commission_amount', 15, 2)->default(0.00);
                $table->string('status')->default('Pending')->index();
                $table->date('approval_date')->nullable();
                $table->date('paid_date')->nullable();
                $table->text('remarks')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_commissions');
    }
};
