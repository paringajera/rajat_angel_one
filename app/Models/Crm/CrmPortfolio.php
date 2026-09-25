<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CrmPortfolio extends Model
{
    use HasFactory;

    protected $table = 'crm_portfolios';

    protected $fillable = [
        'client_id',
        'product_id',
        'asset_category',
        'asset_name',
        'units',
        'buy_price',
        'invested_value',
        'current_value',
        'profit_loss',
        'aum_contribution',
    ];

    public function client()
    {
        return $this->belongsTo(CrmClient::class, 'client_id');
    }

    public function product()
    {
        return $this->belongsTo(CrmProduct::class, 'product_id');
    }
}
