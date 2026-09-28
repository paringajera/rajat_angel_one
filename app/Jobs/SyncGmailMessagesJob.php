<?php

namespace App\Jobs;

use App\Models\Crm\GmailAccount;
use App\Models\Crm\GmailThread;
use App\Models\Crm\GmailMessage;
use App\Models\Crm\GmailAttachment;
use App\Services\GmailService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class SyncGmailMessagesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected GmailAccount $account;
    protected int $maxMessages;

    public function __construct(GmailAccount $account, int $maxMessages = 100)
    {
        $this->account = $account;
        $this->maxMessages = $maxMessages;
    }

    public function handle(GmailService $gmailService): void
    {
        Log::info("Gmail sync started for account ID: {$this->account->id} ({$this->account->google_email})");

        try {
            // Update user profile and historyId
            $profile = $gmailService->getProfile($this->account);
            if (isset($profile['historyId'])) {
                $this->account->history_id = $profile['historyId'];
            }

            $pageToken = null;
            $totalProcessed = 0;
            $maxPerPage = 25;

            do {
                $params = [
                    'maxResults' => min($maxPerPage, $this->maxMessages - $totalProcessed),
                ];
                if ($pageToken) {
                    $params['pageToken'] = $pageToken;
                }

                $list = $gmailService->listMessages($this->account, $params);
                $messages = $list['messages'] ?? [];
                $pageToken = $list['nextPageToken'] ?? null;

                foreach ($messages as $msgSummary) {
                    $messageId = $msgSummary['id'];
                    $threadId = $msgSummary['threadId'];

                    try {
                        $fullMsg = $gmailService->getMessage($this->account, $messageId, 'full');
                        $payload = $fullMsg['payload'] ?? [];
                        $headers = $payload['headers'] ?? [];
                        $labelIds = $fullMsg['labelIds'] ?? [];
                        $snippet = $fullMsg['snippet'] ?? '';
                        $internalDate = $fullMsg['internalDate'] ?? null;

                        $from = GmailService::getHeaderValue($headers, 'From');
                        $to = GmailService::getHeaderValue($headers, 'To');
                        $cc = GmailService::getHeaderValue($headers, 'Cc');
                        $bcc = GmailService::getHeaderValue($headers, 'Bcc');
                        $subject = GmailService::getHeaderValue($headers, 'Subject') ?? '(No Subject)';
                        $dateStr = GmailService::getHeaderValue($headers, 'Date');

                        $senderInfo = GmailService::parseSender($from);
                        $messageDate = $dateStr ? Carbon::parse($dateStr) : ($internalDate ? Carbon::createFromTimestampMs($internalDate) : now());

                        $parsedPayload = $gmailService->parseMessagePayload($payload);

                        // Upsert Thread
                        GmailThread::updateOrCreate(
                            [
                                'gmail_account_id' => $this->account->id,
                                'gmail_thread_id' => $threadId,
                            ],
                            [
                                'subject' => $subject,
                                'snippet' => $snippet,
                                'last_message_at' => $messageDate,
                            ]
                        );

                        // Upsert Message
                        $dbMessage = GmailMessage::updateOrCreate(
                            [
                                'gmail_message_id' => $messageId,
                            ],
                            [
                                'gmail_account_id' => $this->account->id,
                                'gmail_thread_id' => $threadId,
                                'sender' => $senderInfo['email'],
                                'sender_name' => $senderInfo['name'],
                                'recipients' => $to,
                                'cc' => $cc,
                                'bcc' => $bcc,
                                'subject' => $subject,
                                'body_text' => $parsedPayload['body_text'],
                                'body_html' => $parsedPayload['body_html'],
                                'snippet' => $snippet,
                                'message_date' => $messageDate,
                                'is_read' => !in_array('UNREAD', $labelIds),
                                'label_ids' => $labelIds,
                                'internal_date' => $internalDate,
                            ]
                        );

                        // Upsert Attachment Metadata
                        foreach ($parsedPayload['attachments'] as $att) {
                            if (!empty($att['attachment_id'])) {
                                GmailAttachment::updateOrCreate(
                                    [
                                        'gmail_message_id' => $dbMessage->id,
                                        'gmail_attachment_id' => $att['attachment_id'],
                                    ],
                                    [
                                        'filename' => $att['filename'],
                                        'mime_type' => $att['mime_type'],
                                        'size' => $att['size'],
                                    ]
                                );
                            }
                        }

                        $totalProcessed++;

                    } catch (\Exception $e) {
                        Log::error("Error processing message {$messageId}: " . $e->getMessage());
                    }

                    if ($totalProcessed >= $this->maxMessages) {
                        break 2;
                    }
                }

            } while (!empty($pageToken) && $totalProcessed < $this->maxMessages);

            $this->account->last_synced_at = now();
            $this->account->save();

            Log::info("Gmail sync completed for account ID: {$this->account->id}. Processed {$totalProcessed} messages.");

        } catch (\Exception $e) {
            Log::error("Gmail sync failed for account ID {$this->account->id}: " . $e->getMessage());
            throw $e;
        }
    }
}
