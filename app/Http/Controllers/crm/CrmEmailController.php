<?php

namespace App\Http\Controllers\crm;

use App\Http\Controllers\Controller;
use App\Models\Crm\EmailAccount;
use App\Models\Crm\EmailMessage;
use App\Models\Crm\EmailAttachment;
use App\Services\ImapService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class CrmEmailController extends Controller
{
    protected ImapService $imapService;

    public function __construct(ImapService $imapService)
    {
        $this->imapService = $imapService;
    }

    /**
     * Display Email CRM page
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $account = $user->emailAccounts()->latest()->first();

        $folder = strtoupper($request->input('folder', 'INBOX'));
        $search = trim($request->input('q', ''));
        $selectedMessageId = $request->input('message_id');

        $messagesQuery = EmailMessage::query();

        if ($account) {
            $messagesQuery->where('email_account_id', $account->id);

            // Apply Folder Filter
            switch (strtolower($folder)) {
                case 'sent':
                    $messagesQuery->where('folder', 'SENT');
                    break;
                case 'starred':
                    $messagesQuery->where('is_starred', true);
                    break;
                case 'trash':
                    $messagesQuery->where('folder', 'TRASH');
                    break;
                case 'inbox':
                default:
                    $messagesQuery->where('folder', 'INBOX');
                    break;
            }

            // Apply Search Filter
            if (!empty($search)) {
                $messagesQuery->where(function ($q) use ($search) {
                    $q->where('subject', 'like', "%{$search}%")
                      ->orWhere('snippet', 'like', "%{$search}%")
                      ->orWhere('sender', 'like', "%{$search}%")
                      ->orWhere('sender_name', 'like', "%{$search}%")
                      ->orWhere('body_text', 'like', "%{$search}%");
                });
            }

            $messages = $messagesQuery->with(['attachments'])
                ->orderBy('message_date', 'desc')
                ->paginate(20)
                ->withQueryString();

            // Folder Counters
            $counts = [
                'inbox' => EmailMessage::where('email_account_id', $account->id)->where('folder', 'INBOX')->count(),
                'sent' => EmailMessage::where('email_account_id', $account->id)->where('folder', 'SENT')->count(),
                'starred' => EmailMessage::where('email_account_id', $account->id)->where('is_starred', true)->count(),
                'trash' => EmailMessage::where('email_account_id', $account->id)->where('folder', 'TRASH')->count(),
                'unread' => EmailMessage::where('email_account_id', $account->id)->where('is_read', false)->count(),
            ];

        } else {
            $messages = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20);
            $counts = [
                'inbox' => 0, 'sent' => 0, 'starred' => 0,
                'trash' => 0, 'unread' => 0
            ];
        }

        $activeMessage = null;
        $activeSanitizedHtml = '';
        if ($selectedMessageId && $account) {
            $activeMessage = EmailMessage::where('email_account_id', $account->id)
                ->where('id', $selectedMessageId)
                ->with(['attachments'])
                ->first();

            if ($activeMessage) {
                if (empty($activeMessage->body_html) && empty($activeMessage->body_text)) {
                    $bodyData = $this->imapService->fetchMessageBody($account, $activeMessage->folder, $activeMessage->message_uid);
                    if (!empty($bodyData['body_html']) || !empty($bodyData['body_text'])) {
                        $activeMessage->body_text = $bodyData['body_text'] ?? '';
                        $activeMessage->body_html = $bodyData['body_html'] ?? '';
                        $activeMessage->snippet = mb_substr(strip_tags($bodyData['body_text'] ?: $bodyData['body_html']), 0, 150);
                    }
                }
                if (!$activeMessage->is_read) {
                    $activeMessage->is_read = true;
                }
                $activeMessage->save();
                $activeSanitizedHtml = ImapService::sanitizeHtml($activeMessage->body_html);
            }
        }

        return view('content.crm.email', compact('account', 'messages', 'folder', 'search', 'counts', 'activeMessage', 'activeSanitizedHtml'));
    }

    /**
     * AJAX Test Connection
     */
    public function testConnection(Request $request)
    {
        $validated = $request->validate([
            'imap_host' => 'required|string',
            'imap_port' => 'required|numeric',
            'imap_encryption' => 'required|string',
            'imap_username' => 'required|string',
            'imap_password' => 'required|string',
        ]);

        $res = $this->imapService->testConnection($validated);
        return response()->json($res);
    }

    /**
     * Save/Connect IMAP Account
     */
    public function connect(Request $request)
    {
        $validated = $request->validate([
            'account_name' => 'nullable|string',
            'email' => 'required|email',
            'imap_host' => 'required|string',
            'imap_port' => 'required|numeric',
            'imap_encryption' => 'required|string',
            'imap_username' => 'required|string',
            'imap_password' => 'required|string',
        ]);

        // Test connection first
        $testRes = $this->imapService->testConnection($validated);
        if (!$testRes['success']) {
            return redirect()->back()->withInput()->with('error', 'IMAP Connection Failed: ' . ($testRes['error'] ?? 'Check credentials'));
        }

        $account = EmailAccount::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'email' => $validated['email'],
            ],
            [
                'account_name' => $validated['account_name'] ?: $validated['email'],
                'imap_host' => $validated['imap_host'],
                'imap_port' => $validated['imap_port'],
                'imap_encryption' => $validated['imap_encryption'],
                'imap_username' => $validated['imap_username'],
                'imap_password' => $validated['imap_password'],
                'is_active' => true,
            ]
        );

        // Perform initial fetch
        $this->syncMessagesForAccount($account);

        return redirect()->route('crm.email.index')->with('success', "IMAP Email Account ({$account->email}) connected successfully!");
    }

    /**
     * Trigger Manual Sync
     */
    public function sync(Request $request)
    {
        $account = Auth::user()->emailAccounts()->latest()->first();

        if (!$account) {
            if ($request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => 'No connected IMAP email account found.'], 404);
            }
            return redirect()->route('crm.email.index')->with('error', 'No connected IMAP email account found.');
        }

        try {
            $count = $this->syncMessagesForAccount($account);

            if ($request->wantsJson()) {
                return response()->json(['status' => 'success', 'message' => "Synced {$count} emails successfully."]);
            }

            return redirect()->route('crm.email.index')->with('success', "Synced emails successfully.");

        } catch (\Exception $e) {
            Log::error('IMAP sync error: ' . $e->getMessage());
            if ($request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => 'Sync error: ' . $e->getMessage()], 500);
            }
            return redirect()->route('crm.email.index')->with('error', 'Sync error: ' . $e->getMessage());
        }
    }

    /**
     * Fetch message details
     */
    public function showMessage(Request $request, $id)
    {
        $account = Auth::user()->emailAccounts()->latest()->first();
        if (!$account) {
            return response()->json(['status' => 'error', 'message' => 'Account not connected.'], 404);
        }

        $message = EmailMessage::where('email_account_id', $account->id)
            ->where('id', $id)
            ->with(['attachments'])
            ->first();

        if (!$message) {
            return response()->json(['status' => 'error', 'message' => 'Message not found.'], 404);
        }

        if (empty($message->body_html) && empty($message->body_text)) {
            $bodyData = $this->imapService->fetchMessageBody($account, $message->folder, $message->message_uid);
            if (!empty($bodyData['body_html']) || !empty($bodyData['body_text'])) {
                $message->body_text = ImapService::ensureValidUtf8($bodyData['body_text'] ?? '');
                $message->body_html = ImapService::ensureValidUtf8($bodyData['body_html'] ?? '');
                $message->snippet = ImapService::ensureValidUtf8(mb_substr(strip_tags($bodyData['body_text'] ?: $bodyData['body_html']), 0, 150));
            }
        }

        if (!$message->is_read) {
            $message->is_read = true;
        }

        // Clean any potential non-utf8 fields before saving
        $message->subject = ImapService::ensureValidUtf8($message->subject);
        $message->sender_name = ImapService::ensureValidUtf8($message->sender_name);
        $message->snippet = ImapService::ensureValidUtf8($message->snippet);
        $message->body_text = ImapService::ensureValidUtf8($message->body_text);
        $message->body_html = ImapService::ensureValidUtf8($message->body_html);

        try {
            $message->save();
        } catch (\Throwable $e) {
            Log::error("Failed to save message ID {$id}: " . $e->getMessage());
        }

        $sanitizedHtml = ImapService::sanitizeHtml($message->body_html);
        $unreadCount = EmailMessage::where('email_account_id', $account->id)->where('is_read', false)->count();

        return response()->json([
            'status' => 'success',
            'message' => $message,
            'unread_count' => $unreadCount,
            'sanitized_body_html' => ImapService::ensureValidUtf8($sanitizedHtml),
        ]);
    }

    /**
     * Download attachment
     */
    public function downloadAttachment($id)
    {
        $user = Auth::user();
        $attachment = EmailAttachment::whereHas('message', function ($query) use ($user) {
            $query->whereHas('emailAccount', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            });
        })->where('id', $id)->first();

        if (!$attachment) {
            abort(404, 'Attachment not found.');
        }

        if (!empty($attachment->storage_path) && Storage::disk('public')->exists($attachment->storage_path)) {
            return Storage::disk('public')->download($attachment->storage_path, $attachment->filename);
        }

        abort(404, 'Attachment file not found in storage.');
    }

    /**
     * Disconnect/Remove account
     */
    public function disconnect(Request $request)
    {
        $account = Auth::user()->emailAccounts()->latest()->first();
        if ($account) {
            $account->delete();
        }

        return redirect()->route('crm.email.index')->with('success', 'Email account disconnected successfully.');
    }

    /**
     * Internal helper to sync messages
     */
    protected function syncMessagesForAccount(EmailAccount $account, int $limit = 30): int
    {
        $fetched = $this->imapService->fetchMessages($account, 'INBOX', $limit);
        $savedCount = 0;

        foreach ($fetched as $item) {
            $sender = ImapService::ensureValidUtf8($item['sender'] ?? '');
            $senderName = ImapService::ensureValidUtf8($item['sender_name'] ?? '');
            $recipients = ImapService::ensureValidUtf8($item['recipients'] ?? '');
            $subject = ImapService::ensureValidUtf8($item['subject'] ?? '');

            // Check if this message is already present in DB
            $existingMsg = EmailMessage::where('email_account_id', $account->id)
                ->where(function ($q) use ($item, $subject, $sender) {
                    $q->where('message_uid', (string)$item['uid'])
                      ->orWhere(function ($sub) use ($item, $subject, $sender) {
                          $sub->where('subject', $subject)
                              ->where('sender', $sender)
                              ->where('message_date', $item['message_date']);
                      });
                })->first();

            $bodyText = $item['body_text'] ?? '';
            $bodyHtml = $item['body_html'] ?? '';

            // If body is missing in fetched item, fetch it now during sync
            if (empty($bodyText) && empty($bodyHtml)) {
                $bodyData = $this->imapService->fetchMessageBody($account, $item['folder'], (string)$item['uid']);
                $bodyText = $bodyData['body_text'] ?? '';
                $bodyHtml = $bodyData['body_html'] ?? '';
            }

            $bodyText = ImapService::ensureValidUtf8($bodyText);
            $bodyHtml = ImapService::ensureValidUtf8($bodyHtml);
            $snippet = ImapService::ensureValidUtf8(!empty($item['snippet']) ? $item['snippet'] : mb_substr(strip_tags($bodyText ?: $bodyHtml), 0, 150));

            if ($existingMsg) {
                // Already in DB: Update body & snippet if they were previously empty, but do NOT re-insert duplicate row
                if (empty($existingMsg->body_text) && empty($existingMsg->body_html)) {
                    $existingMsg->body_text = $bodyText;
                    $existingMsg->body_html = $bodyHtml;
                    $existingMsg->snippet = $snippet;
                    $existingMsg->save();
                }
                continue;
            }

            // New Email: Insert into DB
            $dbMsg = EmailMessage::create([
                'email_account_id' => $account->id,
                'message_uid' => (string)$item['uid'],
                'folder' => strtoupper($item['folder']),
                'sender' => $sender,
                'sender_name' => $senderName,
                'recipients' => $recipients,
                'subject' => $subject,
                'snippet' => $snippet,
                'body_text' => $bodyText,
                'body_html' => $bodyHtml,
                'message_date' => $item['message_date'],
                'is_read' => $item['is_read'],
            ]);

            // Save attachments if any
            if (!empty($item['attachments'])) {
                foreach ($item['attachments'] as $att) {
                    if (!empty($att['content'])) {
                        $cleanFilename = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $att['filename']);
                        $path = 'email_attachments/' . $dbMsg->id . '_' . uniqid() . '_' . $cleanFilename;
                        Storage::disk('public')->put($path, $att['content']);

                        EmailAttachment::updateOrCreate(
                            [
                                'email_message_id' => $dbMsg->id,
                                'filename' => $att['filename'],
                            ],
                            [
                                'mime_type' => $att['mime_type'],
                                'size' => $att['size'],
                                'storage_path' => $path,
                            ]
                        );
                    }
                }
            }

            $savedCount++;
        }

        $account->last_synced_at = now();
        $account->save();

        return $savedCount;
    }
}
