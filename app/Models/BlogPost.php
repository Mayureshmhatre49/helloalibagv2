<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BlogPost extends Model
{
    use HasFactory;

    protected $fillable = [
        'author_id',
        'category_id',
        'title',
        'slug',
        'content',
        'excerpt',
        'featured_image',
        'featured_image_alt',
        'status',
        'is_featured',
        'views_count',
        'reading_time',
        'meta_title',
        'meta_description',
        'focus_keyword',
        'seo_score',
        'is_indexable',
        'published_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'is_featured' => 'boolean',
        'is_indexable' => 'boolean',
    ];

    /**
     * Bump a visitor counter (views / votes) without going through Eloquent:
     * no model events, and updated_at (sitemap <lastmod>) is left alone.
     */
    public function bumpCounter(string $column): void
    {
        if (!in_array($column, ['views_count', 'upvotes', 'downvotes'], true)) {
            throw new \InvalidArgumentException("Not a counter column: {$column}");
        }

        \Illuminate\Support\Facades\DB::table($this->getTable())->where('id', $this->id)->increment($column);
        $this->setAttribute($column, (int) $this->getAttribute($column) + 1);
        $this->syncOriginalAttribute($column);
    }

    protected static function booted(): void
    {
        // Keep the stored score in step with the post, whatever the browser sent.
        static::saving(function (BlogPost $post) {
            $post->seo_score = $post->computeSeoScore();
        });
    }

    /**
     * SEO score (0-100), using the same nine checks as the live score in the
     * post editor (resources/views/admin/blog/posts/form.blade.php).
     */
    public function computeSeoScore(): int
    {
        $keyword = mb_strtolower(trim((string) $this->focus_keyword));
        if ($keyword === '') {
            return 0;
        }

        $html = (string) $this->content;
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        $lower = mb_strtolower($text);
        $words = $text === '' ? 0 : count(preg_split('/\s+/u', $text));
        $title = mb_strtolower((string) ($this->meta_title ?: $this->title));
        $desc = mb_strtolower((string) ($this->meta_description ?: $this->excerpt));
        $slug = mb_strtolower((string) $this->slug);

        $checks = [];
        $checks[] = str_contains($title, $keyword) ? 1 : 0;
        $checks[] = str_starts_with($title, $keyword) ? 1 : (str_contains($title, $keyword) ? 0.5 : 0);
        $checks[] = str_contains($desc, $keyword) ? 1 : 0;
        $checks[] = str_contains($slug, preg_replace('/\s+/', '-', $keyword)) ? 1 : 0;
        $checks[] = str_contains($lower, $keyword) ? 1 : 0;
        $tLen = mb_strlen($title);
        $checks[] = ($tLen >= 40 && $tLen <= 60) ? 1 : ($tLen > 0 ? 0.5 : 0);
        $checks[] = $words >= 600 ? 1 : ($words >= 300 ? 0.5 : 0);

        $occurrences = substr_count($lower, $keyword);
        $density = $words > 0 ? ($occurrences * count(explode(' ', $keyword)) / $words) * 100 : 0;
        $checks[] = ($density >= 1.0 && $density <= 2.5) ? 1 : ($occurrences > 0 ? 0.5 : 0);

        $paragraphs = count(array_filter(
            preg_split('#</div>|<br>|</p>#', $html),
            fn ($p) => trim($p) !== '<br>' && strlen(trim($p)) > 10
        ));
        $wpp = $paragraphs > 0 ? $words / $paragraphs : $words;
        $checks[] = $wpp <= 80 ? 1 : 0.5;

        return (int) round(array_sum($checks) * 100 / 9);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function category()
    {
        return $this->belongsTo(BlogCategory::class, 'category_id');
    }

    public function tags()
    {
        return $this->belongsToMany(BlogTag::class, 'blog_post_tags', 'post_id', 'tag_id');
    }

    public function relatedListings()
    {
        return $this->belongsToMany(Listing::class, 'blog_listing_relations', 'blog_post_id', 'listing_id');
    }

    public function getReadingTimeAttribute($value): int
    {
        $words = str_word_count(strip_tags($this->content ?? ''));
        return max(1, (int) ceil($words / 220));
    }

    public function getFeaturedImageUrl(): string
    {
        if (!$this->featured_image) {
            return 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=1200&q=80';
        }

        if (str_starts_with($this->featured_image, 'http://') || str_starts_with($this->featured_image, 'https://')) {
            return $this->featured_image;
        }

        return asset('storage/' . $this->featured_image);
    }
}
