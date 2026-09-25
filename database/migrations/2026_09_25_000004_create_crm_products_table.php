<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('crm_products')) {
            Schema::create('crm_products', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('category');
                $table->string('provider')->nullable();
                $table->text('description')->nullable();
                $table->text('eligibility')->nullable();
                $table->decimal('min_investment', 15, 2)->default(0.00);
                $table->decimal('max_investment', 15, 2)->nullable();
                $table->string('commission_type')->default('Percentage');
                $table->decimal('commission_rate', 10, 2)->default(0.00);
                $table->string('status')->default('Active');
                $table->json('required_documents')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_products');
    }
};
