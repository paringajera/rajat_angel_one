<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class CrmRevenue extends Model
{
    use HasFactory;

    protected $table = 'crm_revenues';

    protected $fillable = [
        'transaction_id',
        'client_id',
        'partner_id',
        'employee_id',
        'product_id',
        'gross_amount',
        'revenue_amount',
        'revenue_date',
        'status',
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

    public function employee()
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function product()
    {
        return $this->belongsTo(CrmProduct::class, 'product_id');
    }
}
