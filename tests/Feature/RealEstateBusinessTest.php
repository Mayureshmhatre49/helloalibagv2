<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingAttribute;
use App\Models\ListingImage;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Real estate developers and consultants get a business page, photos further down. */
class RealEstateBusinessTest extends TestCase
{
    use RefreshDatabase;

    private function listing(string $listingType): Listing
    {
        $admin = User::factory()->create(['role_id' => Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin'])->id]);
        $category = Category::firstOrCreate(['slug' => 'real-estate'], ['name' => 'Real Estate']);
        $listing = Listing::create([
            'title' => 'Bhag Lake Developers ' . $listingType, 'category_id' => $category->id,
            'status' => 'approved', 'created_by' => $admin->id, 'description' => 'We design and build villas in Alibag.',
        ]);
        ListingAttribute::create(['listing_id' => $listing->id, 'attribute_key' => 'listing_type', 'attribute_value' => $listingType]);
        ListingImage::create(['listing_id' => $listing->id, 'path' => 'listings/x/villa.jpg', 'alt_text' => 'Villa render', 'is_primary' => true, 'image_type' => 'gallery']);

        return $listing;
    }

    public function test_business_page_shows_the_business_layout_with_photos_below_the_description(): void
    {
        $listing = $this->listing('business');

        $html = $this->get(route('listing.show', ['real-estate', $listing->slug]))
            ->assertOk()
            ->assertSee('About this business')
            ->assertSee('Projects and work')
            ->assertDontSee('Schedule a Visit')
            ->assertDontSee('Price on request')
            ->getContent();

        $this->assertLessThan(strpos($html, 'Villa render'), strpos($html, 'About this business'), 'photos come after the description');
    }

    public function test_property_for_sale_keeps_the_property_layout(): void
    {
        $listing = $this->listing('sale');

        $this->get(route('listing.show', ['real-estate', $listing->slug]))
            ->assertOk()
            ->assertSee('Schedule a Visit')
            ->assertSee('For Sale')
            ->assertDontSee('Projects and work');
    }

    public function test_old_category_link_redirects_to_real_estate(): void
    {
        $listing = $this->listing('business');

        $this->get('/services/' . $listing->slug)
            ->assertRedirect(route('listing.show', ['real-estate', $listing->slug]));
    }
}
