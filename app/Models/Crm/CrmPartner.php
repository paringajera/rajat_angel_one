<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class CrmPartner extends Model
{
    use HasFactory;

    protected $table = 'crm_partners';

    protected $fillable = [
        'partner_code',
        'name',
        'contact_person',
        'mobile',
        'email',
        'address',
        'city',
        'state',
        'pincode',
        'joining_date',
        'status',
        'rm_id',
        'target_amount',
        'achieved_amount',
        'total_revenue',
        'total_commission',
        'notes',
    ];

    public function rm()
    {
        return $this->belongsTo(User::class, 'rm_id');
    }

    public function leads()
    {
        return $this->hasMany(CrmLead::class, 'partner_id');
    }

    public function prospects()
    {
        return $this->hasMany(CrmProspect::class, 'partner_id');
    }

    public function clients()
    {
        return $this->hasMany(CrmClient::class, 'partner_id');
    }

    public function applications()
    {
        return $this->hasMany(CrmApplication::class, 'partner_id');
    }

    public function transactions()
    {
        return $this->hasMany(CrmTransaction::class, 'partner_id');
    }

    public function revenues()
    {
        return $this->hasMany(CrmRevenue::class, 'partner_id');
    }

    public function commissions()
    {
        return $this->hasMany(CrmCommission::class, 'partner_id');
    }

    public function activities()
    {
        return $this->hasMany(CrmActivity::class, 'partner_id');
    }

    public function documents()
    {
        return $this->hasMany(CrmDocument::class, 'partner_id');
    }
}
