<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SocialLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_links_to_both_social_pages_in_footer_and_schema(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $blocks);
        $org = collect($blocks[1])
            ->flatMap(fn ($json) => json_decode($json, true)['@graph'] ?? [])
            ->firstWhere('@type', 'Organization');

        foreach (['https://www.instagram.com/helloalibaug/', 'https://www.facebook.com/profile.php?id=61596934786917'] as $url) {
            $this->assertStringContainsString('<a href="' . $url . '"', $html);
            $this->assertContains($url, $org['sameAs'] ?? []);
        }
    }
}
