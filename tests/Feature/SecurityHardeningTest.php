<?php

namespace Tests\Feature;

use App\Http\Middleware\TrustProxies;
use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingClaim;
use App\Models\ListingImage;
use App\Models\ListingInvite;
use App\Models\MapApiUsageLog;
use App\Models\NewsletterSubscriber;
use App\Models\Role;
use App\Models\User;
use App\Services\ListingClaimService;
use App\Services\ListingInbox\InboundEmail;
use App\Services\ListingInbox\ReplyProcessor;
use App\Services\MapApiService;
use Database\Seeders\BlogSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function role(string $slug): Role
    {
        return Role::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug)]);
    }

    private function teamListing(): Listing
    {
        $admin = User::factory()->create(['role_id' => $this->role('admin')->id, 'two_factor_enabled' => false]);

        return Listing::create([
            'title' => 'Jetty Cafe', 'category_id' => Category::firstOrCreate(['slug' => 'eat'], ['name' => 'Eat'])->id,
            'status' => 'approved', 'created_by' => $admin->id, 'email' => 'hello@jettycafe.in',
        ]);
    }

    // 1. Spoofable client IP

    private function clientIp(array $server): string
    {
        $request = Request::create('/', 'GET', server: $server);
        $ip = null;
        (new TrustProxies())->handle($request, function (Request $r) use (&$ip) {
            $ip = $r->ip();

            return response('');
        });

        return $ip;
    }

    public function test_forwarded_for_is_ignored_unless_the_proxy_is_trusted(): void
    {
        $server = ['REMOTE_ADDR' => '203.0.113.9', 'HTTP_X_FORWARDED_FOR' => '1.2.3.4'];

        config(['app.trusted_proxies' => null]);
        $this->assertSame('203.0.113.9', $this->clientIp($server));

        config(['app.trusted_proxies' => '198.51.100.0/24, 203.0.113.9']);
        $this->assertSame('1.2.3.4', $this->clientIp($server));
    }

    // 2. Login brute force

    public function test_login_locks_an_account_after_ten_failures_from_any_ips(): void
    {
        $user = User::factory()->create(['password' => 'right-password']);

        for ($i = 1; $i <= 10; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])
                ->post('/login', ['email' => strtoupper($user->email), 'password' => 'wrong']);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
            ->post('/login', ['email' => $user->email, 'password' => 'right-password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_forgot_password_is_throttled(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertStatus(302);
        }

        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertStatus(429);
    }

    // 3. Seeders

    public function test_user_creating_seeders_refuse_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        try {
            foreach ([DatabaseSeeder::class, BlogSeeder::class] as $seeder) {
                try {
                    $this->app->make($seeder)->run();
                    $this->fail("{$seeder} ran in production");
                } catch (\RuntimeException $e) {
                    $this->assertStringContainsString('production', $e->getMessage());
                }
            }
        } finally {
            $this->app['env'] = 'testing';
        }

        $this->assertSame(0, User::count());
        $this->assertStringNotContainsString('@123', file_get_contents(database_path('seeders/DatabaseSeeder.php')));
        $this->assertStringNotContainsString('@123', file_get_contents(database_path('seeders/BlogSeeder.php')));
    }

    // 4. 2FA replay

    public function test_a_two_factor_code_cannot_be_used_twice(): void
    {
        $google2fa = app('pragmarx.google2fa');
        $secret = $google2fa->generateSecretKey();
        $admin = User::factory()->create([
            'role_id' => $this->role('admin')->id, 'two_factor_enabled' => true,
            'two_factor_secret' => $secret, 'two_factor_confirmed_at' => now(),
        ]);
        $code = $google2fa->getCurrentOtp($secret);

        $this->actingAs($admin)->post(route('2fa.verify'), ['one_time_password' => $code])
            ->assertSessionHasNoErrors();
        // The 30-second time-step of the code, not just "true".
        $this->assertEqualsWithDelta(intdiv(time(), 30), (int) $admin->fresh()->two_factor_last_used_at, 1);

        $this->flushSession();
        $this->actingAs($admin->fresh())->post(route('2fa.verify'), ['one_time_password' => $code])
            ->assertSessionHasErrors('one_time_password');
    }

    // 5. Inbound email spoofing

    public function test_sender_authentication_parsing(): void
    {
        $email = fn (string $auth, string $from = 'hello@jettycafe.in') => new InboundEmail('m@x', $from, 's', 't', authenticationResults: $auth);

        $this->assertTrue($email('mx.hostinger.com; spf=pass; dmarc=pass (p=none) header.from=jettycafe.in')->senderAuthenticated());
        $this->assertTrue($email('mx.hostinger.com; dkim=pass header.d=jettycafe.in header.s=s1; dmarc=none')->senderAuthenticated());
        $this->assertTrue($email('mx; dkim=pass header.d=jettycafe.in', 'a@mail.jettycafe.in')->senderAuthenticated());
        $this->assertFalse($email('')->senderAuthenticated());
        $this->assertFalse($email('mx.hostinger.com; spf=pass; dkim=pass header.d=attacker.com; dmarc=fail header.from=jettycafe.in')->senderAuthenticated());
        $this->assertFalse($email('mx; dmarc=pass header.from=attacker.com')->senderAuthenticated());
        $this->assertFalse($email('mx; dkim=pass header.d=evil-jettycafe.in')->senderAuthenticated());
    }

    public function test_unauthenticated_removal_reply_goes_to_admin_review(): void
    {
        Mail::fake();
        $listing = $this->teamListing();
        $invite = ListingInvite::create(['listing_id' => $listing->id, 'email' => 'hello@jettycafe.in', 'sent_at' => now()]);

        $action = app(ReplyProcessor::class)->process(new InboundEmail(
            messageId: 'forged@mail.example',
            from: 'hello@jettycafe.in',
            subject: "Re: Jetty Cafe [{$invite->ref}]",
            text: 'Please remove our listing',
            referencedIds: [$invite->messageId()],
            authenticationResults: 'mx.hostinger.com; spf=fail; dkim=none; dmarc=fail header.from=jettycafe.in',
        ));

        $this->assertSame('review', $action);
        $this->assertSame('approved', $listing->fresh()->status);
    }

    public function test_invite_ref_uses_the_unambiguous_alphabet(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->assertMatchesRegularExpression('/^HA-[A-HJ-NP-Z2-9]{6}$/', ListingInvite::newRef());
        }
    }

    // 6. Claim squatting

    public function test_claims_need_a_verified_email(): void
    {
        $listing = $this->teamListing();
        $user = User::factory()->unverified()->create(['role_id' => $this->role('user')->id]);

        $this->actingAs($user)->post(route('listing.claim.store', $listing), [
            'claimant_name' => 'Asha', 'claimant_role' => 'owner', 'business_phone' => '+91 98200 12345',
            'business_email' => 'asha@jettycafe.in', 'confirm' => '1',
        ])->assertSessionHasErrors('claim');

        $this->assertSame(0, ListingClaim::count());
    }

    public function test_approving_a_claim_rejects_competing_claims(): void
    {
        Mail::fake();
        $listing = $this->teamListing();
        $service = app(ListingClaimService::class);
        $data = ['claimant_name' => 'X', 'claimant_role' => 'owner', 'business_phone' => '+91 98200 12345', 'business_email' => 'x@jettycafe.in'];

        $real = $service->submit($listing, User::factory()->create(['role_id' => $this->role('user')->id]), $data);
        $squat = $service->submit($listing, User::factory()->create(['role_id' => $this->role('user')->id]), $data);

        $this->assertTrue($service->approve($real, User::where('role_id', $this->role('admin')->id)->first()));

        $this->assertSame('approved', $real->fresh()->status);
        $this->assertSame('rejected', $squat->fresh()->status);
    }

    // 7. Newsletter

    public function test_signup_for_existing_subscriber_reveals_nothing(): void
    {
        NewsletterSubscriber::create(['email' => 'a@example.com', 'unsubscribe_token' => str_repeat('t', 64), 'confirmed_at' => now()]);

        $response = $this->post(route('newsletter.subscribe'), ['email' => 'a@example.com']);

        $response->assertCookieMissing('newsletter_subscribed')
            ->assertSessionHas('newsletter_success', 'Almost there! Check your inbox to confirm your subscription.');
    }

    public function test_unsubscribe_link_asks_before_unsubscribing(): void
    {
        $token = str_repeat('u', 64);
        NewsletterSubscriber::create(['email' => 'b@example.com', 'unsubscribe_token' => $token, 'confirmed_at' => now()]);

        $this->get(route('newsletter.unsubscribe', $token))->assertOk()->assertSee('Yes, unsubscribe me');
        $this->assertSame(1, NewsletterSubscriber::count());

        $this->post(route('newsletter.unsubscribe.confirm', $token))->assertOk()->assertSee('Unsubscribed');
        $this->assertSame(0, NewsletterSubscriber::count());
    }

    // 8. Map kill-switch

    public function test_map_load_is_counted_once_per_session(): void
    {
        $api = $this->mock(MapApiService::class);
        $api->shouldReceive('isEnabled')->andReturn(true);
        $api->shouldReceive('apiKey')->andReturn('test-key');
        $api->shouldReceive('mapId')->andReturn(null);
        $api->shouldReceive('recordHit')->once()->with(MapApiUsageLog::TYPE_MAP_LOAD);

        $this->get('/map')->assertOk();
        $this->get('/map')->assertOk();
        $this->get('/map')->assertOk();
    }

    // 9. AI writer

    public function test_ai_writer_needs_a_verified_email(): void
    {
        $owner = User::factory()->unverified()->create(['role_id' => $this->role('owner')->id]);

        $this->actingAs($owner)->postJson(route('owner.onboarding.ai-write'), ['notes' => 'x'])->assertForbidden();
    }

    // 10. Headers

    public function test_hsts_only_over_https_and_no_powered_by(): void
    {
        $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security')->assertHeaderMissing('X-Powered-By');
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    // 11. Localize images

    public function test_localize_images_saves_only_real_images(): void
    {
        Storage::fake('public');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
        Http::fake([
            'example.com/fake.jpg' => Http::response('<html><script>alert(1)</script></html>', 200, ['Content-Type' => 'image/jpeg']),
            'example.com/real.jpg' => Http::response($png, 200, ['Content-Type' => 'image/jpeg']),
        ]);
        $listing = $this->teamListing();
        $fake = ListingImage::create(['listing_id' => $listing->id, 'path' => 'https://example.com/fake.jpg']);
        $real = ListingImage::create(['listing_id' => $listing->id, 'path' => 'https://example.com/real.jpg']);

        $this->artisan('listings:localize-images');

        $this->assertSame('https://example.com/fake.jpg', $fake->fresh()->path);
        $this->assertStringEndsWith('.png', $real->fresh()->path);
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }
}
