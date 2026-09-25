<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('crm_partners')) {
            Schema::create('crm_partners', function (Blueprint $table) {
                $table->id();
                $table->string('partner_code')->unique();
                $table->string('name');
                $table->string('contact_person');
                $table->string('mobile')->index();
                $table->string('email')->index();
                $table->text('address')->nullable();
                $table->string('city')->nullable();
                $table->string('state')->nullable();
                $table->string('pincode')->nullable();
                $table->date('joining_date')->nullable();
                $table->string('status')->default('Active');
                $table->foreignId('rm_id')->nullable()->constrained('users')->nullOnDelete();
                $table->decimal('target_amount', 15, 2)->default(0.00);
                $table->decimal('achieved_amount', 15, 2)->default(0.00);
                $table->decimal('total_revenue', 15, 2)->default(0.00);
                $table->decimal('total_commission', 15, 2)->default(0.00);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_partners');
    }
};
