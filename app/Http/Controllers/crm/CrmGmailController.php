<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use App\Models\Crm\GmailAccount;
use App\Models\Crm\GmailMessage;
use App\Models\Crm\GmailAttachment;
use App\Services\GmailService;
use App\Jobs\SyncGmailMessagesJob;
use App\Jobs\SyncGmailHistoryJob;
use App\Jobs\DownloadGmailAttachmentJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Carbon\Carbon;

class CrmGmailController extends Controller
{
    protected GmailService $gmailService;

    public function __construct(GmailService $gmailService)
    {
        $this->gmailService = $gmailService;
    }

    /**
     * Display Gmail CRM page
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $account = $user->gmailAccounts()->latest()->first();

        $folder = strtolower($request->input('folder', 'inbox'));
        $search = trim($request->input('q', ''));
        $selectedMessageId = $request->input('message_id');

        $messagesQuery = GmailMessage::query();

        if ($account) {
            $messagesQuery->where('gmail_account_id', $account->id);

            // Apply Folder Filter
            switch ($folder) {
                case 'sent':
                    $messagesQuery->where(function ($q) {
                        $q->whereJsonContains('label_ids', 'SENT')
                          ->orWhere('sender', 'like', '%' . $this->getAccountEmail() . '%');
                    });
                    break;
                case 'draft':
                    $messagesQuery->whereJsonContains('label_ids', 'DRAFT');
                    break;
                case 'starred':
                    $messagesQuery->whereJsonContains('label_ids', 'STARRED');
                    break;
                case 'spam':
                    $messagesQuery->whereJsonContains('label_ids', 'SPAM');
                    break;
                case 'trash':
                    $messagesQuery->whereJsonContains('label_ids', 'TRASH');
                    break;
                case 'inbox':
                default:
                    $messagesQuery->where(function ($q) {
                        $q->whereJsonContains('label_ids', 'INBOX')
                          ->orWhereNull('label_ids');
                    });
                    break;
            }

            // Apply Search Filter (Supports search syntax: from:, to:, subject:, has:attachment or plain query)
            if (!empty($search)) {
                if (str_contains($search, ':')) {
                    $parts = explode(':', $search, 2);
                    $key = strtolower(trim($parts[0]));
                    $val = trim($parts[1]);

                    if ($key === 'from') {
                        $messagesQuery->where(function($q) use ($val) {
                            $q->where('sender', 'like', "%{$val}%")
                              ->orWhere('sender_name', 'like', "%{$val}%");
                        });
                    } elseif ($key === 'to') {
                        $messagesQuery->where('recipients', 'like', "%{$val}%");
                    } elseif ($key === 'subject') {
                        $messagesQuery->where('subject', 'like', "%{$val}%");
                    } elseif ($key === 'has' && strtolower($val) === 'attachment') {
                        $messagesQuery->has('attachments');
                    } else {
                        $messagesQuery->where(function ($q) use ($search) {
                            $q->where('subject', 'like', "%{$search}%")
                              ->orWhere('snippet', 'like', "%{$search}%")
                              ->orWhere('sender', 'like', "%{$search}%")
                              ->orWhere('sender_name', 'like', "%{$search}%");
                        });
                    }
                } else {
                    $messagesQuery->where(function ($q) use ($search) {
                        $q->where('subject', 'like', "%{$search}%")
                          ->orWhere('snippet', 'like', "%{$search}%")
                          ->orWhere('sender', 'like', "%{$search}%")
                          ->orWhere('sender_name', 'like', "%{$search}%")
                          ->orWhere('body_text', 'like', "%{$search}%");
                    });
                }
            }

            $messages = $messagesQuery->with(['attachments'])
                ->orderBy('message_date', 'desc')
                ->paginate(20)
                ->withQueryString();

            // Folder Counters
            $counts = [
                'inbox' => GmailMessage::where('gmail_account_id', $account->id)->whereJsonContains('label_ids', 'INBOX')->count(),
                'sent' => GmailMessage::where('gmail_account_id', $account->id)->whereJsonContains('label_ids', 'SENT')->count(),
                'draft' => GmailMessage::where('gmail_account_id', $account->id)->whereJsonContains('label_ids', 'DRAFT')->count(),
                'starred' => GmailMessage::where('gmail_account_id', $account->id)->whereJsonContains('label_ids', 'STARRED')->count(),
                'spam' => GmailMessage::where('gmail_account_id', $account->id)->whereJsonContains('label_ids', 'SPAM')->count(),
                'trash' => GmailMessage::where('gmail_account_id', $account->id)->whereJsonContains('label_ids', 'TRASH')->count(),
                'unread' => GmailMessage::where('gmail_account_id', $account->id)->where('is_read', false)->count(),
            ];

        } else {
            $messages = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20);
            $counts = [
                'inbox' => 0, 'sent' => 0, 'draft' => 0,
                'starred' => 0, 'spam' => 0, 'trash' => 0, 'unread' => 0
            ];
        }

        $activeMessage = null;
        if ($selectedMessageId && $account) {
            $activeMessage = GmailMessage::where('gmail_account_id', $account->id)
                ->where('id', $selectedMessageId)
                ->with(['attachments'])
                ->first();

            if ($activeMessage && !$activeMessage->is_read) {
                $activeMessage->is_read = true;
                $activeMessage->save();
            }
        }

        return view('content.crm.gmail', compact('account', 'messages', 'folder', 'search', 'counts', 'activeMessage'));
    }

    /**
     * Start Google OAuth Flow
     */
    public function connect()
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $state = Str::random(40);
        session(['google_oauth_state' => $state]);

