<?php

namespace App\Models\Angel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AngelIpo extends Model
{
    use HasFactory;

    protected $table = 'angel_ipos';

    protected $fillable = [
        'name',
        'url',
        'ipo_type',
        'ipo_type_tag',
        'category',
        'allotment_date',
        'issue_start_date',
        'issue_end_date',
        'issue_date',
        'bidding_dates',
        'price_range',
        'issue_size',
        'subcription_last_item_total',
        'subscription',
    ];

    protected $casts = [
        'ipo_type_tag' => 'array',
        'category' => 'array',
        'subscription' => 'array',
    ];

    /**
     * Helper to get tag badge class (e.g. SME -> warning, Mainboard -> primary)
     */
    public function getTagBadgeClassAttribute(): string
    {
        $tags = (array) $this->ipo_type_tag;

        if (in_array('SME', $tags)) {
            return 'bg-label-warning';
        }

        if (in_array('Mainboard', $tags)) {
            return 'bg-label-primary';
        }

        return 'bg-label-info';
    }

    /**
     * Get tag string (e.g. "SME" or "Mainboard")
     */
    public function getTagTextAttribute(): string
    {
        $tags = (array) $this->ipo_type_tag;
        return !empty($tags) ? implode(', ', $tags) : 'Mainboard';
    }
}
