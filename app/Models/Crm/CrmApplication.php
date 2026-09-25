<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class CrmApplication extends Model
{
    use HasFactory;

    protected $table = 'crm_applications';

    protected $fillable = [
        'application_number',
        'client_id',
        'partner_id',
        'rm_id',
        'product_id',
        'application_date',
        'amount',
        'reference_number',
        'status',
        'kyc_status',
        'document_status',
        'approval_date',
        'remarks',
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

    public function rm()
    {
        return $this->belongsTo(User::class, 'rm_id');
    }

    public function product()
    {
        return $this->belongsTo(CrmProduct::class, 'product_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function documents()
    {
        return $this->hasMany(CrmDocument::class, 'application_id');
    }

    public function activities()
    {
        return $this->hasMany(CrmActivity::class, 'application_id');
    }

    public function notes()
    {
        return $this->hasMany(CrmNote::class, 'application_id');
    }
}
