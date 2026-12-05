<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingAttribute;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstagramEmbedTest extends TestCase
{
    use RefreshDatabase;

    private Listing $listing;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->create(['role_id' => Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin'])->id]);
        $this->listing = Listing::create([
            'title' => 'Jetty Cafe', 'category_id' => Category::create(['name' => 'Eat', 'slug' => 'eat'])->id,
            'status' => 'approved', 'created_by' => $admin->id,
        ]);
    }

    private function setPosts(string $value): void
    {
        ListingAttribute::create(['listing_id' => $this->listing->id, 'attribute_key' => 'instagram_posts', 'attribute_value' => $value]);
    }

    public function test_only_valid_instagram_links_become_embeds(): void
    {
        $this->setPosts(implode("\n", [
            'https://www.instagram.com/p/DTIWu7KjYrW/',
            'https://instagram.com/somecafe/reel/DSRl1kTCXpJ/?igsh=abc',
            'https://www.instagram.com/p/DTIWu7KjYrW/',              // duplicate
            'https://evil.example.com/p/ABCDEFG/',                     // wrong host
            'javascript:alert(1)',                                     // not a URL we accept
            'https://www.instagram.com/p/x"onload="alert(1)/',         // injection attempt
        ]));

        $embeds = $this->listing->fresh()->instagramEmbeds();

        $this->assertSame(['DTIWu7KjYrW', 'DSRl1kTCXpJ'], array_column($embeds, 'code'));
        $this->assertSame('https://www.instagram.com/reel/DSRl1kTCXpJ/embed/captioned/', $embeds[1]['embed']);
    }

    public function test_embeds_replace_the_empty_photo_placeholder(): void
    {
        $page = route('listing.show', ['eat', $this->listing->slug]);

        $this->get($page)->assertOk()->assertSee('No photos yet');

        $this->setPosts('https://www.instagram.com/p/DTIWu7KjYrW/');

        $this->get($page)->assertOk()
            ->assertDontSee('No photos yet')
            ->assertSee('https://www.instagram.com/p/DTIWu7KjYrW/embed/captioned/', false)
            ->assertSee('Photos from Instagram');
    }

    public function test_csp_allows_instagram_frames(): void
    {
        $csp = $this->get(route('listing.show', ['eat', $this->listing->slug]))->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('https://www.instagram.com', $csp);
    }
}
