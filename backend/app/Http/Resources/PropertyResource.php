<?php

namespace App\Http\Resources;

use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Property
 */
class PropertyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'house_rules' => $this->house_rules,
            'landmarks' => $this->landmarks,
            'host_contact_phone' => $this->host_contact_phone,
            'property_type' => $this->property_type,
            'property_type_label' => Property::PROPERTY_TYPES[$this->property_type] ?? ucfirst($this->property_type),
            'category' => $this->category ?? 'villas',
            'category_label' => Property::CATEGORIES[$this->category] ?? ucfirst((string) $this->category),
            'listing_type' => $this->listing_type,
            'listing_type_label' => Property::LISTING_TYPES[$this->listing_type] ?? ucfirst($this->listing_type),
            'status' => $this->status,
            'status_label' => Property::STATUSES[$this->status] ?? ucfirst($this->status),
            'currency' => strtoupper((string) ($this->currency ?: 'PHP')),
            'currency_symbol' => $this->currency_symbol,
            'price' => (float) $this->price,
            'nightly_rate' => $this->effective_nightly_rate,
            'cleaning_fee' => $this->cleaning_fee !== null ? (float) $this->cleaning_fee : null,
            'security_deposit' => $this->security_deposit !== null ? (float) $this->security_deposit : null,
            'min_nights' => (int) ($this->min_nights ?? 1),
            'check_in_time' => $this->check_in_time ?: '14:00',
            'check_out_time' => $this->check_out_time ?: '12:00',
            'formatted_price' => $this->formatted_price,
            'formatted_nightly_rate' => $this->formatted_nightly_rate,
            'price_suffix' => $this->price_suffix,
            'connected_channels' => $this->relationLoaded('channelConnections')
                ? $this->channelConnections
                    ->where('is_active', true)
                    ->pluck('channel')
                    ->unique()
                    ->values()
                    ->all()
                : [],
            'bedrooms' => $this->bedrooms,
            'max_guests' => $this->max_guests ?? max(2, $this->bedrooms * 2),
            'bathrooms' => $this->bathrooms,
            'area_sqft' => $this->area_sqft,
            'area_sqm' => $this->area_sqm,
            'rating' => $this->rating !== null ? round((float) $this->rating, 2) : null,
            'reviews_count' => (int) ($this->reviews_count ?? 0),
            'badge_label' => $this->badge_label,
            'address' => $this->address,
            'barangay' => $this->barangay,
            'city' => $this->city,
            'state' => $this->state,
            'zip_code' => $this->zip_code,
            'country' => $this->country ?: 'Philippines',
            'full_address' => $this->full_address,
            'image_url' => $this->image_url,
            'images' => $this->gallery_images,
            'images_count' => count($this->gallery_images),
            'amenities' => $this->amenities ?? [],
            'is_featured' => $this->is_featured,
            'published_at' => $this->published_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
