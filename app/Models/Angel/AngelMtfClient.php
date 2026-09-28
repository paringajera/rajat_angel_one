<?php

namespace App\Models\Angel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AngelMtfClient extends Model
{
    use HasFactory;

    protected $table = 'angel_mtf_clients';

    protected $fillable = [
        'client_code',
        'client_name',
        'mtf_book_size',
        'commission_earned',
    ];

    protected $casts = [
        'mtf_book_size' => 'decimal:2',
        'commission_earned' => 'decimal:2',
    ];

    public function client()
    {
        return $this->belongsTo(AngelClient::class, 'client_code', 'client_code');
    }
}
