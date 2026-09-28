<?php

namespace App\Services;

use App\Models\Crm\GmailAccount;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Config;
use Carbon\Carbon;

class GmailService
{
    protected string $clientId;
    protected string $clientSecret;
    protected string $redirectUri;

    public function __construct()
    {
        $this->clientId = config('services.google.client_id', env('GOOGLE_CLIENT_ID', ''));
        $this->clientSecret = config('services.google.client_secret', env('GOOGLE_CLIENT_SECRET', ''));
        $this->redirectUri = config('services.google.redirect_uri', env('GOOGLE_REDIRECT_URI', ''));
    }

    /**
     * Generate Google OAuth authorization URL
     */
    public function getAuthorizationUrl(string $state): string
    {
        $params = [
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
            'response_type' => 'code',
            'scope' => 'https://www.googleapis.com/auth/gmail.readonly',
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
        ];

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
    }

    /**
     * Exchange authorization code for access and refresh tokens
     */
    public function exchangeCodeForToken(string $code): array
    {
        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'redirect_uri' => $this->redirectUri,
            'grant_type' => 'authorization_code',
        ]);

        if ($response->failed()) {
            Log::error('Gmail OAuth token exchange failed', [
                'status' => $response->status(),
                'error' => $response->json('error_description') ?? $response->body()
            ]);
            throw new \Exception('Failed to exchange authorization code: ' . ($response->json('error_description') ?? 'Unknown error'));
        }

        return $response->json();
    }

    /**
     * Refresh an expired access token using the stored refresh token
     */
    public function refreshAccessToken(GmailAccount $account): bool
    {
        $refreshToken = $account->refresh_token;

        if (empty($refreshToken)) {
            Log::error('Gmail refresh token missing for account ID: ' . $account->id);
            return false;
        }

        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'refresh_token' => $refreshToken,
            'grant_type' => 'refresh_token',
        ]);

        if ($response->failed()) {
            Log::error('Gmail token refresh error', [
                'account_id' => $account->id,
                'status' => $response->status(),
                'error' => $response->json('error_description') ?? $response->body()
            ]);
            return false;
        }

        $data = $response->json();
        $account->access_token = $data['access_token'];
        $expiresIn = $data['expires_in'] ?? 3600;
        $account->token_expires_at = Carbon::now()->addSeconds($expiresIn);
        $account->save();

        return true;
    }

    /**
     * Get a valid access token (automatically refreshing if expired)
     */
    public function getValidAccessToken(GmailAccount $account): string
    {
        if (empty($account->token_expires_at) || Carbon::now()->addSeconds(60)->greaterThanOrEqualTo($account->token_expires_at)) {
            $refreshed = $this->refreshAccessToken($account);
            if (!$refreshed) {
                throw new \Exception('Gmail access token expired and refresh failed. Please reconnect your Gmail account.');
            }
        }

        return $account->access_token;
    }

    /**
     * Fetch user profile (email address, historyId, message count) from Gmail API
     */
    public function getProfile(GmailAccount $account): array
    {
        $token = $this->getValidAccessToken($account);

        $response = Http::withToken($token)->get('https://gmail.googleapis.com/gmail/v1/users/me/profile');

        if ($response->failed()) {
            Log::error('Gmail API getProfile failed', ['account_id' => $account->id, 'status' => $response->status()]);
            throw new \Exception('Failed to fetch Gmail profile.');
        }

        return $response->json();
    }

    /**
     * List message summaries from Gmail API
     */
    public function listMessages(GmailAccount $account, array $params = []): array
    {
        $token = $this->getValidAccessToken($account);

        $queryParams = array_merge([
            'maxResults' => 20,
            'includeSpamTrash' => false,
        ], $params);

        $response = Http::withToken($token)->get('https://gmail.googleapis.com/gmail/v1/users/me/messages', $queryParams);

        if ($response->failed()) {
            Log::error('Gmail API listMessages failed', ['account_id' => $account->id, 'status' => $response->status()]);
            throw new \Exception('Failed to list Gmail messages.');
        }

        return $response->json();
    }

    /**
     * Fetch full details for a single message
     */
    public function getMessage(GmailAccount $account, string $messageId, string $format = 'full'): array
    {
        $token = $this->getValidAccessToken($account);

        $response = Http::withToken($token)->get("https://gmail.googleapis.com/gmail/v1/users/me/messages/{$messageId}", [
            'format' => $format
        ]);

        if ($response->failed()) {
            Log::error('Gmail API getMessage failed', ['message_id' => $messageId, 'status' => $response->status()]);
            throw new \Exception("Failed to fetch Gmail message {$messageId}.");
        }

        return $response->json();
    }

    /**
     * Fetch a full thread
     */
    public function getThread(GmailAccount $account, string $threadId): array
    {
        $token = $this->getValidAccessToken($account);

        $response = Http::withToken($token)->get("https://gmail.googleapis.com/gmail/v1/users/me/threads/{$threadId}");

        if ($response->failed()) {
            Log::error('Gmail API getThread failed', ['thread_id' => $threadId, 'status' => $response->status()]);
            throw new \Exception("Failed to fetch Gmail thread {$threadId}.");
        }

        return $response->json();
    }

    /**
     * Fetch an attachment body (base64url encoded data)
     */
    public function getAttachment(GmailAccount $account, string $messageId, string $attachmentId): array
    {
        $token = $this->getValidAccessToken($account);

        $response = Http::withToken($token)->get("https://gmail.googleapis.com/gmail/v1/users/me/messages/{$messageId}/attachments/{$attachmentId}");

        if ($response->failed()) {
            Log::error('Gmail API getAttachment failed', ['message_id' => $messageId, 'attachment_id' => $attachmentId]);
            throw new \Exception("Failed to fetch attachment {$attachmentId}.");
        }

        return $response->json();
    }

    /**
     * Fetch incremental change history starting from startHistoryId
     */
    public function getHistory(GmailAccount $account, string $startHistoryId, array $params = []): array
    {
        $token = $this->getValidAccessToken($account);

        $queryParams = array_merge([
            'startHistoryId' => $startHistoryId,
            'historyTypes' => 'messageAdded',
        ], $params);

        $response = Http::withToken($token)->get('https://gmail.googleapis.com/gmail/v1/users/me/history', $queryParams);

        if ($response->failed()) {
            if ($response->status() === 404) {
                // History ID expired/invalid -> caller should trigger full sync
                Log::warning('Gmail historyId expired for account: ' . $account->id);
                return ['expired' => true];
            }
            Log::error('Gmail API getHistory failed', ['account_id' => $account->id, 'status' => $response->status()]);
            throw new \Exception('Failed to fetch Gmail history.');
        }

        return $response->json();
    }

    /**
     * Revoke OAuth token with Google
     */
    public function revokeToken(string $token): bool
    {
        if (empty($token)) return true;

        try {
            $response = Http::asForm()->post('https://oauth2.googleapis.com/revoke', [
                'token' => $token
            ]);
            return $response->successful();
        } catch (\Exception $e) {
            Log::warning('Failed to revoke Google OAuth token: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Helper to decode Base64Url string format used by Gmail API
     */
    public static function base64UrlDecode(string $data): string
    {
        $data = strtr($data, '-_', '+/');
        $padding = strlen($data) % 4;
        if ($padding > 0) {
            $data .= str_repeat('=', 4 - $padding);
        }
        return base64_decode($data) ?: '';
    }

    /**
     * Extract header value from headers array
     */
    public static function getHeaderValue(array $headers, string $name): ?string
    {
        foreach ($headers as $header) {
            if (isset($header['name']) && strtolower($header['name']) === strtolower($name)) {
                return $header['value'];
            }
        }
        return null;
    }

    /**
     * Parse sender string e.g. "John Doe <john@example.com>" into ['name' => 'John Doe', 'email' => 'john@example.com']
     */
    public static function parseSender(?string $from): array
    {
        if (empty($from)) {
            return ['name' => 'Unknown Sender', 'email' => ''];
        }

        if (preg_match('/^(.*?)\s*<([^>]+)>/', $from, $matches)) {
            $name = trim($matches[1], ' "\'');
            $email = trim($matches[2]);
            return [
                'name' => !empty($name) ? $name : $email,
                'email' => $email
            ];
        }

        return [
            'name' => $from,
            'email' => $from
        ];
    }

    /**
     * Parse complete message payload structure recursively to extract text body, HTML body, and attachments metadata
     */
    public function parseMessagePayload(array $payload): array
    {
        $bodyText = '';
        $bodyHtml = '';
        $attachments = [];

        $this->extractParts($payload, $bodyText, $bodyHtml, $attachments);

        return [
            'body_text' => trim($bodyText),
            'body_html' => trim($bodyHtml),
            'attachments' => $attachments,
        ];
    }

    /**
     * Recursive helper to extract MIME parts
     */
    protected function extractParts(array $part, string &$bodyText, string &$bodyHtml, array &$attachments): void
    {
        $mimeType = strtolower($part['mimeType'] ?? '');
        $filename = $part['filename'] ?? '';
        $body = $part['body'] ?? [];

        // Check if part is an attachment
        if (!empty($filename) || !empty($body['attachmentId'])) {
            $attachments[] = [
                'attachment_id' => $body['attachmentId'] ?? null,
                'filename' => !empty($filename) ? $filename : 'attachment',
                'mime_type' => $mimeType ?: 'application/octet-stream',
                'size' => $body['size'] ?? 0,
            ];
        } else {
            if ($mimeType === 'text/plain' && !empty($body['data'])) {
                $bodyText .= self::base64UrlDecode($body['data']);
            } elseif ($mimeType === 'text/html' && !empty($body['data'])) {
                $bodyHtml .= self::base64UrlDecode($body['data']);
            }
        }

        if (!empty($part['parts']) && is_array($part['parts'])) {
            foreach ($part['parts'] as $subPart) {
                $this->extractParts($subPart, $bodyText, $bodyHtml, $attachments);
            }
        }
    }

    /**
     * Sanitize HTML email body to prevent XSS attacks while keeping formatting safe
     */
    public static function sanitizeHtml(?string $html): string
    {
        if (empty($html)) return '';

        // Remove script tags and contents
        $html = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $html);
        // Remove style tags (optional, keep inline styles safely or strip if needed)
        $html = preg_replace('/<iframe\b[^>]*>(.*?)<\/iframe>/is', '', $html);
        $html = preg_replace('/<object\b[^>]*>(.*?)<\/object>/is', '', $html);
        $html = preg_replace('/<embed\b[^>]*>(.*?)<\/embed>/is', '', $html);

        // Strip inline event attributes (e.g., onclick=, onload=)
        $html = preg_replace('/(\s+on[a-z]+=["\'][^"\']*["\'])/i', '', $html);
        $html = preg_replace('/(href=["\']javascript:[^"\']*["\'])/i', 'href="#"', $html);

        return $html;
    }
}
