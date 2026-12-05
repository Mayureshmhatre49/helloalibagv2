<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingAttribute;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServicesListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_options_show_their_labels_not_raw_keys(): void
    {
        $admin = User::factory()->create(['role_id' => Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin'])->id]);
        $listing = Listing::create([
            'title' => 'Villa Builders', 'category_id' => Category::create(['name' => 'Services', 'slug' => 'services'])->id,
            'status' => 'approved', 'created_by' => $admin->id,
        ]);
        foreach (['availability' => 'on_demand', 'service_type' => 'tour_guide'] as $key => $value) {
            ListingAttribute::create(['listing_id' => $listing->id, 'attribute_key' => $key, 'attribute_value' => $value]);
        }

        $this->get(route('listing.show', ['services', $listing->slug]))->assertOk()
            ->assertSee('On Demand')->assertSee('Tour Guide')
            ->assertDontSee('on_demand')->assertDontSee('tour_guide');
    }
}
