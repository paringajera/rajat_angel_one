<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('angel_ipos', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('url')->nullable()->index();
            $table->string('ipo_type')->nullable();
            $table->json('ipo_type_tag')->nullable();
            $table->json('category')->nullable();
            $table->string('allotment_date')->nullable();
            $table->string('issue_start_date')->nullable();
            $table->string('issue_end_date')->nullable();
            $table->string('issue_date')->nullable();
            $table->string('bidding_dates')->nullable();
            $table->string('price_range')->nullable();
            $table->string('issue_size')->nullable();
            $table->string('subcription_last_item_total')->nullable();
            $table->json('subscription')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('angel_ipos');
    }
};
