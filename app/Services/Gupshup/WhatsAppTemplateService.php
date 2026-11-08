<?php

namespace App\Services\Gupshup;

use App\Models\Crm\WhatsAppTemplate;
use App\Models\Crm\CrmWhatsAppLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class WhatsAppTemplateService
{
    protected string $apiKey;
    protected string $appId;
    protected string $baseUrl;

    public function __construct()
    {
        $this->apiKey = (string) config('services.gupshup.api_key', env('GUPSHUP_API_KEY', 'sk_2481c74218e347b8ac4a2a48552574f3'));
        $this->appId = (string) config('services.gupshup.app_id', env('GUPSHUP_APP_ID', 'fd370ea6-9f66-49dd-b578-6673edbf1985'));
        $this->baseUrl = 'https://api.gupshup.io/wa/app';
    }

    /**
     * Get HTTP client headers for Gupshup API
     */
    protected function getHeaders(): array
    {
        return [
            'apikey' => $this->apiKey,
            'accept' => 'application/json',
        ];
    }

    /**
     * Fetch list of templates from Gupshup API with optional filtering / pagination
     */
    public function getTemplates(array $filters = []): array
    {
        if (empty($this->apiKey) || empty($this->appId)) {
            throw new Exception('Gupshup API Key or App ID is not configured.');
        }

        $url = "{$this->baseUrl}/{$this->appId}/template";

        try {
            $response = Http::withHeaders($this->getHeaders())
                ->timeout(20)
                ->get($url, array_filter($filters));

            if ($response->successful()) {
                return $response->json() ?? [];
            }

            $errorData = $response->json();
            Log::error('Gupshup API getTemplates error', [
                'status' => $response->status(),
                'response' => $errorData,
            ]);

            throw new Exception('Gupshup API error: ' . ($errorData['message'] ?? $errorData['reason'] ?? 'HTTP status ' . $response->status()));

        } catch (Exception $e) {
            Log::error('Gupshup getTemplates Exception: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Fetch single template from Gupshup API by template ID
     */
    public function getTemplate(string $templateId): array
    {
        if (empty($this->apiKey) || empty($this->appId)) {
            throw new Exception('Gupshup API Key or App ID is not configured.');
        }

        $url = "{$this->baseUrl}/{$this->appId}/template/{$templateId}";

        try {
            $response = Http::withHeaders($this->getHeaders())
                ->timeout(20)
                ->get($url);

            if ($response->successful()) {
                return $response->json() ?? [];
            }

            $errorData = $response->json();
            Log::error('Gupshup API getTemplate error', [
                'template_id' => $templateId,
                'status' => $response->status(),
                'response' => $errorData,
            ]);

            throw new Exception('Gupshup API error: ' . ($errorData['message'] ?? 'HTTP status ' . $response->status()));

        } catch (Exception $e) {
            Log::error('Gupshup getTemplate Exception: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Synchronize all templates from Gupshup API into local database
     */
    public function syncTemplates(array $filters = []): array
    {
        $rawData = $this->getTemplates($filters);

        // Gupshup returns array of templates either under 'templates' key or directly as array
        $templatesList = [];
        if (isset($rawData['templates']) && is_array($rawData['templates'])) {
            $templatesList = $rawData['templates'];
        } elseif (is_array($rawData) && array_is_list($rawData)) {
            $templatesList = $rawData;
        }

        $syncedCount = 0;
        $now = now();

        foreach ($templatesList as $tpl) {
            $normalized = $this->normalizeTemplateResponse($tpl);
            if (!empty($normalized['gupshup_template_id'])) {
                $existing = WhatsAppTemplate::where('gupshup_template_id', $normalized['gupshup_template_id'])->first();
                if ($existing && !empty($existing->media_url) && empty($normalized['media_url'])) {
                    $normalized['media_url'] = $existing->media_url;
                }

                WhatsAppTemplate::updateOrCreate(
                    [
                        'gupshup_template_id' => $normalized['gupshup_template_id'],
                        'app_id' => $this->appId,
                    ],
                    array_merge($normalized, [
                        'app_id' => $this->appId,
                        'last_synced_at' => $now,
                    ])
                );
                $syncedCount++;
            }
        }

        return [
            'status' => 'success',
            'synced_count' => $syncedCount,
            'total_fetched' => count($templatesList),
            'raw_response' => $rawData,
        ];
    }

    /**
     * Synchronize a single template by Gupshup Template ID
     */
    public function syncTemplate(string $templateId): WhatsAppTemplate
    {
        $rawTpl = $this->getTemplate($templateId);

        // Single template response might be wrapped in 'template' key or returned directly
        $tplData = $rawTpl['template'] ?? $rawTpl;
        if (empty($tplData['id']) && !empty($templateId)) {
            $tplData['id'] = $templateId;
        }

        $normalized = $this->normalizeTemplateResponse($tplData);

        $existing = WhatsAppTemplate::where('gupshup_template_id', $normalized['gupshup_template_id'])->first();
        if ($existing && !empty($existing->media_url) && empty($normalized['media_url'])) {
            $normalized['media_url'] = $existing->media_url;
        }

        return WhatsAppTemplate::updateOrCreate(
            [
                'gupshup_template_id' => $normalized['gupshup_template_id'],
                'app_id' => $this->appId,
            ],
            array_merge($normalized, [
                'app_id' => $this->appId,
                'last_synced_at' => now(),
            ])
        );
    }

    /**
     * Extract variable placeholders like {{1}}, {{2}}, {{name}} from template body
     */
    public function extractVariables(?string $bodyText): array
    {
        if (empty($bodyText)) {
            return [];
        }

        preg_match_all('/\{\{([^}]+)\}\}/', $bodyText, $matches);

        if (!empty($matches[1])) {
            $vars = array_values(array_unique(array_map('trim', $matches[1])));
            return $vars;
        }

        return [];
    }

    /**
     * Normalize raw Gupshup template response object into standardized database payload
     */
    public function normalizeTemplateResponse(array $tpl): array
    {
        $gupshupId = (string) ($tpl['id'] ?? $tpl['elementName'] ?? $tpl['templateId'] ?? '');
        $templateName = (string) ($tpl['elementName'] ?? $tpl['name'] ?? $tpl['title'] ?? 'Unnamed Template');
        $category = (string) ($tpl['category'] ?? 'UTILITY');
        $languageCode = (string) ($tpl['languageCode'] ?? $tpl['language'] ?? 'en');
        $templateType = (string) ($tpl['templateType'] ?? $tpl['type'] ?? 'TEXT');
        $status = strtoupper((string) ($tpl['status'] ?? 'PENDING'));
        $quality = (string) ($tpl['quality'] ?? $tpl['qualityRating'] ?? '');

        // ContainerMeta can sometimes be a JSON-encoded string from Gupshup API
        $containerMeta = $tpl['containerMeta'] ?? null;
        if (is_string($containerMeta)) {
            $decoded = json_decode($containerMeta, true);
            if (is_array($decoded)) {
                $containerMeta = $decoded;
            }
        }

        // Meta can also be a JSON-encoded string from Gupshup API
        $metaObj = $tpl['meta'] ?? null;
        if (is_string($metaObj)) {
            $decodedMeta = json_decode($metaObj, true);
            if (is_array($decodedMeta)) {
                $metaObj = $decodedMeta;
            }
        }

        // Extract body text
        $body = '';
        if (is_array($containerMeta) && !empty($containerMeta['data']) && is_string($containerMeta['data'])) {
            $body = $containerMeta['data'];
        } elseif (is_array($containerMeta) && !empty($containerMeta['body']) && is_string($containerMeta['body'])) {
            $body = $containerMeta['body'];
        } elseif (isset($tpl['data']) && is_string($tpl['data'])) {
            $body = $tpl['data'];
        } elseif (isset($tpl['body']) && is_string($tpl['body'])) {
            $body = $tpl['body'];
        } elseif (is_string($containerMeta)) {
            $body = $containerMeta;
        }

        // Extract header
        $header = $tpl['header'] ?? ($containerMeta['header'] ?? null);
        // Extract footer
        $footer = is_string($tpl['footer'] ?? null) ? $tpl['footer'] : ($containerMeta['footer'] ?? null);
        // Extract buttons
        $buttons = $tpl['buttons'] ?? ($containerMeta['buttons'] ?? null);
        // Extract rejection reason
        $rejectionReason = $tpl['reason'] ?? $tpl['rejectionReason'] ?? $tpl['meta']['reason'] ?? null;

        // Extract media url from response, containerMeta, or meta
        $mediaUrl = $tpl['media_url'] ?? $tpl['mediaUrl'] ?? $tpl['exampleMedia'] ?? null;
        if (empty($mediaUrl) && is_array($containerMeta)) {
            $mediaUrl = $containerMeta['mediaUrl'] ?? $containerMeta['media_url'] ?? $containerMeta['sampleMedia'] ?? null;
        }
        if (empty($mediaUrl) && is_array($metaObj)) {
            $mediaUrl = $metaObj['mediaUrl'] ?? $metaObj['media_url'] ?? $metaObj['sampleMedia'] ?? null;
        }
        if (empty($mediaUrl) && is_array($header)) {
            $mediaUrl = $header['media_url'] ?? $header['url'] ?? $header['link'] ?? null;
        }

        if (strtoupper($templateType) === 'IMAGE' && !empty($mediaUrl) && empty($header)) {
            $header = [
                'type' => 'IMAGE',
                'media_url' => $mediaUrl,
                'url' => $mediaUrl,
            ];
        }

        $headerText = is_array($header) ? ($header['text'] ?? '') : (is_string($header) ? $header : '');

        // Sanitize body: strip prepended header, flattened buttons, and trailing footer if present from Gupshup legacy data
        if (!empty($headerText)) {
            $headerPattern = '/^' . preg_quote($headerText, '/') . '\s*\n*/i';
            $body = preg_replace($headerPattern, '', $body);
        }
        $body = preg_replace('/^Happy\s+Birthday\s*(\{\{[0-9]+\}\})?\s*\n*/i', '', $body);
        $body = preg_replace('/\s*\|\s*\[.*?\](\s*\|\s*\[.*?\])*\s*$/i', '', $body);
        if (!empty($footer) && is_string($footer)) {
            $footerPattern = '/\s*' . preg_quote(trim($footer), '/') . '\s*$/i';
            $body = preg_replace($footerPattern, '', $body);
        }
        $body = trim($body);

        $variables = array_values(array_unique(array_merge($this->extractVariables($body), $this->extractVariables($headerText))));

        return [
            'gupshup_template_id' => $gupshupId,
            'template_name' => $templateName,
            'category' => $category,
            'language' => $languageCode,
            'language_code' => $languageCode,
            'template_type' => $templateType,
            'status' => $status,
            'quality' => $quality,
            'header' => is_array($header) || is_object($header) ? (array)$header : ($header ? ['type' => 'TEXT', 'text' => (string)$header] : null),
            'media_url' => $mediaUrl,
            'body' => $body,
            'footer' => is_string($footer) ? $footer : null,
            'buttons' => is_array($buttons) ? $buttons : null,
            'variables' => $variables,
            'rejection_reason' => is_string($rejectionReason) ? $rejectionReason : null,
            'gupshup_response' => $tpl,
        ];
    }

    /**
     * Submit a new template to Gupshup API for Meta approval
     */
    public function createTemplate(array $data): WhatsAppTemplate
    {
        if (empty($this->apiKey) || empty($this->appId)) {
            throw new Exception('Gupshup API Key or App ID is not configured.');
        }

        $url = "{$this->baseUrl}/{$this->appId}/template";
        $elementName = strtolower(trim($data['element_name']));
        $bodyText = trim($data['body_text']);
        $templateType = strtoupper($data['template_type'] ?? 'TEXT');
        $isMediaTemplate = in_array($templateType, ['IMAGE', 'VIDEO', 'DOCUMENT']);
        $mediaUrl = !empty($data['media_url']) ? trim($data['media_url']) : null;

        // Construct sample text by substituting example variables into placeholders if provided
        $sampleText = $bodyText;
        if (!empty($data['example_vars'])) {
            $exParts = array_map('trim', explode(',', $data['example_vars']));
            foreach ($exParts as $idx => $val) {
                if ($val !== '') {
                    $num = $idx + 1;
                    $sampleText = str_replace("{{{$num}}}", $val, $sampleText);
                }
            }
        }

        // Replace any remaining {{N}} placeholders with sample_N so no raw brackets remain in example string
        $sampleText = preg_replace_callback('/\{\{(\d+)\}\}/', function($m) {
            return "sample_" . $m[1];
        }, $sampleText);

        $metaArray = [
            'appId' => $this->appId,
            'data' => $bodyText,
            'sampleText' => $sampleText,
            'enableSample' => true,
            'editTemplate' => false,
            'addSecurityRecommendation' => false,
            'isCPR' => false,
            'cpr' => false,
        ];

        if ($isMediaTemplate && !empty($mediaUrl)) {
            $metaArray['sampleMedia'] = $mediaUrl;
            $metaArray['mediaType'] = $templateType;
        }

        $containerMeta = json_encode($metaArray);

        $payload = [
            'elementName' => $elementName,
            'languageCode' => $data['language_code'] ?? 'en',
            'category' => strtoupper($data['category'] ?? 'UTILITY'),
            'templateType' => $templateType,
            'vertical' => $elementName,
            'content' => $bodyText,
            'example' => $sampleText,
            'containerMeta' => $containerMeta,
        ];

        if ($isMediaTemplate && !empty($mediaUrl)) {
            $payload['exampleMedia'] = $mediaUrl;
            $payload['header'] = $mediaUrl;
        } elseif (!empty($data['header_text'])) {
            $payload['header'] = $data['header_text'];
        }

        if (!empty($data['footer_text'])) {
            $payload['footer'] = $data['footer_text'];
        }

        try {
            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
                'accept' => 'application/json',
            ])->asForm()
              ->timeout(30)
              ->post($url, $payload);

            $raw = $response->json() ?? [];

            $isSuccess = $response->successful()
                || (isset($raw['status']) && in_array(strtoupper((string)$raw['status']), ['SUCCESS', 'SUBMITTED', 'PENDING', 'APPROVED']))
                || !empty($raw['template']['id'])
                || !empty($raw['id']);

            if ($isSuccess) {
                $gupshupId = (string)($raw['template']['id'] ?? $raw['id'] ?? $elementName);
                $rawStatus = strtoupper((string)($raw['template']['status'] ?? $raw['status'] ?? 'PENDING'));
                $status = ($rawStatus === 'SUCCESS' || $rawStatus === 'SUBMITTED') ? 'PENDING' : $rawStatus;

                $headerData = null;
                if ($isMediaTemplate && !empty($mediaUrl)) {
                    $headerData = [
                        'type' => $templateType,
                        'media_url' => $mediaUrl,
                        'text' => $data['header_text'] ?? null,
                    ];
                } elseif (!empty($data['header_text'])) {
                    $headerData = ['text' => $data['header_text']];
                }

                $normalized = [
                    'gupshup_template_id' => $gupshupId,
                    'app_id' => $this->appId,
                    'template_name' => $elementName,
                    'category' => strtoupper($data['category'] ?? 'UTILITY'),
                    'language' => $data['language_code'] ?? 'en',
                    'language_code' => $data['language_code'] ?? 'en',
                    'template_type' => $templateType,
                    'status' => $status,
                    'quality' => 'GREEN',
                    'header' => $headerData,
                    'media_url' => $mediaUrl,
                    'body' => $bodyText,
                    'footer' => $data['footer_text'] ?? null,
                    'buttons' => !empty($data['buttons']) ? $data['buttons'] : null,
                    'variables' => $this->extractVariables($bodyText),
                    'gupshup_response' => $raw,
                    'last_synced_at' => now(),
                ];

                return WhatsAppTemplate::updateOrCreate(
                    [
                        'gupshup_template_id' => $gupshupId,
                        'app_id' => $this->appId,
                    ],
                    $normalized
                );
            }

            // Surface precise error message from Gupshup API
            $errorMsg = $raw['message'] ?? $raw['reason'] ?? $raw['error'] ?? null;
            if (empty($errorMsg) && !empty($raw['invalidConstraintInformation'][0]['errorMessage'])) {
                $errObj = $raw['invalidConstraintInformation'][0];
                $errorMsg = "Field '{$errObj['fieldName']}': {$errObj['errorMessage']}";
            }
            if (empty($errorMsg)) {
                $errorMsg = 'Gupshup API HTTP status ' . $response->status();
            }

            Log::error('Gupshup Template Submission Error', [
                'payload' => $payload,
                'response' => $raw
            ]);

            throw new Exception("{$errorMsg}");

        } catch (Exception $e) {
            Log::error('Gupshup createTemplate Exception: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Send pre-approved Welcome WhatsApp Template to newly added client via Gupshup Template API
     * Template: welcome_to_matsya_financial_1 (ID: 2907b891-8e92-440c-a179-41df750f0e1d)
     * Params: {{1}} = Client Name, {{2}} = Client Code
     *
     * @param string $clientName
     * @param string $clientCode
     * @param string|null $destinationPhone
     * @return array
     */
    public function sendWelcomeClientMessage(string $clientName, string $clientCode, ?string $destinationPhone): array
    {
        if (empty($destinationPhone)) {
            return [
                'status' => 'skipped',
                'message' => 'Destination phone number is empty',
                'client_code' => $clientCode,
            ];
        }

        // Sanitize destination phone number (India: 10 digits -> prepend 91)
        $rawPhone = preg_replace('/[^0-9]/', '', (string)$destinationPhone);
        if (str_starts_with($rawPhone, '0') && strlen($rawPhone) === 11) {
            $rawPhone = substr($rawPhone, 1);
        }
        if (strlen($rawPhone) === 10) {
            $rawPhone = '91' . $rawPhone;
        }

        if (strlen($rawPhone) < 10) {
            Log::warning("Cannot send welcome WhatsApp: Invalid phone number '{$destinationPhone}' for client '{$clientCode}'");
            return [
                'status' => 'skipped',
                'message' => 'Invalid phone number length',
                'phone' => $destinationPhone,
                'client_code' => $clientCode,
            ];
        }

        $templateId = '2907b891-8e92-440c-a179-41df750f0e1d';
        $templateName = 'welcome_to_matsya_financial_1';

        $sourcePhone = config('services.gupshup.source_phone', env('GUPSHUP_SOURCE_PHONE', '919328282633'));
        $appName = config('services.gupshup.app_name', env('GUPSHUP_APP_NAME', 'matsyaService'));
        $apiKey = $this->apiKey;

        // Clean values for variables: {{1}} = Name, {{2}} = Client Code
        $cleanName = trim($clientName) !== '' ? trim($clientName) : 'Client';
        $cleanCode = trim($clientCode);

        $templateObj = [
            'id' => $templateId,
            'params' => [$cleanName, $cleanCode],
        ];
        $templateJson = json_encode($templateObj);

        $postParams = [
            'channel' => 'whatsapp',
            'source' => $sourcePhone,
            'destination' => $rawPhone,
            'src.name' => $appName,
            'template' => $templateJson,
        ];

        // Readable body text for logging in CRM
        $displayText = "Dear {$cleanName}, congratulations on joining us!\n\nYour Angel One Demat account has been successfully opened. 🎉\n\n📋 Your Account Details\n\n🆔 Client Code: {$cleanCode}\n🏢 Broker: Angel One\n\n🤝 What happens next?\n\n✅ Account Setup: Get assistance with your account and app setup.\n✅ Market Updates: Receive important market news and educational insights.\n✅ Portfolio Guidance: Schedule a personal portfolio review to understand your investments and financial goals.\n✅ Dedicated Support: Contact us whenever you need assistance.\n\n📲 Save our contact for quick support and important updates.\n\nWe look forward to being a part of your financial journey!";

        $requestPayload = [
            'direction' => 'auto_welcome_new_client',
            'channel' => 'whatsapp',
            'source' => $sourcePhone,
            'destination' => $rawPhone,
            'src.name' => $appName,
            'template' => $templateObj,
            'template_name' => $templateName,
            'client_code' => $cleanCode,
            'client_name' => $cleanName,
            'message' => [
                'type' => 'template',
                'text' => $displayText,
            ],
            'client_ip' => request()->ip() ?? '127.0.0.1',
            'timestamp' => now()->toIso8601String(),
        ];

        try {
            $response = Http::withHeaders([
                'Cache-Control' => 'no-cache',
                'apikey' => $apiKey,
            ])->asForm()->post('https://api.gupshup.io/wa/api/v1/template/msg', $postParams);

            $responseData = $response->json() ?? ['status' => 'submitted', 'raw_body' => $response->body()];

            // Log record in crm_whatsapp_logs table
            $logRecord = null;
            try {
                $logRecord = CrmWhatsAppLog::create([
                    'mobile_number' => $rawPhone,
                    'request' => $requestPayload,
                    'responce_send' => $responseData,
                    'whatsapp_msg_template_id' => $templateId,
                    'is_read' => 1,
                    'read_at' => now(),
                ]);
            } catch (\Exception $logEx) {
                Log::warning('Could not write welcome WhatsApp log to CrmWhatsAppLog: ' . $logEx->getMessage());
            }

            $isSuccess = $response->successful() && !isset($responseData['error']) && ($responseData['status'] ?? '') !== 'error';

            if ($isSuccess) {
                Log::info("Welcome WhatsApp sent successfully to {$cleanCode} ({$rawPhone})");
                return [
                    'status' => 'success',
                    'client_code' => $cleanCode,
                    'phone' => $rawPhone,
                    'response' => $responseData,
                    'log_id' => $logRecord ? $logRecord->id : null,
                ];
            }

            $errMsg = $responseData['message'] ?? ($responseData['reason'] ?? ($responseData['error']['message'] ?? 'Gateway rejected template message'));
            Log::warning("Welcome WhatsApp to {$cleanCode} failed: {$errMsg}", ['response' => $responseData]);

            return [
                'status' => 'failed',
                'message' => $errMsg,
                'client_code' => $cleanCode,
                'phone' => $rawPhone,
                'response' => $responseData,
                'log_id' => $logRecord ? $logRecord->id : null,
            ];
        } catch (\Exception $e) {
            Log::error("Welcome WhatsApp exception for {$cleanCode}: " . $e->getMessage());

            try {
                CrmWhatsAppLog::create([
                    'mobile_number' => $rawPhone,
                    'request' => $requestPayload,
                    'responce_send' => ['status' => 'exception', 'error' => $e->getMessage()],
                    'whatsapp_msg_template_id' => $templateId,
                    'is_read' => 1,
                    'read_at' => now(),
                ]);
            } catch (\Exception $ignored) {}

            return [
                'status' => 'failed',
                'message' => $e->getMessage(),
                'client_code' => $cleanCode,
                'phone' => $rawPhone,
            ];
        }
    }
}

