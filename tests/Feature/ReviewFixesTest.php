<?php

namespace Tests\Feature;

use App\Models\Amenity;
use App\Models\Area;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use App\Models\UserNotification;
use App\Rules\IndianPhone;
use App\Services\ImageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Functional fixes from the December 2026 review. */
class ReviewFixesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'role_id' => Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin'])->id,
            'two_factor_enabled' => false,
        ]);
    }

    private function owner(): User
    {
        return User::factory()->create(['role_id' => Role::firstOrCreate(['slug' => 'owner'], ['name' => 'Owner'])->id]);
    }

    private function category(string $slug = 'eat', bool $active = true): Category
    {
        return Category::firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug), 'is_active' => $active]);
    }

    private function listing(User $owner, array $fields = []): Listing
    {
        return Listing::create($fields + [
            'title' => 'Sea Breeze Cafe', 'category_id' => $this->category()->id, 'status' => 'approved',
            'created_by' => $owner->id, 'description' => 'A lovely cafe by the beach in Alibaug.',
            'phone' => '9820012345', 'approved_at' => now(),
        ]);
    }

    private function updatePayload(Listing $listing, array $overrides = []): array
    {
        return $overrides + [
            'title' => $listing->title,
            'category_id' => $listing->category_id,
            'description' => $listing->description,
            'phone' => $listing->phone,
        ];
    }

    // 1. Owner edits keep a live listing live

    public function test_contact_edit_keeps_an_approved_listing_live_without_admin_notice(): void
    {
        $owner = $this->owner();
        $this->admin();
        $listing = $this->listing($owner);

        $this->actingAs($owner)
            ->put(route('owner.listings.update', $listing), $this->updatePayload($listing, ['phone' => '98200 54321']))
            ->assertSessionHas('success', 'Listing updated — your changes are live.');

        $listing->refresh();
        $this->assertSame('approved', $listing->status);
        $this->assertSame('9820054321', $listing->phone);
        $this->assertSame(0, UserNotification::count());
        $this->get(route('listing.show', ['eat', $listing->slug]))->assertOk();
    }

    public function test_description_edit_stays_live_and_flags_admins(): void
    {
        $owner = $this->owner();
        $admin = $this->admin();
        $listing = $this->listing($owner, ['is_verified' => true, 'verification_note' => 'Checked by phone']);

        $this->actingAs($owner)
            ->put(route('owner.listings.update', $listing), $this->updatePayload($listing, ['description' => 'Now also serving Konkani seafood thalis every day.']))
            ->assertSessionHas('success', fn ($msg) => str_contains($msg, 'your changes are live') && str_contains($msg, 'description'));

        $listing->refresh();
        $this->assertSame('approved', $listing->status);
        $this->assertFalse($listing->is_verified, 'a content-based badge no longer vouches for new wording');

        $note = UserNotification::where('user_id', $admin->id)->sole();
        $this->assertSame('listing_edited', $note->type);
        $this->assertSame("{$owner->name} edited \"Sea Breeze Cafe\": description changed.", $note->message);
        $this->assertSame(route('admin.listings.edit', $listing), $note->action_url);
    }

    public function test_rejected_listing_edit_still_goes_back_to_pending(): void
    {
        $owner = $this->owner();
        $listing = $this->listing($owner, ['status' => 'rejected', 'rejection_reason' => 'Blurry photos']);

        $this->actingAs($owner)
            ->put(route('owner.listings.update', $listing), $this->updatePayload($listing))
            ->assertSessionHas('success', 'Listing updated and submitted for review.');

        $this->assertSame('pending', $listing->fresh()->status);
    }

    // 2. Owner photo uploads go through ImageService (EXIF stripped)

    public function test_owner_photo_uploads_are_reencoded_through_image_service(): void
    {
        $owner = $this->owner();
        $listing = $this->listing($owner);

        $this->mock(ImageService::class, function ($mock) use ($listing) {
            $mock->shouldReceive('store')->once()
                ->withArgs(fn ($file, $dir) => $dir === 'listings/' . $listing->id)
                ->andReturn(['path' => "listings/{$listing->id}/clean.webp", 'thumbnail' => "listings/{$listing->id}/thumbnails/thumb_clean.webp"]);
        });

        $this->actingAs($owner)->put(route('owner.listings.update', $listing), $this->updatePayload($listing, [
            'images' => [UploadedFile::fake()->create('gps.jpg', 50, 'image/jpeg')],
        ]))->assertSessionHasNoErrors();

        $image = $listing->images()->sole();
        $this->assertSame("listings/{$listing->id}/clean.webp", $image->path);
        $this->assertSame("listings/{$listing->id}/thumbnails/thumb_clean.webp", $image->thumbnail);
    }

    // 3. Indian phone validation + normalisation

    public function test_indian_phone_rule_normalises_and_rejects(): void
    {
        $this->assertSame('9820012345', IndianPhone::normalize('+91 98200-12345'));
        $this->assertSame('9820012345', IndianPhone::normalize('919820012345'));
        $this->assertSame('9820012345', IndianPhone::normalize('09820012345'));
        $this->assertSame('02141222333', IndianPhone::normalize('02141 222333', allowLandline: true));
        $this->assertSame('02212345678', IndianPhone::normalize('+91 22 1234 5678', allowLandline: true));
        $this->assertNull(IndianPhone::normalize('02141 222333'), 'landline is not a WhatsApp number');
        $this->assertNull(IndianPhone::normalize('12345'));
        $this->assertNull(IndianPhone::normalize('5820012345'));
        $this->assertNull(IndianPhone::normalize('+44 7911 123456'));
        $this->assertNull(IndianPhone::normalize('call me'));
    }

    public function test_owner_update_rejects_bad_numbers_and_stores_whatsapp_as_ten_digits(): void
    {
        $owner = $this->owner();
        $listing = $this->listing($owner, ['phone' => '1234567890']); // legacy seeded value

        $this->actingAs($owner)
            ->put(route('owner.listings.update', $listing), $this->updatePayload($listing, ['whatsapp' => '02141 222333']))
            ->assertSessionHasErrors('whatsapp');

        // Unchanged legacy phone is accepted as-is; WhatsApp is normalised.
        $this->actingAs($owner)
            ->put(route('owner.listings.update', $listing), $this->updatePayload($listing, ['whatsapp' => '+91 98200 12345']))
            ->assertSessionHasNoErrors();
        $this->assertSame('9820012345', $listing->fresh()->whatsapp);
        $this->assertSame('1234567890', $listing->fresh()->phone);
    }

    public function test_onboarding_rejects_an_invalid_phone(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner)->post(route('owner.onboarding.submit'), [
            'category_id' => $this->category()->id, 'phone' => '12345',
        ])->assertSessionHasErrors('phone');
    }

    // 4. Malformed query strings

    public function test_malformed_query_strings_do_not_500(): void
    {
        $this->category();
        $area = Area::create(['name' => 'Nagaon', 'slug' => 'nagaon', 'is_active' => true]);

        foreach ([
            '/eat?amenities=abc', '/eat?amenities[]=x&area_id[]=1&sort[]=a&search[]=b', '/eat?amenities=1,2&sort=bogus',
            '/search?category_id[]=1', '/search?q[]=x', '/search?amenities=abc&tags=zz&area_id=abc&sort[]=1',
            "/area/{$area->slug}?amenities=abc&category_id[]=1&q[]=x",
        ] as $url) {
            $this->withoutExceptionHandling()->get($url)->assertOk();
        }
    }

    public function test_amenities_filter_accepts_a_comma_list(): void
    {
        $owner = $this->owner();
        $wifi = Amenity::create(['name' => 'WiFi']);
        $this->listing($owner, ['title' => 'Has Wifi Cafe'])->amenities()->sync([$wifi->id]);
        $this->listing($owner, ['title' => 'No Wifi Cafe']);

        $this->get("/eat?amenities={$wifi->id},abc")->assertOk()
            ->assertSee('Has Wifi Cafe')->assertDontSee('No Wifi Cafe');
    }

    // 5 + 6. Rating sort and featured-first ranking

    public function test_rating_sort_uses_average_review_rating_with_featured_first(): void
    {
        $owner = $this->owner();
        $low = $this->listing($owner, ['title' => 'Low Rated Diner', 'views_count' => 900]);
        $high = $this->listing($owner, ['title' => 'High Rated Diner', 'views_count' => 1]);
        $this->listing($owner, ['title' => 'Unrated Diner', 'views_count' => 500]);
        $this->listing($owner, ['title' => 'Featured Diner', 'is_featured' => true]);

        $reviewer = User::factory()->create();
        Review::create(['listing_id' => $low->id, 'user_id' => $reviewer->id, 'rating' => 2, 'comment' => 'Meh food overall.', 'status' => 'approved']);
        Review::create(['listing_id' => $high->id, 'user_id' => $reviewer->id, 'rating' => 5, 'comment' => 'Superb seafood!', 'status' => 'approved']);

        $order = ['Featured Diner', 'High Rated Diner', 'Low Rated Diner', 'Unrated Diner'];
        $this->get('/eat?sort=rating')->assertOk()->assertSeeInOrder($order);
        $this->get('/search?sort=rating')->assertOk()->assertSeeInOrder($order);
    }

    public function test_featured_listings_lead_and_pagination_still_works(): void
    {
        $owner = $this->owner();
        $this->listing($owner, ['title' => 'Old Featured Shack', 'is_featured' => true, 'created_at' => now()->subYear()]);
        for ($i = 1; $i <= 13; $i++) {
            $this->listing($owner, ['title' => "Plain Eatery {$i}"]);
        }

        $first = $this->get('/eat')->assertOk();
        $this->assertSame('Old Featured Shack', $first->viewData('listings')->first()->title);
        $this->assertSame(14, $first->viewData('listings')->total());
        $this->assertCount(2, $this->get('/eat?page=2')->assertOk()->viewData('listings')->items());
    }

    // 7. Inactive categories

    public function test_inactive_category_page_is_404(): void
    {
        $this->category();
        $this->category('hidden', active: false);
        $this->get('/hidden')->assertNotFound();
        $this->get('/eat')->assertOk();
    }

    // 8. Deleting users who own listings

    public function test_admin_cannot_delete_a_user_who_owns_listings(): void
    {
        $admin = $this->admin();
        $owner = $this->owner();
        $this->listing($owner);
        $this->listing($owner, ['title' => 'Second Cafe']);

        $this->actingAs($admin)->delete(route('admin.users.destroy', $owner))
            ->assertSessionHas('error', fn ($msg) => str_contains($msg, 'Reassign or delete their 2 listings first'));
        $this->assertModelExists($owner);
        $this->assertSame(2, Listing::count());

        $bare = User::factory()->create();
        $this->actingAs($admin)->delete(route('admin.users.bulk-destroy'), ['ids' => [$owner->id, $bare->id]])
            ->assertSessionHas('success', fn ($msg) => str_contains($msg, '1 user deleted') && str_contains($msg, 'reassign or delete their 2 listings first'));
        $this->assertModelExists($owner);
        $this->assertModelMissing($bare);
    }

    public function test_user_cannot_self_delete_while_owning_listings(): void
    {
        $owner = $this->owner();
        $this->listing($owner);

        $this->actingAs($owner)->from('/profile')->delete('/profile', ['password' => 'password'])
            ->assertSessionHasErrorsIn('userDeletion', 'listings')
            ->assertRedirect('/profile');
        $this->assertModelExists($owner);
        $this->assertAuthenticated();
    }

    // 9. GA4 leads only from listing contact buttons

    public function test_lead_tracking_is_limited_to_data_lead_buttons(): void
    {
        config(['services.ga4.measurement_id' => 'G-TEST12345']);
        $owner = $this->owner();
        $listing = $this->listing($owner, ['whatsapp' => '9820012345']);

        $this->get(route('listing.show', ['eat', $listing->slug]))->assertOk()
            ->assertSee("closest('[data-lead]')", false)
            ->assertDontSee('wa\\.me|api', false)
            ->assertSee('data-lead="call"', false)
            ->assertSee('data-lead="whatsapp"', false)
            ->assertSee('"listing_name":"Sea Breeze Cafe"', false);
    }
}
