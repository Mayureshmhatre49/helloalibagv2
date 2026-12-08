<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Rules behind the December 2026 Ahrefs site audit fixes. */
class SeoAuditTest extends TestCase
{
    use RefreshDatabase;

    private function listing(string $category, array $extra = []): Listing
    {
        $listing = new Listing();
        $listing->forceFill(array_merge([
            'title' => 'Test Place', 'slug' => 'test-place', 'description' => str_repeat('A calm place near the sea. ', 20),
            'category_id' => Category::firstOrCreate(['slug' => $category], ['name' => ucfirst($category), 'is_active' => true])->id,
            'area_id' => Area::firstOrCreate(['slug' => 'dhokawade'], ['name' => 'Dhokawade', 'is_active' => true])->id,
            'created_by' => User::factory()->create()->id, 'status' => 'approved',
        ], $extra))->save();

        return $listing;
    }

    private function description(string $html): string
    {
        $this->assertSame(1, preg_match('/<meta name="description" content="([^"]*)">/', $html, $m));

        return html_entity_decode($m[1], ENT_QUOTES);
    }

    /** Every JSON-LD block on the page, keyed by type. Fails on invalid JSON. */
    private function schema(string $html): array
    {
        preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $html, $m);

        return collect($m[1])->map(fn ($j) => json_decode($j, true, flags: JSON_THROW_ON_ERROR))->keyBy('@type')->all();
    }

    public function test_descriptions_fit_in_search_results(): void
    {
        $this->listing('stay');

        foreach (['/how-to-reach', '/weather', '/plans', '/contact', '/beaches', '/about-us', '/area/dhokawade', '/stay/test-place'] as $path) {
            $length = mb_strlen($this->description($this->get($path)->assertOk()->getContent()));
            $this->assertTrue($length >= 110 && $length <= 160, "{$path}: {$length}");
        }
    }

    public function test_search_and_forgot_password_have_one_heading(): void
    {
        foreach (['/search', '/forgot-password'] as $path) {
            $this->assertSame(1, substr_count($this->get($path)->assertOk()->getContent(), '<h1'), $path);
        }
    }

    public function test_villa_schema_has_only_known_facts(): void
    {
        $this->listing('stay', ['price' => 55000, 'phone' => '9876543210']);
        $lodging = $this->schema($this->get('/stay/test-place')->getContent())['LodgingBusiness'];
        $this->assertArrayNotHasKey('isPartOf', $lodging);
        $this->assertSame(55000, $lodging['makesOffer']['priceSpecification']['price']);

        Listing::query()->update(['price' => null, 'phone' => null]);
        $lodging = $this->schema($this->get('/stay/test-place')->getContent())['LodgingBusiness'];
        $this->assertArrayNotHasKey('makesOffer', $lodging);
        $this->assertArrayNotHasKey('telephone', $lodging);
    }

    public function test_restaurant_schema_has_only_known_facts(): void
    {
        $listing = $this->listing('eat', ['price' => null]);
        $this->assertArrayNotHasKey('servesCuisine', $this->schema($this->get('/eat/test-place')->getContent())['Restaurant']);

        $listing->listingAttributes()->create(['attribute_key' => 'cuisine', 'attribute_value' => 'farm_to_table']);
        $this->assertSame(['Farm To Table'], $this->schema($this->get('/eat/test-place')->getContent())['Restaurant']['servesCuisine']);
    }

    public function test_dhokawade_is_shown_as_close_to_mandwa_jetty(): void
    {
        $this->listing('stay');
        $this->get('/stay/test-place')->assertOk()
            ->assertSee('about 4 km from Mandwa jetty')->assertSee('10–15 minutes')->assertDontSee('25 km');
    }

    public function test_guide_pages_have_article_schema_with_dates(): void
    {
        foreach (['/how-to-reach', '/beaches'] as $path) {
            $html = $this->get($path)->assertOk()->assertSee('<time datetime="', false)->getContent();
            $article = $this->schema($html)['Article'];
            $this->assertStringContainsString(substr($article['dateModified'], 0, 10), $html);
            $this->assertNotEmpty($article['datePublished']);
        }
    }

    public function test_thin_blog_archives_are_noindex_and_out_of_the_sitemap(): void
    {
        $category = BlogCategory::create(['name' => 'Travel Guides', 'slug' => 'travel-guides']);
        $big = BlogTag::create(['name' => 'Beaches', 'slug' => 'beaches']);
        $small = BlogTag::create(['name' => 'Nagaon', 'slug' => 'nagaon']);
        $author = User::factory()->create();
        foreach (range(1, 3) as $i) {
            $post = new BlogPost();
            $post->forceFill([
                'title' => "Post {$i}", 'slug' => "post-{$i}", 'content' => '<p>Text</p>', 'status' => 'published',
                'published_at' => now(), 'author_id' => $author->id, 'category_id' => $category->id, 'is_indexable' => true,
            ])->save();
            $post->tags()->attach($i === 1 ? [$big->id, $small->id] : [$big->id]);
        }

        $this->get('/blog/tag/beaches')->assertSee('content="index, follow"', false);
        $this->get('/blog/tag/nagaon')->assertSee('content="noindex, follow"', false);
        $this->get('/blog/category/travel-guides')->assertSee('content="index, follow"', false);

        $this->get('/sitemap-blog.xml')->assertOk()
            ->assertSee('/blog/post-1<', false)->assertSee('/blog/tag/beaches<', false)
            ->assertSee('/blog/category/travel-guides<', false)->assertDontSee('/blog/tag/nagaon', false);

        $this->assertArrayNotHasKey('url', $this->schema($this->get('/blog/post-1')->getContent())['Article']['author']);
    }

    public function test_old_addresses_redirect_permanently(): void
    {
        $this->get('/contact-us')->assertStatus(301)->assertRedirect('/contact');
        $this->get('/stay/casa-frangipani')->assertStatus(301);
        $this->get('/blog/kihim-awas-beach-guide')->assertStatus(301);
        $this->get('/cart-2')->assertNotFound();
    }
}
