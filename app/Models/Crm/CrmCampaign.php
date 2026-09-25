<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CrmCampaign extends Model
{
    use HasFactory;

    protected $table = 'crm_campaigns';

    protected $fillable = [
        'name',
        'type',
        'start_date',
        'end_date',
        'budget',
        'source',
        'target_leads',
        'status',
        'description',
    ];

    public function leads()
    {
        return $this->hasMany(CrmLead::class, 'campaign_id');
    }
}
