<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalendarEvent extends Model
{
    use HasFactory;

    protected $table = 'calendar_events';

    protected $fillable = [
        'user_id',
        'title',
        'start',
        'end',
        'all_day',
        'url',
        'calendar',
        'location',
        'description',
        'guests',
    ];

    protected $casts = [
        'start' => 'datetime',
        'end' => 'datetime',
        'all_day' => 'boolean',
        'guests' => 'array',
    ];

    /**
     * Get the user that owns the calendar event.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
