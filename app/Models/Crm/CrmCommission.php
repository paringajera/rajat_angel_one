<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CrmCommission extends Model
{
    use HasFactory;

    protected $table = 'crm_commissions';

    protected $fillable = [
        'transaction_id',
        'client_id',
        'partner_id',
        'product_id',
        'commission_type',
        'commission_rate',
        'commission_amount',
        'status',
        'approval_date',
        'paid_date',
        'remarks',
    ];

    public function transaction()
    {
        return $this->belongsTo(CrmTransaction::class, 'transaction_id');
    }

    public function client()
    {
        return $this->belongsTo(CrmClient::class, 'client_id');
    }

    public function partner()
    {
        return $this->belongsTo(CrmPartner::class, 'partner_id');
    }

    public function product()
    {
        return $this->belongsTo(CrmProduct::class, 'product_id');
    }
}
