<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\Google\GoogleAnalyticsData;
use App\Services\Google\SearchConsoleData;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use phpseclib3\Crypt\RSA;
use Tests\TestCase;

/** GA4 Data API and Search Console numbers on the admin Analytics page, with Google faked. */
class GoogleDataTest extends TestCase
{
    use RefreshDatabase;

    private string $keyFile;
    private string $publicKey;

    protected function setUp(): void
    {
        parent::setUp();

        $private = RSA::createKey(1024);
        $this->publicKey = $private->getPublicKey()->toString('PKCS8');
        $this->keyFile = tempnam(sys_get_temp_dir(), 'gsa');
        file_put_contents($this->keyFile, json_encode([
            'type' => 'service_account',
            'client_email' => 'reports@hello-alibaug.iam.gserviceaccount.com',
            'private_key' => $private->toString('PKCS8'),
            'token_uri' => 'https://oauth2.googleapis.com/token',
        ]));

        config([
            'services.google_data.credentials' => $this->keyFile,
            'services.google_data.ga4_property_id' => '567535044',
            'services.google_data.search_console_site' => 'sc-domain:helloalibaug.com',
        ]);
        Cache::flush();
    }

    protected function tearDown(): void
    {
        @unlink($this->keyFile);
        parent::tearDown();
    }

    private function admin(): User
    {
        return User::factory()->create(['role_id' => Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin'])->id]);
    }

    /** A GA4 runReport response shaped like Google's. */
    private function gaReport(array $dims, array $metrics, array $rows): array
    {
        return [
            'dimensionHeaders' => array_map(fn ($d) => ['name' => $d], $dims),
            'metricHeaders' => array_map(fn ($m) => ['name' => $m, 'type' => 'TYPE_INTEGER'], $metrics),
            'rows' => array_map(fn ($r) => [
                'dimensionValues' => array_map(fn ($v) => ['value' => $v], $r[0]),
                'metricValues' => array_map(fn ($v) => ['value' => (string) $v], $r[1]),
            ], $rows),
        ];
    }

    private function fakeGoogle(): void
    {
        Http::fake(function (Request $request) {
            $url = $request->url();
            $body = $request->data();

            if (str_starts_with($url, 'https://oauth2.googleapis.com/token')) {
                return Http::response(['access_token' => 'test-token', 'expires_in' => 3600]);
            }

            if (str_contains($url, 'analyticsdata.googleapis.com')) {
                $dim = $body['dimensions'][0]['name'] ?? null;
                $metrics = array_column($body['metrics'], 'name');

                if ($dim === 'customEvent:listing_name') {
                    // Not registered in GA yet: Google answers 400.
                    return Http::response(['error' => ['message' => 'Field customEvent:listing_name is not a valid dimension.']], 400);
                }

                return Http::response(match ($dim) {
                    null => $this->gaReport(['dateRange'], $metrics, [
                        [['current'], [120, 90, 150, 600, 0.62, 18000]],
                        [['previous'], [80, 60, 100, 400, 0.55, 9000]],
                    ]),
                    'eventName' => $this->gaReport(['eventName', 'dateRange'], $metrics, [
                        [['generate_lead', 'current'], [9]],
                        [['generate_lead', 'previous'], [3]],
                        [['view_listing', 'current'], [210]],
                    ]),
                    'date' => $this->gaReport(['date'], $metrics, [[[now('Asia/Kolkata')->format('Ymd')], [12, 15]]]),
                    'sessionDefaultChannelGroup' => $this->gaReport([$dim], $metrics, [[['Organic Search'], [70]], [['Direct'], [40]]]),
                    'sessionSource' => $this->gaReport([$dim], $metrics, [[['google'], [70]]]),
                    'pagePath' => $this->gaReport([$dim], $metrics, [[['/stay/sea-breeze-villa'], [88, 40]]]),
                    'deviceCategory' => $this->gaReport([$dim], $metrics, [[['mobile'], [95]], [['desktop'], [25]]]),
                    'city' => $this->gaReport([$dim], $metrics, [[['Mumbai'], [60]], [['Pune'], [20]]]),
                    'customEvent:method' => $this->gaReport([$dim], $metrics, [[['whatsapp'], [6]], [['call'], [3]]]),
                });
            }

            if (str_contains($url, 'searchconsole.googleapis.com')) {
                $dim = $body['dimensions'][0] ?? null;
                $isPrevious = $body['startDate'] < now('Asia/Kolkata')->subDays(27)->toDateString();

                return Http::response(['rows' => match ($dim) {
                    null => [['clicks' => $isPrevious ? 20 : 30, 'impressions' => $isPrevious ? 1000 : 1500, 'ctr' => 0.02, 'position' => $isPrevious ? 14.2 : 11.37]],
                    'date' => [['keys' => [now('Asia/Kolkata')->toDateString()], 'clicks' => 2, 'impressions' => 90, 'ctr' => 0.02, 'position' => 10]],
                    'query' => [['keys' => ['villa in alibaug with pool'], 'clicks' => 7, 'impressions' => 300, 'ctr' => 0.023, 'position' => 8.44]],
                    'page' => [['keys' => ['https://helloalibaug.com/stay/sea-breeze-villa'], 'clicks' => 9, 'impressions' => 400, 'ctr' => 0.0225, 'position' => 9.1]],
                }]);
            }

            return Http::response([], 404);
        });
    }

    public function test_the_service_account_signs_a_valid_token_request(): void
    {
        $this->fakeGoogle();

        app(GoogleAnalyticsData::class)->report(28);

        Http::assertSent(function (Request $request) {
            if (! str_starts_with($request->url(), 'https://oauth2.googleapis.com/token')) {
                return false;
            }
            [$head, $claims, $sig] = explode('.', $request->data()['assertion']);
            $decode = fn ($s) => base64_decode(strtr($s, '-_', '+/'));
            $c = json_decode($decode($claims), true);

            return $request->data()['grant_type'] === 'urn:ietf:params:oauth:grant-type:jwt-bearer'
                && json_decode($decode($head), true)['alg'] === 'RS256'
                && $c['iss'] === 'reports@hello-alibaug.iam.gserviceaccount.com'
                && str_contains($c['scope'], 'analytics.readonly')
                && str_contains($c['scope'], 'webmasters.readonly')
                && openssl_verify($head.'.'.$claims, $decode($sig), $this->publicKey, OPENSSL_ALGO_SHA256) === 1;
        });
        // GA calls carry the token, and the token is fetched once.
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'properties/567535044:runReport') && $r->hasHeader('Authorization', 'Bearer test-token'));
        $this->assertSame(1, collect(Http::recorded())->filter(fn ($p) => str_contains($p[0]->url(), 'oauth2'))->count());
    }

