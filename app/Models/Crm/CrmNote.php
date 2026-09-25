<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class CrmNote extends Model
{
    use HasFactory;

    protected $table = 'crm_notes';

    protected $fillable = [
        'lead_id',
        'prospect_id',
        'client_id',
        'partner_id',
        'application_id',
        'note',
        'created_by',
    ];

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
