<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('crm_portfolios')) {
            Schema::create('crm_portfolios', function (Blueprint $table) {
                $table->id();
                $table->foreignId('client_id')->constrained('crm_clients')->cascadeOnDelete();
                $table->foreignId('product_id')->nullable()->constrained('crm_products')->nullOnDelete();
                $table->string('asset_category');
                $table->string('asset_name');
                $table->decimal('units', 15, 4)->default(0.0000);
                $table->decimal('buy_price', 15, 2)->default(0.00);
                $table->decimal('invested_value', 15, 2)->default(0.00);
                $table->decimal('current_value', 15, 2)->default(0.00);
                $table->decimal('profit_loss', 15, 2)->default(0.00);
                $table->decimal('aum_contribution', 15, 2)->default(0.00);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_portfolios');
    }
};
