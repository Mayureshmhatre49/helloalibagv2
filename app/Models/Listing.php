<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use OwenIt\Auditing\Contracts\Auditable;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

class Listing extends Model implements Auditable
{
    use HasFactory, HasSlug, \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'title', 'slug', 'category_id', 'area_id', 'description', 'price',
        'status', 'rejection_reason', 'is_featured', 'is_premium', 'created_by', 'approved_by',
        'approved_at', 'views_count', 'address', 'latitude', 'longitude', 'phone', 'email',
        'website', 'whatsapp', 'google_business_url', 'city_id', 'subscription_ready',
        'event_start_at', 'event_end_at', 'event_is_recurring',
        'is_verified', 'verified_at', 'verification_note', 'verified_by',
        'payment_received_at', 'payment_recorded_by', 'payment_note',
        'rejected_at', 'rejected_by',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'is_featured' => 'boolean',
        'is_premium' => 'boolean',
        'subscription_ready' => 'boolean',
        'approved_at' => 'datetime',
        'views_count' => 'integer',
        'event_start_at' => 'datetime',
        'event_end_at' => 'datetime',
        'event_is_recurring' => 'boolean',
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
        'payment_received_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('title')
            ->saveSlugsTo('slug');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    // Relationships
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function claims(): HasMany
    {
        return $this->hasMany(ListingClaim::class);
    }

    public function invites(): HasMany
    {
        return $this->hasMany(ListingInvite::class);
    }

    /**
     * A listing can be claimed when it is live, the Hello Alibaug team (an
     * admin account) still owns it, and its owner has not been verified.
     */
    public function isClaimable(): bool
    {
        return $this->status === 'approved'
            && ! $this->is_verified
            && (bool) $this->creator?->isAdmin();
    }

    /**
     * Instagram posts to show through Instagram's official embed, read from
     * the "instagram_posts" attribute (one post URL per line). Only well-formed
     * instagram.com post/reel links are accepted; anything else is ignored.
     *
     * @return array<int, array{url: string, embed: string, code: string}>
     */
    public function instagramEmbeds(): array
    {
        $raw = (string) $this->listingAttributes->firstWhere('attribute_key', 'instagram_posts')?->attribute_value;

        return collect(preg_split('/[\s,]+/', $raw, -1, PREG_SPLIT_NO_EMPTY))
            ->map(function (string $url) {
                if (! preg_match('#^https://(?:www\.)?instagram\.com/(?:[A-Za-z0-9_.]+/)?(p|reel)/([A-Za-z0-9_-]{5,40})/?(?:\?.*)?$#', trim($url), $m)) {
                    return null;
                }

                return [
                    'code'  => $m[2],
                    'url'   => "https://www.instagram.com/{$m[1]}/{$m[2]}/",
                    'embed' => "https://www.instagram.com/{$m[1]}/{$m[2]}/embed/captioned/",
                ];
            })
            ->filter()
            ->unique('code')
            ->take(8)
            ->values()
            ->all();
    }

    public function hasPendingClaim(): bool
    {
        return $this->claims()->pending()->exists();
    }

    public function listingAttributes(): HasMany
    {
        return $this->hasMany(ListingAttribute::class);
    }

    public function attributeValues(): HasMany
    {
        return $this->hasMany(ListingAttributeValue::class);
    }

    public function leads(): HasMany
    {
        return $this->hasMany(ListingLead::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ListingImage::class)->orderBy('sort_order');
    }

    public function primaryImage(): HasMany
    {
        return $this->hasMany(ListingImage::class)->where('is_primary', true);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('status', 'approved');
    }

    public function amenities(): BelongsToMany
    {
        return $this->belongsToMany(Amenity::class, 'listing_amenity');
    }

    public function blogPosts(): BelongsToMany
    {
        return $this->belongsToMany(BlogPost::class, 'blog_listing_relations', 'listing_id', 'blog_post_id');
    }

    public function seoMeta(): MorphOne
    {
        return $this->morphOne(SeoMeta::class, 'model');
    }

