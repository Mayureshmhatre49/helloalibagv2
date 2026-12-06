<?php

namespace Tests\Feature;

use App\Contracts\ListingWriter;
use App\Models\Area;
use App\Models\Category;
use App\Models\Role;
use App\Models\User;
use App\Services\Ai\AiBudget;
use App\Services\Ai\ClaudeListingWriter;
use App\Services\Ai\ListingWriterException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/** "Improve with AI" in the owner listing wizard. Claude is never called here. */
class ListingWriterTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;
    private Area $area;

    protected function setUp(): void
    {
        parent::setUp();
        $this->category = Category::firstOrCreate(['slug' => 'eat'], ['name' => 'Eat', 'is_active' => true]);
        $this->area = Area::firstOrCreate(['name' => 'Nagaon'], ['slug' => 'nagaon', 'is_active' => true]);
    }

    private function owner(): User
    {
        return User::factory()->create(['role_id' => Role::firstOrCreate(['slug' => 'owner'], ['name' => 'Owner'])->id]);
    }

    /** Bind a fake writer; returns an object that records the inputs it was given. */
    private function fakeWriter(bool $available = true, ?\Throwable $throw = null): object
    {
        $fake = new class($available, $throw) implements ListingWriter {
            public array $calls = [];
            public function __construct(private bool $available, private ?\Throwable $throw) {}
            public function isAvailable(): bool { return $this->available; }
            public function write(array $input): array
            {
                $this->calls[] = $input;
                if ($this->throw) {
                    throw $this->throw;
                }
                return [
                    'description' => 'A relaxed seafood café a short walk from Nagaon beach.',
                    'meta_title' => 'Seafood café in Nagaon, Alibaug',
                    'meta_description' => 'Fresh Konkan seafood and coffee a short walk from Nagaon beach.',
                ];
            }
        };
        $this->app->instance(ListingWriter::class, $fake);

        return $fake;
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'category_id' => $this->category->id,
            'title' => 'The Shack',
            'area_id' => $this->area->id,
            'price' => 900,
            'notes' => 'small cafe near nagaon beach, fresh fish thali, coffee, open 8am to 10pm',
        ], $overrides);
    }

    public function test_owner_gets_a_draft_built_from_their_own_details(): void
    {
        $fake = $this->fakeWriter();

        $this->actingAs($this->owner())
            ->postJson(route('owner.onboarding.ai-write'), $this->payload())
            ->assertOk()
            ->assertJsonPath('draft.meta_title', 'Seafood café in Nagaon, Alibaug');

        $this->assertCount(1, $fake->calls);
        $this->assertSame('Eat', $fake->calls[0]['category']);
        $this->assertSame('Nagaon', $fake->calls[0]['area']);
        $this->assertStringContainsString('fresh fish thali', $fake->calls[0]['notes']);
    }

    public function test_guests_cannot_use_it(): void
    {
        $this->fakeWriter();
        $this->postJson(route('owner.onboarding.ai-write'), $this->payload())->assertUnauthorized();
    }

    public function test_notes_that_are_too_short_are_rejected_without_calling_claude(): void
    {
        $fake = $this->fakeWriter();

        $this->actingAs($this->owner())
            ->postJson(route('owner.onboarding.ai-write'), $this->payload(['notes' => 'cafe']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('notes');

        $this->assertCount(0, $fake->calls);
    }

    public function test_each_owner_has_a_daily_limit(): void
    {
        config(['services.anthropic.listing_writer.per_user_daily' => 2]);
        $fake = $this->fakeWriter();
        $owner = $this->owner();

        $this->actingAs($owner)->postJson(route('owner.onboarding.ai-write'), $this->payload())->assertOk();
        $this->actingAs($owner)->postJson(route('owner.onboarding.ai-write'), $this->payload())->assertOk();
        $this->actingAs($owner)->postJson(route('owner.onboarding.ai-write'), $this->payload())
            ->assertStatus(429)
            ->assertJsonFragment(['message' => "You've used the writing assistant 2 times today. You can still edit the text yourself, or try again tomorrow."]);

        $this->assertCount(2, $fake->calls);
        RateLimiter::clear('ai-listing-writer:' . $owner->id);
    }

    public function test_it_stops_when_the_site_daily_budget_is_used_up(): void
    {
        config(['services.anthropic.daily_budget_usd' => 0.01]);
        app(AiBudget::class)->record(100_000, 0); // $0.01 at $0.10 per million input tokens
        $fake = $this->fakeWriter();

        $this->actingAs($this->owner())
            ->postJson(route('owner.onboarding.ai-write'), $this->payload())
            ->assertStatus(429);

        $this->assertCount(0, $fake->calls);
    }

    public function test_a_failed_draft_shows_a_friendly_message(): void
    {
        $this->fakeWriter(throw: new ListingWriterException('The writing assistant is busy right now.'));

        $this->actingAs($this->owner())
            ->postJson(route('owner.onboarding.ai-write'), $this->payload())
            ->assertStatus(503)
            ->assertJsonPath('message', 'The writing assistant is busy right now.');
    }

    public function test_feature_is_off_without_an_api_key(): void
    {
        config(['services.anthropic.key' => null]);
        $owner = $this->owner();

        $this->assertFalse(app(ListingWriter::class)->isAvailable());

        $this->actingAs($owner)
            ->postJson(route('owner.onboarding.ai-write'), $this->payload())
            ->assertNotFound();

        $this->actingAs($owner)
            ->withSession(['onboarding_category_id' => $this->category->id])
            ->get(route('owner.onboarding.wizard'))
            ->assertOk()
            ->assertDontSee('Improve with AI');

        $this->expectException(ListingWriterException::class);
        app(ClaudeListingWriter::class)->write($this->payload() + ['category' => 'Eat', 'category_slug' => 'eat', 'area' => null]);
    }

    public function test_wizard_shows_the_button_when_available(): void
    {
        $this->fakeWriter();

        $this->actingAs($this->owner())
            ->withSession(['onboarding_category_id' => $this->category->id])
            ->get(route('owner.onboarding.wizard'))
            ->assertOk()
            ->assertSee('Improve with AI')
            ->assertSee('Check every detail before you submit.');
    }

    public function test_each_call_is_saved_with_its_cost_and_counts_toward_the_cap(): void
    {
        config(['services.anthropic.daily_budget_usd' => 0.001]);
        $owner = $this->owner();
        $budget = app(AiBudget::class);

        $usd = $budget->record(1_500, 1_000, userId: $owner->id, model: 'claude-haiku-5-5'); // 0.00015 + 0.0005

        $this->assertEqualsWithDelta(0.00065, $usd, 1e-9);
        $this->assertDatabaseHas('ai_usage', [
            'feature' => 'listing_writer', 'user_id' => $owner->id, 'model' => 'claude-haiku-5-5',
            'input_tokens' => 1500, 'output_tokens' => 1000, 'outcome' => 'ok',
        ]);
        $this->assertEqualsWithDelta(0.00065, $budget->spentTodayUsd(), 1e-6);
        $this->assertEqualsWithDelta(0.00065, $budget->spentThisMonthUsd(), 1e-6);
        $this->assertTrue($budget->hasRoom());

        $budget->record(1_500, 1_000);
        $this->assertFalse($budget->hasRoom()); // 0.0013 >= 0.001 cap
    }

    public function test_admin_dashboard_shows_ai_spend(): void
    {
        config(['services.anthropic.key' => 'test-key']);
        app(AiBudget::class)->record(2_000, 1_000);
        $admin = User::factory()->create(['role_id' => Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin'])->id]);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('AI writing assistant')
            ->assertSee('$0.0007')
            ->assertSee('1 draft');
    }
}
