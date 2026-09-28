<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GmailMessage extends Model
{
    use HasFactory;

    protected $table = 'gmail_messages';

    protected $fillable = [
        'gmail_account_id',
        'gmail_thread_id',
        'gmail_message_id',
        'sender',
        'sender_name',
        'recipients',
        'cc',
        'bcc',
        'subject',
        'body_text',
        'body_html',
        'snippet',
        'message_date',
        'is_read',
        'label_ids',
        'internal_date',
    ];

    protected $casts = [
        'message_date' => 'datetime',
        'is_read' => 'boolean',
        'label_ids' => 'array',
    ];

    public function gmailAccount()
    {
        return $this->belongsTo(GmailAccount::class, 'gmail_account_id');
    }

    public function thread()
    {
        return $this->belongsTo(GmailThread::class, 'gmail_thread_id', 'gmail_thread_id');
    }

    public function attachments()
    {
        return $this->hasMany(GmailAttachment::class, 'gmail_message_id');
    }
}
