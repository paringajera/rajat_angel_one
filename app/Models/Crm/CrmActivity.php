<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class CrmActivity extends Model
{
    use HasFactory;

    protected $table = 'crm_activities';

    protected $fillable = [
        'activity_type',
        'subject',
        'description',
        'lead_id',
        'prospect_id',
        'client_id',
        'partner_id',
        'application_id',
        'assigned_to',
        'due_date',
        'due_time',
        'priority',
        'status',
        'outcome',
        'next_followup',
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

    public function lead()
    {
        return $this->belongsTo(CrmLead::class, 'lead_id');
    }

    public function prospect()
    {
        return $this->belongsTo(CrmProspect::class, 'prospect_id');
    }

    public function client()
    {
        return $this->belongsTo(CrmClient::class, 'client_id');
    }

    public function partner()
    {
        return $this->belongsTo(CrmPartner::class, 'partner_id');
    }

    public function application()
    {
        return $this->belongsTo(CrmApplication::class, 'application_id');
    }
}
