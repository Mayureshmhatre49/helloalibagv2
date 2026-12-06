<?php

namespace Tests\Feature;

use App\Mail\ListingEnquiryForBusiness;
use App\Mail\NewInquiryMail;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Where a visitor's enquiry goes, and what the thank-you page promises. */
class InquiryRoutingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        config(['listing_invites.mailer' => 'array', 'services.turnstile.secret_key' => null]);
        Mail::fake();

        $this->admin = User::factory()->create([
            'role_id' => Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin'])->id,
        ]);
        $this->category = Category::create(['name' => 'Services', 'slug' => 'services']);
    }

    private function listing(array $attrs = []): Listing
    {
        return Listing::create($attrs + [
            'title' => 'Bhag Lake Builders', 'category_id' => $this->category->id, 'status' => 'approved',
            'created_by' => $this->admin->id, 'email' => 'office@bhaglake.in',
            'phone' => '+91 80102 34802', 'whatsapp' => '8010234802',
        ]);
    }

    private function enquire(Listing $listing)
    {
        return $this->followingRedirects()->post(route('listing.inquiry.store', $listing), [
            'name' => 'Asha Patil', 'email' => 'asha@example.com', 'phone' => '9876543210',
            'message' => 'Hello, I would like a quote for a villa project.', 'consent' => '1',
        ]);
    }

    public function test_unclaimed_listing_forwards_the_enquiry_to_the_business(): void
    {
        $listing = $this->listing();

        $this->enquire($listing)
            ->assertSee('emailed your request to')
            ->assertSee('Prefer to talk now?')
            ->assertSee('tel:+918010234802', false)
            ->assertSee('wa.me/918010234802', false);

        Mail::assertSent(ListingEnquiryForBusiness::class, function ($m) {
            $html = $m->render();

            return $m->hasTo('office@bhaglake.in')
                && $m->hasReplyTo('asha@example.com')
                && $m->hasFrom(config('listing_invites.address'))
                && str_contains($html, 'Asha Patil')
                && str_contains($html, 'Claim your listing');
        });
        // The team still hears about it.
        Mail::assertQueued(NewInquiryMail::class, fn ($m) => $m->hasTo($this->admin->email));
    }

    public function test_unclaimed_listing_without_an_email_says_the_team_will_pass_it_on(): void
    {
        $this->enquire($this->listing(['email' => null]))
            ->assertSee('The Hello Alibaug team will pass it on');

        Mail::assertNotSent(ListingEnquiryForBusiness::class);
    }

    public function test_claimed_listing_goes_only_to_its_owner(): void
    {
        $owner = User::factory()->create();

        $this->enquire($this->listing(['created_by' => $owner->id, 'is_verified' => true]))
            ->assertSee("We've passed your details straight to", false);

        Mail::assertNotSent(ListingEnquiryForBusiness::class);
        Mail::assertQueued(NewInquiryMail::class, fn ($m) => $m->hasTo($owner->email));
    }
}
