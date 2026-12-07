<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The card WhatsApp, Facebook and others show when a link is shared. */
class LinkPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_preview_image_exists_and_suits_whatsapp(): void
    {
        $file = public_path('images/og-default.jpg');
        $this->assertFileExists($file);

        [$width, $height, $type] = getimagesize($file);
        $this->assertSame([1200, 630, IMAGETYPE_JPEG], [$width, $height, $type]);
        $this->assertLessThan(300 * 1024, filesize($file), 'WhatsApp can skip larger images');
    }

    public function test_pages_without_their_own_image_use_the_default_with_its_size(): void
    {
        foreach (['/', '/contact'] as $path) {
            $this->get($path)->assertOk()
                ->assertSee('<meta property="og:image" content="' . asset('images/og-default.jpg') . '">', false)
                ->assertSee('<meta property="og:image:width" content="1200">', false)
                ->assertSee('<meta property="og:image:height" content="630">', false);
        }
    }
}
