<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class CrmLead extends Model
{
    use HasFactory;

    protected $table = 'crm_leads';

    protected $fillable = [
        'lead_number',
        'name',
        'mobile',
        'alternate_mobile',
        'email',
        'gender',
        'dob',
        'city',
        'state',
        'address',
        'pincode',
        'source',
        'campaign_id',
        'product_id',
        'investment_capacity',
        'assigned_to',
        'partner_id',
        'priority',
        'status',
        'next_followup_date',
        'last_contact_date',
        'remarks',
        'created_by',
    ];

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function partner()
    {
        return $this->belongsTo(CrmPartner::class, 'partner_id');
    }

    public function campaign()
    {
        return $this->belongsTo(CrmCampaign::class, 'campaign_id');
    }

    public function product()
    {
        return $this->belongsTo(CrmProduct::class, 'product_id');
    }

    public function activities()
    {
        return $this->hasMany(CrmActivity::class, 'lead_id');
    }

    public function prospect()
    {
        return $this->hasOne(CrmProspect::class, 'lead_id');
    }

    public function notes()
    {
        return $this->hasMany(CrmNote::class, 'lead_id');
    }

    public function tasks()
    {
        return $this->hasMany(CrmTask::class, 'lead_id');
    }
}
