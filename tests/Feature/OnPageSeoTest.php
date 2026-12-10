<?php

namespace Tests\Feature;

use App\Http\Controllers\LandingController;
use App\Models\Area;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingAttribute;
use App\Models\User;
use App\Services\LandingPageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * On-page basics every public page type must get right: one title and
 * description of a sensible length, one canonical, one h1, headings that
 * don't skip a level, social tags with an absolute image, and valid JSON-LD
 * of the right type.
 */
class OnPageSeoTest extends TestCase
{
    use RefreshDatabase;

    private Area $area;

    protected function setUp(): void
    {
        parent::setUp();
        $this->area = Area::create(['name' => 'Dhokawade', 'slug' => 'dhokawade', 'is_active' => true]);
    }

    private function category(string $slug): Category
    {
        return Category::firstOrCreate(['slug' => $slug], [
            'name' => ['real-estate' => 'Real Estate', 'eat' => 'Eat', 'stay' => 'Stay'][$slug] ?? ucfirst($slug),
            'is_active' => true,
        ]);
    }

    private function listing(string $category, string $slug, array $attributes = []): Listing
    {
        $listing = new Listing();
        $listing->forceFill([
            'title' => ucwords(str_replace('-', ' ', $slug)), 'slug' => $slug,
            'description' => ucwords(str_replace('-', ' ', $slug)) . ' is ' . str_repeat('a calm place near the sea in Dhokawade. ', 8),
            'category_id' => $this->category($category)->id, 'area_id' => $this->area->id,
            'created_by' => User::factory()->create()->id, 'status' => 'approved',
            'phone' => '9876543210', 'address' => 'Dhokawade, Alibaug',
        ])->save();
        foreach ($attributes as $key => $value) {
            ListingAttribute::create(['listing_id' => $listing->id, 'attribute_key' => $key, 'attribute_value' => $value]);
        }

        return $listing;
    }

    private function blog(): void
    {
        $category = BlogCategory::create(['name' => 'Travel Guides', 'slug' => 'travel-guides']);
        $tag = BlogTag::create(['name' => 'Food & Dining', 'slug' => 'food-dining']);
        $author = User::factory()->create();
        foreach (range(1, 3) as $i) {
            $post = new BlogPost();
            $post->forceFill([
                'title' => "A Weekend in Alibaug, Part {$i}", 'slug' => "weekend-{$i}",
                'excerpt' => "Part {$i}: " . str_repeat('Where to eat, stay and swim on a short trip to Alibaug. ', 3),
                'content' => '<h2>Getting there</h2><p>Take the ferry.</p><h3>By road</h3><p>Or drive.</p>',
                'featured_image' => 'https://images.example.com/photo.jpg?auto=format&w=1200',
                'status' => 'published', 'published_at' => now(), 'author_id' => $author->id,
                'category_id' => $category->id, 'is_indexable' => true,
            ])->save();
            $post->tags()->attach($tag->id);
        }
    }

    /** Parse the parts of a page that matter for search. */
    private function page(string $path): array
    {
        $html = $this->get($path)->assertOk()->getContent();
        $decode = fn ($s) => html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        preg_match_all('~<title>(.*?)</title>~s', $html, $titles);
        preg_match_all('~<meta name="description" content="([^"]*)"~', $html, $descriptions);
        preg_match_all('~<link rel="canonical" href="([^"]*)"~', $html, $canonicals);
        preg_match_all('~<meta (?:name|property)="(og:[a-z:]+|twitter:[a-z]+)" content="([^"]*)"~', $html, $social);
        preg_match_all('~<h([1-6])[\s>]~', $html, $headings);
        preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $html, $blocks);

        $schema = [];
        foreach ($blocks[1] as $json) {
            $data = json_decode(trim($json), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('https://schema.org', $data['@context'] ?? null, "{$path}: JSON-LD without @context");
            foreach (isset($data['@graph']) ? $data['@graph'] : [$data] as $item) {
                $schema[$item['@type']] = $item;
            }
        }

        return [
            'titles' => array_map($decode, $titles[1]),
            'descriptions' => array_map($decode, $descriptions[1]),
            'canonicals' => $canonicals[1],
            'social' => array_combine($social[1], array_map($decode, $social[2])),
            'headings' => array_map('intval', $headings[1]),
            'schema' => $schema,
            'html' => $html,
        ];
    }

