<?php

namespace App\Support;

/**
 * Hello Alibaug's own WhatsApp chat (not a listing's). The link opens
 * WhatsApp with a message already typed that says it came from the website
 * and which page, so chats from the site are easy to tell apart.
 */
class SiteChat
{
    public static function number(): ?string
    {
        $digits = preg_replace('/\D/', '', (string) config('app.whatsapp_chat'));

        return strlen($digits) >= 10 ? $digits : null;
    }

    public static function enabled(): bool
    {
        return self::number() !== null;
    }

    /** "+91 80102 34802" for an Indian mobile, otherwise "+<digits>". */
    public static function display(): ?string
    {
        $n = self::number();
        if ($n === null) {
            return null;
        }

        return preg_match('/^91(\d{5})(\d{5})$/', $n, $m) ? "+91 {$m[1]} {$m[2]}" : "+{$n}";
    }

    /**
     * wa.me link with the "from HelloAlibaug.com" message. The page is the
     * URL without its query string, which could hold what someone searched for.
     */
    public static function url(?string $pageUrl = null): ?string
    {
        $n = self::number();
        if ($n === null) {
            return null;
        }

        $page = $pageUrl ?? url()->current();
        $text = "Hi Hello Alibaug! I'm messaging you from HelloAlibaug.com.\n(Page: {$page})\n\n";

        return "https://wa.me/{$n}?text=" . rawurlencode($text);
    }
}
