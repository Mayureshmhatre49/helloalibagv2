<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\ListingLead;
use App\Models\Role;
use App\Models\User;
use App\Services\AdminOverview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** First-party, cookie-free WhatsApp / call lead recording. */
class LeadRecordingTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role_id' => Role::firstOrCreate(['slug' => $role], ['name' => ucfirst($role)])->id]);
    }

    private function listing(?User $owner = null, string $status = 'approved'): Listing
    {
        $category = Category::firstOrCreate(['slug' => 'stay'], ['name' => 'Stay', 'is_active' => true]);

        return Listing::create([
            'title' => 'Sea Breeze Villa', 'category_id' => $category->id, 'status' => $status,
            'created_by' => ($owner ?? $this->user('owner'))->id, 'description' => 'A lovely place in Alibaug.',
            'phone' => '9876543210', 'whatsapp' => '9876543210',
        ]);
    }

    private function beacon(array $data, array $headers = ['Sec-Fetch-Site' => 'same-origin'])
    {
        return $this->withHeaders($headers)->post(route('leads.store'), $data);
    }

    public function test_a_tap_is_recorded_without_cookies_csrf_or_personal_data(): void
    {
        $listing = $this->listing();

        // No session or CSRF token: the beacon must still be accepted.
        $this->beacon(['listing' => $listing->id, 'method' => 'whatsapp', 'path' => '/stay/sea-breeze-villa?utm_source=x&phone=99#top'])
            ->assertNoContent();

        $lead = ListingLead::sole();
        $this->assertSame($listing->id, $lead->listing_id);
        $this->assertSame('whatsapp', $lead->method);
        $this->assertSame('/stay/sea-breeze-villa', $lead->referrer_path);
        $this->assertNotNull($lead->created_at);
        $this->assertSame(['id', 'listing_id', 'method', 'referrer_path', 'created_at'], array_keys($lead->getAttributes()));
    }

    public function test_bad_input_is_rejected(): void
    {
        $listing = $this->listing();

        $this->beacon(['listing' => $listing->id, 'method' => 'email'])->assertStatus(302);
        $this->beacon(['method' => 'call'])->assertStatus(302);
        $this->beacon(['listing' => $listing->id, 'method' => 'call', 'path' => 'https://evil.test/x'])->assertNoContent();

        $this->assertSame(1, ListingLead::count());
        $this->assertNull(ListingLead::sole()->referrer_path);
    }

    public function test_cross_site_requests_are_refused(): void
    {
        $listing = $this->listing();

        $this->beacon(['listing' => $listing->id, 'method' => 'call'], ['Sec-Fetch-Site' => 'cross-site'])->assertForbidden();
        $this->beacon(['listing' => $listing->id, 'method' => 'call'], ['Origin' => 'https://evil.test'])->assertForbidden();
        $this->beacon(['listing' => $listing->id, 'method' => 'call'], ['Origin' => rtrim(config('app.url'), '/'), 'Sec-Fetch-Site' => 'same-origin'])->assertNoContent();

        $this->assertSame(1, ListingLead::count());
    }

    public function test_unapproved_listings_admins_and_the_owner_are_not_counted(): void
    {
        $owner = $this->user('owner');
        $listing = $this->listing($owner);
        $pending = $this->listing(null, 'pending');

        $this->beacon(['listing' => $pending->id, 'method' => 'call'])->assertNoContent();
        $this->beacon(['listing' => 999999, 'method' => 'call'])->assertNoContent();
        $this->actingAs($owner);
        $this->beacon(['listing' => $listing->id, 'method' => 'call'])->assertNoContent();
        $this->actingAs($this->user('admin'));
        $this->beacon(['listing' => $listing->id, 'method' => 'whatsapp'])->assertNoContent();

        $this->assertSame(0, ListingLead::count());
    }

    public function test_repeat_taps_count_once_and_the_endpoint_is_throttled(): void
    {
        $listing = $this->listing();

        $this->beacon(['listing' => $listing->id, 'method' => 'call']);
        $this->beacon(['listing' => $listing->id, 'method' => 'call']);
        $this->beacon(['listing' => $listing->id, 'method' => 'whatsapp']);
        $this->assertSame(1, ListingLead::where('method', 'call')->count());
        $this->assertSame(1, ListingLead::where('method', 'whatsapp')->count());

        for ($i = 0; $i < 17; $i++) {
            $this->beacon(['listing' => $listing->id, 'method' => 'call']);
        }
        $this->beacon(['listing' => $listing->id, 'method' => 'call'])->assertStatus(429);
    }

    public function test_listing_page_carries_the_beacon_and_lead_ids(): void
    {
        config(['services.ga4.measurement_id' => null]);
        $listing = $this->listing();

        $this->get(route('listing.show', ['stay', $listing->slug]))->assertOk()
            ->assertSee('navigator.sendBeacon', false)
            ->assertSee('data-lead="whatsapp" data-lead-id="' . $listing->id . '"', false)
            ->assertSee('data-lead="call" data-lead-id="' . $listing->id . '"', false);
    }

    public function test_owner_dashboard_shows_last_30_days_by_method(): void
    {
        $owner = $this->user('owner');
        $mine = $this->listing($owner);
        $other = $this->listing();

        ListingLead::insert([
            ['listing_id' => $mine->id, 'method' => 'whatsapp', 'created_at' => now()->subDays(2)],
            ['listing_id' => $mine->id, 'method' => 'whatsapp', 'created_at' => now()->subDays(5)],
            ['listing_id' => $mine->id, 'method' => 'call', 'created_at' => now()->subDay()],
            ['listing_id' => $mine->id, 'method' => 'call', 'created_at' => now()->subDays(45)],
            ['listing_id' => $other->id, 'method' => 'call', 'created_at' => now()],
        ]);
        Inquiry::forceCreate(['listing_id' => $mine->id, 'name' => 'A', 'email' => 'a@example.com', 'message' => 'Hi', 'status' => 'new']);

        $response = $this->actingAs($owner)->get(route('owner.dashboard'))->assertOk()
            ->assertSee('Leads — Last 30 Days');

        $rows = $response->viewData('leadsByListing');
        $this->assertCount(1, $rows);
        $this->assertSame(['whatsapp' => 2, 'call' => 1, 'enquiry' => 1, 'total' => 4],
            collect($rows[0])->only(['whatsapp', 'call', 'enquiry', 'total'])->all());
    }

    public function test_admin_overview_counts_whatsapp_calls_and_enquiries_together(): void
    {
        $listing = $this->listing();
        ListingLead::insert([
            ['listing_id' => $listing->id, 'method' => 'whatsapp', 'created_at' => now()],
            ['listing_id' => $listing->id, 'method' => 'whatsapp', 'created_at' => now()->subDays(3)],
            ['listing_id' => $listing->id, 'method' => 'call', 'created_at' => now()],
            ['listing_id' => $listing->id, 'method' => 'call', 'created_at' => now()->subDays(40)],
        ]);
        Inquiry::forceCreate(['listing_id' => $listing->id, 'name' => 'A', 'email' => 'a@example.com', 'message' => 'Hi', 'status' => 'new']);

        $leads = (new AdminOverview(28))->leads();
        $this->assertSame(2, $leads['whatsapp']['value']);
        $this->assertSame(1, $leads['calls']['value']);
        $this->assertSame(1, $leads['calls']['previous']);
        $this->assertSame(1, $leads['enquiries']['value']);
        $this->assertSame(4, $leads['total']['value']);

        $this->actingAs($this->user('admin'))->get(route('admin.analytics'))->assertOk()
            ->assertSee('WhatsApp taps')->assertSee('Call taps')->assertSee('All leads');
    }
}
