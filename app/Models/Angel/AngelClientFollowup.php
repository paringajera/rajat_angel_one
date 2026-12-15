<?php

namespace App\Models\Angel;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AngelClientFollowup extends Model
{
    use HasFactory;

    protected $table = 'angel_client_followups';

    protected $fillable = [
        'client_code',
        'entry_type',
        'title',
        'note',
        'followup_date',
        'followup_time',
        'next_followup_date',
        'status',
        'created_by',
    ];

    protected $casts = [
        'followup_date' => 'date',
        'next_followup_date' => 'date',
    ];

    public function client()
    {
        return $this->belongsTo(AngelClient::class, 'client_code', 'client_code');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
