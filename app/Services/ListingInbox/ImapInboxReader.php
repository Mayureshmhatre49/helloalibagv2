<?php

namespace App\Services\ListingInbox;

use Carbon\CarbonImmutable;
use RuntimeException;

/**
 * Reads the listings@ mailbox over IMAP with PHP's imap extension.
 * Opens it read-only and fetches with FT_PEEK, so nothing is marked as read
 * and the mailbox looks untouched in webmail.
 */
class ImapInboxReader implements InboxReader
{
    public function __construct(
        private string $host,
        private int $port,
        private string $username,
        private string $password,
    ) {}

    public function recent(int $days): iterable
    {
        if (! function_exists('imap_open')) {
            throw new RuntimeException('The PHP imap extension is not installed.');
        }

        $mailbox = '{' . $this->host . ':' . $this->port . '/imap/ssl}INBOX';
        $conn = @imap_open($mailbox, $this->username, $this->password, OP_READONLY, 1);
        if (! $conn) {
            throw new RuntimeException('IMAP login failed: ' . (imap_last_error() ?: 'unknown error'));
        }

        try {
            $since = date('d-M-Y', strtotime("-{$days} days"));
            foreach (imap_search($conn, 'SINCE "' . $since . '"', SE_UID) ?: [] as $uid) {
                if ($email = $this->read($conn, (int) $uid)) {
                    yield $email;
                }
            }
        } finally {
            imap_errors(); // clear notices so they aren't printed
            imap_close($conn);
        }
    }

    private function read($conn, int $uid): ?InboundEmail
    {
        $raw = imap_fetchheader($conn, $uid, FT_UID);
        $h = imap_rfc822_parse_headers($raw);
        $from = $h->from[0] ?? null;
        if (! $from || empty($from->mailbox) || empty($from->host)) {
            return null;
        }

        $messageId = trim($h->message_id ?? '', " <>\t\r\n");
        if ($messageId === '') {
            $messageId = 'uid-' . $uid . '-' . md5($raw);
        }

        preg_match_all('/<([^<>\s]+)>/', ($h->in_reply_to ?? '') . ' ' . ($h->references ?? ''), $m);

        return new InboundEmail(
            messageId: $messageId,
            from: strtolower($from->mailbox . '@' . $from->host),
            subject: $this->decodeHeader($h->subject ?? ''),
            text: $this->plainText($conn, $uid),
            referencedIds: array_values(array_unique($m[1])),
            date: isset($h->date) ? rescue(fn () => CarbonImmutable::parse($h->date), null, false) : null,
            authenticationResults: $this->authenticationResults($raw),
        );
    }

    /**
     * The topmost Authentication-Results header, i.e. the one our own mail
     * host added on receipt. Lower ones may have been written by the sender.
     */
    private function authenticationResults(string $raw): string
    {
        $unfolded = preg_replace('/\r?\n[ \t]+/', ' ', $raw);

        return preg_match('/^Authentication-Results:[ \t]*(.*)$/mi', $unfolded, $m) ? trim($m[1]) : '';
    }

    private function decodeHeader(string $value): string
    {
        $decoded = @iconv_mime_decode($value, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');

        return $decoded !== false ? $decoded : $value;
    }

    /** The text/plain body, or the text/html body with tags stripped. */
    private function plainText($conn, int $uid): string
    {
        $structure = imap_fetchstructure($conn, $uid, FT_UID);
        if (! $structure) {
            return '';
        }

        if (empty($structure->parts)) {
            $body = $this->decode(imap_body($conn, $uid, FT_UID | FT_PEEK), $structure);
            return strtolower($structure->subtype ?? '') === 'html' ? $this->htmlToText($body) : $body;
        }

        $html = null;
        foreach ($this->flatten($structure->parts) as [$section, $part]) {
            if ((int) $part->type !== TYPETEXT) {
                continue;
            }
            $subtype = strtolower($part->subtype ?? '');
            if ($subtype === 'plain') {
                return $this->decode(imap_fetchbody($conn, $uid, $section, FT_UID | FT_PEEK), $part);
            }
            if ($subtype === 'html' && $html === null) {
                $html = $this->decode(imap_fetchbody($conn, $uid, $section, FT_UID | FT_PEEK), $part);
            }
        }

        return $html !== null ? $this->htmlToText($html) : '';
    }

    /** @return array<array{0:string,1:object}> [section number, part] in order */
    private function flatten(array $parts, string $prefix = ''): array
    {
        $out = [];
        foreach ($parts as $i => $part) {
            $section = $prefix . ($i + 1);
            $out[] = [$section, $part];
            if (! empty($part->parts)) {
                array_push($out, ...$this->flatten($part->parts, $section . '.'));
            }
        }

        return $out;
    }

    private function decode(string $body, object $part): string
    {
        $body = match ((int) ($part->encoding ?? 0)) {
            ENCBASE64          => base64_decode($body) ?: '',
            ENCQUOTEDPRINTABLE => quoted_printable_decode($body),
            default            => $body,
        };

        $charset = null;
        foreach (array_merge($part->parameters ?? [], $part->dparameters ?? []) as $p) {
            if (strtolower($p->attribute) === 'charset') {
                $charset = $p->value;
            }
        }
        if ($charset && ! in_array(strtolower($charset), ['utf-8', 'utf8', 'us-ascii'], true)) {
            $converted = @mb_convert_encoding($body, 'UTF-8', $charset);
            $body = $converted !== false ? $converted : $body;
        }

        return $body;
    }

    private function htmlToText(string $html): string
    {
        // Keep quoted history recognisable: blockquotes become "> " lines.
        $html = preg_replace('#<blockquote[^>]*>.*?</blockquote>#is', "\n> [quoted]\n", $html);
        $html = preg_replace('#<(br|/p|/div)[^>]*>#i', "\n", $html);

        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
