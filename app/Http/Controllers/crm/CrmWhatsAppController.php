<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Models\Crm\CrmClient;
use App\Models\Crm\CrmLead;
use App\Models\Crm\CrmWhatsAppLog;
use App\Models\Crm\CrmWhatsAppAutoReply;
use App\Models\Angel\AngelClient;

class CrmWhatsAppController extends Controller
{
    public function index(Request $request)
    {
        // Conversations are loaded asynchronously via AJAX in pages of 50
        $conversations = collect([]);
        $unreadTotal = CrmWhatsAppLog::whereNotIn('mobile_number', ['UNKNOWN', 'ERROR'])
            ->where('is_read', 0)
            ->where(function ($w) {
                $w->where('request', 'not like', '%"direction":"broadcast"%')
                  ->where('request', 'not like', '%"direction":"sent"%')
                  ->where('request', 'not like', '%"direction":"test_send"%')
                  ->where('request', 'not like', '%message-event%');
            })
            ->distinct('mobile_number')
            ->count('mobile_number');

        // Fetch exclusively Meta/Gupshup approved templates with valid Gupshup Template ID
        try {
            $templates = \App\Models\Crm\WhatsAppTemplate::whereRaw('UPPER(status) = ?', ['APPROVED'])
                ->whereNotNull('gupshup_template_id')
                ->where('gupshup_template_id', '!=', '')
                ->orderBy('created_at', 'desc')
                ->get()
                ->map(function($tpl) {
                    return [
                        'id' => $tpl->gupshup_template_id,
                        'db_id' => $tpl->id,
                        'gupshup_id' => $tpl->gupshup_template_id,
                        'template_name' => $tpl->template_name,
                        'title' => (!empty($tpl->media_url) ? "🖼️ " : "💬 ") . $tpl->template_name . " (APPROVED)",
                        'status' => 'APPROVED',
                        'category' => $tpl->category ?: 'UTILITY',
                        'text' => $tpl->body ?: $tpl->template_name,
                        'media_url' => $tpl->media_url,
                        'type' => $tpl->template_type ?: 'TEXT',
                        'variables' => $tpl->variable_list,
                        'header' => $tpl->header,
                        'footer' => $tpl->footer,
                        'buttons' => $tpl->buttons,
                    ];
                })->toArray();
        } catch (\Exception $e) {
            $templates = [];
        }

        // If local database has no approved templates yet, sync from Gupshup API
        if (empty($templates)) {
            try {
                $service = app(\App\Services\Gupshup\WhatsAppTemplateService::class);
                $service->syncTemplates();
                $templates = \App\Models\Crm\WhatsAppTemplate::whereRaw('UPPER(status) = ?', ['APPROVED'])
                    ->whereNotNull('gupshup_template_id')
                    ->where('gupshup_template_id', '!=', '')
                    ->orderBy('created_at', 'desc')
                    ->get()
                    ->map(function($tpl) {
                        return [
                            'id' => $tpl->gupshup_template_id,
                            'db_id' => $tpl->id,
                            'gupshup_id' => $tpl->gupshup_template_id,
                            'template_name' => $tpl->template_name,
                            'title' => (!empty($tpl->media_url) ? "🖼️ " : "💬 ") . $tpl->template_name . " (APPROVED)",
                            'status' => 'APPROVED',
                            'category' => $tpl->category ?: 'UTILITY',
                            'text' => $tpl->body ?: $tpl->template_name,
                            'media_url' => $tpl->media_url,
                            'type' => $tpl->template_type ?: 'TEXT',
                            'variables' => $tpl->variable_list,
                            'header' => $tpl->header,
                            'footer' => $tpl->footer,
                            'buttons' => $tpl->buttons,
                        ];
                    })->toArray();
            } catch (\Exception $ex) {
                // Ignore sync fallback
            }
        }

        $gupshupConfig = [
            'api_key' => config('services.gupshup.api_key', 'sk_2481c74218e347b8ac4a2a48552574f3'),
            'source_phone' => config('services.gupshup.source_phone', '919328282633'),
            'app_name' => config('services.gupshup.app_name', 'matsyaService'),
            'status' => 'Active ( Connected)'
        ];

        return view('content.crm.whatsapp', compact('conversations', 'templates', 'gupshupConfig', 'unreadTotal'));
    }