    private function assertGoodPage(string $path, array $types, ?string $canonical = null): array
    {
        $page = $this->page($path);

        $this->assertCount(1, $page['titles'], "{$path}: title tags");
        $title = $page['titles'][0];
        $this->assertTrue(mb_strlen($title) >= 30 && mb_strlen($title) <= 60, "{$path}: title is " . mb_strlen($title) . " characters: {$title}");

        $this->assertCount(1, $page['descriptions'], "{$path}: description tags");
        $length = mb_strlen($page['descriptions'][0]);
        $this->assertTrue($length >= 110 && $length <= 160, "{$path}: description is {$length} characters");

        $this->assertCount(1, $page['canonicals'], "{$path}: canonical tags");
        $this->assertSame($canonical ?? url($path), $page['canonicals'][0], "{$path}: canonical");

        foreach (['og:title', 'og:description', 'og:url', 'og:image', 'twitter:card', 'twitter:title', 'twitter:image'] as $tag) {
            $this->assertNotEmpty($page['social'][$tag] ?? null, "{$path}: {$tag}");
        }
        $this->assertMatchesRegularExpression('~^https?://~', $page['social']['og:image'], "{$path}: og:image must be absolute");

        $this->assertSame(1, count(array_keys($page['headings'], 1)), "{$path}: h1 count");
        $this->assertSame(1, $page['headings'][0], "{$path}: first heading is not the h1");
        foreach ($page['headings'] as $i => $level) {
            if ($i > 0) {
                $this->assertLessThanOrEqual($page['headings'][$i - 1] + 1, $level, "{$path}: heading jumps to h{$level}");
            }
        }

        foreach ($types as $type) {
            $this->assertArrayHasKey($type, $page['schema'], "{$path}: no {$type} JSON-LD");
        }
        if (isset($page['schema']['BreadcrumbList'])) {
            foreach ($page['schema']['BreadcrumbList']['itemListElement'] as $crumb) {
                $this->assertMatchesRegularExpression('~^https?://~', $crumb['item'], "{$path}: breadcrumb item");
            }
        }

        return $page;
    }

    public function test_guide_and_static_pages(): void
    {
        $this->assertGoodPage('/', ['Organization', 'WebSite'], url('/'));
        $this->assertGoodPage('/how-to-reach', ['Article', 'BreadcrumbList']);
        $this->assertGoodPage('/ferry-schedule', ['HowTo', 'FAQPage', 'BreadcrumbList']);
        $this->assertGoodPage('/beaches', ['Article', 'ItemList', 'BreadcrumbList']);
        $this->assertGoodPage('/weather', ['WebPage', 'BreadcrumbList']);
        $this->assertGoodPage('/local-markets', ['BreadcrumbList']);
        $this->assertGoodPage('/emergency', ['BreadcrumbList']);
        $this->assertGoodPage('/about-us', ['BreadcrumbList']);
        $this->assertGoodPage('/contact', ['BreadcrumbList']);
        $this->assertGoodPage('/plans', []);
        $this->assertGoodPage('/privacy-policy', []);
        $this->assertGoodPage('/terms-of-service', []);
    }

    public function test_category_area_and_landing_pages(): void
    {
        foreach (['one', 'two', 'three'] as $name) {
            $this->listing('eat', "cafe-{$name}");
        }
        $this->listing('stay', 'sea-villa');

        $eat = $this->assertGoodPage('/eat', ['BreadcrumbList', 'CollectionPage']);
        $this->assertSame('Restaurants & Cafes in Alibaug | Hello Alibaug', $eat['titles'][0]);
        $this->assertSame(3, $eat['schema']['CollectionPage']['mainEntity']['numberOfItems']);
        $this->assertSame(url('/eat/cafe-one'), collect($eat['schema']['CollectionPage']['mainEntity']['itemListElement'])->pluck('url')->sort()->first());

        $area = $this->assertGoodPage('/area/dhokawade', ['BreadcrumbList', 'CollectionPage']);
        $this->assertSame(4, $area['schema']['CollectionPage']['mainEntity']['numberOfItems']);

        $landing = $this->assertGoodPage('/eat-in-dhokawade', ['CollectionPage', 'FAQPage']);
        $this->assertSame('Restaurants in Dhokawade, Alibaug | Hello Alibaug', $landing['titles'][0]);
        $this->assertStringContainsString('content="index, follow"', $landing['html']);
    }

    public function test_landing_pages_point_duplicates_at_one_address(): void
    {
        foreach (['one', 'two', 'three'] as $name) {
            $this->listing('eat', "cafe-{$name}");
        }

        // Same listings as the category page.
        $this->assertSame([url('/eat')], $this->page('/eat-in-alibaug')['canonicals']);
        // Aliases render the same page as the category-slug address.
        $this->assertSame([url('/eat-in-dhokawade')], $this->page('/restaurants-in-dhokawade')['canonicals']);
        $this->assertSame([url('/eat-in-dhokawade')], $this->page('/eat-in-dhokawade')['canonicals']);

        $this->category('stay');
        $landing = app(LandingPageService::class);
        $this->assertSame(url('/luxury-villas-in-alibaug'), LandingController::canonicalFor($landing->resolve('luxury-stay-in-alibaug')));
    }

