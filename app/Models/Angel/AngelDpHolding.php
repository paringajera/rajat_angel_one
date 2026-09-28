<?php

namespace App\Models\Angel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AngelDpHolding extends Model
{
    use HasFactory;

    protected $table = 'angel_dp_holdings';

    protected $fillable = [
        'client_code',
        'depository_id',
        'client_name',
        'isin',
        'scrip_name',
        'holding_quantity',
        'free_quantity',
        'freeze_quantity',
        'pledge_quantity',
        'safe_keeping_quantity',
        'lockin_quantity',
        'holding_value',
    ];

    protected $casts = [
        'holding_quantity' => 'decimal:4',
        'free_quantity' => 'decimal:4',
        'freeze_quantity' => 'decimal:4',
        'pledge_quantity' => 'decimal:4',
        'safe_keeping_quantity' => 'decimal:4',
        'lockin_quantity' => 'decimal:4',
        'holding_value' => 'decimal:2',
    ];

    public function client()
    {
        return $this->belongsTo(AngelClient::class, 'client_code', 'client_code');
    }
}
