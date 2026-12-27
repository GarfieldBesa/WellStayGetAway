<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Property extends Model
{
    use HasFactory;

    public const CURRENCIES = [
        'PHP' => 'PHP (₱) — Philippine Peso',
        'USD' => 'USD ($) — US Dollar',
    ];

    public const PHILIPPINE_PROVINCES = [
        'Metro Manila (NCR)',
        'Aklan (Boracay)',
        'Albay',
        'Bataan',
        'Batangas',
        'Benguet (Baguio)',
        'Bohol',
        'Bulacan',
        'Camarines Sur',
        'Camiguin',
        'Cavite (Tagaytay)',
        'Cebu',
        'Davao del Sur',
        'Ilocos Norte',
        'Ilocos Sur',
        'Iloilo',
        'Laguna',
        'La Union',
        'Misamis Oriental',
        'Negros Occidental',
        'Negros Oriental',
        'Palawan (El Nido / Coron)',
        'Pampanga',
        'Pangasinan',
        'Quezon',
        'Rizal',
        'Siquijor',
        'Surigao del Norte (Siargao)',
        'Zambales',
    ];

    public const CATEGORIES = [
        'villas' => 'Villas',
        'city-lofts' => 'City Lofts',
        'alpine' => 'Alpine',
        'coastal' => 'Coastal',
        'historic' => 'Historic',
    ];

    public const PROPERTY_TYPES = [
        'condo' => 'Condominium / Unit',
        'house' => 'House & Lot / Villa',
        'apartment' => 'Apartment / Loft',
        'townhouse' => 'Townhouse',
        'resort' => 'Beach / Resort Villa',
        'commercial' => 'Commercial Space',
        'land' => 'Lot / Land',
    ];

    public const LISTING_TYPES = [
        'rent' => 'For Rent',
        'sale' => 'For Sale',
    ];

    public const STATUSES = [
        'published' => 'Published',
        'draft' => 'Draft',
        'rented' => 'Rented',
        'sold' => 'Sold',
        'ota_only' => 'OTA Sync Only',
    ];

    public const AMENITY_OPTIONS = [
        'Fiber Wi-Fi / Starlink',
        'Air Conditioning',
        'Swimming Pool',
        'Free Parking',
        '24/7 Security & Lobby',
        'Backup Generator',
        'Kitchenette',
        'Balcony / Terrace',
        'Beachfront / Sea View',
        'Smart TV & Netflix',
        'Bidet & Hot Shower',
        'Washer & Dryer',
        'Dedicated Workspace',
        'Pet Friendly',
        'Elevator',
        'Garden',
        'Fitness Center',
        'Smart Home',
    ];

    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'ical_token',
        'description',
        'house_rules',
        'landmarks',
        'host_contact_phone',
        'property_type',
        'category',
        'listing_type',
        'status',
        'is_ota_only',
        'currency',
        'price',
        'nightly_rate',
        'cleaning_fee',
        'security_deposit',
        'min_nights',
        'check_in_time',
        'check_out_time',
        'bedrooms',
        'max_guests',
        'bathrooms',
        'area_sqft',
        'area_sqm',
        'rating',
        'reviews_count',
        'address',
        'barangay',
        'city',
        'state',
        'zip_code',
        'country',
        'image_path',
        'amenities',
        'is_featured',
        'badge_label',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'nightly_rate' => 'decimal:2',
            'cleaning_fee' => 'decimal:2',
            'security_deposit' => 'decimal:2',
            'min_nights' => 'integer',
            'bathrooms' => 'float',
            'bedrooms' => 'integer',
            'max_guests' => 'integer',
            'area_sqft' => 'integer',
            'area_sqm' => 'integer',
            'rating' => 'float',
            'reviews_count' => 'integer',
            'amenities' => 'array',
            'is_featured' => 'boolean',
            'is_ota_only' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Property $property): void {
            if (blank($property->slug)) {
                $property->slug = static::generateUniqueSlug($property->title);
            }

            if (blank($property->ical_token)) {
                $property->ical_token = Str::random(32);
            }

            if ($property->status === 'published' && $property->published_at === null) {
                $property->published_at = now();
            }
        });

        static::updating(function (Property $property): void {
            if ($property->isDirty('status') && $property->status === 'published' && $property->published_at === null) {
                $property->published_at = now();
            }
        });
    }

    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'property';
        $slug = $base;
        $counter = 2;

        while (
            static::query()
                ->when($ignoreId, fn (Builder $query) => $query->where('id', '!=', $ignoreId))
                ->where('slug', $slug)
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function inquiries(): HasMany
    {
        return $this->hasMany(Inquiry::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(PropertyImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Ordered, deduplicated gallery list (cover image first, then additional uploaded photos).
     *
     * @return list<array{id: ?int, url: string, caption: ?string}>
     */
    public function getGalleryImagesAttribute(): array
    {
        $gallery = [];
        $seenUrls = [];

        if (filled($this->image_path)) {
            $coverUrl = $this->image_url;
            $gallery[] = [
                'id' => null,
                'url' => $coverUrl,
                'caption' => $this->title,
            ];
            $seenUrls[$coverUrl] = true;
        }

        $items = $this->relationLoaded('images') ? $this->images : $this->images()->get();
        foreach ($items as $img) {
            $url = $img->image_url;
            if (isset($seenUrls[$url])) {
                continue;
            }
            $gallery[] = [
                'id' => $img->id,
                'url' => $url,
                'caption' => $img->caption ?: $this->title,
            ];
            $seenUrls[$url] = true;
        }

        if (empty($gallery)) {
            $gallery[] = [
                'id' => null,
                'url' => $this->image_url,
                'caption' => $this->title,
            ];
        }

        return $gallery;
    }

    public function channelConnections(): HasMany
    {
        return $this->hasMany(ChannelConnection::class);
    }

    public function calendarBlocks(): HasMany
    {
        return $this->hasMany(CalendarBlock::class);
    }

    public function scopeAvailableBetween(Builder $query, string $checkIn, string $checkOut): Builder
    {
        return $query->whereDoesntHave('calendarBlocks', function (Builder $q) use ($checkIn, $checkOut): void {
            $q->active()->overlapping($checkIn, $checkOut);
        });
    }

    public function hasConflictBetween(string $checkIn, string $checkOut, ?int $ignoreBlockId = null): bool
    {
        return $this->calendarBlocks()
            ->active()
            ->when($ignoreBlockId, fn (Builder $q) => $q->where('id', '!=', $ignoreBlockId))
            ->overlapping($checkIn, $checkOut)
            ->exists();
    }

    public function getIcalExportUrlAttribute(): string
    {
        $token = $this->ical_token ?: 'feed';

        return url("/ical/properties/{$this->slug}/{$token}.ics");
    }

    public function getEffectiveNightlyRateAttribute(): float
    {
        if ($this->nightly_rate !== null && (float) $this->nightly_rate > 0) {
            return (float) $this->nightly_rate;
        }

        if ($this->listing_type === 'rent') {
            return round(((float) $this->price) / 22, 0);
        }

        return max(150.0, round(((float) $this->price) * 0.00045, 0));
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')->where('is_ota_only', false);
    }

    public function scopeStorefront(Builder $query): Builder
    {
        return $query->where('is_ota_only', false);
    }

    public function scopeOtaOnly(Builder $query): Builder
    {
        return $query->where('is_ota_only', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['search'] ?? null, function (Builder $q, string $search): void {
                $term = '%'.trim($search).'%';
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('title', 'like', $term)
                        ->orWhere('description', 'like', $term)
                        ->orWhere('address', 'like', $term)
                        ->orWhere('city', 'like', $term)
                        ->orWhere('state', 'like', $term);
                });
            })
            ->when($filters['listing_type'] ?? null, fn (Builder $q, string $type) => $q->where('listing_type', $type))
            ->when($filters['property_type'] ?? null, fn (Builder $q, string $type) => $q->where('property_type', $type))
            ->when($filters['category'] ?? null, fn (Builder $q, string $cat) => $q->where('category', $cat))
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['city'] ?? null, fn (Builder $q, string $city) => $q->where('city', $city))
            ->when(isset($filters['min_price']) && $filters['min_price'] !== '' && $filters['min_price'] !== null, fn (Builder $q) => $q->where('price', '>=', (float) $filters['min_price']))
            ->when(isset($filters['max_price']) && $filters['max_price'] !== '' && $filters['max_price'] !== null, fn (Builder $q) => $q->where('price', '<=', (float) $filters['max_price']))
            ->when(isset($filters['bedrooms']) && $filters['bedrooms'] !== '' && $filters['bedrooms'] !== null, fn (Builder $q) => $q->where('bedrooms', '>=', (int) $filters['bedrooms']))
            ->when(! empty($filters['featured']), fn (Builder $q) => $q->where('is_featured', true));
    }

    public function getImageUrlAttribute(): string
    {
        if (blank($this->image_path)) {
            return url('/images/properties/modern-apartment.svg');
        }

        if (Str::startsWith($this->image_path, ['http://', 'https://'])) {
            return $this->image_path;
        }

        if (Str::startsWith($this->image_path, ['/images/', 'images/'])) {
            return url('/'.ltrim($this->image_path, '/'));
        }

        return url('/media/'.ltrim($this->image_path, '/'));
    }

    public function getCurrencySymbolAttribute(): string
    {
        return strtoupper((string) ($this->currency ?: 'PHP')) === 'USD' ? '$' : '₱';
    }

    public function getFormattedPriceAttribute(): string
    {
        return $this->currency_symbol.number_format((float) $this->price, 0);
    }

    public function getFormattedNightlyRateAttribute(): string
    {
        return $this->currency_symbol.number_format($this->effective_nightly_rate, 0);
    }

    public function getPriceSuffixAttribute(): string
    {
        return $this->listing_type === 'rent' ? '/mo' : '';
    }

    public function getFullAddressAttribute(): string
    {
        $barangay = filled($this->barangay) ? 'Brgy. '.preg_replace('/^brgy\.?\s*/i', '', trim((string) $this->barangay)) : null;
        $country = ($this->country && $this->country !== 'International') ? $this->country : null;

        return collect([$this->address, $barangay, $this->city, $this->state, $this->zip_code, $country])
            ->filter()
            ->implode(', ');
    }
}
