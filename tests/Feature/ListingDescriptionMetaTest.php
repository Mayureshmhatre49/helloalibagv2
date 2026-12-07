<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The description shown in search results and shared-link cards. */
class ListingDescriptionMetaTest extends TestCase
{
    use RefreshDatabase;

    public function test_quotes_are_escaped_for_html_without_backslashes(): void
    {
        $text = 'Ferries from Mumbai\'s Gateway stop here. Known as "The Deck" & more.';

        $listing = new Listing();
        $listing->forceFill([
            'title' => 'Jetty Cafe', 'slug' => 'jetty-cafe', 'description' => $text,
            'category_id' => Category::firstOrCreate(['slug' => 'eat'], ['name' => 'Eat'])->id,
            'created_by' => User::factory()->create()->id, 'status' => 'approved',
        ])->save();

        $this->get('/eat/jetty-cafe')->assertOk()
            ->assertSee('<meta name="description" content="' . e($text) . '">', false)
            ->assertSee('<meta property="og:description" content="' . e($text) . '">', false);
    }
}
