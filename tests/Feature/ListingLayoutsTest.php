<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\ListingAttribute;
use App\Models\Role;
use App\Models\User;
use App\Support\ListingHours;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Each kind of listing gets the facts, sections and action people expect (docs/listing-layouts.md). */
class ListingLayoutsTest extends TestCase
{
    use RefreshDatabase;

    private function listing(string $slug, array $attrs, array $fields = []): Listing
    {
        $admin = User::factory()->create(['role_id' => Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin'])->id]);
        $category = Category::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug)]);
        $listing = Listing::create($fields + [
            'title' => 'Sea Breeze ' . $slug, 'category_id' => $category->id, 'status' => 'approved',
            'created_by' => $admin->id, 'description' => 'A lovely place in Alibaug.',
            'phone' => '+91 98200 11111', 'whatsapp' => '9820011111',
        ]);
        foreach ($attrs as $k => $v) {
            ListingAttribute::create(['listing_id' => $listing->id, 'attribute_key' => $k, 'attribute_value' => $v]);
        }

        return $listing;
    }

    private function page(Listing $listing)
    {
        return $this->get(route('listing.show', [$listing->category->slug, $listing->slug]))->assertOk();
    }

    public function test_stay_shows_who_fits_and_asks_for_dates(): void
    {
        $l = $this->listing('stay', ['property_type' => 'villa', 'bedrooms' => '4', 'bathrooms' => '4', 'max_guests' => '12', 'check_in' => '14:00'], ['price' => 25000]);

        $this->page($l)
            ->assertSee('Up to 12 guests')->assertSee('4 bedrooms')->assertSee('Stay rules')->assertSee('From 2:00 PM')
            ->assertSee('per night')->assertSee('Check availability')->assertSee('Check-out')
            ->assertSee('Is+it+available+on+my+dates', false);
    }

    public function test_eat_shows_status_cost_and_directions_without_a_booking_form(): void
    {
        $l = $this->listing('eat', ['cuisine' => 'malvani', 'avg_cost_for_two' => '1200', 'food_type' => 'veg', 'opens_at' => '00:00', 'closes_at' => '23:59', 'reservation_policy' => 'recommended']);

        $this->page($l)
            ->assertSee('Malvani')->assertSee('₹1,200 for two')->assertSee('Pure Veg')->assertSee('Open now')
            ->assertSee('Get Directions')->assertSee('Contact the restaurant')
            ->assertSee('Booking ahead is recommended')
            ->assertDontSee('Check availability');
    }

    public function test_events_shows_capacity_and_checks_the_date(): void
    {
        $l = $this->listing('events', ['event_type' => 'wedding', 'max_capacity' => '400', 'venue_type' => 'outdoor', 'catering' => 'external']);

        $this->page($l)
            ->assertSee('Weddings')->assertSee('Up to 400 guests')->assertSee('Outside caterers allowed')
            ->assertSee('Venue details')->assertSee('Event date')->assertSee('Expected guests')
            ->assertSee('How many guests can');
    }

    public function test_explore_shows_duration_price_per_person_and_things_to_know(): void
    {
        $l = $this->listing('explore', ['activity_type' => 'water_sports', 'duration' => '2 hours', 'difficulty' => 'easy'], ['price' => 800]);

        $this->page($l)
            ->assertSee('2 hours')->assertSee('Easy, all ages')->assertSee('₹800 per person')
            ->assertSee('Things to know')->assertSee('June to September')->assertSee('Meeting point')
            ->assertSee('Request to book');
    }

    public function test_services_put_reviews_before_the_description(): void
    {
        $l = $this->listing('services', ['service_type' => 'chef', 'coverage_area' => 'Alibaug and Nagaon', 'availability' => 'daily']);

        $html = $this->page($l)
            ->assertSee('Private Chef')->assertSee('Alibaug and Nagaon')->assertSee('Get a quote')
            ->getContent();

        $this->assertLessThan(strpos($html, 'About this service'), strpos($html, 'id="guest-reviews"'));
    }

    public function test_unclaimed_listing_faq_does_not_claim_the_owner_keeps_it_updated(): void
    {
        $l = $this->listing('stay', []);

        $this->page($l)
            ->assertSee('has not claimed it yet')
            ->assertDontSee('kept up to date by the host')
            ->assertDontSee('within 24 hours');
    }

    public function test_event_enquiry_accepts_a_large_guest_count(): void
    {
        Mail::fake();
        config(['services.turnstile.secret_key' => null]);
        $l = $this->listing('events', ['event_type' => 'wedding']);

        $this->post(route('listing.inquiry.store', $l), [
            'name' => 'Asha', 'email' => 'asha@example.com', 'message' => 'Wedding for our family in February.',
            'check_in' => now()->addMonth()->toDateString(), 'guests' => 350, 'consent' => '1',
        ])->assertRedirect();

        $this->assertSame(350, (int) Inquiry::first()->guests);
    }

    public function test_short_name_drops_locality_and_tagline(): void
    {
        $this->assertSame('LandsWorthy Advisory', \App\Support\ListingName::short('LandsWorthy Advisory, Dhokawade'));
        $this->assertSame('Hestia Smart Interiors', \App\Support\ListingName::short('Hestia Smart Interiors - Turnkey villa interiors'));
        $this->assertSame('Casa Frangipani Alibaug', \App\Support\ListingName::short('Casa Frangipani Alibaug | 6-Bedroom Villa'));
        $this->assertSame('Sea-View Cafe', \App\Support\ListingName::short('Sea-View Cafe'));
    }

    public function test_opening_hours_status_handles_late_closing_and_closed_days(): void
    {
        $sat = Carbon::parse('2026-12-05 00:30', 'Asia/Kolkata'); // Saturday, just after midnight

        $this->assertTrue(ListingHours::status('18:00', '01:00', [], $sat)['open']);
        $this->assertFalse(ListingHours::status('11:00', '23:00', [], $sat)['open']);
        $this->assertSame('Closed today', ListingHours::status('11:00', '23:00', ['sat'], $sat)['text']);
        $this->assertSame('10:00 AM – 7:00 PM', ListingHours::range('10:00', '19:00'));
    }
}