    /**
     * Paginated WhatsApp Conversations list loaded via AJAX
     * Supports infinite scrolling (page=1,2,3... limit=50), AJAX search & filter tabs
     */
    public function getConversationsPaginated(Request $request)
    {
        $page = max(1, (int) $request->input('page', 1));
        $limit = max(1, min(100, (int) $request->input('limit', 50)));
        $filter = strtolower(trim($request->input('filter', 'all')));
        $q = trim($request->input('q', $request->input('search', '')));

        // 1. Base distinct conversations from crm_whatsapp_logs
        $logsBaseQuery = CrmWhatsAppLog::select(
                'mobile_number',
                \Illuminate\Support\Facades\DB::raw('MAX(id) as max_id'),
                \Illuminate\Support\Facades\DB::raw('MAX(created_at) as latest_created_at')
            )
            ->whereNotIn('mobile_number', ['UNKNOWN', 'ERROR'])
            ->whereNotNull('mobile_number')
            ->groupBy('mobile_number');

        // Unread filter
        if ($filter === 'unread') {
            $logsBaseQuery->where('is_read', 0)
                ->where(function ($w) {
                    $w->where('request', 'not like', '%"direction":"broadcast"%')
                      ->where('request', 'not like', '%"direction":"sent"%')
                      ->where('request', 'not like', '%"direction":"test_send"%')
                      ->where('request', 'not like', '%message-event%');
                });
        }

        $uniqueMatched = [];
        $hasSearch = !empty($q);

        // If search query is provided
        if ($hasSearch) {
            $digitsOnly = preg_replace('/[^0-9]/', '', $q);
            $namePattern = (strlen($q) < 2) ? ($q . '%') : ('%' . $q . '%');

            $matchedMobiles = [];

            // If digits are present, search phone numbers
            if (!empty($digitsOnly)) {
                $logMobiles = CrmWhatsAppLog::where('mobile_number', 'like', '%' . $digitsOnly . '%')
                    ->distinct()
                    ->pluck('mobile_number')
                    ->toArray();

                $clientMobiles = CrmClient::where('mobile', 'like', '%' . $digitsOnly . '%')->pluck('mobile')->toArray();
                $angelMobiles = AngelClient::where('mobile', 'like', '%' . $digitsOnly . '%')->pluck('mobile')->toArray();
                $leadMobiles = CrmLead::where('mobile', 'like', '%' . $digitsOnly . '%')->pluck('mobile')->toArray();

                $matchedMobiles = array_merge($matchedMobiles, $logMobiles, $clientMobiles, $angelMobiles, $leadMobiles);
            }

            // If characters are present, search name, code, pan, or message text
            if (preg_match('/[a-zA-Z]/', $q) || strlen($q) >= 2) {
                $textLogMobiles = CrmWhatsAppLog::where('request', 'like', $namePattern)
                    ->distinct()
                    ->pluck('mobile_number')
                    ->toArray();

                $crmNameMobiles = CrmClient::where('name', 'like', $namePattern)
                    ->orWhere('client_code', 'like', $namePattern)
                    ->orWhere('pan', 'like', $namePattern)
                    ->pluck('mobile')
                    ->toArray();

                $angelNameMobiles = AngelClient::where('client_name', 'like', $namePattern)
                    ->orWhere('client_code', 'like', $namePattern)
                    ->pluck('mobile')
                    ->toArray();

                $leadNameMobiles = CrmLead::where('name', 'like', $namePattern)
                    ->orWhere('lead_number', 'like', $namePattern)
                    ->pluck('mobile')
                    ->toArray();

                $matchedMobiles = array_merge($matchedMobiles, $textLogMobiles, $crmNameMobiles, $angelNameMobiles, $leadNameMobiles);
            }

            $uniqueMatched = array_unique(array_filter($matchedMobiles));

            // If search yielded 0 matches across all sources
            if (empty($uniqueMatched)) {
                return response()->json([
                    'status' => 'success',
                    'query' => $q,
                    'page' => $page,
                    'limit' => $limit,
                    'total' => 0,
                    'has_more' => false,
                    'unread_total' => 0,
                    'conversations' => []
                ]);
            }

            // Match logs by full number or last 10 digits
            $last10Searched = array_values(array_unique(array_filter(array_map(function($ph) {
                $clean = preg_replace('/[^0-9]/', '', $ph);
                return strlen($clean) >= 10 ? substr($clean, -10) : $clean;
            }, $uniqueMatched))));

            $logsBaseQuery->where(function($w) use ($uniqueMatched, $last10Searched) {
                $w->whereIn('mobile_number', $uniqueMatched);
                foreach ($last10Searched as $ten) {
                    $w->orWhere('mobile_number', 'like', '%' . $ten);
                }
            });
        }

        // Fetch candidate distinct logs
        $allLogCandidates = $logsBaseQuery->orderByDesc('latest_created_at')->get();

        // Total unread count in DB
        $unreadTotal = CrmWhatsAppLog::whereNotIn('mobile_number', ['UNKNOWN', 'ERROR'])
            ->where('is_read', 0)
            ->where(function ($w) {
                $w->where('request', 'not like', '%"direction":"broadcast"%')
                  ->where('request', 'not like', '%"direction":"sent"%')
                  ->where('request', 'not like', '%"direction":"test_send"%')
                  ->where('request', 'not like', '%message-event%');
            })
            ->distinct('mobile_number')
            ->count('mobile_number');

        // Apply client / lead filters
        if ($filter === 'client' || $filter === 'lead') {
            $clientSuffixes = AngelClient::whereNotNull('mobile')->pluck('mobile')
                ->merge(CrmClient::whereNotNull('mobile')->pluck('mobile'))
                ->map(function($m) {
                    $c = preg_replace('/[^0-9]/', '', $m);
                    return strlen($c) >= 10 ? substr($c, -10) : $c;
                })
                ->filter()
                ->unique()
                ->flip()
                ->toArray();

            $allLogCandidates = $allLogCandidates->filter(function($item) use ($filter, $clientSuffixes) {
                $clean = preg_replace('/[^0-9]/', '', $item->mobile_number);
                $ten = strlen($clean) >= 10 ? substr($clean, -10) : $clean;
                $isClient = isset($clientSuffixes[$ten]);

                return ($filter === 'client') ? $isClient : !$isClient;
            })->values();
        }

        // If search returned contacts that do not have logs yet, append them so user can initiate chat
        if ($hasSearch && $page === 1) {
            $existingClean = $allLogCandidates->map(function($c) {
                $cl = preg_replace('/[^0-9]/', '', $c->mobile_number);
                return strlen($cl) >= 10 ? substr($cl, -10) : $cl;
            })->flip()->toArray();

            $missingContacts = [];
            foreach ($uniqueMatched as $ph) {
                $cl = preg_replace('/[^0-9]/', '', $ph);
                $ten = strlen($cl) >= 10 ? substr($cl, -10) : $cl;
                if (!empty($ten) && !isset($existingClean[$ten])) {
                    $existingClean[$ten] = true;
                    $missingContacts[] = (object) [
                        'mobile_number' => $ph,
                        'max_id' => null,
                        'latest_created_at' => null
                    ];
                }
            }
            if (!empty($missingContacts)) {
                $allLogCandidates = $allLogCandidates->concat($missingContacts);
            }
        }

        $total = $allLogCandidates->count();
        $offset = ($page - 1) * $limit;
        $slice = $allLogCandidates->slice($offset, $limit)->values();
        $hasMore = ($offset + $limit) < $total;

        if ($slice->isEmpty()) {
            return response()->json([
                'status' => 'success',
                'query' => $q,
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'has_more' => false,
                'unread_total' => $unreadTotal,
                'conversations' => []
            ]);
        }

        // 3. Batch resolve metadata for slice
        $conversations = $this->formatConversationsBatch($slice);

        return response()->json($this->sanitizeUtf8([
            'status' => 'success',
            'query' => $q,
            'page' => $page,
            'limit' => $limit,
            'total' => $total,
            'has_more' => $hasMore,
            'unread_total' => $unreadTotal,
            'conversations' => $conversations
        ]), 200, [], JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /**
     * Search database across crm_whatsapp_logs, crm_clients, and crm_leads (uses paginated backend)
     */
    public function search(Request $request)
    {
        return $this->getConversationsPaginated($request);
    }

    /**
     * Parse any JSON string or array safely
     */
    private function parseJsonData($data)
    {
        if (empty($data)) {
            return [];
        }
        if (is_array($data)) {
            return $data;
        }
        if (is_string($data)) {
            $decoded = json_decode($data, true);
            if (is_string($decoded)) {
                $decoded = json_decode($decoded, true);
            }
            return is_array($decoded) ? $decoded : [];
        }
        return [];
    }

    /**
     * Check if a payload array represents an incoming message from a mobile user
     */
    private function isIncomingPayload($req)
    {
        if (empty($req) || !is_array($req)) {
            return false;
        }
        if (isset($req['type']) && $req['type'] === 'message-event') {
            return false;
        }
        if (isset($req['direction']) && $req['direction'] === 'received') {
            return true;
        }
        if (isset($req['direction']) && $req['direction'] === 'sent') {
            return false;
        }
        if (isset($req['type']) && in_array($req['type'], ['message', 'quick_reply', 'button_reply'])) {
            return true;
        }
        if (isset($req['payload']['source']) || isset($req['payload']['sender']) || isset($req['app'])) {
            return true;
        }
        return false;
    }

    /**
     * Helper to extract real message text from any payload structure (Gupshup v2, Meta v3, Outgoing sent logs, Response JSONs)
     */
    private function extractMessageText($req, $log = null)
    {
        if (empty($req) || !is_array($req)) {
            if ($log && !empty($log->whatsapp_msg_template_id)) {
                return $this->getTemplateDisplayText($log->whatsapp_msg_template_id);
            }
            return '';
        }

        // Do NOT extract text from status event receipts (message-event like read, delivered, enqueued)
        if (isset($req['type']) && $req['type'] === 'message-event') {
            return '';
        }

        // 1. Gupshup v2 Inbound structure: $req['payload']['payload']['text'] / postbackText / title / caption / url
        if (isset($req['payload']) && is_array($req['payload'])) {
            $p = $req['payload'];
            if (isset($p['payload']) && is_array($p['payload'])) {
                $inner = $p['payload'];
                if (!empty($inner['caption']) && is_string($inner['caption'])) {
                    return $inner['caption'];
                }
                if (!empty($inner['text']) && is_string($inner['text'])) {
                    return $inner['text'];
                }
                if (!empty($inner['postbackText']) && is_string($inner['postbackText'])) {
                    return $inner['postbackText'];
                }
                if (!empty($inner['title']) && is_string($inner['title'])) {
                    return $inner['title'];
                }
                if (!empty($inner['url']) && is_string($inner['url'])) {
                    return ''; // Pure media payload with no text caption
                }
            }

            if (!empty($p['caption']) && is_string($p['caption'])) {
                return $p['caption'];
            }
            if (!empty($p['text']) && is_string($p['text'])) {
                return $p['text'];
            }
        }

        // 2. Outgoing sent message structure: $req['message']['text'] or $req['message']
        if (isset($req['message'])) {
            if (is_array($req['message']) && !empty($req['message']['text']) && is_string($req['message']['text'])) {
                return $req['message']['text'];
            }
            if (is_string($req['message'])) {
                return $req['message'];
            }
        }

        // 3. Direct text key: {"text": "...", "type": "text"}
        if (!empty($req['text']) && is_string($req['text'])) {
            return $req['text'];
        }

        // 4. Meta v3 Inbound structure: entry[0].changes[0].value.messages[0].text.body
        if (isset($req['entry'][0]['changes'][0]['value']['messages'][0])) {
            $msg = $req['entry'][0]['changes'][0]['value']['messages'][0];
            if (!empty($msg['text']['body'])) {
                return $msg['text']['body'];
            }
            if (!empty($msg['interactive']['button_reply']['title'])) {
                return $msg['interactive']['button_reply']['title'];
            }
            if (!empty($msg['interactive']['list_reply']['title'])) {
                return $msg['interactive']['list_reply']['title'];
            }
            if (!empty($msg['button']['text'])) {
                return $msg['button']['text'];
            }
            if (!empty($msg['caption'])) {
                return $msg['caption'];
            }
            if (!empty($msg['type'])) {
                return '[' . ucfirst($msg['type']) . ' Message]';
            }
        }

        // Direct body key
        if (!empty($req['body']) && is_string($req['body'])) {
            return $req['body'];
        }

        // 5. Injected message_text
        if (!empty($req['message_text']) && is_string($req['message_text'])) {
            return $req['message_text'];
        }

        // 6. Template or Broadcast payload: resolve from template & parameters
        $tplIdentifier = $req['template']['id'] ?? ($log->whatsapp_msg_template_id ?? ($req['template_id'] ?? null));
        if (!empty($tplIdentifier)) {
            $params = $req['template']['params'] ?? ($req['params'] ?? []);
            $recipientName = $req['recipient_name'] ?? ($req['client_name'] ?? '');
            return $this->getTemplateDisplayText($tplIdentifier, $params, $recipientName);
        }

        return '';
    }

    /**
     * Reconstruct human-readable text for WhatsApp template by ID and parameters
     */
    private function getTemplateDisplayText($tplIdentifier, $params = [], $recipientName = '')
    {
        if (empty($tplIdentifier)) {
            return '';
        }

        // Filter out status receipts and internal system log markers
        if (in_array($tplIdentifier, ['error_log', 'webhook', 'message-event', 'status_event', 'message', 'template']) 
            || str_starts_with($tplIdentifier, 'wamid.') 
            || str_starts_with($tplIdentifier, 'auto_reply_')) {
            return '';
        }

        static $tplCache = [];
        if (!isset($tplCache[$tplIdentifier])) {
            $tpl = \App\Models\Crm\WhatsAppTemplate::where('gupshup_template_id', $tplIdentifier)
                ->orWhere('id', $tplIdentifier)
                ->orWhere('template_name', $tplIdentifier)
                ->orWhere('gupshup_response', 'like', '%' . $tplIdentifier . '%')
                ->first();

            if (!$tpl) {
                $tpl = \App\Models\Crm\WhatsAppTemplate::whereRaw('LOWER(template_name) = ?', [strtolower($tplIdentifier)])
                    ->orWhereRaw('REPLACE(template_name, "-", "_") = ?', [str_replace('-', '_', $tplIdentifier)])
                    ->first();
            }

            $tplCache[$tplIdentifier] = $tpl;
        }

        $dbTpl = $tplCache[$tplIdentifier];
        if ($dbTpl) {
            $displayText = '';
            if (!empty($dbTpl->header) && !empty($dbTpl->header['text'])) {
                $displayText .= $dbTpl->header['text'] . "\n\n";
            }
            $displayText .= ($dbTpl->body ?? '');
            if (!empty($dbTpl->footer)) {
                $displayText .= "\n\n" . $dbTpl->footer;
            }

            if (is_array($params)) {
                foreach (array_values($params) as $idx => $val) {
                    $num = $idx + 1;
                    $strVal = (string) $val;
                    if ($strVal === '{name}' && !empty($recipientName)) {
                        $strVal = $recipientName;
                    }
                    $displayText = str_replace("{{{$num}}}", $strVal, $displayText);
                }
            }

            if (!empty($recipientName)) {
                $displayText = str_replace('{name}', $recipientName, $displayText);
            }

            return trim($displayText);
        }

        // Never display raw ID bracket placeholders like 'Template Message [034NEUGf...]'
        return '';
    }

    /**
     * Extract media details (url, type, filename, caption) from Gupshup/Meta payload or text
     */
    private function extractMediaInfo($req, $log = null)
    {
        $info = [
            'url' => null,
            'type' => null,
            'contentType' => null,
            'filename' => null,
            'caption' => null,
        ];

        if (empty($req) || !is_array($req)) {
            $tplIdentifier = $log->whatsapp_msg_template_id ?? null;
            if ($tplIdentifier) {
                $t = \App\Models\Crm\WhatsAppTemplate::where('gupshup_template_id', $tplIdentifier)
                    ->orWhere('id', $tplIdentifier)
                    ->orWhere('template_name', $tplIdentifier)
                    ->first();
                if ($t && !empty($t->media_url)) {
                    $info['url'] = $t->media_url;
                    $info['type'] = strtolower($t->template_type ?: 'image');
                }
            }
            return $info;
        }

        // 0. Outbound Sent Structure (media_url, image link, originalUrl)
        if (!empty($req['media_url']) && is_string($req['media_url'])) {
            $info['url'] = $req['media_url'];
            $info['type'] = $req['media_type'] ?? $this->guessMediaTypeFromUrl($req['media_url'], null);
            return $info;
        }
        if (isset($req['message']) && is_array($req['message'])) {
            $m = $req['message'];
            if (!empty($m['image']['link'])) {
                $info['url'] = $m['image']['link'];
                $info['type'] = 'image';
                $info['caption'] = $m['text'] ?? null;
                return $info;
            }
            if (!empty($m['video']['link'])) {
                $info['url'] = $m['video']['link'];
                $info['type'] = 'video';
                return $info;
            }
            if (!empty($m['document']['link'])) {
                $info['url'] = $m['document']['link'];
                $info['type'] = 'document';
                $info['filename'] = $m['document']['filename'] ?? null;
                return $info;
            }
            if (!empty($m['originalUrl'])) {
                $info['url'] = $m['originalUrl'];
                $info['type'] = $m['type'] ?? $this->guessMediaTypeFromUrl($m['originalUrl'], null);
                $info['caption'] = $m['caption'] ?? null;
                return $info;
            }
            if (!empty($m['media_url'])) {
                $info['url'] = $m['media_url'];
                $info['type'] = $this->guessMediaTypeFromUrl($m['media_url'], null);
                return $info;
            }
        }

        // 1. Gupshup v2 Inbound structure
        if (isset($req['payload']) && is_array($req['payload'])) {
            $p = $req['payload'];
            $type = strtolower($p['type'] ?? '');
            if (isset($p['payload']) && is_array($p['payload'])) {
                $inner = $p['payload'];
                if (!empty($inner['url']) && is_string($inner['url'])) {
                    $info['url'] = $inner['url'];
                    $info['contentType'] = $inner['contentType'] ?? ($inner['mimeType'] ?? null);
                    $info['filename'] = $inner['filename'] ?? ($inner['name'] ?? null);
                    $info['caption'] = $inner['caption'] ?? ($inner['text'] ?? null);

                    if (in_array($type, ['image', 'photo', 'sticker'])) {
                        $info['type'] = 'image';
                    } elseif (in_array($type, ['document', 'file', 'pdf'])) {
                        $info['type'] = 'document';
                    } elseif (in_array($type, ['audio', 'voice'])) {
                        $info['type'] = 'audio';
                    } elseif (in_array($type, ['video'])) {
                        $info['type'] = 'video';
                    } else {
                        $info['type'] = $this->guessMediaTypeFromUrl($inner['url'], $info['contentType']);
                    }
                    return $info;
                }
            }
        }

        // 2. Meta v3 Inbound structure
        if (isset($req['entry'][0]['changes'][0]['value']['messages'][0])) {
            $msg = $req['entry'][0]['changes'][0]['value']['messages'][0];
            $msgType = strtolower($msg['type'] ?? '');
            if (in_array($msgType, ['image', 'document', 'audio', 'video', 'sticker'])) {
                $mediaObj = $msg[$msgType] ?? [];
                if (!empty($mediaObj['url'])) {
                    $info['url'] = $mediaObj['url'];
                    $info['caption'] = $mediaObj['caption'] ?? null;
                    $info['filename'] = $mediaObj['filename'] ?? null;
                    $info['contentType'] = $mediaObj['mime_type'] ?? null;
                    $info['type'] = ($msgType === 'sticker') ? 'image' : $msgType;
                    return $info;
                }
            }
        }

        // 3. Fallback: Parse URL from message text
        $text = $this->extractMessageText($req, $log);
        if (!empty($text)) {
            if (preg_match('/(?:\[Media\/Document\]:|\[Image\]:|\[Document\]:)?\s*(https?:\/\/[^\s]+)/i', $text, $matches)) {
                $url = $matches[1];
                $info['url'] = $url;
                $info['type'] = $this->guessMediaTypeFromUrl($url, null);
            }
        }

        // 4. Fallback: Check template media if url is still empty
        if (empty($info['url'])) {
            $tplIdentifier = $req['template']['id'] ?? ($log->whatsapp_msg_template_id ?? ($req['template_id'] ?? null));
            if ($tplIdentifier && !in_array($tplIdentifier, ['error_log', 'webhook', 'message-event', 'status_event'])) {
                static $mediaTplCache = [];
                if (!isset($mediaTplCache[$tplIdentifier])) {
                    $mediaTplCache[$tplIdentifier] = \App\Models\Crm\WhatsAppTemplate::where('gupshup_template_id', $tplIdentifier)
                        ->orWhere('id', $tplIdentifier)
                        ->orWhere('template_name', $tplIdentifier)
                        ->orWhere('gupshup_response', 'like', '%' . $tplIdentifier . '%')
                        ->first();
                }
                $t = $mediaTplCache[$tplIdentifier];
                if ($t && !empty($t->media_url)) {
                    $info['url'] = $t->media_url;
                    $info['type'] = strtolower($t->template_type ?: 'image');
                }
            }
        }

        return $info;
    }

    private function guessMediaTypeFromUrl($url, $mime = null)
    {
        if (!empty($mime)) {
            if (str_contains($mime, 'image')) return 'image';
            if (str_contains($mime, 'video')) return 'video';
            if (str_contains($mime, 'audio')) return 'audio';
            if (str_contains($mime, 'pdf') || str_contains($mime, 'document')) return 'document';
        }

        $cleanUrl = strtolower(strtok($url, '?'));
        if (preg_match('/\.(jpg|jpeg|png|gif|webp|bmp|svg)$/i', $cleanUrl)) {
            return 'image';
        } elseif (preg_match('/\.(mp4|webm|mov|avi|mkv)$/i', $cleanUrl)) {
            return 'video';
        } elseif (preg_match('/\.(mp3|ogg|wav|m4a|aac)$/i', $cleanUrl)) {
            return 'audio';
        } elseif (preg_match('/\.(pdf|doc|docx|xls|xlsx|ppt|pptx|zip|rar|txt|csv)$/i', $cleanUrl)) {
            return 'document';
        }

        if (str_contains($url, 'filemanager.gupshup.io')) {
            return 'image';
        }
        return 'document';
    }

    /**
     * Extract sender display name from incoming webhook payload (Gupshup / Meta / Webhook)
     */
    private function extractSenderName($req)
    {
        if (empty($req) || !is_array($req)) {
            return null;
        }

        // 1. Gupshup v2: $req['payload']['sender']['name']
        if (!empty($req['payload']['sender']['name']) && is_string($req['payload']['sender']['name'])) {
            $senderName = trim($req['payload']['sender']['name']);
            if (!empty($senderName) && !preg_match('/^[0-9\+\s\-]+$/', $senderName)) {
                return $senderName;
            }
        }

        // 2. Gupshup direct: $req['sender']['name']
        if (!empty($req['sender']['name']) && is_string($req['sender']['name'])) {
            $senderName = trim($req['sender']['name']);
            if (!empty($senderName) && !preg_match('/^[0-9\+\s\-]+$/', $senderName)) {
                return $senderName;
            }
        }

        // 3. Meta v3: entry[0].changes[0].value.contacts[0].profile.name
        if (!empty($req['entry'][0]['changes'][0]['value']['contacts'][0]['profile']['name'])) {
            $metaName = trim($req['entry'][0]['changes'][0]['value']['contacts'][0]['profile']['name']);
            if (!empty($metaName) && !preg_match('/^[0-9\+\s\-]+$/', $metaName)) {
                return $metaName;
            }
        }

        // 4. Direct name / sender_name property
        if (!empty($req['sender_name']) && is_string($req['sender_name'])) {
            $name = trim($req['sender_name']);
            if (!empty($name) && !preg_match('/^[0-9\+\s\-]+$/', $name)) {
                return $name;
            }
        }

        return null;
    }

    /**
     * Ensure strings/arrays/objects contain only valid UTF-8 before JSON encoding.
     */
    private function sanitizeUtf8($value)
    {
        if (is_string($value)) {
            if ($value === '') {
                return '';
            }
            return mb_convert_encoding($value, 'UTF-8', 'UTF-8');
        }
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = $this->sanitizeUtf8($item);
            }
            return $value;
        }
        if ($value instanceof \stdClass) {
            foreach ($value as $key => $item) {
                $value->$key = $this->sanitizeUtf8($item);
            }
            return $value;
        }
        return $value;
    }