    // Scopes
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /**
     * Approved AND, for paid categories, actually paid — i.e. safe to expose
     * to external consumers (the public API). Must stay in sync with
     * requiresOfflinePayment()/offlinePaymentReceived() below.
     */
    public function scopePubliclyVisible($query)
    {
        return $query->approved()->where(function ($q) {
            $q->whereHas('category', fn ($c) => $c->whereNotIn('slug', Category::PAID_SLUGS))
                ->orWhereNotNull('payment_received_at');
        });
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopePremium($query)
    {
        return $query->where('is_premium', true);
    }

    // ── Event-specific scopes (for the /events-calendar view) ──

    public function scopeUpcomingEvents($query)
    {
        return $query->whereNotNull('event_start_at')
            ->where(function ($q) {
                $q->where('event_start_at', '>=', now())
                  ->orWhere('event_end_at', '>=', now());
            })
            ->orderBy('event_start_at');
    }

    public function scopeEventsBetween($query, \DateTimeInterface $from, \DateTimeInterface $to)
    {
        return $query->whereNotNull('event_start_at')
            ->where('event_start_at', '<=', $to)
            ->where(function ($q) use ($from) {
                $q->where('event_end_at', '>=', $from)
                  ->orWhere(function ($q2) use ($from) {
                      $q2->whereNull('event_end_at')->where('event_start_at', '>=', $from);
                  });
            })
            ->orderBy('event_start_at');
    }

    public function scopeThisWeekend($query)
    {
        // "This weekend" means Sat 00:00 IST through Sun 23:59 IST of the
        // current calendar week — works whether today is Mon or Sun.
        $tz = 'Asia/Kolkata';
        $sat = now($tz)->next(\Carbon\CarbonInterface::SATURDAY)->startOfDay();
        // If today *is* the weekend, use the current Sat/Sun window.
        if (now($tz)->isWeekend()) {
            $sat = now($tz)->startOfWeek(\Carbon\CarbonInterface::SATURDAY)->startOfDay();
        }
        $sun = $sat->copy()->addDay()->endOfDay();

        return $query->eventsBetween($sat, $sun);
    }

    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    public function scopeByArea($query, $areaId)
    {
        return $query->where('area_id', $areaId);
    }

    public function scopeSearch($query, ?string $term)
    {
        $boolean = self::toBooleanFullTextQuery($term);
        if ($boolean === null) return $query;

        return $query->whereRaw(
            'MATCH(title, description) AGAINST(? IN BOOLEAN MODE)',
            [$boolean]
        );
    }

    /**
     * Turn free-text user input into a safe MySQL BOOLEAN MODE expression.
     * Raw input containing operators (- + < > ( ) ~ * " @) makes MySQL throw a
     * syntax error, so strip every non word character, then require each
     * remaining word as a prefix match: "villa pool" -> "+villa* +pool*".
     * Words InnoDB never indexes (shorter than innodb_ft_min_token_size=3, or
     * default stopwords) are dropped — requiring them would match nothing.
     * Returns null when nothing searchable is left.
     */
    public static function toBooleanFullTextQuery(?string $term): ?string
    {
        if ($term === null) return null;

        static $stopwords = [
            'a', 'about', 'an', 'are', 'as', 'at', 'be', 'by', 'com', 'de', 'en',
            'for', 'from', 'how', 'i', 'in', 'is', 'it', 'la', 'of', 'on', 'or',
            'that', 'the', 'this', 'to', 'was', 'what', 'when', 'where', 'who',
            'will', 'with', 'und', 'www',
        ];

        // Keep letters, numbers and combining marks; everything else separates words.
        $clean = preg_replace('/[^\p{L}\p{N}\p{M}]+/u', ' ', $term) ?? '';
        $words = array_values(array_filter(
            preg_split('/\s+/u', trim($clean)) ?: [],
            fn ($w) => mb_strlen($w) >= 3 && !in_array(mb_strtolower($w), $stopwords, true)
        ));

        if (empty($words)) return null;

        // Cap the number of terms so a pasted paragraph can't build a huge query.
        $words = array_slice($words, 0, 10);

        return implode(' ', array_map(fn ($w) => '+' . $w . '*', $words));
    }

    // Helpers
    public function getDynamicAttribute(string $key): ?string
    {
        $attr = $this->listingAttributes()->where('attribute_key', $key)->first();
        return $attr?->attribute_value;
    }

    public function getAverageRating(): float
    {
        // Prefer a value pre-computed by withAvg('approvedReviews', 'rating')
        // so listing grids don't run one AVG query per card.
        if (array_key_exists('approved_reviews_avg_rating', $this->attributes)) {
            return round((float) ($this->attributes['approved_reviews_avg_rating'] ?? 0), 1);
        }

        if ($this->relationLoaded('approvedReviews')) {
            return round((float) ($this->approvedReviews->avg('rating') ?? 0), 1);
        }

        return round($this->approvedReviews()->avg('rating') ?? 0, 1);
    }

    public function getReviewsCount(): int
    {
        return $this->approvedReviews()->count();
    }

    /**
     * The primary image (or the first one). Uses the eager-loaded `images`
     * relation when present so card grids don't issue two queries per card.
     */
    public function getPrimaryImage(): ?ListingImage
    {
        if ($this->relationLoaded('images')) {
            return $this->images->firstWhere('is_primary', true) ?? $this->images->first();
        }

        return $this->images()->where('is_primary', true)->first()
            ?? $this->images()->first();
    }

    public function getPrimaryImageUrl(): ?string
    {
        $image = $this->getPrimaryImage();

        if (!$image || empty($image->path)) return null;

        // ListingImage::url normalises legacy "/storage/" prefixes and
        // passes absolute http(s) URLs through untouched.
        return $image->url;
    }

    public function setDynamicAttribute(string $key, ?string $value): void
    {
        $this->listingAttributes()->updateOrCreate(
            ['attribute_key' => $key],
            ['attribute_value' => $value]
        );
    }

    public function getDynamicAttributes(): array
    {
        return $this->listingAttributes()
            ->pluck('attribute_value', 'attribute_key')
            ->toArray();
    }

    public function incrementViews(): void
    {
        // Bump the counter with a plain query: going through Eloquent fires the
        // `updated` event (cache flush + sitemap regeneration in the observer)
        // on every page view and also bumps updated_at, which feeds sitemap
        // <lastmod>. A view is not a content change.
        \Illuminate\Support\Facades\DB::table('listings')->where('id', $this->id)->increment('views_count');
        $this->views_count = (int) $this->views_count + 1;
        $this->syncOriginalAttribute('views_count');

        // Also record the hit against today's bucket so the owner dashboard can
        // show a real trend rather than just a lifetime total. Done as a single
        // atomic upsert — firstOrCreate + increment would race under concurrent
        // views and trip the unique index. Never let analytics break a page view.
        try {
            \Illuminate\Support\Facades\DB::statement(
                'INSERT INTO listing_view_logs (listing_id, viewed_on, views, created_at, updated_at)
                 VALUES (?, ?, 1, NOW(), NOW())
                 ON DUPLICATE KEY UPDATE views = views + 1, updated_at = NOW()',
                [$this->id, now()->toDateString()]
            );
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Listing view log failed: ' . $e->getMessage());
        }
    }

    public function viewLogs(): HasMany
    {
        return $this->hasMany(ListingViewLog::class);
    }

    /**
     * Stay, Events and Real Estate are paid categories settled offline, so a
     * listing in one may not go live until an admin has recorded the payment.
     */
    public function requiresOfflinePayment(): bool
    {
        return Category::isPaidSlug($this->category?->slug);
    }

    public function offlinePaymentReceived(): bool
    {
        return $this->payment_received_at !== null;
    }

    /** Blocks approval: needs payment collected, but none recorded yet. */
    public function awaitingOfflinePayment(): bool
    {
        return $this->requiresOfflinePayment() && ! $this->offlinePaymentReceived();
    }

    // Tags relationship for 'Best For' Smart Tags
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'listing_tag');
    }

    /**
     * Listing Quality Score (0–100)
     * image(+20), description(+20), phone(+15), amenities(+15), area(+10), price(+10), whatsapp(+10)
     */
    public function getQualityScore(): int
    {
        $score = 0;

        if ($this->images()->count() > 0) $score += 20;
        if (!empty($this->description) && strlen($this->description) > 50) $score += 20;
        if (!empty($this->phone)) $score += 15;
        if ($this->amenities()->count() > 0) $score += 15;
        if (!empty($this->area_id)) $score += 10;
        if (!empty($this->price) && $this->price > 0) $score += 10;
        if (!empty($this->whatsapp)) $score += 10;

        return $score;
    }

    public function getQualityLabel(): string
    {
        $score = $this->getQualityScore();
        if ($score >= 80) return 'Excellent';
        if ($score >= 60) return 'Good';
        if ($score >= 40) return 'Fair';
        return 'Needs Work';
    }

    public function getQualityColor(): string
    {
        $score = $this->getQualityScore();
        if ($score >= 80) return 'text-emerald-600 bg-emerald-50';
        if ($score >= 60) return 'text-blue-600 bg-blue-50';
        if ($score >= 40) return 'text-amber-600 bg-amber-50';
        return 'text-red-600 bg-red-50';
    }

    /** The <title> the public page uses: the admin override, else one built from the listing. */
    public function seoTitle(): string
    {
        return $this->seoMeta?->meta_title
            ?: ($this->title . ' — ' . ($this->category?->name ?? 'Listing') . ' in Alibaug');
    }

    /** The meta description the public page uses: the admin override, else the listing's own text. */
    public function seoDescription(): string
    {
        return $this->seoMeta?->meta_description
            ?: \Illuminate\Support\Str::limit(strip_tags($this->description ?: ($this->title . ' — ' . ($this->category?->name ?? 'Listing') . ' in ' . ($this->area?->name ?? 'Alibaug') . ', Maharashtra. View photos, price, location and contact details on Hello Alibaug.')), 157, '...', true);
    }

    /**
     * What search engines get from the public page, as checks worth points.
     * Each: [label, points earned, points possible].
     */
    public function getSeoChecks(): array
    {
        $titleLen = mb_strlen($this->seoTitle());
        $hasOwnDesc = filled($this->seoMeta?->meta_description) || filled(trim(strip_tags((string) $this->description)));
        $descLen = mb_strlen($this->seoDescription());
        $words = str_word_count(strip_tags((string) $this->description));
        $images = $this->relationLoaded('images') ? $this->images->count() : $this->images()->count();
        $hasImage = filled($this->seoMeta?->og_image) || $images > 0;

        return [
            ['Page title 30–65 characters', $titleLen >= 30 && $titleLen <= 65 ? 20 : 10, 20],
            ['Description written for this listing', $hasOwnDesc ? ($descLen >= 120 ? 20 : 12) : 0, 20],
            ['Own photo for search and social previews', $hasImage ? 15 : 0, 15],
            ['At least 3 photos', $images >= 3 ? 10 : ($images > 0 ? 5 : 0), 10],
            ['Description of 150+ words', $words >= 150 ? 15 : ($words >= 60 ? 8 : 0), 15],
            ['Area and map location', ($this->area_id && $this->latitude && $this->longitude) ? 10 : ($this->area_id ? 5 : 0), 10],
            ['Phone number (shown to Google as contact info)', filled($this->phone) ? 10 : 0, 10],
        ];
    }

    /** SEO score (0–100) of the public listing page; see getSeoChecks(). */
    public function getSeoScore(): int
    {
        return (int) array_sum(array_column($this->getSeoChecks(), 1));
    }

    /** Short list of what would raise the score, for the admin tooltip. */
    public function getSeoMissing(): string
    {
        $missing = array_filter($this->getSeoChecks(), fn ($c) => $c[1] < $c[2]);

        return $missing ? 'To improve: ' . implode('; ', array_column($missing, 0)) : 'All checks pass';
    }

    public function getSeoLabel(): string
    {
        $score = $this->getSeoScore();
        if ($score >= 80) return 'Excellent';
        if ($score >= 60) return 'Good';
        if ($score >= 40) return 'Fair';
        if ($score > 0) return 'Needs Work';
        return 'Missing';
    }

    public function getSeoColor(): string
    {
        $score = $this->getSeoScore();
        if ($score >= 80) return 'text-emerald-600 bg-emerald-50';
        if ($score >= 60) return 'text-blue-600 bg-blue-50';
        if ($score >= 40) return 'text-amber-600 bg-amber-50';
        return 'text-red-600 bg-red-50';
    }
}
