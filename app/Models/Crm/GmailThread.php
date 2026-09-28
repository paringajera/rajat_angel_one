<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GmailThread extends Model
{
    use HasFactory;

    protected $table = 'gmail_threads';

    protected $fillable = [
        'gmail_account_id',
        'gmail_thread_id',
        'subject',
        'snippet',
        'last_message_at',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    public function gmailAccount()
    {
        return $this->belongsTo(GmailAccount::class, 'gmail_account_id');
    }

    public function messages()
    {
        return $this->hasMany(GmailMessage::class, 'gmail_thread_id', 'gmail_thread_id');
    }
}