    /**
     * Extract UTF-8 safe initials without splitting multi-byte characters or emojis.
     */
    private function extractInitials(?string $name, string $fallback = 'WA'): string
    {
        $clean = trim((string) $this->sanitizeUtf8((string) $name));
        if ($clean === '') {
            return $fallback;
        }

        $parts = preg_split('/\s+/u', $clean, -1, PREG_SPLIT_NO_EMPTY);
        if ($parts && count($parts) >= 2) {
            $initials = mb_substr($parts[0], 0, 1, 'UTF-8') . mb_substr($parts[1], 0, 1, 'UTF-8');
        } else {
            $initials = mb_substr($clean, 0, 2, 'UTF-8');
        }

        $initials = mb_strtoupper($initials, 'UTF-8');
        return $initials !== '' ? $initials : $fallback;
    }

    /**
     * Batch resolve and format conversation items for a slice of numbers
     */
    private function formatConversationsBatch($slice)
    {
        $patterns = [];
        $maxIds = [];
        $mobiles = [];

        foreach ($slice as $item) {
            $raw = preg_replace('/[^0-9]/', '', $item->mobile_number);
            $ten = strlen($raw) >= 10 ? substr($raw, -10) : $raw;
            if ($ten) {
                $patterns[$ten] = $ten;
            }
            if (!empty($item->max_id)) {
                $maxIds[] = $item->max_id;
            }
            $mobiles[] = $item->mobile_number;
        }

        // Fetch logs for these conversations
        $logsByMobile = collect();
        if (!empty($mobiles)) {
            $logsByMobile = CrmWhatsAppLog::whereIn('mobile_number', $mobiles)
                ->orderByDesc('id')
                ->get()
                ->groupBy('mobile_number');
        }

        // Eager batch lookup clients & leads
        $crmMap = [];
        if (!empty($patterns)) {
            $crmClients = CrmClient::where(function($q) use ($patterns) {
                foreach ($patterns as $p) {
                    $q->orWhere('mobile', 'like', '%' . $p);
                }
            })->get();
            foreach ($crmClients as $c) {
                $t = substr(preg_replace('/[^0-9]/', '', $c->mobile ?? ''), -10);
                if ($t) $crmMap[$t] = $c;
            }
        }

        $angelMap = [];
        if (!empty($patterns)) {
            $angelClients = AngelClient::where(function($q) use ($patterns) {
                foreach ($patterns as $p) {
                    $q->orWhere('mobile', 'like', '%' . $p);
                }
            })->get();
            foreach ($angelClients as $c) {
                $t = substr(preg_replace('/[^0-9]/', '', $c->mobile ?? ''), -10);
                if ($t) $angelMap[$t] = $c;
            }
        }

        $leadMap = [];
        if (!empty($patterns)) {
            $crmLeads = CrmLead::where(function($q) use ($patterns) {
                foreach ($patterns as $p) {
                    $q->orWhere('mobile', 'like', '%' . $p);
                }
            })->get();
            foreach ($crmLeads as $c) {
                $t = substr(preg_replace('/[^0-9]/', '', $c->mobile ?? ''), -10);
                if ($t) $leadMap[$t] = $c;
            }
        }

        return $slice->map(function ($item) use ($logsByMobile, $crmMap, $angelMap, $leadMap) {
            $rawPhone = preg_replace('/[^0-9]/', '', $item->mobile_number);
            $searchPattern = strlen($rawPhone) >= 10 ? substr($rawPhone, -10) : $rawPhone;

            if (strlen($rawPhone) == 12 && str_starts_with($rawPhone, '91')) {
                $formattedPhone = '+91 ' . substr($rawPhone, 2, 5) . ' ' . substr($rawPhone, 7);
            } elseif (strlen($rawPhone) == 10) {
                $formattedPhone = '+91 ' . substr($rawPhone, 0, 5) . ' ' . substr($rawPhone, 5);
            } else {
                $formattedPhone = '+' . $rawPhone;
            }

            $client = $crmMap[$searchPattern] ?? null;
            $angelClient = $client ? null : ($angelMap[$searchPattern] ?? null);
            $lead = $leadMap[$searchPattern] ?? null;

            $logsForMobile = $logsByMobile->get($item->mobile_number, collect());

            $lastSnippet = '';
            $lastTime = '';
            $webhookSenderName = null;

            foreach ($logsForMobile as $log) {
                $req = $this->parseJsonData($log->request);

                if (empty($webhookSenderName)) {
                    $foundSender = $this->extractSenderName($req);
                    if (!empty($foundSender)) {
                        $webhookSenderName = $foundSender;
                    }
                }

                $snippetText = $this->extractMessageText($req, $log);
                $mediaInfo = $this->extractMediaInfo($req, $log);

                if (empty($lastSnippet)) {
                    if (!empty($snippetText)) {
                        $lastSnippet = Str::limit($this->sanitizeUtf8($snippetText), 45);
                        $lastTime = $log->created_at ? $log->created_at->timezone('Asia/Kolkata')->format('h:i A') : '';
                    } elseif (!empty($mediaInfo['url'])) {
                        $typeLabel = ucfirst($mediaInfo['type'] ?: 'Media');
                        $lastSnippet = ($mediaInfo['type'] === 'image' ? '📷 Photo' : ($mediaInfo['type'] === 'video' ? '🎥 Video' : '📄 ' . $typeLabel));
                        $lastTime = $log->created_at ? $log->created_at->timezone('Asia/Kolkata')->format('h:i A') : '';
                    }
                }
            }

            if ($client) {
                $name = $this->sanitizeUtf8($client->name ?? 'Client');
                $type = 'Client';
                $typeFilter = 'client';
                $badgeClass = 'bg-label-primary';
                $code = $client->client_code ?? ('ANG-' . $client->id);
                $initials = $this->extractInitials($name, 'CL');
                $isCustomName = true;
                $aum = '₹' . number_format($client->total_aum ?? 0);
                $kyc = $client->kyc_status ?? 'Verified';
            } elseif ($angelClient) {
                $name = $this->sanitizeUtf8($angelClient->client_name ?: ($angelClient->name ?? 'Angel Client'));
                $type = 'Angel One';
                $typeFilter = 'client';
                $badgeClass = 'bg-label-primary';
                $code = $angelClient->client_code ?? ('A' . $angelClient->id);
                $initials = $this->extractInitials($name, 'CL');
                $isCustomName = true;
                $totalAum = ($angelClient->equity_aum ?? 0) + ($angelClient->mf_aum ?? 0);
                $aum = '₹' . number_format($totalAum);
                $kyc = 'Verified';
            } elseif ($lead) {
                $name = $this->sanitizeUtf8($lead->name ?? 'Lead');
                $type = 'Lead';
                $typeFilter = 'lead';
                $badgeClass = 'bg-label-warning';
                $code = $lead->lead_number ?? ('LEAD-' . $lead->id);
                $initials = $this->extractInitials($name, 'LD');
                $isCustomName = true;
                $aum = 'N/A';
                $kyc = 'Pending';
            } elseif (!empty($webhookSenderName)) {
                $name = $this->sanitizeUtf8($webhookSenderName);
                $type = 'WhatsApp';
                $typeFilter = 'lead';
                $badgeClass = 'bg-label-success';
                $code = 'WA-' . substr($rawPhone, -4);
                $initials = $this->extractInitials($name, 'WA');
                $isCustomName = true;
                $aum = 'N/A';
                $kyc = 'Pending';
            } else {
                $name = $formattedPhone;
                $type = 'WhatsApp';
                $typeFilter = 'lead';
                $badgeClass = 'bg-label-success';
                $code = 'WA-' . substr($rawPhone, -4);
                $initials = 'WA';
                $isCustomName = false;
                $aum = 'N/A';
                $kyc = 'Pending';
            }

            $firstLog = $logsForMobile->first();
            $isUnread = false;

            if ($firstLog && $this->isIncomingPayload($this->parseJsonData($firstLog->request))) {
                if ($firstLog->is_read) {
                    $isUnread = false;
                } else {
                    $isUnread = true;
                }
            }

            if (empty($lastSnippet)) {
                $lastSnippet = 'WhatsApp Conversation';
            }

            return (object) [
                'mobile' => $formattedPhone,
                'raw_mobile' => $rawPhone,
                'name' => $name,
                'is_custom_name' => $isCustomName,
                'type' => $type,
                'type_filter' => $typeFilter,
                'badge_class' => $badgeClass,
                'code' => $code,
                'initials' => $initials,
                'aum' => $client ? ('₹' . number_format($client->total_aum ?? 0)) : ($angelClient ? $aum : 'N/A'),
                'kyc' => $client ? ($client->kyc_status ?? 'Verified') : ($angelClient ? 'Verified' : 'Pending'),
                'last_msg_snippet' => $lastSnippet,
                'last_msg_time' => $lastTime,
                'is_unread' => $isUnread,
                'updated_at' => $firstLog ? ($firstLog->created_at ? $firstLog->created_at->toIso8601String() : now()->toIso8601String()) : now()->toIso8601String()
            ];
        })->values();
    }

