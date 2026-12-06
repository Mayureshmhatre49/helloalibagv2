<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Eat, Explore and Services list free; Stay, Events and Real Estate are paid (offline). */
class PaidCategoriesTest extends TestCase
{
    use RefreshDatabase;

    private function pending(string $slug): Listing
    {
        $owner = User::factory()->create();
        $category = Category::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug), 'is_active' => true]);

        return Listing::create([
            'title' => 'Sea Breeze ' . $slug, 'category_id' => $category->id, 'status' => 'pending',
            'created_by' => $owner->id, 'description' => 'A lovely place in Alibaug.',
        ]);
    }

    public function test_which_categories_are_paid(): void
    {
        foreach (['stay', 'events', 'real-estate'] as $slug) {
            $this->assertTrue(Category::isPaidSlug($slug), $slug);
        }
        foreach (['eat', 'explore', 'services'] as $slug) {
            $this->assertFalse(Category::isPaidSlug($slug), $slug);
        }
    }

    public function test_stay_listing_needs_payment_before_approval_but_eat_does_not(): void
    {
        $admin = User::factory()->create(['role_id' => Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin'])->id]);
        $stay = $this->pending('stay');
        $eat = $this->pending('eat');

        $this->assertTrue($stay->awaitingOfflinePayment());
        $this->assertFalse($eat->awaitingOfflinePayment());

        $this->actingAs($admin)->post(route('admin.listings.approve', $stay))->assertSessionHas('error');
        $this->assertSame('pending', $stay->fresh()->status);

        $this->actingAs($admin)->post(route('admin.listings.approve', $stay), ['payment_confirmed' => 1, 'payment_note' => 'UPI'])
            ->assertSessionHas('success');
        $this->assertSame('approved', $stay->fresh()->status);
        $this->assertNotNull($stay->fresh()->payment_received_at);
    }

    public function test_paid_listings_do_not_use_the_free_slot(): void
    {
        $stay = $this->pending('stay');
        $owner = $stay->creator;

        $this->assertSame(0, $owner->activeListingCount());
        $this->assertTrue($owner->canCreateListing('events'));
    }

    public function test_onboarding_explains_which_categories_are_paid(): void
    {
        foreach (['stay' => 'Stay', 'eat' => 'Eat', 'real-estate' => 'Real Estate'] as $slug => $name) {
            Category::firstOrCreate(['slug' => $slug], ['name' => $name, 'is_active' => true]);
        }
        $owner = User::factory()->create(['role_id' => Role::firstOrCreate(['slug' => 'owner'], ['name' => 'Owner'])->id]);

        $this->actingAs($owner)->get(route('owner.onboarding.start'))
            ->assertOk()
            ->assertSee('Stays, events and real estate are paid listings')
            ->assertSee('.includes(String(selected))', false);
    }

    public function test_welcome_email_renders_with_a_working_link(): void
    {
        $user = User::factory()->create();

        $html = (new \App\Mail\WelcomeMail($user))->render();

        $this->assertStringContainsString(route('owner.onboarding.start'), $html);
    }
}
