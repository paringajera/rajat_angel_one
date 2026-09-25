<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class CrmProspect extends Model
{
    use HasFactory;

    protected $table = 'crm_prospects';

    protected $fillable = [
        'prospect_number',
        'lead_id',
        'name',
        'mobile',
        'email',
        'partner_id',
        'rm_id',
        'product_id',
        'investment_capacity',
        'risk_profile',
        'expected_investment',
        'expected_closing_date',
        'pipeline_stage',
        'next_followup_date',
        'notes',
    ];

    public function lead()
    {
        return $this->belongsTo(CrmLead::class, 'lead_id');
    }

    public function partner()
    {
        return $this->belongsTo(CrmPartner::class, 'partner_id');
    }

    public function rm()
    {
        return $this->belongsTo(User::class, 'rm_id');
    }

    public function product()
    {
        return $this->belongsTo(CrmProduct::class, 'product_id');
    }

    public function activities()
    {
        return $this->hasMany(CrmActivity::class, 'prospect_id');
    }

    public function notesList()
    {
        return $this->hasMany(CrmNote::class, 'prospect_id');
    }
}
