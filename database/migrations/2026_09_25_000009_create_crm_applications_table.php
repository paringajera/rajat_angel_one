<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('crm_applications')) {
            Schema::create('crm_applications', function (Blueprint $table) {
                $table->id();
                $table->string('application_number')->unique();
                $table->foreignId('client_id')->constrained('crm_clients')->cascadeOnDelete();
                $table->foreignId('partner_id')->nullable()->constrained('crm_partners')->nullOnDelete();
                $table->foreignId('rm_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('product_id')->constrained('crm_products')->cascadeOnDelete();
                $table->date('application_date')->nullable();
                $table->decimal('amount', 15, 2)->default(0.00);
                $table->string('reference_number')->nullable();
                $table->string('status')->default('New')->index();
                $table->string('kyc_status')->default('Pending');
                $table->string('document_status')->default('Pending');
                $table->date('approval_date')->nullable();
                $table->text('remarks')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_applications');
    }
};
