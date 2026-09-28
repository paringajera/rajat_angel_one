<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GmailAttachment extends Model
{
    use HasFactory;

    protected $table = 'gmail_attachments';

    protected $fillable = [
        'gmail_message_id',
        'gmail_attachment_id',
        'filename',
        'mime_type',
        'size',
        'storage_path',
    ];

    public function message()
    {
        return $this->belongsTo(GmailMessage::class, 'gmail_message_id');
    }
}
