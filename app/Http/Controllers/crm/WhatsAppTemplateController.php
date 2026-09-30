<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use App\Models\Crm\WhatsAppTemplate;
use App\Services\Gupshup\WhatsAppTemplateService;
use Illuminate\Http\Request;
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
        ], [
            'element_name.regex' => 'Template name must contain only lowercase letters, numbers, and underscores (e.g. order_update_v1).'
        ]);

        try {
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
}
