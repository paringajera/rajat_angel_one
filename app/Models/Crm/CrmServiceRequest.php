<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class CrmServiceRequest extends Model
{
    use HasFactory;

    protected $table = 'crm_service_requests';

    protected $fillable = [
        'ticket_number',
        'client_id',
        'partner_id',
        'category',
        'priority',
        'subject',
        'description',
        'assigned_to',
        'status',
        'sla_due_date',
        'resolution',
        'closed_date',
        'created_by',
    ];

    public function client()
    {
        return $this->belongsTo(CrmClient::class, 'client_id');
    }

    public function partner()
    {
        return $this->belongsTo(CrmPartner::class, 'partner_id');
    }

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
