<?php

namespace App\Services;

use App\Models\Crm\EmailAccount;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class ImapService
{
    /**
     * Test connection to IMAP server using either ext-imap or native socket
     */
    public function testConnection(array $config): array
    {
        $host = $config['imap_host'] ?? '';
        $port = intval($config['imap_port'] ?? 993);
        $encryption = strtolower($config['imap_encryption'] ?? 'ssl');
        $username = $config['imap_username'] ?? '';
        $password = $config['imap_password'] ?? '';

        if (empty($host) || empty($username) || empty($password)) {
            return ['success' => false, 'error' => 'Host, username, and password are required.'];
        }

        if (function_exists('imap_open')) {
            $flag = "/imap/{$encryption}/novalidate-cert";
            $server = "{{$host}:{$port}{$flag}}INBOX";
            $mbox = @imap_open($server, $username, $password, OP_HALFOPEN, 1);

            if ($mbox) {
                @imap_close($mbox);
                return ['success' => true, 'message' => 'IMAP connection successful!'];
            }

            $errors = imap_errors();
            $lastError = is_array($errors) ? implode('; ', $errors) : (imap_last_error() ?: 'Authentication failed.');
            return ['success' => false, 'error' => $lastError];
        } else {
            // Fallback: Native Socket Client
            return $this->testSocketConnection($host, $port, $encryption, $username, $password);
        }
    }

    /**
     * Test IMAP connection over raw SSL/TLS socket stream
     */
    protected function testSocketConnection(string $host, int $port, string $encryption, string $username, string $password): array
    {
        $prefix = ($encryption === 'ssl') ? 'ssl://' : (($encryption === 'tls') ? 'tls://' : '');
        $remote = $prefix . $host . ':' . $port;

        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ]
        ]);

        $stream = @stream_socket_client($remote, $errno, $errstr, 12, STREAM_CLIENT_CONNECT, $context);
        if (!$stream) {
            return ['success' => false, 'error' => "Cannot connect to {$host}:{$port} - {$errstr} ({$errno})"];
        }

        stream_set_timeout($stream, 10);
        $greeting = fgets($stream);

        if (!str_starts_with($greeting, '* OK')) {
            fclose($stream);
            return ['success' => false, 'error' => "Invalid IMAP server greeting: {$greeting}"];
        }

        // Send LOGIN
        $tag = 'A1';
        $cmd = "{$tag} LOGIN " . $this->escapeImapString($username) . " " . $this->escapeImapString($password) . "\r\n";
        fputs($stream, $cmd);

        $response = '';
        while (!feof($stream)) {
            $line = fgets($stream);
            $response .= $line;
            if (str_starts_with($line, "{$tag} OK")) {
                fputs($stream, "A2 LOGOUT\r\n");
                fclose($stream);
                return ['success' => true, 'message' => 'Native Socket IMAP authentication successful!'];
            }
            if (str_starts_with($line, "{$tag} NO") || str_starts_with($line, "{$tag} BAD")) {
                fputs($stream, "A2 LOGOUT\r\n");
                fclose($stream);
                return ['success' => false, 'error' => "IMAP Authentication Failed: {$line}"];
            }
        }

        fclose($stream);
        return ['success' => false, 'error' => 'Connection closed unexpectedly during authentication.'];
    }

    /**
     * Sync/Fetch messages for an EmailAccount
     */
    public function fetchMessages(EmailAccount $account, string $folder = 'INBOX', int $limit = 30): array
    {
        $config = [
            'imap_host' => $account->imap_host,
            'imap_port' => $account->imap_port,
            'imap_encryption' => $account->imap_encryption,
            'imap_username' => $account->imap_username,
            'imap_password' => $account->imap_password,
        ];

        if (function_exists('imap_open')) {
            return $this->fetchWithExtImap($account, $folder, $limit);
        } else {
            return $this->fetchWithSocketImap($account, $folder, $limit);
        }
    }

    /**
     * Fetch messages using ext-imap
     */
    protected function fetchWithExtImap(EmailAccount $account, string $folder, int $limit): array
    {
        $encryption = strtolower($account->imap_encryption ?: 'ssl');
        $flag = "/imap/{$encryption}/novalidate-cert";
        $server = "{{$account->imap_host}:{$account->imap_port}{$flag}}{$folder}";

        $mbox = @imap_open($server, $account->imap_username, $account->imap_password, 0, 1);
        if (!$mbox) {
            Log::error("Failed to open IMAP folder {$folder} for account {$account->id}: " . imap_last_error());
            return [];
        }

        $numMsgs = imap_num_msg($mbox);
        if ($numMsgs == 0) {
            @imap_close($mbox);
            return [];
        }

        $start = max(1, $numMsgs - $limit + 1);
        $fetched = [];

        for ($i = $numMsgs; $i >= $start; $i--) {
            $header = imap_headerinfo($mbox, $i);
            $uid = imap_uid($mbox, $i);

            $subject = isset($header->subject) ? self::decodeMimeHeader($header->subject) : '(No Subject)';
            $fromName = isset($header->from[0]->personal) ? self::decodeMimeHeader($header->from[0]->personal) : '';
            $fromEmail = isset($header->from[0]->mailbox) && isset($header->from[0]->host) ? ($header->from[0]->mailbox . '@' . $header->from[0]->host) : '';
            $toEmail = isset($header->to[0]->mailbox) && isset($header->to[0]->host) ? ($header->to[0]->mailbox . '@' . $header->to[0]->host) : '';
            $dateStr = isset($header->date) ? $header->date : null;
            $isUnread = (isset($header->Unseen) && $header->Unseen === 'U') || (isset($header->Recent) && $header->Recent === 'N');

            $structure = imap_fetchstructure($mbox, $i);
            $bodyText = '';
            $bodyHtml = '';
            $attachments = [];

            $this->parseExtImapStructure($mbox, $i, $structure, "", $bodyText, $bodyHtml, $attachments);

            $fetched[] = [
                'uid' => (string) $uid,
                'folder' => strtoupper($folder),
                'sender' => $fromEmail,
                'sender_name' => $fromName ?: $fromEmail,
                'recipients' => $toEmail,
                'subject' => $subject,
                'snippet' => mb_substr(strip_tags(!empty($bodyText) ? $bodyText : $bodyHtml), 0, 150),
                'body_text' => trim($bodyText),
                'body_html' => trim($bodyHtml),
                'message_date' => self::parseDate($dateStr),
                'is_read' => !$isUnread,
                'attachments' => $attachments,
            ];
        }

        @imap_close($mbox);
        return $fetched;
    }

    protected function parseExtImapStructure($mbox, $msgNum, $structure, $partNum, &$bodyText, &$bodyHtml, &$attachments)
    {
        if (!$structure) return;

        if (isset($structure->parts) && count($structure->parts) > 0) {
            foreach ($structure->parts as $index => $subPart) {
                $prefix = empty($partNum) ? ($index + 1) : ($partNum . '.' . ($index + 1));
                $this->parseExtImapStructure($mbox, $msgNum, $subPart, $prefix, $bodyText, $bodyHtml, $attachments);
            }
        } else {
            $partId = empty($partNum) ? 1 : $partNum;
            $data = imap_fetchbody($mbox, $msgNum, $partId);

            if (isset($structure->encoding)) {
                if ($structure->encoding == 3) $data = base64_decode($data);
                elseif ($structure->encoding == 4) $data = quoted_printable_decode($data);
            }

            $mimeType = 'text/plain';
            if (isset($structure->type)) {
                $primary = ['text', 'multipart', 'message', 'application', 'audio', 'image', 'video', 'other'];
                $primaryName = $primary[$structure->type] ?? 'text';
                $subName = strtolower($structure->subtype ?? 'plain');
                $mimeType = "{$primaryName}/{$subName}";
            }

            $filename = '';
            if (isset($structure->dparameters)) {
                foreach ($structure->dparameters as $param) {
                    if (strtolower($param->attribute) === 'filename') $filename = self::decodeMimeHeader($param->value);
                }
            }
            if (empty($filename) && isset($structure->parameters)) {
                foreach ($structure->parameters as $param) {
                    if (strtolower($param->attribute) === 'name') $filename = self::decodeMimeHeader($param->value);
                }
            }

            if (!empty($filename)) {
                $attachments[] = [
                    'filename' => $filename,
                    'mime_type' => $mimeType,
                    'size' => strlen($data),
                    'content' => $data,
                ];
            } else {
                if ($mimeType === 'text/plain' && empty($bodyText)) {
                    $bodyText = $data;
                } elseif ($mimeType === 'text/html' && empty($bodyHtml)) {
                    $bodyHtml = $data;
                }
            }
        }
    }

    /**
     * Fetch messages using raw socket IMAP
     */
    protected function fetchWithSocketImap(EmailAccount $account, string $folder, int $limit): array
    {
        $prefix = ($account->imap_encryption === 'ssl') ? 'ssl://' : (($account->imap_encryption === 'tls') ? 'tls://' : '');
        $remote = $prefix . $account->imap_host . ':' . $account->imap_port;

        $context = stream_context_create(['ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);
        $stream = @stream_socket_client($remote, $errno, $errstr, 12, STREAM_CLIENT_CONNECT, $context);
        if (!$stream) return [];

        stream_set_timeout($stream, 10);
        fgets($stream);

        fputs($stream, "A1 LOGIN " . $this->escapeImapString($account->imap_username) . " " . $this->escapeImapString($account->imap_password) . "\r\n");
        $this->readUntilTag($stream, "A1");

        fputs($stream, "A2 SELECT {$folder}\r\n");
        $selectResp = $this->readUntilTag($stream, "A2");

        // Parse EXISTS count
        $exists = 0;
        if (preg_match('/\* (\d+) EXISTS/i', $selectResp, $m)) {
            $exists = intval($m[1]);
        }

        if ($exists == 0) {
            fputs($stream, "A3 LOGOUT\r\n");
            fclose($stream);
            return [];
        }

        $start = max(1, $exists - $limit + 1);
        $range = "{$start}:{$exists}";

        fputs($stream, "A3 FETCH {$range} (UID BODY.PEEK[HEADER])\r\n");
        $fetchResp = $this->readUntilTag($stream, "A3");

        fputs($stream, "A4 LOGOUT\r\n");
        fclose($stream);

        return $this->parseSocketFetchResponse($fetchResp, $folder);
    }

    protected function readUntilTag($stream, string $tag): string
    {
        $output = '';
        while (!feof($stream)) {
            $line = fgets($stream);
            $output .= $line;
            if (str_starts_with($line, "{$tag} OK") || str_starts_with($line, "{$tag} NO") || str_starts_with($line, "{$tag} BAD")) {
                break;
            }
        }
        return $output;
    }

    protected function parseSocketFetchResponse(string $raw, string $folder): array
    {
        $messages = [];
        $blocks = preg_split('/\*\s+\d+\s+FETCH/i', $raw);

        foreach ($blocks as $block) {
            if (!preg_match('/UID\s+(\d+)/i', $block, $um)) continue;
            $uid = $um[1];

            $from = self::extractHeaderFromRaw($block, 'From');
            $to = self::extractHeaderFromRaw($block, 'To');
            $subject = self::extractHeaderFromRaw($block, 'Subject') ?: '(No Subject)';
            $date = self::extractHeaderFromRaw($block, 'Date');

            $senderInfo = self::parseSender(self::decodeMimeHeader($from));
            $decodedSubject = self::decodeMimeHeader($subject);

            $messages[] = [
                'uid' => $uid,
                'folder' => strtoupper($folder),
                'sender' => $senderInfo['email'],
                'sender_name' => $senderInfo['name'],
                'recipients' => self::decodeMimeHeader($to),
                'subject' => $decodedSubject,
                'snippet' => $decodedSubject,
                'body_text' => '',
                'body_html' => '',
                'message_date' => self::parseDate($date),
                'is_read' => false,
                'attachments' => [],
            ];
        }

        return array_reverse($messages);
    }

    public function fetchMessageBody(EmailAccount $account, string $folder, string $uid): array
    {
        if (function_exists('imap_open')) {
            $encryption = strtolower($account->imap_encryption ?: 'ssl');
            $flag = "/imap/{$encryption}/novalidate-cert";
            $server = "{{$account->imap_host}:{$account->imap_port}{$flag}}{$folder}";

            $mbox = @imap_open($server, $account->imap_username, $account->imap_password, 0, 1);
            if ($mbox) {
                $msgNum = imap_msgno($mbox, intval($uid));
                if ($msgNum > 0) {
                    $structure = imap_fetchstructure($mbox, $msgNum);
                    $bodyText = '';
                    $bodyHtml = '';
                    $attachments = [];
                    $this->parseExtImapStructure($mbox, $msgNum, $structure, "", $bodyText, $bodyHtml, $attachments);
                    @imap_close($mbox);
                    return [
                        'body_text' => self::ensureValidUtf8(trim($bodyText)),
                        'body_html' => self::ensureValidUtf8(trim($bodyHtml)),
                    ];
                }
                @imap_close($mbox);
            }
        }

        $prefix = ($account->imap_encryption === 'ssl') ? 'ssl://' : (($account->imap_encryption === 'tls') ? 'tls://' : '');
        $remote = $prefix . $account->imap_host . ':' . $account->imap_port;

        $context = stream_context_create(['ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);
        $stream = @stream_socket_client($remote, $errno, $errstr, 12, STREAM_CLIENT_CONNECT, $context);
        if (!$stream) return ['body_text' => '', 'body_html' => ''];

        stream_set_timeout($stream, 10);
        fgets($stream);

        fputs($stream, "A1 LOGIN " . $this->escapeImapString($account->imap_username) . " " . $this->escapeImapString($account->imap_password) . "\r\n");
        $this->readUntilTag($stream, "A1");

        fputs($stream, "A2 SELECT {$folder}\r\n");
        $this->readUntilTag($stream, "A2");

        fputs($stream, "A3 UID FETCH {$uid} (BODY.PEEK[TEXT])\r\n");
        $resp = $this->readUntilTag($stream, "A3");

        fputs($stream, "A4 LOGOUT\r\n");
        fclose($stream);

        return self::parseRawMimeBody($resp);
    }

    public static function parseRawMimeBody(string $raw): array
    {
        if (empty($raw)) {
            return ['body_text' => '', 'body_html' => ''];
        }

        // Remove IMAP socket tag and trailing closing parenthesis
        $raw = preg_replace('/A\d+\s+(OK|NO|BAD).*/i', '', $raw);
        $raw = rtrim($raw);
        if (str_ends_with($raw, ')')) {
            $raw = substr($raw, 0, -1);
        }

        $bodyText = '';
        $bodyHtml = '';

        // Check for boundary in raw block
        $boundary = null;
        if (preg_match('/boundary=["\']?([^"\';\r\n]+)["\']?/i', $raw, $m)) {
            $boundary = trim($m[1]);
        } elseif (preg_match('/^--([a-zA-Z0-9_\=\-\.]+)/m', $raw, $m)) {
            $boundary = trim($m[1]);
        }

        if ($boundary) {
            $parts = explode('--' . $boundary, $raw);
            foreach ($parts as $part) {
                $part = trim($part);
                if (empty($part) || $part === '--') continue;

                // Split headers and body of part
                $pos = strpos($part, "\r\n\r\n");
                $posLf = strpos($part, "\n\n");
                if ($pos !== false) {
                    $partHeaders = substr($part, 0, $pos);
                    $partContent = substr($part, $pos + 4);
                } elseif ($posLf !== false) {
                    $partHeaders = substr($part, 0, $posLf);
                    $partContent = substr($part, $posLf + 2);
                } else {
                    $partHeaders = '';
                    $partContent = $part;
                }

                $isHtmlPart = preg_match('/Content-Type:\s*text\/html/i', $partHeaders);
                $isTextPart = preg_match('/Content-Type:\s*text\/plain/i', $partHeaders);

                if (!$isHtmlPart && !$isTextPart) {
                    if (str_contains($partContent, '<html') || str_contains($partContent, '<table') || str_contains($partContent, '<div') || str_contains($partContent, '<p')) {
                        $isHtmlPart = true;
                    }
                }

                $encoding = '';
                if (preg_match('/Content-Transfer-Encoding:\s*([^\r\n]+)/i', $partHeaders, $em)) {
                    $encoding = strtolower(trim($em[1]));
                }

                $charset = 'UTF-8';
                if (preg_match('/charset=["\']?([^"\';\r\n]+)["\']?/i', $partHeaders, $cm)) {
                    $charset = strtoupper(trim($cm[1]));
                }

                if ($encoding === 'base64') {
                    $partContent = @base64_decode(preg_replace('/\s+/', '', $partContent)) ?: $partContent;
                } elseif ($encoding === 'quoted-printable') {
                    $partContent = quoted_printable_decode($partContent);
                } else {
                    if (str_contains($partContent, '=3D') || str_contains($partContent, "=\r\n") || str_contains($partContent, "=\n")) {
                        $partContent = quoted_printable_decode($partContent);
                    }
                }

                if (!empty($charset) && $charset !== 'UTF-8' && $charset !== 'UTF8') {
                    if (function_exists('mb_convert_encoding')) {
                        $converted = @mb_convert_encoding($partContent, 'UTF-8', $charset);
                        if ($converted !== false) $partContent = $converted;
                    } elseif (function_exists('iconv')) {
                        $converted = @iconv($charset, 'UTF-8//IGNORE', $partContent);
                        if ($converted !== false) $partContent = $converted;
                    }
                }

                $partContent = self::ensureValidUtf8($partContent);

                if ($isHtmlPart && empty($bodyHtml)) {
                    $bodyHtml = $partContent;
                } elseif ($isTextPart && empty($bodyText)) {
                    $bodyText = $partContent;
                }
            }
        }

        if (empty($bodyHtml) && empty($bodyText)) {
            $body = self::extractBodyFromRawBlock($raw);
            $decodedBody = self::decodeBodyString($body ?: $raw);
            $decodedBody = self::ensureValidUtf8($decodedBody);

            $isHtml = (str_contains($decodedBody, '<html') || str_contains($decodedBody, '<table') || str_contains($decodedBody, '<div') || str_contains($decodedBody, '<p') || str_contains($decodedBody, '<td') || str_contains($decodedBody, '<br') || str_contains($decodedBody, '<body'));

            if ($isHtml) {
                $bodyHtml = $decodedBody;
                $bodyText = strip_tags($decodedBody);
            } else {
                $bodyText = $decodedBody;
                $bodyHtml = nl2br(htmlspecialchars($decodedBody));
            }
        }

        if (empty($bodyText) && !empty($bodyHtml)) {
            $bodyText = strip_tags($bodyHtml);
        }
        if (empty($bodyHtml) && !empty($bodyText)) {
            $bodyHtml = nl2br(htmlspecialchars($bodyText));
        }

        return [
            'body_text' => self::ensureValidUtf8(trim($bodyText)),
            'body_html' => self::ensureValidUtf8(trim($bodyHtml)),
        ];
    }

    protected static function decodeBodyString(string $body): string
    {
        if (empty($body)) return '';

        // Check if quoted-printable
        if (str_contains($body, '=0A') || str_contains($body, '=3D') || str_contains($body, "=\r\n") || str_contains($body, "=\n")) {
            $body = quoted_printable_decode($body);
        }

        // Check if base64 encoded
        $cleanStr = trim(preg_replace('/\s+/', '', $body));
        if (!str_contains($body, '<html') && !str_contains($body, '<div') && preg_match('/^[a-zA-Z0-9\+\/=]+$/', $cleanStr) && (strlen($cleanStr) % 4 === 0) && strlen($cleanStr) > 20) {
            $decoded = @base64_decode($cleanStr, true);
            if ($decoded !== false && strlen($decoded) > 0) {
                $body = $decoded;
            }
        }

        return $body;
    }

    protected static function extractHeaderFromRaw(string $block, string $name): string
    {
        if (preg_match('/^' . preg_quote($name, '/') . ':\s*([^\r\n]+)/im', $block, $m)) {
            return trim($m[1]);
        }
        return '';
    }

    protected static function parseDate(?string $dateStr): Carbon
    {
        if (empty($dateStr)) {
            return now();
        }
        try {
            return Carbon::parse($dateStr);
        } catch (\Throwable $e) {
            return now();
        }
    }

    protected static function extractBodyFromRawBlock(string $block): string
    {
        $pos = strpos($block, "\r\n\r\n");
        if ($pos !== false) {
            return trim(substr($block, $pos + 4));
        }
        $posLf = strpos($block, "\n\n");
        if ($posLf !== false) {
            return trim(substr($block, $posLf + 2));
        }
        return '';
    }

    public static function ensureValidUtf8(?string $str): string
    {
        if (empty($str)) return '';
        if (function_exists('mb_scrub')) {
            return mb_scrub($str, 'UTF-8');
        }
        return @iconv('UTF-8', 'UTF-8//IGNORE', $str) ?: $str;
    }

    public static function decodeMimeHeader(string $str): string
    {
        if (empty($str)) return '';
        $decoded = $str;
        if (function_exists('mb_decode_mime_header')) {
            $decoded = mb_decode_mime_header($str);
        } elseif (function_exists('iconv_mime_decode')) {
            $decoded = iconv_mime_decode($str, 0, "UTF-8");
        }
        return self::ensureValidUtf8($decoded);
    }

    public static function parseSender(?string $from): array
    {
        if (empty($from)) return ['name' => 'Unknown Sender', 'email' => ''];
        if (preg_match('/^(.*?)\s*<([^>]+)>/', $from, $m)) {
            $name = trim($m[1], ' "\'');
            $email = trim($m[2]);
            return ['name' => !empty($name) ? self::ensureValidUtf8($name) : self::ensureValidUtf8($email), 'email' => self::ensureValidUtf8($email)];
        }
        return ['name' => self::ensureValidUtf8($from), 'email' => self::ensureValidUtf8($from)];
    }

    public static function sanitizeHtml(?string $html): string
    {
        if (empty($html)) return '';
        $html = self::ensureValidUtf8($html);
        $html = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $html);
        $html = preg_replace('/<iframe\b[^>]*>(.*?)<\/iframe>/is', '', $html);
        $html = preg_replace('/(\s+on[a-z]+=["\'][^"\']*["\'])/i', '', $html);
        $html = preg_replace('/(href=["\']javascript:[^"\']*["\'])/i', 'href="#"', $html);
        return $html;
    }

    protected function escapeImapString(string $str): string
    {
        return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $str) . '"';
    }
}
