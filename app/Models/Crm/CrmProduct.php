<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CrmProduct extends Model
{
    use HasFactory;

    protected $table = 'crm_products';

    protected $fillable = [
        'name',
        'category',
        'provider',
        'description',
        'eligibility',
        'min_investment',
        'max_investment',
        'commission_type',
        'commission_rate',
        'status',
        'required_documents',
    ];

    protected $casts = [
        'required_documents' => 'array',
        'min_investment' => 'decimal:2',
        'max_investment' => 'decimal:2',
        'commission_rate' => 'decimal:2',
    ];

    public function applications()
    {
        return $this->hasMany(CrmApplication::class, 'product_id');
    }

    public function transactions()
    {
        return $this->hasMany(CrmTransaction::class, 'product_id');
    }

    public function portfolios()
    {
        return $this->hasMany(CrmPortfolio::class, 'product_id');
    }
}
