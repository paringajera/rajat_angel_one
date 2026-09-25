<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class CrmKyc extends Model
{
    use HasFactory;

    protected $table = 'crm_kyc';

    protected $fillable = [
        'client_id',
        'kyc_status',
        'pan_status',
        'address_status',
        'bank_status',
        'risk_profile',
        'verification_date',
        'verified_by',
        'remarks',
    ];

    public function client()
    {
        return $this->belongsTo(CrmClient::class, 'client_id');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
