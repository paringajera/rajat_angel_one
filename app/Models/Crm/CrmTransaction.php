<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class CrmTransaction extends Model
{
    use HasFactory;

    protected $table = 'crm_transactions';

    protected $fillable = [
        'transaction_number',
        'client_id',
        'partner_id',
        'employee_id',
        'product_id',
        'application_id',
        'transaction_type',
        'amount',
        'quantity',
        'transaction_date',
        'reference_number',
        'status',
        'revenue_amount',
        'commission_amount',
        'remarks',
    ];

    public function client()
    {
        return $this->belongsTo(CrmClient::class, 'client_id');
    }

    public function partner()
    {
        return $this->belongsTo(CrmPartner::class, 'partner_id');
    }

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function product()
    {
        return $this->belongsTo(CrmProduct::class, 'product_id');
    }

    public function application()
    {
        return $this->belongsTo(CrmApplication::class, 'application_id');
    }

    public function revenue()
    {
        return $this->hasOne(CrmRevenue::class, 'transaction_id');
    }

    public function commission()
    {
        return $this->hasOne(CrmCommission::class, 'transaction_id');
    }
}
