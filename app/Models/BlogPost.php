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
