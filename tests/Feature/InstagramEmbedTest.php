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

    public function test_eat_page_shows_posts_below_about_and_direct_contact_only(): void
    {
        $this->listing->update(['phone' => '+91 97692 06677', 'description' => 'A seaside restaurant at the jetty.']);
        $this->setPosts('https://www.instagram.com/p/DTIWu7KjYrW/');

        $html = $this->get(route('listing.show', ['eat', $this->listing->slug]))->assertOk()
            ->assertDontSee('Make a Reservation')
            ->assertDontSee('Reserve Table')
            ->assertDontSee(route('listing.inquiry.store', $this->listing), false)
            ->assertSee('Contact the restaurant')
            ->assertSee('href="tel:+919769206677"', false)
            ->getContent();

        // Instagram posts sit after the "About" section, not at the top of the page.
        $this->assertGreaterThan(strpos($html, 'About the restaurant'), strpos($html, 'Photos from Instagram'));
    }

    public function test_listing_columns_stretch_full_width_on_mobile(): void
    {
        // A flex column with items-start sizes each child to its content, so a
        // wide child (the Instagram scroller) pushed the whole page off-screen
        // on phones. Alignment may only kick in at the lg breakpoint.
        $this->setPosts('https://www.instagram.com/p/DTIWu7KjYrW/');

        $this->get(route('listing.show', ['eat', $this->listing->slug]))->assertOk()
            ->assertSee('flex flex-col lg:flex-row gap-10 lg:items-start', false)
            ->assertDontSee('lg:flex-row gap-10 items-start', false);
    }

    public function test_csp_allows_instagram_frames(): void
    {
        $csp = $this->get(route('listing.show', ['eat', $this->listing->slug]))->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('https://www.instagram.com', $csp);
    }
}
