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

class SyncGmailHistoryJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected GmailAccount $account;

    public function __construct(GmailAccount $account)
    {
        $this->account = $account;
    }

    public function handle(GmailService $gmailService): void
    {
        if (empty($this->account->history_id)) {
            // Fall back to full sync if history_id is missing
            SyncGmailMessagesJob::dispatchSync($this->account, 50);
            return;
        }

        try {
            $history = $gmailService->getHistory($this->account, $this->account->history_id);

            if (isset($history['expired']) && $history['expired'] === true) {
                Log::warning("History ID expired for Gmail account {$this->account->id}. Performing incremental resync.");
                SyncGmailMessagesJob::dispatchSync($this->account, 50);
                return;
            }

            $historyRecords = $history['history'] ?? [];
            $newHistoryId = $history['historyId'] ?? $this->account->history_id;
            $processedCount = 0;

            foreach ($historyRecords as $record) {
                if (isset($record['messagesAdded']) && is_array($record['messagesAdded'])) {
                    foreach ($record['messagesAdded'] as $msgAdded) {
                        $messageId = $msgAdded['message']['id'] ?? null;
                        if ($messageId) {
                            try {
                                $fullMsg = $gmailService->getMessage($this->account, $messageId, 'full');
                                $payload = $fullMsg['payload'] ?? [];
                                $headers = $payload['headers'] ?? [];
                                $labelIds = $fullMsg['labelIds'] ?? [];
                                $snippet = $fullMsg['snippet'] ?? '';
                                $internalDate = $fullMsg['internalDate'] ?? null;
                                $threadId = $fullMsg['threadId'] ?? '';

                                $from = GmailService::getHeaderValue($headers, 'From');
                                $to = GmailService::getHeaderValue($headers, 'To');
                                $cc = GmailService::getHeaderValue($headers, 'Cc');
                                $bcc = GmailService::getHeaderValue($headers, 'Bcc');
                                $subject = GmailService::getHeaderValue($headers, 'Subject') ?? '(No Subject)';
                                $dateStr = GmailService::getHeaderValue($headers, 'Date');

                                $senderInfo = GmailService::parseSender($from);
                                $messageDate = $dateStr ? Carbon::parse($dateStr) : ($internalDate ? Carbon::createFromTimestampMs($internalDate) : now());

                                $parsedPayload = $gmailService->parseMessagePayload($payload);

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

                                $processedCount++;

                            } catch (\Exception $e) {
                                Log::error("History sync error processing message {$messageId}: " . $e->getMessage());
                            }
                        }
                    }
                }
            }

            $this->account->history_id = $newHistoryId;
            $this->account->last_synced_at = now();
            $this->account->save();

            Log::info("Incremental history sync completed for account {$this->account->id}. Processed {$processedCount} new messages.");

        } catch (\Exception $e) {
            Log::error("Incremental history sync failed for account {$this->account->id}: " . $e->getMessage());
            throw $e;
        }
    }
}
