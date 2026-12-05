<?php

namespace Tests\Feature;

use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    /**
     * Forms require a Turnstile token whenever TURNSTILE_SECRET_KEY is set,
     * so the policy must let the widget's script and iframe load — otherwise
     * sign-up, enquiries, contact and newsletter can never be submitted.
     */
    public function test_csp_allows_cloudflare_turnstile(): void
    {
        $csp = $this->get('/')->headers->get('Content-Security-Policy');

        foreach (['script-src', 'frame-src'] as $directive) {
            preg_match('/' . $directive . ' ([^;]+)/', $csp, $m);
            $this->assertStringContainsString('https://challenges.cloudflare.com', $m[1] ?? '', "{$directive} must allow Turnstile");
        }
    }
}
