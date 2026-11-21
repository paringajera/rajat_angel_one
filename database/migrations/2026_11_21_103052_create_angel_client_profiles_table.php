<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('angel_client_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('client_code')->unique()->index();

            // Section 1: Personal & Professional Details
            $table->date('date_of_birth')->nullable();
            $table->string('occupation')->nullable();          // Salaried, Business Owner, etc.
            $table->string('company_name')->nullable();
            $table->string('marital_status')->nullable();      // Single / Married
            $table->unsignedTinyInteger('dependents')->nullable(); // Number of dependents

            // Section 2: Income & Financial Position
            $table->string('annual_income')->nullable();       // e.g. "₹10–15L"
            $table->decimal('monthly_expense', 12, 2)->nullable();
            $table->boolean('has_loans')->nullable();
            $table->decimal('monthly_savings', 12, 2)->nullable();
            $table->decimal('monthly_investment', 12, 2)->nullable();

            // Section 3: Existing Investments
            $table->boolean('invests_in_stocks')->nullable();
            $table->decimal('equity_portfolio_value', 15, 2)->nullable();
            $table->boolean('invests_in_mf')->nullable();
            $table->decimal('monthly_sip_amount', 12, 2)->nullable();
            $table->json('other_investments')->nullable();     // FD, PPF, NPS, Gold, etc.

            // Section 4: Trading & Investment Behaviour
            $table->string('trading_style')->nullable();       // Intraday, Options, Swing, etc.
            $table->json('trading_segments')->nullable();      // Equity Cash, F&O, Commodity, Currency
            $table->boolean('uses_mtf')->nullable();
            $table->string('market_experience')->nullable();   // Beginner, 1–3Y, 3–5Y, 5Y+
            $table->string('investment_objective')->nullable();// Wealth Creation, Income, etc.

            // Section 5: Financial Protection & Future Goals
            $table->boolean('has_life_insurance')->nullable();
            $table->boolean('has_health_insurance')->nullable();
            $table->string('financial_goal')->nullable();      // Retirement, Child Education, etc.
            $table->string('interested_in_sip_lumpsum')->nullable(); // Yes / No / Maybe
            $table->string('interested_in_review')->nullable(); // Yes / No / Later

            // Notes
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->foreign('client_code')->references('client_code')->on('angel_clients')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('angel_client_profiles');
    }
};
