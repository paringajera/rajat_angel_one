<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmWhatsAppLog extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'crm_whatsapp_logs';

    protected $fillable = [
        'mobile_number',
        'request',
        'responce_send',
        'whatsapp_msg_template_id',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'request' => 'array',
        'responce_send' => 'array',
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];
}
