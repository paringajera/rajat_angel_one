<?php

namespace App\Models\Angel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AngelMfHolding extends Model
{
    use HasFactory;

    protected $table = 'angel_mf_holdings';

    protected $fillable = [
        'client_code',
        'client_name',
        'scheme_code',
        'fund_name',
        'isin',
        'units',
        'invested_value',
        'current_value',
        'average_purchase_price',
        'unrealized_pnl',
        'unrealized_pnl_percentage',
    ];

    protected $casts = [
        'units' => 'decimal:4',
        'invested_value' => 'decimal:2',
        'current_value' => 'decimal:2',
        'average_purchase_price' => 'decimal:4',
        'unrealized_pnl' => 'decimal:2',
        'unrealized_pnl_percentage' => 'decimal:2',
    ];

    public function client()
    {
        return $this->belongsTo(AngelClient::class, 'client_code', 'client_code');
    }
}