        $authUrl = $this->gmailService->getAuthorizationUrl($state);

        return redirect()->away($authUrl);
    }

    /**
     * Handle Google OAuth Callback
     */
    public function callback(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        // Handle user cancellation / error
        if ($request->has('error')) {
            Log::warning('Google OAuth callback returned error: ' . $request->input('error'));
            return redirect()->route('crm.gmail.index')->with('error', 'Google authorization request was cancelled or denied.');
        }

        // Validate state token
        $storedState = session('google_oauth_state');
        $receivedState = $request->input('state');

        if (empty($storedState) || $storedState !== $receivedState) {
            Log::error('Invalid Google OAuth state parameter');
            return redirect()->route('crm.gmail.index')->with('error', 'Invalid OAuth state validation failed.');
        }

        session()->forget('google_oauth_state');

        $code = $request->input('code');
        if (empty($code)) {
            return redirect()->route('crm.gmail.index')->with('error', 'Missing authorization code from Google.');
        }

        try {
            $tokens = $this->gmailService->exchangeCodeForToken($code);

            // Fetch Google Profile
            $tempAccount = new GmailAccount([
                'access_token' => $tokens['access_token'],
                'token_expires_at' => Carbon::now()->addSeconds($tokens['expires_in'] ?? 3600),
            ]);

            $profile = $this->gmailService->getProfile($tempAccount);
            $googleEmail = $profile['emailAddress'] ?? null;

            if (empty($googleEmail)) {
                throw new \Exception('Failed to retrieve email address from Google profile.');
            }

            // Find or create account
            $account = GmailAccount::where('user_id', Auth::id())
                ->where('google_email', $googleEmail)
                ->first();

            if (!$account) {
                $account = new GmailAccount();
                $account->user_id = Auth::id();
                $account->google_email = $googleEmail;
            }

            $account->access_token = $tokens['access_token'];
            if (!empty($tokens['refresh_token'])) {
                $account->refresh_token = $tokens['refresh_token'];
            }
            $account->token_expires_at = Carbon::now()->addSeconds($tokens['expires_in'] ?? 3600);
            $account->google_user_id = $googleEmail;
            $account->history_id = $profile['historyId'] ?? null;
            $account->save();

            // Trigger initial sync synchronously or via job
            try {
                SyncGmailMessagesJob::dispatchSync($account, 50);
            } catch (\Exception $e) {
                Log::error('Initial sync error: ' . $e->getMessage());
            }

            return redirect()->route('crm.gmail.index')->with('success', "Gmail account ({$googleEmail}) connected successfully!");

        } catch (\Exception $e) {
            Log::error('Gmail OAuth callback exception: ' . $e->getMessage());
            return redirect()->route('crm.gmail.index')->with('error', 'Failed to connect Gmail: ' . $e->getMessage());
        }
    }

    /**
     * Trigger manual sync (Incremental or Full)
     */
    public function sync(Request $request)
    {
        $account = Auth::user()->gmailAccounts()->latest()->first();

        if (!$account) {
            if ($request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => 'No connected Gmail account found.'], 404);
            }
            return redirect()->route('crm.gmail.index')->with('error', 'No connected Gmail account found.');
        }

        try {
            if (!empty($account->history_id)) {
                SyncGmailHistoryJob::dispatchSync($account);
            } else {
                SyncGmailMessagesJob::dispatchSync($account, 50);
            }

            if ($request->wantsJson()) {
                return response()->json(['status' => 'success', 'message' => 'Gmail synchronization completed successfully.']);
            }

            return redirect()->route('crm.gmail.index')->with('success', 'Gmail synchronization completed successfully.');

        } catch (\Exception $e) {
            Log::error('Gmail manual sync failed: ' . $e->getMessage());
            if ($request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => 'Synchronization failed: ' . $e->getMessage()], 500);
            }
            return redirect()->route('crm.gmail.index')->with('error', 'Synchronization failed: ' . $e->getMessage());
        }
    }

    /**
     * Fetch message detail via AJAX or view
     */
    public function showMessage(Request $request, $id)
    {
        $account = Auth::user()->gmailAccounts()->latest()->first();
        if (!$account) {
            return response()->json(['status' => 'error', 'message' => 'Account not connected.'], 404);
        }

        $message = GmailMessage::where('gmail_account_id', $account->id)
            ->where('id', $id)
            ->with(['attachments'])
            ->first();

        if (!$message) {
            return response()->json(['status' => 'error', 'message' => 'Message not found.'], 404);
        }

        if (!$message->is_read) {
            $message->is_read = true;
            $message->save();
        }

        // Fetch other messages in the same thread if available
        $threadMessages = GmailMessage::where('gmail_account_id', $account->id)
            ->where('gmail_thread_id', $message->gmail_thread_id)
            ->orderBy('message_date', 'asc')
            ->with(['attachments'])
            ->get();

        $sanitizedHtml = GmailService::sanitizeHtml($message->body_html);

        return response()->json([
            'status' => 'success',
            'message' => $message,
            'sanitized_body_html' => $sanitizedHtml,
            'thread_messages' => $threadMessages,
        ]);
    }

    /**
     * Download attachment
     */
    public function downloadAttachment($id)
    {
        $user = Auth::user();
        $attachment = GmailAttachment::whereHas('message', function ($query) use ($user) {
            $query->whereHas('gmailAccount', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            });
        })->where('id', $id)->first();

        if (!$attachment) {
            abort(404, 'Attachment not found or access denied.');
        }

        if (empty($attachment->storage_path) || !Storage::disk('public')->exists($attachment->storage_path)) {
            // Download attachment from Gmail API
            DownloadGmailAttachmentJob::dispatchSync($attachment);
            $attachment->refresh();
        }

        if (empty($attachment->storage_path) || !Storage::disk('public')->exists($attachment->storage_path)) {
            abort(500, 'Failed to retrieve attachment file from storage.');
        }

        return Storage::disk('public')->download($attachment->storage_path, $attachment->filename);
    }

    /**
     * Disconnect connected Gmail account
     */
    public function disconnect(Request $request)
    {
        $account = Auth::user()->gmailAccounts()->latest()->first();

        if ($account) {
            try {
                if (!empty($account->access_token)) {
                    $this->gmailService->revokeToken($account->access_token);
                }
            } catch (\Exception $e) {
                Log::warning('Revoke token failed during disconnect: ' . $e->getMessage());
            }

            // Delete local records
            $account->delete();
        }

        return redirect()->route('crm.gmail.index')->with('success', 'Gmail account disconnected successfully.');
    }

    protected function getAccountEmail(): string
    {
        $account = Auth::user()->gmailAccounts()->latest()->first();
        return $account ? $account->google_email : '';
    }
}
