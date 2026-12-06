<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Inquiry;
use App\Models\Listing;
use App\Models\ListingViewLog;
use App\Models\Role;
use App\Models\User;
use App\Services\AdminOverview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Google Analytics (consent first, business events) and the admin Analytics page. */
class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private const GA = 'G-TEST12345';

    private function admin(): User
    {
        return User::factory()->create(['role_id' => Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin'])->id]);
    }

    private function listing(string $slug = 'stay', array $fields = []): Listing
    {
        $category = Category::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug), 'is_active' => true]);

        return Listing::create($fields + [
            'title' => 'Sea Breeze Villa', 'category_id' => $category->id, 'status' => 'approved',
            'created_by' => $this->admin()->id, 'description' => 'A lovely place in Alibaug.',
        ]);
    }

    public function test_no_tag_or_banner_without_a_measurement_id(): void
    {
        config(['services.ga4.measurement_id' => null]);

        $this->get(route('home'))->assertOk()
            ->assertDontSee('ha-consent', false)
            ->assertDontSee('googletagmanager.com/gtag', false)
            ->assertDontSee('Cookie settings');
    }

    public function test_banner_and_consent_gated_loader_when_configured(): void
    {
        config(['services.ga4.measurement_id' => self::GA]);

        $this->get(route('home'))->assertOk()
            ->assertSee('id="ha-consent"', false)
            ->assertSee('Nothing is shared until you accept.')
            ->assertSee(self::GA, false)
            ->assertSee('Cookie settings')
            // The gtag script is only injected by load(), never as a static tag.
            ->assertDontSee('<script async src="https://www.googletagmanager.com', false);
    }

    public function test_admins_are_not_tracked(): void
    {
        config(['services.ga4.measurement_id' => self::GA]);

        $this->actingAs($this->admin())->get(route('home'))->assertOk()
            ->assertDontSee('ha-consent', false);
    }

    public function test_security_policy_allows_google_analytics(): void
    {
        $csp = $this->get(route('home'))->headers->get('Content-Security-Policy');

        $this->assertStringContainsString('https://www.googletagmanager.com', $csp);
        $this->assertStringContainsString('https://*.google-analytics.com', $csp);
    }

    public function test_listing_page_sends_a_view_event_with_listing_context(): void
    {
        config(['services.ga4.measurement_id' => self::GA]);
        $listing = $this->listing();

        $this->get(route('listing.show', ['stay', $listing->slug]))->assertOk()
            ->assertSee("haTrack('view_listing'", false)
            ->assertSee('"listing_name":"Sea Breeze Villa"', false)
            ->assertSee('"listing_category":"stay"', false);
    }

    public function test_enquiry_is_sent_as_a_lead_once_without_personal_data(): void
    {
        Mail::fake();
        config(['services.ga4.measurement_id' => self::GA, 'services.turnstile.secret_key' => null]);
        $listing = $this->listing();

        $this->post(route('listing.inquiry.store', $listing), [
            'name' => 'Asha', 'email' => 'asha@example.com', 'message' => 'Is it free next weekend?', 'consent' => '1',
        ])->assertRedirect();

        $thanks = $this->get(route('listing.inquiry.thankyou', $listing))->assertOk();
        $thanks->assertSee('"generate_lead"', false)->assertSee('"method":"enquiry"', false);
        $this->assertStringNotContainsString('asha@example.com', $this->eventsJson($thanks->getContent()));

        // Sent once: the next page doesn't repeat it.
        $this->get(route('home'))->assertDontSee('"generate_lead"', false);
    }

    public function test_plan_interest_is_queued(): void
    {
        config(['services.ga4.measurement_id' => self::GA]);
        $plan = collect(\App\Models\Subscription::$plans)->filter(fn ($p) => ! $p['available'])->keys()->first();
        $this->assertNotNull($plan, 'needs at least one not-yet-available plan');

        $this->from(route('subscription.plans'))
            ->post(route('subscription.interest', $plan), ['email' => 'lead@example.com'])
            ->assertRedirect();

        $this->get(route('home'))->assertSee('"plan_interest"', false)->assertSee('"plan":"'.$plan.'"', false);
    }

    public function test_admin_analytics_page_shows_leads_and_compares_periods(): void
    {
        $listing = $this->listing();
        ListingViewLog::create(['listing_id' => $listing->id, 'viewed_on' => today(), 'views' => 40]);
        ListingViewLog::create(['listing_id' => $listing->id, 'viewed_on' => today()->subDays(10), 'views' => 10]); // previous 7-day period
        Inquiry::create(['listing_id' => $listing->id, 'name' => 'Asha', 'email' => 'a@example.com', 'message' => 'Hi']);

        $o = new AdminOverview(7);
        $leads = $o->leads();
        $this->assertSame(40, $leads['views']['value']);
        $this->assertSame(10, $leads['views']['previous']);
        $this->assertSame(300.0, (float) $leads['views']['change']);
        $this->assertSame(1, $leads['enquiries']['value']);
        $this->assertSame(2.5, $leads['rate']);
        $this->assertSame('Sea Breeze Villa', $o->topListings()[0]['listing']->title);

        $this->actingAs($this->admin())->get(route('admin.analytics', ['days' => 7]))->assertOk()
            ->assertSee('Needs your attention')
            ->assertSee('Visitors to leads')
            ->assertSee('Sea Breeze Villa')
            ->assertSee('+300%')
            ->assertSee('Revenue signals')
            ->assertSee('Google Analytics tag is off.');
    }

    public function test_analytics_page_is_admin_only_and_rejects_odd_periods(): void
    {
        $owner = User::factory()->create(['role_id' => Role::firstOrCreate(['slug' => 'owner'], ['name' => 'Owner'])->id]);
        $this->actingAs($owner)->get(route('admin.analytics'))->assertStatus(403);

        $this->actingAs($this->admin())->get(route('admin.analytics', ['days' => 5]))->assertOk()
            ->assertSee('Last 28 days');
    }

    /** The JSON array of server-queued events in the page. */
    private function eventsJson(string $html): string
    {
        preg_match('/var serverEvents = (\[.*?\]);/s', $html, $m);

        return $m[1] ?? '';
    }
}
