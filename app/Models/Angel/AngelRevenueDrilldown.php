<?php

namespace App\Models\Angel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AngelRevenueDrilldown extends Model
{
    use HasFactory;

    protected $table = 'angel_revenue_drilldowns';

    protected $fillable = [
        'client_code',
        'client_name',
        'normal_brokerage',
        'additional_brokerage',
        'itrade_brokerage',
        'itrade_charges',
        'gross_revenue',
        'your_share',
        'angels_share',
        'report_date',
    ];

    protected $casts = [
        'normal_brokerage' => 'decimal:2',
        'additional_brokerage' => 'decimal:2',
        'itrade_brokerage' => 'decimal:2',
        'itrade_charges' => 'decimal:2',
        'gross_revenue' => 'decimal:2',
        'your_share' => 'decimal:2',
        'angels_share' => 'decimal:2',
        'report_date' => 'datetime',
    ];

    public function client()
    {
        return $this->belongsTo(AngelClient::class, 'client_code', 'client_code');
    }
}
