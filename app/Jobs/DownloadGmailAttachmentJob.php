<?php

namespace App\Jobs;

use App\Models\Crm\GmailAttachment;
use App\Services\GmailService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class DownloadGmailAttachmentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected GmailAttachment $attachment;

    public function __construct(GmailAttachment $attachment)
    {
        $this->attachment = $attachment;
    }

    public function handle(GmailService $gmailService): void
    {
        $message = $this->attachment->message;
        if (!$message) return;

        $account = $message->gmailAccount;
        if (!$account) return;

        try {
            $data = $gmailService->getAttachment($account, $message->gmail_message_id, $this->attachment->gmail_attachment_id);

            if (isset($data['data'])) {
                $fileContent = GmailService::base64UrlDecode($data['data']);
                $cleanFilename = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $this->attachment->filename);
                $storagePath = 'gmail_attachments/' . $message->id . '_' . uniqid() . '_' . $cleanFilename;

                Storage::disk('public')->put($storagePath, $fileContent);

                $this->attachment->storage_path = $storagePath;
                $this->attachment->save();

                Log::info("Downloaded attachment ID {$this->attachment->id} to {$storagePath}");
            }
        } catch (\Exception $e) {
            Log::error("Failed to download Gmail attachment ID {$this->attachment->id}: " . $e->getMessage());
            throw $e;
        }
    }
}