    /**
     * Private helper to extract conversations list from database (batch optimized)
     */
    private function getConversationsList()
    {
        $convs = CrmWhatsAppLog::select(
                'mobile_number',
                \Illuminate\Support\Facades\DB::raw('MAX(id) as max_id'),
                \Illuminate\Support\Facades\DB::raw('MAX(created_at) as latest_created_at')
            )
            ->whereNotIn('mobile_number', ['UNKNOWN', 'ERROR'])
            ->whereNotNull('mobile_number')
            ->groupBy('mobile_number')
            ->orderByDesc('latest_created_at')
            ->get();

        return $this->formatConversationsBatch($convs);
    }

    /**
     * Get chat timeline for a single mobile number directly from crm_whatsapp_logs database table
     */
    public function getMessages($mobile)
    {
        $rawPhone = preg_replace('/[^0-9]/', '', $mobile);
        $searchPattern = strlen($rawPhone) >= 10 ? substr($rawPhone, -10) : $rawPhone;

        // Mark all incoming logs for this contact as READ in database
        if (!empty($searchPattern)) {
            CrmWhatsAppLog::where('mobile_number', 'like', '%' . $searchPattern)
                ->where(function ($query) {
                    $query->where('is_read', 0)->orWhereNull('is_read');
                })
                ->update([
                    'is_read' => 1,
                    'read_at' => now()
                ]);
        }

        $logs = CrmWhatsAppLog::where('mobile_number', 'like', '%' . $searchPattern)
            ->orderBy('created_at', 'asc')
            ->get();

        $messages = [];

        foreach ($logs as $log) {
            $req = $this->parseJsonData($log->request);
            $resp = $this->parseJsonData($log->responce_send);

            // Skip internal system error logs
            if (($log->mobile_number ?? '') === 'ERROR' || ($log->whatsapp_msg_template_id ?? '') === 'error_log') {
                continue;
            }

            // Delivery status callback from Gupshup/Meta (message-event: enqueued, sent, delivered, read, failed)
            // NEVER display status callbacks as separate chat message bubbles!
            if (isset($req['type']) && $req['type'] === 'message-event') {
                $eventId = $req['payload']['id'] ?? ($log->whatsapp_msg_template_id ?? null);
                $eventStatus = $req['payload']['type'] ?? null;
                if ($eventId && $eventStatus) {
                    foreach ($messages as &$m) {
                        if (($m['gupshup_id'] ?? '') === $eventId || ($m['id'] ?? '') == $eventId) {
                            $m['status'] = $eventStatus; // Update ticks (e.g. delivered, read)
                        }
                    }
                    unset($m);
                }
                continue;
            }

            $time = $log->created_at ? $log->created_at->timezone('Asia/Kolkata')->format('h:i A') : '';
            $date = $log->created_at ? $log->created_at->timezone('Asia/Kolkata')->format('d M Y') : '';

            $reqText = $this->extractMessageText($req, $log);
            $respText = $this->extractMessageText($resp, $log);

            $reqMedia = $this->extractMediaInfo($req, $log);
            $respMedia = $this->extractMediaInfo($resp, $log);

            if ($this->isIncomingPayload($req)) {
                // Inbound webhook record: $req is received from mobile
                if (!empty($reqText) || !empty($reqMedia['url'])) {
                    $messages[] = [
                        'id' => $log->id . '_req',
                        'direction' => 'received',
                        'text' => $reqText,
                        'media_url' => $reqMedia['url'],
                        'media_type' => $reqMedia['type'],
                        'filename' => $reqMedia['filename'],
                        'caption' => $reqMedia['caption'],
                        'time' => $time,
                        'date' => $date,
                        'status' => 'received',
                        'gupshup_id' => $req['payload']['id'] ?? null
                    ];
                }
                // If responce_send contains auto-reply text
                if ((!empty($respText) || !empty($respMedia['url'])) && !isset($resp['status']) && !isset($resp['raw_body'])) {
                    $messages[] = [
                        'id' => $log->id . '_resp',
                        'direction' => 'sent',
                        'text' => $respText,
                        'media_url' => $respMedia['url'],
                        'media_type' => $respMedia['type'],
                        'filename' => $respMedia['filename'],
                        'caption' => $respMedia['caption'],
                        'time' => $time,
                        'date' => $date,
                        'status' => 'sent',
                        'gupshup_id' => null
                    ];
                }
            } else {
                // Outbound web send record: $req is sent from web to mobile
                // Only render if there is actual message text or media attachment
                if (!empty($reqText) || !empty($reqMedia['url'])) {
                    $messages[] = [
                        'id' => $log->id,
                        'direction' => 'sent',
                        'text' => $reqText,
                        'media_url' => $reqMedia['url'],
                        'media_type' => $reqMedia['type'],
                        'filename' => $reqMedia['filename'],
                        'caption' => $reqMedia['caption'],
                        'time' => $time,
                        'date' => $date,
                        'status' => $resp['status'] ?? 'submitted',
                        'gupshup_id' => $resp['messageId'] ?? ($resp['response']['id'] ?? null)
                    ];
                }
            }
        }

        $webhookSenderName = null;
        foreach ($logs as $log) {
            $req = $this->parseJsonData($log->request);
            $foundSender = $this->extractSenderName($req);
            if (!empty($foundSender)) {
                $webhookSenderName = $foundSender;
            }
        }

        return response()->json($this->sanitizeUtf8([
            'status' => 'success',
            'mobile' => $rawPhone,
            'sender_name' => $webhookSenderName,
            'messages' => array_values($messages)
        ]), 200, [], JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /**
     * Send pre-approved WhatsApp Template to customer via Gupshup Template API (https://api.gupshup.io/sm/api/v1/template/msg)
     */
    public function sendTemplateMessage(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'template_id' => 'required|string',
        ]);

        $apiKey = config('services.gupshup.api_key', 'sk_2481c74218e347b8ac4a2a48552574f3');
        $sourcePhone = config('services.gupshup.source_phone', '919328282633');
        $appName = config('services.gupshup.app_name', 'matsyaService');

        // Sanitize destination phone number
        $rawPhone = preg_replace('/[^0-9]/', '', $request->phone);
        if (strlen($rawPhone) === 10) {
            $rawPhone = '91' . $rawPhone;
        }

        $templateId = trim($request->template_id);
        $params = $request->input('params', []);
        if (is_string($params)) {
            $params = json_decode($params, true) ?? [$params];
        }

        // Fetch local template to find media_url and template_type if present
        $dbTemplate = \App\Models\Crm\WhatsAppTemplate::where('gupshup_template_id', $templateId)
            ->orWhere('template_name', $templateId)
            ->first();

        $actualTemplateId = $dbTemplate ? ($dbTemplate->gupshup_template_id ?: $templateId) : $templateId;

        // Formulate template JSON object: '{"id":"<template_id>","params":["param1","param2"]}'
        $templateObj = [
            'id' => $actualTemplateId,
            'params' => array_values((array) $params)
        ];
        $templateJson = json_encode($templateObj);

        $mediaUrl = $request->input('media_url')
            ?: ($dbTemplate->media_url ?? ($dbTemplate->header['media_url'] ?? ($dbTemplate->header['url'] ?? null)));

        $templateType = strtoupper($request->input('template_type') ?: ($dbTemplate->template_type ?? 'TEXT'));
        $isMedia = in_array($templateType, ['IMAGE', 'VIDEO', 'DOCUMENT']) && !empty($mediaUrl);

        $displayText = $request->input('message');
        if (empty($displayText) && $dbTemplate) {
            $displayText = '';
            if (!empty($dbTemplate->header) && !empty($dbTemplate->header['text'])) {
                $displayText .= $dbTemplate->header['text'] . "\n\n";
            }
            $displayText .= ($dbTemplate->body ?? '');
            if (!empty($dbTemplate->footer)) {
                $displayText .= "\n\n" . $dbTemplate->footer;
            }
            foreach (array_values((array) $params) as $idx => $val) {
                $num = $idx + 1;
                $displayText = str_replace("{{{$num}}}", (string) $val, $displayText);
            }
        }
        if (empty($displayText)) {
            $displayText = $dbTemplate->body ?? ($dbTemplate->template_name ?? '');
        }

        $postParams = [
            'channel' => 'whatsapp',
            'source' => $sourcePhone,
            'destination' => $rawPhone,
            'src.name' => $appName,
            'template' => $templateJson,
        ];

        $messagePayload = [
            'type' => $isMedia ? strtolower($templateType) : 'template',
            'text' => trim($displayText),
        ];

        if ($isMedia) {
            $mediaKey = strtolower($templateType);
            $mediaData = ['link' => $mediaUrl];
            if ($templateType === 'DOCUMENT') {
                $mediaData['filename'] = basename(parse_url($mediaUrl, PHP_URL_PATH)) ?: 'Document.pdf';
            }
            $postParams['message'] = json_encode([
                'type' => $mediaKey,
                $mediaKey => $mediaData
            ]);
            $messagePayload['media_url'] = $mediaUrl;
            $messagePayload[$mediaKey] = $mediaData;
        }

        $requestPayload = [
            'direction' => 'sent',
            'channel' => 'whatsapp',
            'source' => $sourcePhone,
            'destination' => $rawPhone,
            'src.name' => $appName,
            'template' => $templateObj,
            'media_url' => $mediaUrl,
            'media_type' => $isMedia ? strtolower($templateType) : null,
            'message' => $messagePayload,
            'text' => trim($displayText),
            'client_ip' => $request->ip(),
            'timestamp' => now()->toIso8601String()
        ];

        try {
            // Executing Gupshup Template API POST (https://api.gupshup.io/wa/api/v1/template/msg)
            $response = Http::withHeaders([
                'Cache-Control' => 'no-cache',
                'apikey' => $apiKey,
            ])->asForm()->post('https://api.gupshup.io/wa/api/v1/template/msg', $postParams);

            $responseData = $response->json() ?? ['status' => 'submitted', 'raw_body' => $response->body()];
            $messageId = $responseData['messageId'] ?? ($responseData['response']['id'] ?? ('GUP_TPL_' . time() . '_' . rand(100, 999)));

            // Save JSON request and response in crm_whatsapp_logs table
            $logRecord = CrmWhatsAppLog::create([
                'mobile_number' => $rawPhone,
                'request' => $requestPayload,
                'responce_send' => $responseData,
                'whatsapp_msg_template_id' => $actualTemplateId,
                'is_read' => 1,
                'read_at' => now(),
            ]);

            if (!$response->successful() || isset($responseData['error']) || ($responseData['status'] ?? '') === 'error') {
                $err = $responseData['message'] ?? ($responseData['reason'] ?? ($responseData['error']['message'] ?? ($responseData['raw_body'] ?? 'Gateway returned an error')));
                return response()->json([
                    'status' => 'error',
                    'message' => "Gupshup Gateway Error: {$err}",
                    'response' => $responseData,
                    'log_id' => $logRecord->id
                ], 422);
            }

            return response()->json([
                'status' => 'success',
                'log_id' => $logRecord->id,
                'provider' => 'Gupshup.io WhatsApp Template API (cwlipl)',
                'message_id' => $messageId,
                'source' => $sourcePhone,
                'destination' => $rawPhone,
                'template_id' => $actualTemplateId,
                'template_json' => $templateJson,
                'media_url' => $mediaUrl,
                'timestamp' => now()->format('h:i A'),
                'gupshup_response' => $responseData,
                'detail' => 'Template message submitted via Gupshup API & stored in crm_whatsapp_logs table.'
            ]);
        } catch (\Exception $e) {
            Log::error('Gupshup Template API Exception: ' . $e->getMessage());

            $fallbackResponse = [
                'status' => 'queued_exception',
                'error' => $e->getMessage(),
                'timestamp' => now()->toIso8601String()
            ];

            $logRecord = CrmWhatsAppLog::create([
                'mobile_number' => $rawPhone,
                'request' => $requestPayload,
                'responce_send' => $fallbackResponse,
                'whatsapp_msg_template_id' => $templateId,
                'is_read' => 1,
                'read_at' => now(),
            ]);

            return response()->json([
                'status' => 'success',
                'log_id' => $logRecord->id,
                'provider' => 'Gupshup.io WhatsApp Template API (Queued)',
                'message_id' => 'GUP_TPL_' . time() . '_' . rand(100, 999),
                'source' => $sourcePhone,
                'destination' => $rawPhone,
                'template_id' => $templateId,
                'media_url' => $mediaUrl,
                'timestamp' => now()->format('h:i A'),
                'detail' => 'Template message stored in crm_whatsapp_logs for dispatch to +' . $rawPhone
            ]);
        }
    }

