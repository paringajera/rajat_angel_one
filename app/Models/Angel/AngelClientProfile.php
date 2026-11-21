<?php

namespace App\Models\Angel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AngelClientProfile extends Model
{
    use HasFactory;

    protected $table = 'angel_client_profiles';

    protected $fillable = [
        'client_code',
        // Section 1
        'date_of_birth',
        'occupation',
        'company_name',
        'marital_status',
        'dependents',
        // Section 2
        'annual_income',
        'monthly_expense',
        'has_loans',
        'monthly_savings',
        'monthly_investment',
        // Section 3
        'invests_in_stocks',
        'equity_portfolio_value',
        'invests_in_mf',
        'monthly_sip_amount',
        'other_investments',
        // Section 4
        'trading_style',
        'trading_segments',
        'uses_mtf',
        'market_experience',
        'investment_objective',
        // Section 5
        'has_life_insurance',
        'has_health_insurance',
        'financial_goal',
        'interested_in_sip_lumpsum',
        'interested_in_review',
        'notes',
    ];

    protected $casts = [
        'date_of_birth'          => 'date',
        'has_loans'              => 'boolean',
        'invests_in_stocks'      => 'boolean',
        'invests_in_mf'          => 'boolean',
        'uses_mtf'               => 'boolean',
        'has_life_insurance'     => 'boolean',
        'has_health_insurance'   => 'boolean',
        'other_investments'      => 'array',
        'trading_segments'       => 'array',
        'monthly_expense'        => 'decimal:2',
        'monthly_savings'        => 'decimal:2',
        'monthly_investment'     => 'decimal:2',
        'equity_portfolio_value' => 'decimal:2',
        'monthly_sip_amount'     => 'decimal:2',
    ];

    public function client()
    {
        return $this->belongsTo(AngelClient::class, 'client_code', 'client_code');
    }
}
