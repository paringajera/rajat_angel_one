<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use App\Models\Crm\WhatsAppTemplate;
use App\Models\Crm\CrmWhatsAppLog;
use App\Services\Gupshup\WhatsAppTemplateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class WhatsAppTemplateController extends Controller
{
    protected WhatsAppTemplateService $templateService;

    public function __construct(WhatsAppTemplateService $templateService)
    {
        $this->templateService = $templateService;
    }

    /**
     * Display listing of WhatsApp templates with filters & sync status
     */
    public function index(Request $request)
    {
        $query = WhatsAppTemplate::query();

        // Search filter
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('template_name', 'like', "%{$search}%")
                  ->orWhere('gupshup_template_id', 'like', "%{$search}%")
                  ->orWhere('body', 'like', "%{$search}%");
            });
        }

        // Status filter
        if ($request->filled('status')) {
            $query->where('status', strtoupper($request->status));
        }

        // Category filter
        if ($request->filled('category')) {
            $query->where('category', strtoupper($request->category));
        }

        // Summary metrics
        $totalCount = WhatsAppTemplate::count();
        $approvedCount = WhatsAppTemplate::where('status', 'APPROVED')->count();
        $pendingCount = WhatsAppTemplate::whereIn('status', ['PENDING', 'SUBMITTED', 'IN_REVIEW'])->count();
        $rejectedCount = WhatsAppTemplate::where('status', 'REJECTED')->count();
        $rawLastSynced = WhatsAppTemplate::max('last_synced_at');
        $lastSyncedAt = $rawLastSynced ? \Illuminate\Support\Carbon::parse($rawLastSynced) : null;

        $templates = $query->orderBy('created_at', 'desc')->paginate(15)->withQueryString();

        $gupshupConfig = [
            'api_key' => config('services.gupshup.api_key', env('GUPSHUP_API_KEY', '')),
            'app_id' => config('services.gupshup.app_id', env('GUPSHUP_APP_ID', '')),
            'source_phone' => config('services.gupshup.source_phone', env('GUPSHUP_SOURCE_PHONE', '')),
            'app_name' => config('services.gupshup.app_name', env('GUPSHUP_APP_NAME', '')),
        ];

        return view('content.crm.whatsapp-templates.index', compact(
            'templates',
            'totalCount',
            'approvedCount',
            'pendingCount',
            'rejectedCount',
            'lastSyncedAt',
            'gupshupConfig'
        ));
    }

    /**
     * Display details of a specific WhatsApp template
     */
    public function show(Request $request, $id)
    {
        $template = WhatsAppTemplate::where('id', $id)
            ->orWhere('gupshup_template_id', $id)
            ->firstOrFail();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'template' => $template,
                'badge_class' => $template->status_badge_class,
                'variables' => $template->variable_list,
            ]);
        }

        return view('content.crm.whatsapp-templates.show', compact('template'));
    }

    /**
     * Synchronize all templates from Gupshup API
     */
    public function sync(Request $request)
    {
        try {
            $result = $this->templateService->syncTemplates();

            $msg = "Successfully synchronized {$result['synced_count']} WhatsApp templates from Gupshup!";

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'success',
                    'message' => $msg,
                    'data' => $result,
                ]);
            }

            return redirect()->back()->with('success', $msg);

        } catch (Exception $e) {
            Log::error('WhatsApp Template Sync Controller Error: ' . $e->getMessage());

            $errorMsg = 'Unable to synchronize WhatsApp templates. Please check Gupshup API configuration.';

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $errorMsg,
                ], 500);
            }

            return redirect()->back()->with('error', $errorMsg);
        }
    }

    /**
     * Synchronize a single template from Gupshup API
     */
    public function syncOne(Request $request, $id)
    {
        try {
            $template = WhatsAppTemplate::where('id', $id)
                ->orWhere('gupshup_template_id', $id)
                ->first();

            $gupshupId = $template ? $template->gupshup_template_id : $id;

            $updatedTemplate = $this->templateService->syncTemplate($gupshupId);

            $msg = "Template '{$updatedTemplate->template_name}' synced successfully!";

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'success',
                    'message' => $msg,
                    'template' => $updatedTemplate,
                ]);
            }

            return redirect()->back()->with('success', $msg);

        } catch (Exception $e) {
            Log::error("WhatsApp Single Template Sync Error ($id): " . $e->getMessage());

            $errorMsg = 'Failed to sync single template from Gupshup.';

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $errorMsg,
                ], 500);
            }

            return redirect()->back()->with('error', $errorMsg);
        }
    }

    /**
     * Submit new WhatsApp template to Gupshup API for Meta approval
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'element_name' => 'required|string|max:512|regex:/^[a-z0-9_]+$/',
            'category' => 'required|string|in:UTILITY,MARKETING,AUTHENTICATION',
            'language_code' => 'required|string|max:10',
            'template_type' => 'required|string|in:TEXT,IMAGE,VIDEO,DOCUMENT,LOCATION',
            'body_text' => 'required|string',
            'header_text' => 'nullable|string|max:512',
            'footer_text' => 'nullable|string|max:512',
            'example_vars' => 'nullable|string',
            'sample_media_file' => 'nullable|file|mimes:jpeg,png,jpg,webp,gif,mp4,pdf|max:10240',
            'sample_media_url' => 'nullable|url|max:1024',
        ], [
            'element_name.regex' => 'Template name must contain only lowercase letters, numbers, and underscores (e.g. order_update_v1).'
        ]);

        try {
            $mediaUrl = null;
            if ($request->hasFile('sample_media_file')) {
                $path = $request->file('sample_media_file')->store('whatsapp/templates', 'public');
                $mediaUrl = url('storage/' . $path);
            } elseif ($request->filled('sample_media_url')) {
                $mediaUrl = trim($request->sample_media_url);
            }

            $templateType = strtoupper($validated['template_type']);
            if (in_array($templateType, ['IMAGE', 'VIDEO', 'DOCUMENT']) && empty($mediaUrl)) {
                $errMsg = "Please provide a Sample Media file or URL for {$templateType} templates.";
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['status' => 'error', 'message' => $errMsg], 422);
                }
                return redirect()->back()->withInput()->with('error', $errMsg);
            }

            $validated['media_url'] = $mediaUrl;

            $template = $this->templateService->createTemplate($validated);

            $msg = "Template '{$template->template_name}' submitted to Gupshup for approval successfully!";

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'success',
                    'message' => $msg,
                    'template' => $template,
                ]);
            }

            return redirect()->route('crm.whatsapp.templates.index')->with('success', $msg);

        } catch (Exception $e) {
            Log::error('Template submission controller error: ' . $e->getMessage());

            $errorMsg = 'Failed to submit template to Gupshup: ' . $e->getMessage();

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $errorMsg,
                ], 422);
            }

            return redirect()->back()->withInput()->with('error', $errorMsg);
        }
    }

    /**
     * Send test WhatsApp template message to a single mobile number
     */
    public function sendTest(Request $request)
    {
        $request->validate([
            'phone' => 'required|string',
            'template_id' => 'required',
            'params' => 'nullable',
        ]);

        $apiKey = config('services.gupshup.api_key', env('GUPSHUP_API_KEY', 'sk_2481c74218e347b8ac4a2a48552574f3'));
        $sourcePhone = config('services.gupshup.source_phone', env('GUPSHUP_SOURCE_PHONE', '919328282633'));
        $appName = config('services.gupshup.app_name', env('GUPSHUP_APP_NAME', 'matsyaService'));

        // Format destination phone number to E.164 without leading plus
        $rawPhone = preg_replace('/[^0-9]/', '', $request->phone);
        if (strlen($rawPhone) === 10) {
            $rawPhone = '91' . $rawPhone;
        }

        if (strlen($rawPhone) < 10) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid mobile number. Please provide a valid 10-digit mobile number with or without country code.'
            ], 422);
        }

        $templateInput = trim($request->template_id);
        $template = WhatsAppTemplate::where('id', $templateInput)
            ->orWhere('gupshup_template_id', $templateInput)
            ->orWhere('template_name', $templateInput)
            ->first();

        $gupshupId = $template ? $template->gupshup_template_id : $templateInput;

        // Process variable parameters
        $params = $request->input('params', []);
        if (is_string($params)) {
            $decoded = json_decode($params, true);
            $params = is_array($decoded) ? $decoded : ($params !== '' ? [$params] : []);
        }

        // Clean params array into ordered list of string values
        $orderedParams = [];
        if (is_array($params)) {
            ksort($params);
            foreach ($params as $val) {
                $orderedParams[] = (string) $val;
            }
        }

        $templateObj = [
            'id' => $gupshupId,
            'params' => $orderedParams,
        ];
        $templateJson = json_encode($templateObj);

        // Media support
        $mediaUrl = $request->input('media_url')
            ?: ($template->media_url ?? ($template->header['media_url'] ?? ($template->header['url'] ?? null)));

        // Fallback: check gupshup_response if mediaUrl is still empty
        if (empty($mediaUrl) && $template && !empty($template->gupshup_response)) {
            $rawGup = $template->gupshup_response;
            $cMeta = $rawGup['containerMeta'] ?? null;
            if (is_string($cMeta)) {
                $cMeta = json_decode($cMeta, true);
            }
            if (is_array($cMeta) && !empty($cMeta['mediaUrl'])) {
                $mediaUrl = $cMeta['mediaUrl'];
            }
            if (empty($mediaUrl) && !empty($rawGup['meta'])) {
                $mMeta = $rawGup['meta'];
                if (is_string($mMeta)) {
                    $mMeta = json_decode($mMeta, true);
                }
                if (is_array($mMeta) && !empty($mMeta['mediaUrl'])) {
                    $mediaUrl = $mMeta['mediaUrl'];
                }
            }
        }

        $templateType = strtoupper($request->input('template_type') ?: ($template->template_type ?? 'TEXT'));
        $isMedia = in_array($templateType, ['IMAGE', 'VIDEO', 'DOCUMENT']) && !empty($mediaUrl);

        if ($templateType === 'IMAGE' && empty($mediaUrl)) {
            return response()->json([
                'status' => 'error',
                'message' => 'This is an approved IMAGE template. Meta WhatsApp requires an Image URL or uploaded photo before sending. Please select or upload an image before sending test message.',
            ], 422);
        }

        $postParams = [
            'channel' => 'whatsapp',
            'source' => $sourcePhone,
            'destination' => $rawPhone,
            'src.name' => $appName,
            'template' => $templateJson,
        ];

        $testDisplayText = '';
        if (!empty($template->header) && !empty($template->header['text'])) {
            $testDisplayText .= $template->header['text'] . "\n\n";
        }
        $testDisplayText .= ($template->body ?? '');
        if (!empty($template->footer)) {
            $testDisplayText .= "\n\n" . $template->footer;
        }
        foreach (array_values($cleanParams) as $idx => $val) {
            $num = $idx + 1;
            $testDisplayText = str_replace("{{{$num}}}", (string) $val, $testDisplayText);
        }
        $testDisplayText = trim($testDisplayText) ?: ($template->body ?? $template->template_name);

        $messagePayload = [
            'type' => $isMedia ? strtolower($templateType) : 'template',
            'text' => $testDisplayText,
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
            'direction' => 'test_send',
            'channel' => 'whatsapp',
            'source' => $sourcePhone,
            'destination' => $rawPhone,
            'src.name' => $appName,
            'template' => $templateObj,
            'media_url' => $mediaUrl,
            'media_type' => $isMedia ? strtolower($templateType) : null,
            'message' => $messagePayload,
            'text' => $testDisplayText,
            'client_ip' => $request->ip(),
            'timestamp' => now()->toIso8601String(),
        ];

        try {
            $response = Http::withHeaders([
                'Cache-Control' => 'no-cache',
                'apikey' => $apiKey,
            ])->asForm()->post('https://api.gupshup.io/wa/api/v1/template/msg', $postParams);

            $responseData = $response->json() ?? ['status' => 'submitted', 'raw_body' => $response->body()];

            // Log entry in crm_whatsapp_logs
            $logRecord = null;
            try {
                $logRecord = CrmWhatsAppLog::create([
                    'mobile_number' => $rawPhone,
                    'request' => $requestPayload,
                    'responce_send' => $responseData,
                    'whatsapp_msg_template_id' => $gupshupId,
                ]);
            } catch (Exception $logEx) {
                Log::warning('Could not write test send to CrmWhatsAppLog: ' . $logEx->getMessage());
            }

            if ($response->successful() && !isset($responseData['error']) && ($responseData['status'] ?? '') !== 'error') {
                $msgId = $responseData['messageId'] ?? ($responseData['response']['id'] ?? 'Sent');
                return response()->json([
                    'status' => 'success',
                    'message' => "Test template message sent successfully to +{$rawPhone}!",
                    'message_id' => $msgId,
                    'response' => $responseData,
                    'log_id' => $logRecord ? $logRecord->id : null,
                ]);
            } else {
                $err = $responseData['message'] ?? ($responseData['reason'] ?? ($responseData['error']['message'] ?? ($responseData['raw_body'] ?? 'Gateway returned an error')));
                return response()->json([
                    'status' => 'error',
                    'message' => "Gupshup Gateway Error: {$err}",
                    'response' => $responseData,
                ], 422);
            }

        } catch (Exception $e) {
            Log::error('Test Template Send Error: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Exception occurred while sending test template: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update template media / image attachment
     */
    public function updateMedia(Request $request, $id)
    {
        $request->validate([
            'media_file' => 'nullable|file|mimes:jpeg,png,jpg,webp,gif|max:10240',
            'media_url' => 'nullable|url|max:2048',
            'template_type' => 'nullable|string|in:IMAGE,VIDEO,DOCUMENT,TEXT',
        ]);

        $template = WhatsAppTemplate::where('id', $id)
            ->orWhere('gupshup_template_id', $id)
            ->firstOrFail();

        $mediaUrl = null;
        if ($request->hasFile('media_file')) {
            $path = $request->file('media_file')->store('whatsapp/templates', 'public');
            $mediaUrl = url('storage/' . $path);
        } elseif ($request->filled('media_url')) {
            $mediaUrl = trim($request->media_url);
        }

        if (empty($mediaUrl)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Please select an image file to upload or enter a valid image URL.',
            ], 422);
        }

        $type = strtoupper($request->input('template_type', $template->template_type ?: 'IMAGE'));
        if ($type === 'TEXT') {
            $type = 'IMAGE';
        }

        $template->media_url = $mediaUrl;
        $template->template_type = $type;
        $header = is_array($template->header) ? $template->header : [];
        $header['type'] = $type;
        $header['media_url'] = $mediaUrl;
        $header['url'] = $mediaUrl;
        $template->header = $header;
        $template->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Template image updated successfully! It will now be sent automatically.',
            'media_url' => $mediaUrl,
            'template_type' => $type,
            'template' => $template,
        ]);
    }
}