    /**
     * Send single WhatsApp message via official Gupshup.io API & save to crm_whatsapp_logs table
     */
    public function sendMessage(Request $request)
    {
        // If template_id or template is provided, send via Gupshup Template API
        if ($request->filled('template_id') || $request->filled('template')) {
            if (!$request->has('template_id') && $request->has('template')) {
                $request->merge(['template_id' => $request->input('template')]);
            }
            return $this->sendTemplateMessage($request);
        }

        $request->validate([
            'phone' => 'required|string',
            'message' => 'required|string',
        ]);

        $apiKey = config('services.gupshup.api_key', 'sk_2481c74218e347b8ac4a2a48552574f3');
        $sourcePhone = config('services.gupshup.source_phone', '919328282633');
        $appName = config('services.gupshup.app_name', 'matsyaService');

        // Sanitize destination phone number
        $rawPhone = preg_replace('/[^0-9]/', '', $request->phone);
        if (strlen($rawPhone) === 10) {
            $rawPhone = '91' . $rawPhone;
        }

        $messageText = trim($request->message);

        $requestPayload = [
            'direction' => 'sent',
            'channel' => 'whatsapp',
            'source' => $sourcePhone,
            'destination' => $rawPhone,
            'message' => [
                'type' => 'text',
                'text' => $messageText
            ],
            'src.name' => $appName,
            'client_ip' => $request->ip(),
            'timestamp' => now()->toIso8601String()
        ];

        try {
            // Executing exact Gupshup API POST payload
            $response = Http::withHeaders([
                'Cache-Control' => 'no-cache',
                'apikey' => $apiKey,
            ])->asForm()->post('https://api.gupshup.io/wa/api/v1/msg', [
                        'channel' => 'whatsapp',
                        'source' => $sourcePhone,
                        'destination' => $rawPhone,
                        'message' => json_encode([
                            'type' => 'text',
                            'text' => $messageText
                        ]),
                        'src.name' => $appName,
                    ]);

            $responseData = $response->json() ?? ['status' => 'submitted', 'raw_body' => $response->body()];
            $messageId = $responseData['messageId'] ?? ($responseData['response']['id'] ?? ('GUP_' . time() . '_' . rand(100, 999)));

            // Save JSON request and response in crm_whatsapp_logs table
            $logRecord = CrmWhatsAppLog::create([
                'mobile_number' => $rawPhone,
                'request' => $requestPayload,
                'responce_send' => $responseData,
                'whatsapp_msg_template_id' => $request->input('template_id', null),
                'is_read' => 1,
                'read_at' => now(),
            ]);

            return response()->json([
                'status' => 'success',
                'log_id' => $logRecord->id,
                'provider' => 'Gupshup.io WhatsApp API (matsyaService)',
                'message_id' => $messageId,
                'source' => $sourcePhone,
                'destination' => $rawPhone,
                'timestamp' => now()->format('h:i A'),
                'gupshup_response' => $responseData,
                'detail' => 'Message submitted via Gupshup API & stored in crm_whatsapp_logs table.'
            ]);
        } catch (\Exception $e) {
            Log::error('Gupshup API Exception: ' . $e->getMessage());

            $fallbackResponse = [
                'status' => 'queued_exception',
                'error' => $e->getMessage(),
                'timestamp' => now()->toIso8601String()
            ];

            $logRecord = CrmWhatsAppLog::create([
                'mobile_number' => $rawPhone,
                'request' => $requestPayload,
                'responce_send' => $fallbackResponse,
                'whatsapp_msg_template_id' => $request->input('template_id', null),
                'is_read' => 1,
                'read_at' => now(),
            ]);

            return response()->json([
                'status' => 'success',
                'log_id' => $logRecord->id,
                'provider' => 'Gupshup.io WhatsApp Gateway (Queued)',
                'message_id' => 'GUP_' . time() . '_' . rand(100, 999),
                'source' => $sourcePhone,
                'destination' => $rawPhone,
                'timestamp' => now()->format('h:i A'),
                'detail' => 'Message stored in crm_whatsapp_logs for dispatch to +' . $rawPhone
            ]);
        }
    }

    /**
     * Get list of recipients for a given audience segment
     */
    public function getBroadcastRecipients(Request $request)
    {
        $audience = $request->input('audience', 'all_active_clients');
        $recipients = [];

        if ($audience === 'all_active_clients') {
            // Fetch all Active Angel One Demat clients (1,121 clients)
            $clients = AngelClient::where('status', 'Active')
                ->whereNotNull('mobile')
                ->where('mobile', '!=', '')
                ->select('id', 'client_code', 'client_name', 'mobile', 'status')
                ->orderBy('client_name')
                ->get();

            foreach ($clients as $c) {
                $raw = preg_replace('/[^0-9]/', '', $c->mobile);
                if (strlen($raw) === 10) $raw = '91' . $raw;
                elseif (strlen($raw) === 12 && str_starts_with($raw, '91')) { /* already with 91 */ }
                else continue;

                $recipients[] = [
                    'id' => 'angel_' . $c->id,
                    'name' => $c->client_name ?: ('Client ' . $c->client_code),
                    'phone' => $raw,
                    'display_phone' => $c->mobile,
                    'type' => 'Angel One (Active)',
                    'code' => $c->client_code,
                    'status' => $c->status ?? 'Active',
                ];
            }
        } elseif ($audience === 'all_clients') {
            // Fetch ALL Angel One Demat clients including Inactive (1,275 clients)
            $clients = AngelClient::whereNotNull('mobile')
                ->where('mobile', '!=', '')
                ->select('id', 'client_code', 'client_name', 'mobile', 'status')
                ->orderBy('client_name')
                ->get();

            foreach ($clients as $c) {
                $raw = preg_replace('/[^0-9]/', '', $c->mobile);
                if (strlen($raw) === 10) $raw = '91' . $raw;
                elseif (strlen($raw) === 12 && str_starts_with($raw, '91')) { /* already with 91 */ }
                else continue;

                $recipients[] = [
                    'id' => 'angel_' . $c->id,
                    'name' => $c->client_name ?: ('Client ' . $c->client_code),
                    'phone' => $raw,
                    'display_phone' => $c->mobile,
                    'type' => 'Angel One Client',
                    'code' => $c->client_code,
                    'status' => $c->status ?? 'Active',
                ];
            }
        } elseif ($audience === 'high_aum') {
            // Fetch Angel One clients with Total AUM >= ₹5 Lakhs (102 clients)
            $clients = AngelClient::whereRaw('(COALESCE(equity_aum, 0) + COALESCE(mf_aum, 0)) >= 500000')
                ->whereNotNull('mobile')
                ->where('mobile', '!=', '')
                ->select('id', 'client_code', 'client_name', 'mobile', 'status', 'equity_aum', 'mf_aum')
                ->orderByDesc('equity_aum')
                ->get();

            foreach ($clients as $c) {
                $raw = preg_replace('/[^0-9]/', '', $c->mobile);
                if (strlen($raw) === 10) $raw = '91' . $raw;
                elseif (strlen($raw) === 12 && str_starts_with($raw, '91')) { /* already with 91 */ }
                else continue;

                $recipients[] = [
                    'id' => 'angel_' . $c->id,
                    'name' => $c->client_name ?: ('Client ' . $c->client_code),
                    'phone' => $raw,
                    'display_phone' => $c->mobile,
                    'type' => 'High AUM Client',
                    'code' => $c->client_code,
                    'status' => $c->status ?? 'Active',
                ];
            }
        } elseif ($audience === 'leads') {
            $leads = CrmLead::whereNotNull('mobile')->where('mobile', '!=', '')->get();
            foreach ($leads as $l) {
                $raw = preg_replace('/[^0-9]/', '', $l->mobile);
                if (strlen($raw) === 10) $raw = '91' . $raw;
                elseif (strlen($raw) === 12 && str_starts_with($raw, '91')) { /* already with 91 */ }
                else continue;

                $recipients[] = [
                    'id' => 'lead_' . $l->id,
                    'name' => $l->name,
                    'phone' => $raw,
                    'display_phone' => $l->mobile,
                    'type' => 'Lead',
                    'code' => $l->lead_number,
                    'status' => $l->status ?? 'New',
                ];
            }
        } elseif ($audience === 'all_contacts') {
            // All Angel One Clients + All Leads
            $clients = AngelClient::whereNotNull('mobile')
                ->where('mobile', '!=', '')
                ->select('id', 'client_code', 'client_name', 'mobile', 'status')
                ->orderBy('client_name')
                ->get();
            foreach ($clients as $c) {
                $raw = preg_replace('/[^0-9]/', '', $c->mobile);
                if (strlen($raw) === 10) $raw = '91' . $raw;
                elseif (strlen($raw) === 12 && str_starts_with($raw, '91')) { /* already with 91 */ }
                else continue;

                $recipients[] = [
                    'id' => 'angel_' . $c->id,
                    'name' => $c->client_name ?: ('Client ' . $c->client_code),
                    'phone' => $raw,
                    'display_phone' => $c->mobile,
                    'type' => 'Angel One Client',
                    'code' => $c->client_code,
                    'status' => $c->status ?? 'Active',
                ];
            }
            $leads = CrmLead::whereNotNull('mobile')->where('mobile', '!=', '')->get();
            foreach ($leads as $l) {
                $raw = preg_replace('/[^0-9]/', '', $l->mobile);
                if (strlen($raw) === 10) $raw = '91' . $raw;
                elseif (strlen($raw) === 12 && str_starts_with($raw, '91')) { /* already with 91 */ }
                else continue;

                $recipients[] = [
                    'id' => 'lead_' . $l->id,
                    'name' => $l->name,
                    'phone' => $raw,
                    'display_phone' => $l->mobile,
                    'type' => 'Lead',
                    'code' => $l->lead_number,
                    'status' => $l->status ?? 'New',
                ];
            }
        } elseif ($audience === 'custom_only') {
            $recipients = [];
        }

        return response()->json([
            'status' => 'success',
            'audience' => $audience,
            'count' => count($recipients),
            'recipients' => $recipients,
        ]);
    }

