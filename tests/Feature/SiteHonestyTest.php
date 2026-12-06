<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Guide;
use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** The site only claims what it can back up, and records consent before passing on an enquiry. */
class SiteHonestyTest extends TestCase
{
    use RefreshDatabase;

    private function listing(string $categorySlug, array $fields = []): Listing
    {
        $admin = User::factory()->create(['role_id' => Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin'])->id]);
        $category = Category::firstOrCreate(['slug' => $categorySlug], ['name' => ucfirst($categorySlug), 'is_active' => true]);

        return Listing::create($fields + [
            'title' => 'Sea Breeze Villa', 'category_id' => $category->id, 'status' => 'approved',
            'created_by' => $admin->id, 'description' => 'A lovely place in Alibaug.',
        ]);
    }

    public function test_homepage_makes_no_unsupported_claims(): void
    {
        $this->listing('stay');
        Category::firstOrCreate(['slug' => 'real-estate'], ['name' => 'Real Estate', 'is_active' => true]);

        $this->get(route('home'))->assertOk()
            ->assertDontSee('#1 Local Marketplace')
            ->assertDontSee('thousands')
            ->assertDontSee('Verified land records')
            ->assertDontSee('Local legal guidance')
            ->assertSee('1 Listing');
    }

    public function test_menus_hide_empty_categories_and_guides(): void
    {
        $this->listing('stay');
        $empty = Category::firstOrCreate(['slug' => 'events'], ['name' => 'Events', 'is_active' => true]);

        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('href="' . route('category.show', 'stay') . '"', $html);
        $this->assertStringNotContainsString('href="' . route('category.show', $empty) . '"', $html);
        $this->assertStringNotContainsString('href="' . route('guides.index') . '"', $html);
        $this->assertStringNotContainsString('href="' . route('marketplace.index') . '"', $html);
        $this->get(route('guides.index'))->assertRedirect(route('blog.index'));
    }

    public function test_listing_copy_makes_no_forever_promises(): void
    {
        $this->listing('stay');

        $this->get(route('home'))->assertOk()
            ->assertDontSee('Always free to list')
            ->assertDontSee('No commission')
            ->assertSee('Stays, event venues and real estate are paid listings.');
    }

    public function test_enquiry_needs_consent_and_records_it(): void
    {
        Mail::fake();
        config(['services.turnstile.secret_key' => null]);
        $listing = $this->listing('stay');
        $form = ['name' => 'Asha', 'email' => 'asha@example.com', 'message' => 'Is it free next weekend?'];

        $this->get(route('listing.show', ['stay', $listing->slug]))
            ->assertSee('name="consent"', false)
            ->assertSee('Send my name, email, phone and message to Sea Breeze Villa');

        $this->post(route('listing.inquiry.store', $listing), $form)->assertSessionHasErrors('consent');
        $this->assertSame(0, Inquiry::count());

        $this->post(route('listing.inquiry.store', $listing), $form + ['consent' => '1'])->assertRedirect();
        $inquiry = Inquiry::first();
        $this->assertNotNull($inquiry->consented_at);
        $this->assertSame(config('legal.privacy_updated'), $inquiry->consent_version);
    }

    public function test_verified_listing_shows_when_it_was_checked(): void
    {
        $listing = $this->listing('stay', ['is_verified' => true, 'verified_at' => '2026-08-07 10:00:00']);

        $this->get(route('listing.show', ['stay', $listing->slug]))
            ->assertSee('Verified by Hello Alibaug on 7 Aug 2026')
            ->assertSee('Details last updated');
    }

    public function test_collections_use_real_listing_photos_and_skip_empty_categories(): void
    {
        $stay = $this->listing('stay');
        \App\Models\ListingImage::create(['listing_id' => $stay->id, 'path' => 'listings/1/pool.jpg', 'alt_text' => 'Pool at Sea Breeze', 'is_primary' => true, 'image_type' => 'gallery']);
        Category::firstOrCreate(['slug' => 'eat'], ['name' => 'Eat', 'is_active' => true]);

        $this->get(route('home'))->assertOk()
            ->assertSee('Villas &amp; Stays', false)
            ->assertSee('Pool at Sea Breeze')
            ->assertSee('1 place')
            ->assertDontSee('Restaurants &amp; Cafés', false)
            ->assertDontSee('Beachfront Villas')
            ->assertDontSee('Coastal Dream Homes')
            ->assertDontSee('photo-1571003123894');
    }
}