    public function test_sitemap_leaves_out_pages_that_point_elsewhere(): void
    {
        foreach (['one', 'two', 'three'] as $name) {
            $this->listing('eat', "cafe-{$name}");
        }
        $path = public_path('sitemap.xml');
        $original = file_exists($path) ? file_get_contents($path) : null;

        try {
            $this->artisan('sitemap:generate')->assertSuccessful();
            $xml = file_get_contents($path);
        } finally {
            $original === null ? @unlink($path) : file_put_contents($path, $original);
        }

        $this->assertStringContainsString('/eat-in-dhokawade<', $xml);
        $this->assertStringContainsString('/eat<', $xml);
        $this->assertStringNotContainsString('/eat-in-alibaug', $xml);
    }

    public function test_paginated_lists_are_their_own_canonical(): void
    {
        $this->listing('eat', 'cafe-one');

        $this->assertSame([url('/eat') . '?page=2'], $this->page('/eat?page=2')['canonicals']);
        $this->assertSame([url('/eat')], $this->page('/eat?page=1')['canonicals']);
        $this->assertSame([url('/eat')], $this->page('/eat?sort=price_low')['canonicals']);
        $this->assertSame([url('/blog') . '?page=3'], $this->page('/blog?page=3')['canonicals']);
    }

    public function test_listing_pages_have_business_schema_for_their_type(): void
    {
        $this->listing('stay', 'sea-villa');
        $this->listing('eat', 'sea-cafe');
        $this->listing('services', 'sea-plumbers');
        $this->listing('explore', 'sea-kayaks');
        $this->listing('events', 'sea-lawn');
        $this->listing('real-estate', 'sea-builders', ['listing_type' => 'business']);
        $this->listing('real-estate', 'sea-plot', ['listing_type' => 'sale']);

        $stay = $this->assertGoodPage('/stay/sea-villa', ['LodgingBusiness', 'BreadcrumbList']);
        $this->assertArrayNotHasKey('postalCode', $stay['schema']['LodgingBusiness']['address']);

        $eat = $this->assertGoodPage('/eat/sea-cafe', ['Restaurant', 'BreadcrumbList']);
        $this->assertSame(url('/eat/sea-cafe') . '#restaurant', $eat['schema']['Restaurant']['@id']);
        $this->assertNotEmpty($eat['schema']['Restaurant']['description']);

        foreach (['/services/sea-plumbers' => 'LocalBusiness', '/explore/sea-kayaks' => 'LocalBusiness',
                  '/events/sea-lawn' => 'EventVenue', '/real-estate/sea-builders' => 'LocalBusiness'] as $path => $type) {
            $business = $this->assertGoodPage($path, [$type, 'BreadcrumbList'])['schema'][$type];
            $this->assertSame(url($path), $business['url']);
            $this->assertSame('Dhokawade', $business['address']['addressLocality']);
            $this->assertSame('9876543210', $business['telephone']);
        }

        // A plot for sale is not a business.
        $plot = $this->assertGoodPage('/real-estate/sea-plot', ['BreadcrumbList']);
        $this->assertArrayNotHasKey('LocalBusiness', $plot['schema']);
    }

    public function test_blog_pages(): void
    {
        $this->blog();

        $this->assertGoodPage('/blog', ['Blog']);

        $post = $this->assertGoodPage('/blog/weekend-1', ['Article', 'BreadcrumbList']);
        // The image URL must be JSON, not HTML-escaped ("&amp;" breaks it).
        $this->assertSame('https://images.example.com/photo.jpg?auto=format&w=1200', $post['schema']['Article']['image']);

        $category = $this->assertGoodPage('/blog/category/travel-guides', ['BreadcrumbList', 'CollectionPage']);
        $this->assertSame(3, $category['schema']['CollectionPage']['mainEntity']['numberOfItems']);

        $tag = $this->assertGoodPage('/blog/tag/food-dining', ['BreadcrumbList', 'CollectionPage']);
        $this->assertStringNotContainsString('&amp;', $tag['schema']['CollectionPage']['description']);
    }

    public function test_indexable_pages_have_unique_titles_and_descriptions(): void
    {
        $this->listing('eat', 'sea-cafe');
        $this->listing('stay', 'sea-villa');
        $this->blog();

        $paths = ['/', '/how-to-reach', '/ferry-schedule', '/beaches', '/weather', '/local-markets', '/emergency',
            '/about-us', '/contact', '/plans', '/privacy-policy', '/terms-of-service', '/blog', '/eat', '/stay',
            '/area/dhokawade', '/eat/sea-cafe', '/stay/sea-villa', '/blog/weekend-1', '/blog/weekend-2',
            '/blog/category/travel-guides', '/blog/tag/food-dining'];

        $titles = $descriptions = [];
        foreach ($paths as $path) {
            $page = $this->page($path);
            $titles[$page['titles'][0]][] = $path;
            $descriptions[$page['descriptions'][0]][] = $path;
        }

        $this->assertSame([], array_filter($titles, fn ($p) => count($p) > 1), 'Duplicate titles');
        $this->assertSame([], array_filter($descriptions, fn ($p) => count($p) > 1), 'Duplicate descriptions');
    }
}