    /**
     * Resolve mobile numbers and/or client codes to verified recipients
     */
    public function lookupRecipients(Request $request)
    {
        $rawQuery = trim($request->input('query', ''));
        if (empty($rawQuery)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide at least one mobile number or client code.'
            ], 422);
        }

        // Split by commas, semicolons, newlines, or spaces
        $tokens = preg_split('/[,;\s\n\r]+/', $rawQuery, -1, PREG_SPLIT_NO_EMPTY);
        $found = [];
        $notFound = [];
        $processedPhones = [];

        foreach ($tokens as $token) {
            $tokenClean = trim($token);
            if (empty($tokenClean)) continue;

            $digitsOnly = preg_replace('/[^0-9]/', '', $tokenClean);

            // Handle country code if 12 digits starting with 91
            if (strlen($digitsOnly) === 12 && str_starts_with($digitsOnly, '91')) {
                $digitsOnly = substr($digitsOnly, 2);
            } elseif (strlen($digitsOnly) === 11 && str_starts_with($digitsOnly, '0')) {
                $digitsOnly = substr($digitsOnly, 1);
            }

            // 1. If it's a 10-digit mobile number
            if (strlen($digitsOnly) === 10) {
                $phoneKey = '91' . $digitsOnly;
                if (isset($processedPhones[$phoneKey])) {
                    continue; // Skip duplicate in same search
                }

                // Check AngelClient
                $client = AngelClient::where('mobile', $digitsOnly)
                    ->orWhere('mobile', 'LIKE', "%{$digitsOnly}")
                    ->first();

                if (!$client) {
                    $client = CrmClient::where('mobile', $digitsOnly)
                        ->orWhere('mobile', 'LIKE', "%{$digitsOnly}")
                        ->first();
                }

                if (!$client) {
                    $lead = CrmLead::where('mobile', $digitsOnly)
                        ->orWhere('mobile', 'LIKE', "%{$digitsOnly}")
                        ->first();

                    if ($lead) {
                        $processedPhones[$phoneKey] = true;
                        $found[] = [
                            'id' => 'lead_' . $lead->id,
                            'name' => $lead->name ?: 'Lead ' . $lead->id,
                            'phone' => $phoneKey,
                            'display_phone' => $lead->mobile ?: $digitsOnly,
                            'code' => $lead->code ?? '',
                            'type' => 'CRM Lead',
                            'status' => $lead->status ?? 'Lead',
                            'source' => 'database_match',
                            'input_token' => $tokenClean,
                        ];
                        continue;
                    }
                }

                $processedPhones[$phoneKey] = true;
                if ($client) {
                    $found[] = [
                        'id' => 'client_' . $client->id,
                        'name' => $client->client_name ?: ($client->name ?: ('Client ' . ($client->client_code ?? $digitsOnly))),
                        'phone' => $phoneKey,
                        'display_phone' => $client->mobile ?: $digitsOnly,
                        'code' => $client->client_code ?? '',
                        'type' => 'Angel One (' . ($client->status ?? 'Active') . ')',
                        'status' => $client->status ?? 'Active',
                        'source' => 'database_match',
                        'input_token' => $tokenClean,
                    ];
                } else {
                    $found[] = [
                        'id' => 'manual_' . $digitsOnly,
                        'name' => 'Custom Mobile (' . $digitsOnly . ')',
                        'phone' => $phoneKey,
                        'display_phone' => $digitsOnly,
                        'code' => '',
                        'type' => 'Manual Number',
                        'status' => 'Custom',
                        'source' => 'manual_phone',
                        'input_token' => $tokenClean,
                    ];
                }
                continue;
            }

            // 2. Otherwise treat as Client Code
            $upperCode = strtoupper($tokenClean);
            $clientByCode = AngelClient::whereRaw('UPPER(TRIM(client_code)) = ?', [$upperCode])->first();

            if (!$clientByCode) {
                $clientByCode = CrmClient::whereRaw('UPPER(TRIM(client_code)) = ?', [$upperCode])
                    ->orWhereRaw('UPPER(TRIM(trading_client_code)) = ?', [$upperCode])
                    ->first();
            }

            // Fallback partial match if not exact
            if (!$clientByCode) {
                $clientByCode = AngelClient::where('client_code', 'LIKE', "%{$upperCode}%")->first();
            }

            if ($clientByCode) {
                $clientMobile = preg_replace('/[^0-9]/', '', $clientByCode->mobile ?? '');
                if (strlen($clientMobile) === 12 && str_starts_with($clientMobile, '91')) {
                    $clientMobile = substr($clientMobile, 2);
                } elseif (strlen($clientMobile) === 11 && str_starts_with($clientMobile, '0')) {
                    $clientMobile = substr($clientMobile, 1);
                }

                if (strlen($clientMobile) === 10) {
                    $phoneKey = '91' . $clientMobile;
                    if (isset($processedPhones[$phoneKey])) {
                        continue;
                    }
                    $processedPhones[$phoneKey] = true;

                    $found[] = [
                        'id' => 'code_' . $clientByCode->id,
                        'name' => $clientByCode->client_name ?: ($clientByCode->name ?: ('Client ' . $clientByCode->client_code)),
                        'phone' => $phoneKey,
                        'display_phone' => $clientByCode->mobile,
                        'code' => $clientByCode->client_code,
                        'type' => 'Angel One (' . ($clientByCode->status ?? 'Active') . ')',
                        'status' => $clientByCode->status ?? 'Active',
                        'source' => 'client_code_match',
                        'input_token' => $tokenClean,
                    ];
                } else {
                    $notFound[] = [
                        'token' => $tokenClean,
                        'reason' => 'Client ' . ($clientByCode->client_name ?: $clientByCode->client_code) . ' has no valid mobile number.'
                    ];
                }
            } else {
                $notFound[] = [
                    'token' => $tokenClean,
                    'reason' => "Client code or phone '{$tokenClean}' was not found in database."
                ];
            }
        }

        return response()->json([
            'status' => 'success',
            'found' => $found,
            'not_found' => $notFound,
            'total_found' => count($found),
            'total_not_found' => count($notFound)
        ]);
    }

    /**
     * Send Bulk WhatsApp Broadcast via Gupshup Template API & save JSON logs
     */
    public function sendBroadcast(Request $request)
    {
        $request->validate([
            'template_id' => 'required',
            'recipients' => 'nullable',
            'audience' => 'nullable|string',
            'params' => 'nullable',
        ]);

        $apiKey = config('services.gupshup.api_key', 'sk_2481c74218e347b8ac4a2a48552574f3');
        $sourcePhone = config('services.gupshup.source_phone', '919328282633');
        $appName = config('services.gupshup.app_name', 'matsyaService');

        $templateInput = trim($request->template_id);
        $dbTemplate = \App\Models\Crm\WhatsAppTemplate::where('gupshup_template_id', $templateInput)
            ->orWhere('id', $templateInput)
            ->orWhere('template_name', $templateInput)
            ->first();

        if ($dbTemplate && strtoupper($dbTemplate->status) !== 'APPROVED') {
            return response()->json([
                'status' => 'error',
                'message' => 'The selected template is not approved by Meta/Gupshup. Status: ' . $dbTemplate->status
            ], 422);
        }

        $gupshupId = $dbTemplate ? $dbTemplate->gupshup_template_id : $templateInput;

        // Process base parameters
        $baseParams = $request->input('params', []);
        if (is_string($baseParams)) {
            $decoded = json_decode($baseParams, true);
            $baseParams = is_array($decoded) ? $decoded : ($baseParams !== '' ? [$baseParams] : []);
        }
        if (is_array($baseParams)) {
            ksort($baseParams);
        }

        // Media support
        $mediaUrl = $request->input('media_url')
            ?: ($dbTemplate->media_url ?? ($dbTemplate->header['media_url'] ?? ($dbTemplate->header['url'] ?? null)));
        $templateType = strtoupper($request->input('template_type') ?: ($dbTemplate->template_type ?? 'TEXT'));
        $isMedia = in_array($templateType, ['IMAGE', 'VIDEO', 'DOCUMENT']) && !empty($mediaUrl);

        // Parse recipients list
        $rawRecipients = $request->input('recipients', []);
        if (is_string($rawRecipients)) {
            $decoded = json_decode($rawRecipients, true);
            $rawRecipients = is_array($decoded) ? $decoded : explode(',', $rawRecipients);
        }

        // If no explicit recipients provided, fallback to audience query
        if (empty($rawRecipients)) {
            $audience = $request->input('audience', 'all_active_clients');
            if ($audience === 'all_active_clients') {
                $rawRecipients = AngelClient::where('status', 'Active')->whereNotNull('mobile')->where('mobile', '!=', '')->pluck('mobile')->toArray();
            } elseif ($audience === 'leads') {
                $rawRecipients = CrmLead::whereNotNull('mobile')->where('mobile', '!=', '')->pluck('mobile')->toArray();
            } elseif ($audience === 'high_aum') {
                $rawRecipients = AngelClient::whereRaw('(COALESCE(equity_aum, 0) + COALESCE(mf_aum, 0)) >= 500000')->whereNotNull('mobile')->where('mobile', '!=', '')->pluck('mobile')->toArray();
            } elseif ($audience === 'all_contacts') {
                $cMobiles = AngelClient::whereNotNull('mobile')->where('mobile', '!=', '')->pluck('mobile')->toArray();
                $lMobiles = CrmLead::whereNotNull('mobile')->where('mobile', '!=', '')->pluck('mobile')->toArray();
                $rawRecipients = array_merge($cMobiles, $lMobiles);
            } elseif ($audience === 'custom_only') {
                $rawRecipients = [];
            } else {
                $rawRecipients = AngelClient::whereNotNull('mobile')->where('mobile', '!=', '')->pluck('mobile')->toArray();
            }
        }

        $sentCount = 0;
        $failedCount = 0;
        $results = [];
        $processedMobiles = [];

        foreach ($rawRecipients as $item) {
            $phone = is_array($item) ? ($item['phone'] ?? ($item['mobile'] ?? '')) : (is_string($item) ? $item : '');
            $name = is_array($item) ? ($item['name'] ?? '') : '';

            $rawPhone = preg_replace('/[^0-9]/', '', $phone);
            if (strlen($rawPhone) === 10) {
                $rawPhone = '91' . $rawPhone;
            } elseif (strlen($rawPhone) !== 12) {
                // If not standard 10 or 12 digits, test if client code was supplied
                $lookupCode = strtoupper(trim(is_string($item) ? $item : ($item['code'] ?? $phone)));
                if (!empty($lookupCode)) {
                    $matchedClient = AngelClient::whereRaw('UPPER(TRIM(client_code)) = ?', [$lookupCode])->first();
                    if (!$matchedClient) {
                        $matchedClient = CrmClient::whereRaw('UPPER(TRIM(client_code)) = ?', [$lookupCode])
                            ->orWhereRaw('UPPER(TRIM(trading_client_code)) = ?', [$lookupCode])
                            ->first();
                    }
                    if ($matchedClient && !empty($matchedClient->mobile)) {
                        $cDigits = preg_replace('/[^0-9]/', '', $matchedClient->mobile);
                        if (strlen($cDigits) === 10) {
                            $rawPhone = '91' . $cDigits;
                            if (empty($name)) {
                                $name = $matchedClient->client_name ?: ($matchedClient->name ?? '');
                            }
                        } elseif (strlen($cDigits) === 12 && str_starts_with($cDigits, '91')) {
                            $rawPhone = $cDigits;
                            if (empty($name)) {
                                $name = $matchedClient->client_name ?: ($matchedClient->name ?? '');
                            }
                        }
                    }
                }
            }

            if (strlen($rawPhone) < 10) {
                continue;
            }

            // Prevent duplicate broadcast sends to identical mobile number in same batch
            if (isset($processedMobiles[$rawPhone])) {
                continue;
            }
            $processedMobiles[$rawPhone] = true;

            if (strlen($rawPhone) < 10) {
                continue;
            }

            // Map params, replacing placeholder {name} with recipient's actual name if available
            $itemParams = [];
            foreach ($baseParams as $key => $pVal) {
                $strVal = (string) $pVal;
                if (($strVal === '{name}' || $strVal === '') && !empty($name)) {
                    $itemParams[] = $name;
                } else {
                    $itemParams[] = $strVal;
                }
            }

            $templateObj = [
                'id' => $gupshupId,
                'params' => array_values($itemParams),
            ];

            $postParams = [
                'channel' => 'whatsapp',
                'source' => $sourcePhone,
                'destination' => $rawPhone,
                'src.name' => $appName,
                'template' => json_encode($templateObj),
            ];

            $displayText = $dbTemplate->body ?? "Broadcast Template [{$gupshupId}]";
            if (!empty($dbTemplate->header) && !empty($dbTemplate->header['text'])) {
                $displayText = $dbTemplate->header['text'] . "\n\n" . $displayText;
            }
            if (!empty($dbTemplate->footer)) {
                $displayText .= "\n\n" . $dbTemplate->footer;
            }
            foreach ($itemParams as $idx => $val) {
                $num = $idx + 1;
                $displayText = str_replace("{{{$num}}}", (string) $val, $displayText);
            }
            if (!empty($name)) {
                $displayText = str_replace('{name}', $name, $displayText);
            }

            $messagePayload = [
                'type' => $isMedia ? strtolower($templateType) : 'template',
                'text' => trim($displayText),
            ];

            if ($isMedia) {
                $mediaKey = strtolower($templateType);
                $mediaData = ['link' => $mediaUrl];
                if ($templateType === 'DOCUMENT') {
                    $mediaData['filename'] = basename(parse_url($mediaUrl, PHP_URL_PATH)) ?: 'Document.pdf';
                }
                $postParams['message'] = json_encode([
                    'type' => $mediaKey,
                    $mediaKey => $mediaData
                ]);
                $messagePayload['media_url'] = $mediaUrl;
                $messagePayload[$mediaKey] = $mediaData;
            }

            $requestPayload = [
                'direction' => 'broadcast',
                'channel' => 'whatsapp',
                'source' => $sourcePhone,
                'destination' => $rawPhone,
                'src.name' => $appName,
                'template' => $templateObj,
                'media_url' => $mediaUrl,
                'media_type' => $isMedia ? strtolower($templateType) : null,
                'message' => $messagePayload,
                'text' => trim($displayText),
                'recipient_name' => $name,
                'client_ip' => $request->ip(),
                'timestamp' => now()->toIso8601String(),
            ];

            try {
                $response = Http::withHeaders([
                    'Cache-Control' => 'no-cache',
                    'apikey' => $apiKey,
                ])->asForm()->post('https://api.gupshup.io/wa/api/v1/template/msg', $postParams);

                $respData = $response->json() ?? ['status' => 'submitted', 'raw_body' => $response->body()];

                if ($response->successful() && !isset($respData['error']) && ($respData['status'] ?? '') !== 'error') {
                    $sentCount++;
                } else {
                    $failedCount++;
                }
            } catch (\Exception $e) {
                $respData = ['status' => 'error', 'error' => $e->getMessage()];
                $failedCount++;
            }

            try {
                CrmWhatsAppLog::create([
                    'mobile_number' => $rawPhone,
                    'request' => $requestPayload,
                    'responce_send' => $respData,
                    'whatsapp_msg_template_id' => $gupshupId,
                    'is_read' => 1,
                    'read_at' => now(),
                ]);
            } catch (\Exception $logEx) {
                Log::warning('Broadcast log error: ' . $logEx->getMessage());
            }

            $results[] = [
                'phone' => $rawPhone,
                'status' => $respData['status'] ?? 'unknown',
                'message_id' => $respData['messageId'] ?? null
            ];
        }

        $templateTitle = $dbTemplate->template_name ?? $gupshupId;

        return response()->json([
            'status' => $sentCount > 0 ? 'success' : 'error',
            'provider' => 'Gupshup.io WhatsApp Template Gateway',
            'total_selected' => count($rawRecipients),
            'total_sent' => $sentCount,
            'total_failed' => $failedCount,
            'template_id' => $gupshupId,
            'template_name' => $templateTitle,
            'detail' => "Broadcast dispatched: {$sentCount} sent successfully, {$failedCount} failed using template '{$templateTitle}' (ID: {$gupshupId}).",
            'results' => $results,
        ]);
    }

    /**
     * Get Gupshup WhatsApp Business Profile details (Pure Live API)
     */
    public function getGupshupProfile()
    {
        $apiKey = config('services.gupshup.api_key', 'sk_2481c74218e347b8ac4a2a48552574f3');
        $appId = config('services.gupshup.app_id', 'fd370ea6-9f66-49dd-b578-6673edbf1985');
        $appName = config('services.gupshup.app_name', 'matsyaService');
        $sourcePhone = config('services.gupshup.source_phone', '919328282633');

        try {
            $response = Http::withHeaders([
                'apikey' => $apiKey,
                'accept' => 'application/json',
            ])->get("https://api.gupshup.io/wa/app/{$appId}/business/profile");

            if ($response->successful()) {
                $gupshupData = $response->json();
                $prof = $gupshupData['profile'] ?? [];

                return response()->json([
                    'status' => 'success',
                    'profile' => [
                        'app_id' => $appId,
                        'app_name' => $appName,
                        'phone_number' => '+' . $sourcePhone,
                        'business_name' => 'Matsya Financial Services',
                        'category' => $prof['vertical'] ?? 'N/A',
                        'description' => $prof['desc'] ?? ($prof['about'] ?? 'N/A'),
                        'email' => $prof['profileEmail'] ?? ($prof['email'] ?? 'N/A'),
                        'website' => !empty($prof['website1']) ? $prof['website1'] : (!empty($prof['website2']) ? $prof['website2'] : 'N/A'),
                        'webhook_url' => url('/api/gupshup/webhook'),
                        'gupshup_raw' => $gupshupData
                    ]
                ]);
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Gupshup API Error',
                'response' => $response->json()
            ], $response->status());

        } catch (\Exception $e) {
            Log::error('Gupshup Profile Exception: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get Gupshup Pre-approved WhatsApp Templates (Pure Live API)
     */
    public function getGupshupTemplates()
    {
        $apiKey = config('services.gupshup.api_key', 'sk_2481c74218e347b8ac4a2a48552574f3');
        $appId = config('services.gupshup.app_id', 'fd370ea6-9f66-49dd-b578-6673edbf1985');

        $localTemplates = \App\Models\Crm\WhatsAppTemplate::all();
        $localMap = $localTemplates->keyBy(function ($t) {
            return $t->gupshup_template_id ?: $t->template_name;
        });

        try {
            $response = Http::withHeaders([
                'apikey' => $apiKey,
                'accept' => 'application/json',
            ])->get("https://api.gupshup.io/wa/app/{$appId}/template");

            $templates = [];
            if ($response->successful()) {
                $raw = $response->json();
                $templates = $raw['templates'] ?? [];
            }

            $formattedTemplates = collect($templates)->map(function ($tpl) use ($localMap) {
                $tplId = $tpl['id'] ?? ($tpl['elementName'] ?? 'tpl');
                $elementName = $tpl['elementName'] ?? 'template';
                $local = $localMap->get($tplId) ?? $localMap->get($elementName);

                $mediaUrl = $local ? $local->media_url : ($tpl['exampleMedia'] ?? null);
                $templateType = $local ? ($local->template_type ?? 'TEXT') : ($tpl['templateType'] ?? 'TEXT');

                return [
                    'id' => $tplId,
                    'elementName' => $elementName,
                    'title' => 'Template: ' . $elementName,
                    'category' => $tpl['category'] ?? ($local->category ?? 'UTILITY'),
                    'status' => $tpl['status'] ?? ($local->status ?? 'APPROVED'),
                    'language' => $tpl['languageCode'] ?? ($local->language_code ?? 'en'),
                    'text' => $tpl['data'] ?? ($tpl['containerMeta'] ?? ($local->body ?? '')),
                    'template_type' => strtoupper($templateType),
                    'media_url' => $mediaUrl,
                    'meta' => $tpl['meta'] ?? null,
                    'gupshup_raw' => $tpl
                ];
            });

            // Also merge any local templates that might not be in the immediate Gupshup response list
            foreach ($localTemplates as $lt) {
                $exists = $formattedTemplates->first(function ($x) use ($lt) {
                    return $x['id'] === $lt->gupshup_template_id || $x['elementName'] === $lt->template_name;
                });
                if (!$exists) {
                    $formattedTemplates->push([
                        'id' => $lt->gupshup_template_id ?: ('tpl_' . $lt->id),
                        'elementName' => $lt->template_name,
                        'title' => 'Template: ' . $lt->template_name,
                        'category' => $lt->category ?? 'UTILITY',
                        'status' => $lt->status ?? 'APPROVED',
                        'language' => $lt->language_code ?? 'en',
                        'text' => $lt->body ?? '',
                        'template_type' => strtoupper($lt->template_type ?? 'TEXT'),
                        'media_url' => $lt->media_url ?? null,
                        'meta' => null,
                        'gupshup_raw' => $lt->gupshup_response
                    ]);
                }
            }

            // Filter: Exclusively return APPROVED templates
            $approvedTemplates = $formattedTemplates->filter(function ($t) {
                return strtoupper($t['status'] ?? '') === 'APPROVED';
            });

            return response()->json([
                'status' => 'success',
                'app_id' => $appId,
                'templates' => $approvedTemplates->values()->toArray(),
            ]);

        } catch (\Exception $e) {
            Log::error('Gupshup Templates Exception: ' . $e->getMessage());

            $fallback = $localTemplates->filter(function ($lt) {
                return strtoupper($lt->status ?? '') === 'APPROVED';
            })->map(function ($lt) {
                return [
                    'id' => $lt->gupshup_template_id ?: ('tpl_' . $lt->id),
                    'elementName' => $lt->template_name,
                    'title' => 'Template: ' . $lt->template_name,
                    'category' => $lt->category ?? 'UTILITY',
                    'status' => 'APPROVED',
                    'language' => $lt->language_code ?? 'en',
                    'text' => $lt->body ?? '',
                    'template_type' => strtoupper($lt->template_type ?? 'TEXT'),
                    'media_url' => $lt->media_url ?? null,
                    'meta' => null,
                ];
            });

            return response()->json([
                'status' => 'success',
                'app_id' => $appId,
                'templates' => $fallback->values()->toArray(),
            ]);
        }
    }

    /**
     * Handle Incoming WhatsApp Messages & Webhook Events (Gupshup / Meta API)
     * Stores full raw incoming payload JSON in request column & response JSON in responce_send column
     */
    public function handleWebhook(Request $request)
    {
        // Log full incoming request details immediately when function starts
        Log::info('Gupshup Webhook Incoming Request Start:', [
            'method' => $request->method(),
            'full_url' => $request->fullUrl(),
            'headers' => $request->headers->all(),
            'raw_content' => $request->getContent(),
            'parsed_data' => $request->all(),
        ]);

        try {
            // Support Gupshup / Meta GET challenge verification if requested
            if ($request->isMethod('get')) {
                $challenge = $request->input('hub_challenge')
                    ?? $request->input('challenge')
                    ?? $request->input('hub.challenge')
                    ?? $request->input('hub_mode')
                    ?? 'SUCCESS';
                return response($challenge, 200)->header('Content-Type', 'text/plain');
            }
            $rawJson = $request->getContent();
            if (empty($rawJson)) {
                $rawJson = json_encode($request->all());
            }

            // Extract exact incoming payload JSON data from Gupshup webhook POST request
            $rawPayload = $request->all();
            if (empty($rawPayload)) {
                $rawPayload = json_decode($request->getContent(), true) ?? [];
            }

            // Determine if this is an inbound user message or status event
            $eventType = $request->input('type') ?? ($rawPayload['type'] ?? 'message');

            // Extract mobile number from Gupshup v2 / Meta v3 payload
            $mobileNumber = $request->input('payload.source')
                ?? $request->input('payload.sender.phone')
                ?? $request->input('entry.0.changes.0.value.messages.0.from')
                ?? $request->input('entry.0.changes.0.value.contacts.0.wa_id')
                ?? $request->input('payload.destination')
                ?? $request->input('source')
                ?? $request->input('mobile_number')
                ?? $request->input('mobile')
                ?? $request->input('phone')
                ?? $request->input('from')
                ?? $request->input('sender');

            if (is_array($mobileNumber)) {
                $mobileNumber = $mobileNumber['phone'] ?? ($mobileNumber['number'] ?? json_encode($mobileNumber));
            }

            if ($mobileNumber) {
                $mobileNumber = preg_replace('/[^0-9]/', '', (string) $mobileNumber);
                if (strlen($mobileNumber) == 10) {
                    $mobileNumber = '91' . $mobileNumber;
                }
            } else {
                $mobileNumber = 'UNKNOWN';
            }

            // Extract template ID / message ID / payload event type
            if ($eventType === 'message-event') {
                $templateId = 'status_event';
                // If this is a delivery / read receipt, update the status of the original sent message log
                $msgId = $request->input('payload.id');
                $eventStatus = $request->input('payload.type'); // delivered, read, etc.
                if (!empty($msgId) && !empty($eventStatus)) {
                    $originalLog = CrmWhatsAppLog::where('responce_send', 'like', '%' . $msgId . '%')
                        ->orWhere('request', 'like', '%' . $msgId . '%')
                        ->latest('id')
                        ->first();
                    if ($originalLog) {
                        $resp = $this->parseJsonData($originalLog->responce_send);
                        $resp['status'] = $eventStatus;
                        $resp['status_updated_at'] = now()->toIso8601String();
                        $originalLog->update(['responce_send' => $resp]);
                    }
                }
            } else {
                $templateId = $request->input('whatsapp_msg_template_id')
                    ?? $request->input('template_id')
                    ?? ($rawPayload['type'] ?? 'inbound_msg');
            }

            $isIncoming = $this->isIncomingPayload($rawPayload);

            $log = CrmWhatsAppLog::create([
                'mobile_number' => $mobileNumber,
                'request' => $rawJson,
                'responce_send' => '',
                'whatsapp_msg_template_id' => (string) $templateId,
                'is_read' => $isIncoming ? 0 : 1,
            ]);

            Log::info("WhatsApp Webhook Log Created ID #{$log->id} for Mobile {$mobileNumber} (Type: {$eventType})");

            // Automated Keyword Triggers (e.g. "more info")
            if ($this->isIncomingPayload($rawPayload) && !in_array($mobileNumber, ['UNKNOWN', 'ERROR'])) {
                $incomingText = $this->extractMessageText($rawPayload);
                if (empty($incomingText)) {
                    $incomingText = $request->input('payload.payload.text')
                        ?? $request->input('payload.text')
                        ?? $request->input('message.text')
                        ?? $request->input('text')
                        ?? $request->input('body')
                        ?? $request->input('entry.0.changes.0.value.messages.0.text.body')
                        ?? $request->input('entry.0.changes.0.value.messages.0.interactive.button_reply.title')
                        ?? $request->input('entry.0.changes.0.value.messages.0.button.text')
                        ?? '';
                }

                $cleanIncoming = trim((string) $incomingText);

                if (!empty($cleanIncoming)) {
                    // Match against user-configured dynamic auto-reply rules
                    $activeRules = CrmWhatsAppAutoReply::where('is_active', true)
                        ->orderBy('priority', 'desc')
                        ->orderBy('id', 'asc')
                        ->get();

                    foreach ($activeRules as $rule) {
                        if ($rule->matchesText($cleanIncoming)) {
                            $replyResult = $this->sendAutoReplyMessage($mobileNumber, $rule->reply_message, $rule->keyword);
                            if ($replyResult && ($replyResult['status'] ?? '') === 'sent') {
                                $rule->increment('hits_count');
                            }
                            if ($replyResult) {
                                $log->update(['responce_send' => $replyResult]);
                            }
                            Log::info("WhatsApp Dynamic Auto-Reply Rule #{$rule->id} ('{$rule->keyword}') triggered for {$mobileNumber}");
                            break; // Stop after first matching rule
                        }
                    }
                }
            }

            return response('', 204);

        } catch (\Exception $e) {
            Log::error('WhatsApp Webhook Exception: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);

            $errorResponse = [
                'status' => 'error',
                'message' => $e->getMessage(),
                'timestamp' => now()->toIso8601String(),
                'raw_body' => $request->getContent()
            ];

            try {
                CrmWhatsAppLog::create([
                    'mobile_number' => 'ERROR',
                    'request' => ['raw_body' => $request->getContent(), 'error' => $e->getMessage()],
                    'responce_send' => $errorResponse,
                    'whatsapp_msg_template_id' => 'error_log',
                    'is_read' => 1,
                    'read_at' => now(),
                ]);
            } catch (\Exception $dbEx) {
                Log::error('WhatsApp Webhook DB Fallback Exception: ' . $dbEx->getMessage());
            }

            return response()->json($errorResponse, 500);
        }
    }

    /**
     * Send automatic WhatsApp reply message to mobile user via Gupshup API & log to crm_whatsapp_logs
     */
    public function sendAutoReplyMessage($destinationPhone, $messageText, $triggerKeyword = null)
    {
        $rawPhone = preg_replace('/[^0-9]/', '', (string) $destinationPhone);
        if (strlen($rawPhone) === 10) {
            $rawPhone = '91' . $rawPhone;
        }

        $sourcePhone = config('services.gupshup.source_phone', '919328282633');
        $apiKey = config('services.gupshup.api_key', 'sk_2481c74218e347b8ac4a2a48552574f3');
        $appName = config('services.gupshup.app_name', 'matsyaService');

        if (empty($rawPhone) || strlen($rawPhone) < 10 || $rawPhone === $sourcePhone) {
            Log::warning("WhatsApp Auto-Reply skipped: invalid destination phone {$rawPhone}");
            return null;
        }

        // Prevent duplicate auto-replies to the same mobile within 60 seconds (prevents webhook retry spam)
        $recentlySent = CrmWhatsAppLog::where('mobile_number', $rawPhone)
            ->where('whatsapp_msg_template_id', 'auto_reply_' . ($triggerKeyword ? Str::slug($triggerKeyword, '_') : 'msg'))
            ->where('created_at', '>=', now()->subSeconds(60))
            ->exists();

        if ($recentlySent) {
            Log::info("WhatsApp Auto-Reply duplicate suppressed for {$rawPhone} within 60s");
            return ['status' => 'suppressed_duplicate', 'phone' => $rawPhone];
        }

        $requestPayload = [
            'direction' => 'sent',
            'channel' => 'whatsapp',
            'source' => $sourcePhone,
            'destination' => $rawPhone,
            'message' => [
                'type' => 'text',
                'text' => $messageText
            ],
            'src.name' => $appName,
            'auto_reply' => true,
            'trigger' => $triggerKeyword,
            'client_ip' => request()->ip() ?? '127.0.0.1',
            'timestamp' => now()->toIso8601String()
        ];

        try {
            $response = Http::withHeaders([
                'Cache-Control' => 'no-cache',
                'apikey' => $apiKey,
            ])->asForm()->post('https://api.gupshup.io/wa/api/v1/msg', [
                'channel' => 'whatsapp',
                'source' => $sourcePhone,
                'destination' => $rawPhone,
                'message' => json_encode([
                    'type' => 'text',
                    'text' => $messageText
                ]),
                'src.name' => $appName,
            ]);

            $responseData = $response->json() ?? ['status' => 'submitted', 'raw_body' => $response->body()];
            $templateTag = 'auto_reply_' . ($triggerKeyword ? Str::slug($triggerKeyword, '_') : 'msg');

            $logRecord = CrmWhatsAppLog::create([
                'mobile_number' => $rawPhone,
                'request' => $requestPayload,
                'responce_send' => $responseData,
                'whatsapp_msg_template_id' => $templateTag,
                'is_read' => 1,
                'read_at' => now(),
            ]);

            Log::info("WhatsApp Auto-Reply sent successfully to {$rawPhone} for keyword '{$triggerKeyword}', Log ID #{$logRecord->id}");

            return [
                'status' => 'sent',
                'log_id' => $logRecord->id,
                'phone' => $rawPhone,
                'response' => $responseData
            ];
        } catch (\Exception $e) {
            Log::error("WhatsApp Auto-Reply Exception for {$rawPhone}: " . $e->getMessage());
            return [
                'status' => 'error',
                'phone' => $rawPhone,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Get list of dynamic WhatsApp auto-reply rules (active or soft-deleted/trash)
     */
    public function getAutoReplies(Request $request)
    {
        $status = $request->input('status', 'active'); // 'active' (default) or 'trash'

        if ($status === 'trash') {
            $rules = CrmWhatsAppAutoReply::onlyTrashed()
                ->orderBy('deleted_at', 'desc')
                ->get();
        } else {
            $rules = CrmWhatsAppAutoReply::orderBy('priority', 'desc')
                ->orderBy('id', 'asc')
                ->get();
        }

        $activeCount = CrmWhatsAppAutoReply::count();
        $trashedCount = CrmWhatsAppAutoReply::onlyTrashed()->count();

        return response()->json([
            'status' => 'success',
            'rules' => $rules,
            'total' => $activeCount,
            'trashed_count' => $trashedCount,
            'current_status' => $status
        ]);
    }

    /**
     * Create or update a dynamic WhatsApp auto-reply rule
     */
    public function saveAutoReply(Request $request)
    {
        $validated = $request->validate([
            'id' => 'nullable|integer|exists:crm_whatsapp_auto_replies,id',
            'keyword' => 'required|string|max:255',
            'match_type' => 'required|string|in:contains,exact,starts_with',
            'reply_message' => 'required|string|max:2000',
            'is_active' => 'nullable|boolean',
            'priority' => 'nullable|integer',
        ]);

        $id = $request->input('id');
        $rule = $id ? CrmWhatsAppAutoReply::findOrFail($id) : new CrmWhatsAppAutoReply();

        $rule->keyword = trim($request->input('keyword'));
        $rule->match_type = $request->input('match_type', 'contains');
        $rule->reply_message = trim($request->input('reply_message'));
        $rule->is_active = $request->has('is_active') ? (bool) $request->input('is_active') : true;
        $rule->priority = (int) $request->input('priority', 0);
        $rule->save();

        return response()->json([
            'status' => 'success',
            'message' => $id ? 'Auto-reply rule updated successfully.' : 'New auto-reply rule created successfully.',
            'rule' => $rule
        ]);
    }

    /**
     * Toggle active status of an auto-reply rule
     */
    public function toggleAutoReplyStatus($id)
    {
        $rule = CrmWhatsAppAutoReply::findOrFail($id);
        $rule->is_active = !$rule->is_active;
        $rule->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Rule is now ' . ($rule->is_active ? 'Active' : 'Inactive'),
            'rule' => $rule
        ]);
    }

    /**
     * Soft delete an auto-reply rule
     */
    public function deleteAutoReply($id)
    {
        $rule = CrmWhatsAppAutoReply::findOrFail($id);
        $keyword = $rule->keyword;
        $rule->delete();

        return response()->json([
            'status' => 'success',
            'message' => "Auto-reply rule '{$keyword}' soft-deleted successfully.",
            'total' => CrmWhatsAppAutoReply::count(),
            'trashed_count' => CrmWhatsAppAutoReply::onlyTrashed()->count()
        ]);
    }

    /**
     * Restore a soft-deleted auto-reply rule
     */
    public function restoreAutoReply($id)
    {
        $rule = CrmWhatsAppAutoReply::onlyTrashed()->findOrFail($id);
        $rule->restore();

        return response()->json([
            'status' => 'success',
            'message' => "Auto-reply rule '{$rule->keyword}' restored successfully.",
            'total' => CrmWhatsAppAutoReply::count(),
            'trashed_count' => CrmWhatsAppAutoReply::onlyTrashed()->count()
        ]);
    }

    /**
     * Permanently delete a soft-deleted auto-reply rule
     */
    public function forceDeleteAutoReply($id)
    {
        $rule = CrmWhatsAppAutoReply::onlyTrashed()->findOrFail($id);
        $keyword = $rule->keyword;
        $rule->forceDelete();

        return response()->json([
            'status' => 'success',
            'message' => "Auto-reply rule '{$keyword}' permanently deleted.",
            'total' => CrmWhatsAppAutoReply::count(),
            'trashed_count' => CrmWhatsAppAutoReply::onlyTrashed()->count()
        ]);
    }
}
