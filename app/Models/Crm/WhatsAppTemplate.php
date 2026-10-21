<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsAppTemplate extends Model
{
    use HasFactory;

    protected $table = 'whatsapp_templates';

    protected $fillable = [
        'gupshup_template_id',
        'app_id',
        'template_name',
        'category',
        'language',
        'language_code',
        'template_type',
        'status',
        'quality',
        'header',
        'media_url',
        'body',
        'footer',
        'buttons',
        'variables',
        'rejection_reason',
        'gupshup_response',
        'last_synced_at',
    ];

    protected $casts = [
        'header' => 'array',
        'buttons' => 'array',
        'variables' => 'array',
        'gupshup_response' => 'array',
        'last_synced_at' => 'datetime',
    ];

    /**
     * Return Bootstrap badge class based on Gupshup template status
     */
    public function getStatusBadgeClassAttribute(): string
    {
        $status = strtoupper((string) $this->status);

        return match ($status) {
            'APPROVED' => 'bg-label-success',
            'PENDING', 'SUBMITTED', 'IN_REVIEW' => 'bg-label-warning',
            'REJECTED' => 'bg-label-danger',
            'DISABLED', 'PAUSED' => 'bg-label-secondary',
            default => 'bg-label-info',
        };
    }

    /**
     * Helper to get list of variable placeholders
     */
    public function getVariableListAttribute(): array
    {
        return is_array($this->variables) ? $this->variables : [];
    }
}
