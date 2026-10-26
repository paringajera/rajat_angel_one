<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmWhatsAppAutoReply extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'crm_whatsapp_auto_replies';

    protected $fillable = [
        'keyword',
        'match_type',
        'reply_message',
        'is_active',
        'priority',
        'hits_count',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'priority' => 'integer',
        'hits_count' => 'integer',
    ];

    /**
     * Determine if an incoming message matches this auto-reply rule
     */
    public function matchesText(string $incomingText): bool
    {
        $text = trim(mb_strtolower($incomingText));
        $keyword = trim(mb_strtolower($this->keyword));

        if (empty($text) || empty($keyword)) {
            return false;
        }

        switch ($this->match_type) {
            case 'exact':
                return $text === $keyword;

            case 'starts_with':
                return str_starts_with($text, $keyword);

            case 'contains':
            default:
                // Direct substring match
                if (str_contains($text, $keyword)) {
                    return true;
                }

                // If multi-word keyword (like "more info"), also support flexible spacing / punctuation
                $escapedKeyword = preg_quote($keyword, '/');
                $flexiblePattern = preg_replace('/\s+/', '[\\s\\-_.]*', $escapedKeyword);
                if (@preg_match('/' . $flexiblePattern . '/iu', $text)) {
                    return true;
                }

                return false;
        }
    }
}
