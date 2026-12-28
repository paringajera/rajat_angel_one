<?php

namespace App\Models\Angel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AngelClient extends Model
{
    use HasFactory;

    protected $table = 'angel_clients';

    protected $fillable = [
        'client_code',
        'client_name',
        'mobile',
        'welcome_whatsapp_sent_at',
        'status',
        'subscriptions',
        'pan_aadhaar_seeded',
        'equity_aum',
        'mf_aum',
        'ledger_balance',
        'accrual_charges',
        'first_traded_date',
        'last_traded_date',
        'client_code_generation_date',
        'exchange',
        'segment',
        'intraday',
        'new_poa',
        'ddpi_status',
        'amc_scheme',
        'account_type',
        'deactivation_reason',
        'nominee_added',
    ];

    protected $casts = [
        'equity_aum' => 'decimal:2',
        'mf_aum' => 'decimal:2',
        'ledger_balance' => 'decimal:2',
        'accrual_charges' => 'decimal:2',
        'first_traded_date' => 'date',
        'last_traded_date' => 'date',
        'client_code_generation_date' => 'datetime',
        'welcome_whatsapp_sent_at' => 'datetime',
    ];

    public function mtf()
    {
        return $this->hasOne(AngelMtfClient::class, 'client_code', 'client_code');
    }

    public function dpHoldings()
    {
        return $this->hasMany(AngelDpHolding::class, 'client_code', 'client_code');
    }

    public function mfHoldings()
    {
        return $this->hasMany(AngelMfHolding::class, 'client_code', 'client_code');
    }

    public function revenueDrilldowns()
    {
        return $this->hasMany(AngelRevenueDrilldown::class, 'client_code', 'client_code');
    }

    public function followups()
    {
        return $this->hasMany(AngelClientFollowup::class, 'client_code', 'client_code')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function assignedUsers()
    {
        return $this->belongsToMany(
            \App\Models\User::class,
            'angel_client_user',
            'client_code',
            'user_id',
            'client_code',
            'id'
        )->withPivot('assigned_by')->withTimestamps();
    }
}
