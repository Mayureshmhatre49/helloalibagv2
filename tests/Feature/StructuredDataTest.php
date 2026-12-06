<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * JSON-LD blocks write "@context", which Laravel 12 also treats as a Blade
 * directive. The views escape it as "@@context"; these checks make sure the
 * rendered pages still carry valid schema.org JSON.
 */
class StructuredDataTest extends TestCase
{
    private function jsonLd(string $html): array
    {
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $this->assertNotEmpty($m, 'No JSON-LD block rendered');

        $data = json_decode(trim($m[1]), true);
        $this->assertIsArray($data, 'JSON-LD is not valid JSON');

        return $data;
    }

    public function test_site_schema_keeps_its_context(): void
    {
        $data = $this->jsonLd(view('partials.schema.website')->render());

        $this->assertSame('https://schema.org', $data['@context']);
    }

    public function test_schema_built_with_json_encode_keeps_its_context(): void
    {
        $html = view('partials.schema.breadcrumbs', [
            'crumbs' => [['label' => 'Home', 'url' => 'https://helloalibaug.com']],
        ])->render();

        $data = $this->jsonLd($html);

        $this->assertSame('https://schema.org', $data['@context']);
        $this->assertSame('BreadcrumbList', $data['@type']);
    }
}
