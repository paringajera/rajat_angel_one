<?php

namespace App\Services\Gupshup;

use App\Models\Crm\WhatsAppTemplate;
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

        // Extract media url from response or containerMeta
        $mediaUrl = $tpl['media_url'] ?? $tpl['exampleMedia'] ?? null;
        if (empty($mediaUrl) && is_array($header) && !empty($header['media_url'])) {
            $mediaUrl = $header['media_url'];
        } elseif (empty($mediaUrl) && is_array($header) && !empty($header['url'])) {
            $mediaUrl = $header['url'];
        }
        if (empty($mediaUrl) && is_array($containerMeta) && !empty($containerMeta['sampleMedia'])) {
            $mediaUrl = $containerMeta['sampleMedia'];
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
}
