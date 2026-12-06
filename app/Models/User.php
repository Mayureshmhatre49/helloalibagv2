<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use OwenIt\Auditing\Contracts\Auditable;

class User extends Authenticatable implements MustVerifyEmail, Auditable
{
    use HasApiTokens, HasFactory, Notifiable, \OwenIt\Auditing\Auditable;

    // Never audit these sensitive columns
    protected $auditExclude = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_last_used_at',
    ];

    protected $fillable = [
        'name', 'email', 'password', 'phone', 'role_id', 'city_id',
        'bio', 'avatar', 'instagram', 'facebook', 'user_website',
        'google_id', 'facebook_id', 'two_factor_secret', 'two_factor_confirmed_at', 'two_factor_enabled',
        'two_factor_last_used_at', 'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'two_factor_confirmed_at' => 'datetime',
        'two_factor_enabled' => 'boolean',
        'is_active' => 'boolean',
        'password' => 'hashed',
    ];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function subscription(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Subscription::class);
    }

    public function hasActiveSubscription(): bool
    {
        return $this->subscription?->isActive() ?? false;
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class, 'created_by');
    }

    /**
     * Max listings this user may have, based on their plan. null = unlimited.
     * Admins are never capped. No active subscription falls back to the free cap.
     */
    public function listingLimit(): ?int
    {
        if ($this->isAdmin()) {
            return null;
        }

        return $this->subscription?->isActive()
            ? $this->subscription->listingLimit()
            : (\App\Models\Subscription::LISTING_LIMITS['free'] ?? 1);
    }

    /**
     * Listings that count toward the plan limit — everything except rejected
     * ones (they shouldn't permanently use a slot) and paid-category listings
     * (stay, events, real estate: billed offline, so they don't use a slot).
     */
    public function activeListingCount(): int
    {
        return $this->listings()
            ->where('status', '!=', 'rejected')
            ->whereHas('category', fn ($q) => $q->whereNotIn('slug', Category::PAID_SLUGS))
            ->count();
    }

    /**
     * Whether the user can create another listing under their plan. Paid
     * categories (stay, events, real estate) are settled offline and always
     * allowed (admin approves after payment), regardless of the listing limit.
     */
    public function canCreateListing(?string $categorySlug = null): bool
    {
        if (Category::isPaidSlug($categorySlug)) {
            return true;
        }

        $limit = $this->listingLimit();

        return $limit === null || $this->activeListingCount() < $limit;
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function classifieds(): HasMany
    {
        return $this->hasMany(Classified::class, 'seller_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }

    // Role helpers
    public function hasRole(string $role): bool
    {
        return $this->role?->slug === $role;
    }

    public function isAdmin(): bool
    {
        return $this->role?->slug === 'admin';
    }

    public function isOwner(): bool
    {
        return $this->role?->slug === 'owner';
    }

    public function isUser(): bool
    {
        return $this->role?->slug === 'user';
    }

    public function blogPosts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BlogPost::class, 'author_id');
    }

    public function getAvatarUrl(): string
    {
        if ($this->avatar) {
            if (str_starts_with($this->avatar, 'http')) {
                return $this->avatar;
            }
            return asset('storage/' . $this->avatar);
        }
        return 'https://ui-avatars.com/api/?name=' . urlencode($this->name) . '&background=1183d4&color=fff';
    }
}
