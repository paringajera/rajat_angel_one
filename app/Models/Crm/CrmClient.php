<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class CrmClient extends Model
{
    use HasFactory;

    protected $table = 'crm_clients';

    protected $fillable = [
        'client_code',
        'name',
        'mobile',
        'email',
        'gender',
        'dob',
        'pan',
        'aadhaar_last4',
        'city',
        'state',
        'address',
        'pincode',
        'partner_id',
        'rm_id',
        'trading_client_code',
        'dp_id',
        'demat_account_no',
        'bank_name',
        'bank_account_no',
        'bank_ifsc',
        'occupation',
        'annual_income',
        'risk_profile',
        'total_aum',
        'kyc_status',
        'status',
        'last_activity_date',
        'next_followup_date',
        'notes',
    ];

    public function partner()
    {
        return $this->belongsTo(CrmPartner::class, 'partner_id');
    }

    public function rm()
    {
        return $this->belongsTo(User::class, 'rm_id');
    }

    public function applications()
    {
        return $this->hasMany(CrmApplication::class, 'client_id');
    }

    public function transactions()
    {
        return $this->hasMany(CrmTransaction::class, 'client_id');
    }

    public function portfolios()
    {
        return $this->hasMany(CrmPortfolio::class, 'client_id');
    }

    public function revenues()
    {
        return $this->hasMany(CrmRevenue::class, 'client_id');
    }

    public function documents()
    {
        return $this->hasMany(CrmDocument::class, 'client_id');
    }

    public function kyc()
    {
        return $this->hasOne(CrmKyc::class, 'client_id');
    }

    public function serviceRequests()
    {
        return $this->hasMany(CrmServiceRequest::class, 'client_id');
    }

    public function activities()
    {
        return $this->hasMany(CrmActivity::class, 'client_id');
    }

    public function notesList()
    {
        return $this->hasMany(CrmNote::class, 'client_id');
    }

    public function tasks()
    {
        return $this->hasMany(CrmTask::class, 'client_id');
    }
}