    public function test_ga_report_compares_periods_and_tolerates_missing_custom_dimensions(): void
    {
        $this->fakeGoogle();

        $data = app(GoogleAnalyticsData::class)->report(28)['data'];

        $this->assertSame(['value' => 120, 'previous' => 80, 'change' => 50], $data['totals']['users']);
        $this->assertSame(62, $data['totals']['engagement_rate']);
        $this->assertSame(150, $data['totals']['avg_engagement_seconds']);
        $this->assertSame(['value' => 9, 'previous' => 3, 'change' => 200], array_intersect_key($data['events']['generate_lead'], array_flip(['value', 'previous', 'change'])));
        $this->assertSame(['Organic Search' => 70, 'Direct' => 40], $data['channels']);
        $this->assertSame(['whatsapp' => 6, 'call' => 3], $data['lead_methods']);
        $this->assertNull($data['lead_listings']);
        $this->assertCount(28, $data['daily']['labels']);
        $this->assertSame(12, end($data['daily']['users']));
    }

    public function test_search_console_report(): void
    {
        $this->fakeGoogle();

        $data = app(SearchConsoleData::class)->report(28)['data'];

        $this->assertSame(['value' => 30, 'previous' => 20, 'change' => 50], $data['totals']['clicks']);
        $this->assertSame(11.4, $data['totals']['position']);
        $this->assertSame(14.2, $data['totals']['previous_position']);
        $this->assertSame('villa in alibaug with pool', $data['queries'][0]['key']);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'sites/sc-domain%3Ahelloalibaug.com/searchAnalytics/query'));
    }

    public function test_admin_page_shows_google_numbers_and_caches_them(): void
    {
        $this->fakeGoogle();
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.analytics'))->assertOk()
            ->assertSee('Website traffic')
            ->assertSee('Organic Search')
            ->assertSee('/stay/sea-breeze-villa')
            ->assertSee('WhatsApp · 6')
            ->assertSee('Clicks from Google')
            ->assertSee('villa in alibaug with pool')
            ->assertSee('Refresh');

        $calls = count(Http::recorded());
        $this->actingAs($admin)->get(route('admin.analytics'))->assertOk();
        $this->assertSame($calls, count(Http::recorded()), 'second view should come from the cache');

        $this->actingAs($admin)->get(route('admin.analytics', ['refresh' => 1]))->assertOk();
        $this->assertGreaterThan($calls, count(Http::recorded()));
    }

    public function test_missing_access_shows_what_to_fix(): void
    {
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'test-token']),
            'analyticsdata.googleapis.com/*' => Http::response(['error' => ['message' => 'User does not have sufficient permissions']], 403),
            'searchconsole.googleapis.com/*' => Http::response(['error' => ['message' => 'User does not have sufficient permission for site']], 403),
        ]);

        $this->actingAs($this->admin())->get(route('admin.analytics'))->assertOk()
            ->assertSee("Couldn't load Google Analytics numbers", false)
            ->assertSee('add reports@hello-alibaug.iam.gserviceaccount.com as a Viewer')
            ->assertSee("Couldn't load Search Console numbers", false)
            // The rest of the page still works.
            ->assertSee('Visitors to leads');
    }

    public function test_not_connected_shows_the_checklist_and_calls_nothing(): void
    {
        Http::fake();
        config(['services.google_data.credentials' => null, 'services.google_data.ga4_property_id' => null]);

        $this->actingAs($this->admin())->get(route('admin.analytics'))->assertOk()
            ->assertSee('Not connected yet.')
            ->assertSee('GOOGLE_SERVICE_ACCOUNT_JSON')
            ->assertSee('GA4_PROPERTY_ID');

        Http::assertNothingSent();
    }
}
