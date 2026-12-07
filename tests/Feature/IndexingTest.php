<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Classified;
use App\Models\ClassifiedCategory;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Which pages ask search engines to stay out of the index. */
class IndexingTest extends TestCase
{
    use RefreshDatabase;

    private const NOINDEX = '<meta name="robots" content="noindex, follow">';
    private const INDEX = '<meta name="robots" content="index, follow">';

    public function test_account_pages_are_noindex_with_their_own_titles(): void
    {
        $name = config('app.name');
        foreach (['/login' => 'Log in', '/register' => 'Create your account', '/forgot-password' => 'Forgot password'] as $path => $title) {
            $this->get($path)->assertOk()
                ->assertSee(self::NOINDEX, false)
                ->assertSee("<title>{$title} | {$name}</title>", false);
        }
    }

    public function test_marketplace_is_indexed_only_where_it_has_items(): void
    {
        $this->get('/marketplace')->assertOk()->assertSee(self::NOINDEX, false);

        $full = ClassifiedCategory::create(['name' => 'Test Full', 'is_active' => true]);
        $empty = ClassifiedCategory::create(['name' => 'Test Empty', 'is_active' => true]);
        Classified::create([
            'title' => 'Wooden table', 'description' => 'Solid teak table.', 'price' => 5000, 'condition' => 'good',
            'classified_category_id' => $full->id, 'seller_id' => User::factory()->create()->id, 'status' => 'active',
        ]);

        $this->get('/marketplace')->assertOk()->assertSee(self::INDEX, false);
        $this->get('/marketplace?category=' . $full->slug)->assertOk()->assertSee(self::INDEX, false);
        $this->get('/marketplace?category=' . $empty->slug)->assertOk()->assertSee(self::NOINDEX, false);
    }

    public function test_events_calendar_is_indexed_only_when_it_has_events(): void
    {
        $this->get('/events-calendar')->assertOk()->assertSee(self::NOINDEX, false);

        $listing = new Listing();
        $listing->forceFill([
            'title' => 'Beach music night', 'slug' => 'beach-music-night', 'description' => 'Live music.',
            'category_id' => Category::firstOrCreate(['slug' => 'events'], ['name' => 'Events'])->id,
            'created_by' => User::factory()->create()->id,
            'status' => 'approved', 'event_start_at' => now()->addDays(20),
        ])->save();

        $this->get('/events-calendar')->assertOk()->assertSee(self::INDEX, false);
        $this->get('/events-calendar?when=today')->assertOk()->assertSee(self::NOINDEX, false);
    }
}
