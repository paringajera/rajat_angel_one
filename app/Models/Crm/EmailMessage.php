<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmailMessage extends Model
{
    use HasFactory;

    protected $table = 'email_messages';

    protected $fillable = [
        'email_account_id',
        'message_uid',
        'thread_id',
        'folder',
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
        'is_starred',
    ];

    protected $casts = [
        'message_date' => 'datetime',
        'is_read' => 'boolean',
        'is_starred' => 'boolean',
    ];

    public function emailAccount()
    {
        return $this->belongsTo(EmailAccount::class, 'email_account_id');
    }

    public function attachments()
    {
        return $this->hasMany(EmailAttachment::class, 'email_message_id');
    }
}
