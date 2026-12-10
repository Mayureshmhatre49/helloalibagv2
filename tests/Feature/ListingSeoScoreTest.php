<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListingSeoScoreTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create([
            'role_id' => Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin'])->id,
            'two_factor_enabled' => false,
        ]);
    }

    private function listing(array $attrs = []): Listing
    {
        return Listing::create(array_merge([
            'title' => 'Jetty Cafe, Mandwa',
            'category_id' => Category::firstOrCreate(['slug' => 'eat'], ['name' => 'Eat'])->id,
            'status' => 'approved',
            'created_by' => $this->admin->id,
        ], $attrs));
    }

    public function test_a_bare_listing_scores_low_but_not_zero(): void
    {
        $score = $this->listing()->getSeoScore();

        $this->assertGreaterThan(0, $score);
        $this->assertLessThan(40, $score);
    }

    public function test_a_complete_listing_scores_full_marks_without_any_manual_seo(): void
    {
        $area = Area::create(['name' => 'Mandwa', 'slug' => 'mandwa']);
        $listing = $this->listing([
            'description' => str_repeat('Sea views, fresh seafood and a relaxed deck right by the Mandwa jetty. ', 14),
            'area_id' => $area->id,
            'latitude' => 18.8053,
            'longitude' => 72.8814,
            'phone' => '+91 90000 00000',
        ]);
        foreach (range(1, 3) as $i) {
            ListingImage::create(['listing_id' => $listing->id, 'path' => "listings/{$listing->id}/p-{$i}.jpg", 'sort_order' => $i, 'is_primary' => $i === 1]);
        }

        $this->assertSame(100, $listing->fresh()->getSeoScore());
        $this->assertSame('All checks pass', $listing->fresh()->getSeoMissing());
    }

    public function test_the_page_uses_the_same_title_and_description_the_score_checks(): void
    {
        $listing = $this->listing(['description' => 'A small cafe by the jetty serving coffee and seafood.']);

        $this->get(route('listing.show', [$listing->category->slug, $listing->slug]))
            ->assertOk()
            ->assertSee('<title>', false)
            ->assertSee(e($listing->seoTitle()), false)
            ->assertSee('content="' . e($listing->seoDescription()) . '"', false);
    }

    public function test_approved_list_shows_real_scores_and_what_to_improve(): void
    {
        $listing = $this->listing();

        $this->actingAs($this->admin)->get(route('admin.listings.approved'))
            ->assertOk()
            ->assertSee($listing->getSeoScore() . '%')
            ->assertSee('To improve:', false);
    }
}
