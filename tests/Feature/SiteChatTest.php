<?php

namespace Tests\Feature;

use App\Support\SiteChat;
use Tests\TestCase;

class SiteChatTest extends TestCase
{
    public function test_link_says_it_came_from_the_website_and_which_page(): void
    {
        config(['app.whatsapp_chat' => '+91 80102 34802']);

        $url = SiteChat::url('https://helloalibaug.com/stay');
        $this->assertStringStartsWith('https://wa.me/918010234802?text=', $url);

        $text = rawurldecode(substr($url, strpos($url, '=') + 1));
        $this->assertStringContainsString('from HelloAlibaug.com', $text);
        $this->assertStringContainsString('(Page: https://helloalibaug.com/stay)', $text);
        $this->assertSame('+91 80102 34802', SiteChat::display());
    }

    public function test_button_shows_on_pages_and_never_carries_the_query_string(): void
    {
        config(['app.whatsapp_chat' => '918010234802']);

        $html = $this->get('/contact?q=my+secret+search')->assertOk()->getContent();

        $this->assertStringContainsString('aria-label="Chat with Hello Alibaug on WhatsApp"', $html);
        $this->assertStringContainsString('wa.me/918010234802?text=', $html);
        preg_match_all('#https://wa\.me/[^"]+#', $html, $links);
        $this->assertNotEmpty($links[0]);
        foreach ($links[0] as $link) {
            $this->assertStringContainsString(rawurlencode('/contact)'), $link);
            $this->assertStringNotContainsString('secret', $link);
        }
    }

    public function test_empty_number_hides_the_button(): void
    {
        config(['app.whatsapp_chat' => '']);

        $this->assertFalse(SiteChat::enabled());
        $this->get('/contact')->assertOk()->assertDontSee('wa.me/', false);
    }
}
