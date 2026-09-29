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
        // 1. All Clients Table
        Schema::create('angel_clients', function (Blueprint $table) {
            $table->id();
            $table->string('client_code')->unique()->index();
            $table->string('client_name')->nullable();
            $table->string('mobile')->nullable()->index();
            $table->string('status')->nullable();
            $table->string('subscriptions')->nullable();
            $table->string('pan_aadhaar_seeded')->nullable();
            $table->decimal('equity_aum', 15, 2)->default(0);
            $table->decimal('mf_aum', 15, 2)->default(0);
            $table->decimal('ledger_balance', 15, 2)->default(0);
            $table->decimal('accrual_charges', 15, 2)->default(0);
            $table->date('first_traded_date')->nullable();
            $table->date('last_traded_date')->nullable();
            $table->dateTime('client_code_generation_date')->nullable();
            $table->string('exchange')->nullable();
            $table->string('segment')->nullable();
            $table->string('intraday')->nullable();
            $table->string('new_poa')->nullable();
            $table->string('ddpi_status')->nullable();
            $table->string('amc_scheme')->nullable();
            $table->string('account_type')->nullable();
            $table->text('deactivation_reason')->nullable();
            $table->string('nominee_added')->nullable();
            $table->timestamps();
        });

        // 2. Active MTF Clients Table
        Schema::create('angel_mtf_clients', function (Blueprint $table) {
            $table->id();
            $table->string('client_code')->index();
            $table->string('client_name')->nullable();
            $table->decimal('mtf_book_size', 15, 2)->default(0);
            $table->decimal('commission_earned', 15, 2)->default(0);
            $table->timestamps();
        });

        // 3. Client DP Holdings Table
        Schema::create('angel_dp_holdings', function (Blueprint $table) {
            $table->id();
            $table->string('client_code')->index();
            $table->string('depository_id')->nullable();
            $table->string('client_name')->nullable();
            $table->string('isin')->nullable()->index();
            $table->string('scrip_name')->nullable();
            $table->decimal('holding_quantity', 15, 4)->default(0);
            $table->decimal('free_quantity', 15, 4)->default(0);
            $table->decimal('freeze_quantity', 15, 4)->default(0);
            $table->decimal('pledge_quantity', 15, 4)->default(0);
            $table->decimal('safe_keeping_quantity', 15, 4)->default(0);
            $table->decimal('lockin_quantity', 15, 4)->default(0);
            $table->decimal('holding_value', 15, 2)->default(0);
            $table->timestamps();
        });

        // 4. Scheme Holdings (Mutual Fund) Table
        Schema::create('angel_mf_holdings', function (Blueprint $table) {
            $table->id();
            $table->string('client_code')->index();
            $table->string('client_name')->nullable();
            $table->string('scheme_code')->nullable();
            $table->string('fund_name')->nullable();
            $table->string('isin')->nullable()->index();
            $table->decimal('units', 15, 4)->default(0);
            $table->decimal('invested_value', 15, 2)->default(0);
            $table->decimal('current_value', 15, 2)->default(0);
            $table->decimal('average_purchase_price', 15, 4)->default(0);
            $table->decimal('unrealized_pnl', 15, 2)->default(0);
            $table->decimal('unrealized_pnl_percentage', 10, 2)->default(0);
            $table->timestamps();
        });

        // 5. Revenue Drilldown Table
        Schema::create('angel_revenue_drilldowns', function (Blueprint $table) {
            $table->id();
            $table->string('client_code')->index();
            $table->string('client_name')->nullable();
            $table->decimal('normal_brokerage', 15, 2)->default(0);
            $table->decimal('additional_brokerage', 15, 2)->default(0);
            $table->decimal('itrade_brokerage', 15, 2)->default(0);
            $table->decimal('itrade_charges', 15, 2)->default(0);
            $table->decimal('gross_revenue', 15, 2)->default(0);
            $table->decimal('your_share', 15, 2)->default(0);
            $table->decimal('angels_share', 15, 2)->default(0);
            $table->dateTime('report_date')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('angel_revenue_drilldowns');
        Schema::dropIfExists('angel_mf_holdings');
        Schema::dropIfExists('angel_dp_holdings');
        Schema::dropIfExists('angel_mtf_clients');
        Schema::dropIfExists('angel_clients');
    }
};
