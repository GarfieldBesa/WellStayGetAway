<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChannelConnection;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Services\ChannelSync\ChannelSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PropertyController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'status', 'listing_type', 'property_type']);

        $properties = Property::query()
            ->storefront()
            ->with('channelConnections')
            ->withCount(['inquiries', 'calendarBlocks' => fn ($q) => $q->active()->whereDate('end_date', '>=', now()->toDateString())])
            ->filter($filters)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.properties.index', [
            'properties' => $properties,
            'filters' => $filters,
            'statuses' => Property::STATUSES,
            'categories' => Property::CATEGORIES,
            'listingTypes' => Property::LISTING_TYPES,
            'propertyTypes' => Property::PROPERTY_TYPES,
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('admin.ota.create');
    }

    public function store(Request $request, ChannelSyncService $syncService): RedirectResponse
    {
        $data = $this->validateProperty($request);

        $airbnbIcalUrl = $data['airbnb_ical_url'] ?? null;
        $bookingIcalUrl = $data['booking_ical_url'] ?? null;

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('properties', 'public');
        } elseif (! empty($data['preset_image'])) {
            $data['image_path'] = $data['preset_image'];
        }

        $storedGalleryPaths = [];
        if ($request->hasFile('gallery_images')) {
            foreach ($request->file('gallery_images') as $file) {
                if ($file && $file->isValid()) {
                    $storedGalleryPaths[] = $file->store('properties', 'public');
                }
            }
        }

        if (empty($data['image_path']) && ! empty($storedGalleryPaths)) {
            $data['image_path'] = $storedGalleryPaths[0];
        }

        unset($data['image'], $data['gallery_images'], $data['remove_image_ids'], $data['preset_image'], $data['airbnb_ical_url'], $data['booking_ical_url']);

        // Allow submitting either nightly_rate or monthly/asking price smoothly
        if (($data['price'] ?? null) === null || $data['price'] === '') {
            $data['price'] = round(((float) ($data['nightly_rate'] ?? 0)) * 22, 2);
        }

        $data['currency'] = ($data['currency'] ?? null) ?: 'PHP';
        $data['country'] = ($data['country'] ?? null) ?: 'Philippines';
        $data['reviews_count'] = $data['reviews_count'] ?? 0;
        $data['user_id'] = $request->user()?->id;
        $data['is_featured'] = $request->boolean('is_featured');
        $data['amenities'] = array_values($data['amenities'] ?? []);

        $property = Property::query()->create($data);

        foreach ($storedGalleryPaths as $order => $galleryPath) {
            PropertyImage::query()->create([
                'property_id' => $property->id,
                'image_path' => $galleryPath,
                'sort_order' => $order,
            ]);
        }

        $connectedChannels = [];
        if (filled($airbnbIcalUrl)) {
            $airbnbConn = ChannelConnection::query()->create([
                'property_id' => $property->id,
                'channel' => 'airbnb',
                'name' => 'Airbnb — '.$property->title,
                'ical_import_url' => $airbnbIcalUrl,
                'is_active' => true,
            ]);
            $syncService->syncConnection($airbnbConn);
            $connectedChannels[] = 'Airbnb';
        }

        if (filled($bookingIcalUrl)) {
            $bookingConn = ChannelConnection::query()->create([
                'property_id' => $property->id,
                'channel' => 'booking_com',
                'name' => 'Booking.com — '.$property->title,
                'ical_import_url' => $bookingIcalUrl,
                'is_active' => true,
            ]);
            $syncService->syncConnection($bookingConn);
            $connectedChannels[] = 'Booking.com';
        }

        $channelNote = count($connectedChannels) > 0
            ? ' Connected to '.implode(' & ', $connectedChannels).'.'
            : '';

        return redirect()
            ->route('admin.properties.index')
            ->with('status', "Listing \"{$property->title}\" ({$property->city}, Philippines) has been submitted and saved.{$channelNote}");
    }

    public function edit(Property $property): View
    {
        $property->load('images');

        return view('admin.properties.edit', [
            'property' => $property,
            'statuses' => Property::STATUSES,
            'currencies' => Property::CURRENCIES,
            'provinces' => Property::PHILIPPINE_PROVINCES,
            'categories' => Property::CATEGORIES,
            'listingTypes' => Property::LISTING_TYPES,
            'propertyTypes' => Property::PROPERTY_TYPES,
            'amenityOptions' => Property::AMENITY_OPTIONS,
            'presetImages' => $this->presetImages(),
        ]);
    }

    public function update(Request $request, Property $property): RedirectResponse
    {
        $data = $this->validateProperty($request);

        if ($request->hasFile('image')) {
            $this->deleteStoredImage($property->image_path);
            $data['image_path'] = $request->file('image')->store('properties', 'public');
        } elseif (! empty($data['preset_image'])) {
            if ($property->image_path !== $data['preset_image']) {
                $this->deleteStoredImage($property->image_path);
            }
            $data['image_path'] = $data['preset_image'];
        }

        $removeImageIds = array_map('intval', (array) $request->input('remove_image_ids', []));

        unset($data['image'], $data['gallery_images'], $data['remove_image_ids'], $data['preset_image'], $data['airbnb_ical_url'], $data['booking_ical_url']);

        if (($data['price'] ?? null) === null || $data['price'] === '') {
            $data['price'] = round(((float) ($data['nightly_rate'] ?? $property->price)) * 22, 2);
        }

        if ($property->title !== $data['title']) {
            $data['slug'] = Property::generateUniqueSlug($data['title'], $property->id);
        }

        $data['currency'] = ($data['currency'] ?? null) ?: $property->currency ?: 'PHP';
        $data['country'] = ($data['country'] ?? null) ?: $property->country ?: 'Philippines';
        $data['is_featured'] = $request->boolean('is_featured');
        $data['amenities'] = array_values($data['amenities'] ?? []);

        $property->update($data);

        if (! empty($removeImageIds)) {
            $toRemove = $property->images()->whereIn('id', $removeImageIds)->get();
            foreach ($toRemove as $img) {
                $this->deleteStoredImage($img->image_path);
                $img->delete();
            }
        }

        if ($request->hasFile('gallery_images')) {
            $nextOrder = ((int) $property->images()->max('sort_order')) + 1;
            foreach ($request->file('gallery_images') as $file) {
                if ($file && $file->isValid()) {
                    $path = $file->store('properties', 'public');
                    PropertyImage::query()->create([
                        'property_id' => $property->id,
                        'image_path' => $path,
                        'sort_order' => $nextOrder++,
                    ]);
                    if (blank($property->image_path)) {
                        $property->update(['image_path' => $path]);
                    }
                }
            }
        }

        return redirect()
            ->route('admin.properties.index')
            ->with('status', "Property \"{$property->title}\" has been updated.");
    }

    public function destroy(Property $property): RedirectResponse
    {
        $title = $property->title;
        foreach ($property->images as $img) {
            $this->deleteStoredImage($img->image_path);
        }
        $this->deleteStoredImage($property->image_path);
        $property->delete();

        return redirect()
            ->route('admin.properties.index')
            ->with('status', "Property \"{$title}\" has been deleted.");
    }

    public function toggleFeatured(Property $property): RedirectResponse
    {
        $property->update(['is_featured' => ! $property->is_featured]);

        return back()->with(
            'status',
            $property->is_featured
                ? "\"{$property->title}\" marked as featured."
                : "\"{$property->title}\" removed from featured."
        );
    }

    public function updateStatus(Request $request, Property $property): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(Property::STATUSES))],
        ]);

        $property->update(['status' => $validated['status']]);

        return back()->with('status', "Status for \"{$property->title}\" updated to ".Property::STATUSES[$validated['status']].'.');
    }

    private function validateProperty(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'min:3'],
            'house_rules' => ['nullable', 'string', 'max:3000'],
            'landmarks' => ['nullable', 'string', 'max:2000'],
            'host_contact_phone' => ['nullable', 'string', 'max:40'],
            'property_type' => ['required', Rule::in(array_keys(Property::PROPERTY_TYPES))],
            'category' => ['nullable', Rule::in(array_keys(Property::CATEGORIES))],
            'listing_type' => ['required', Rule::in(array_keys(Property::LISTING_TYPES))],
            'status' => ['required', Rule::in(array_keys(Property::STATUSES))],
            'currency' => ['nullable', Rule::in(array_keys(Property::CURRENCIES))],
            'price' => ['nullable', 'required_without:nightly_rate', 'numeric', 'min:0', 'max:999999999'],
            'nightly_rate' => ['nullable', 'required_without:price', 'numeric', 'min:0', 'max:9999999'],
            'cleaning_fee' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'security_deposit' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'min_nights' => ['nullable', 'integer', 'min:1', 'max:90'],
            'check_in_time' => ['nullable', 'string', 'max:16'],
            'check_out_time' => ['nullable', 'string', 'max:16'],
            'bedrooms' => ['required', 'integer', 'min:0', 'max:30'],
            'max_guests' => ['nullable', 'integer', 'min:1', 'max:40'],
            'bathrooms' => ['required', 'numeric', 'min:0', 'max:30'],
            'area_sqft' => ['nullable', 'integer', 'min:50', 'max:500000'],
            'area_sqm' => ['nullable', 'integer', 'min:10', 'max:100000'],
            'rating' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'reviews_count' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'badge_label' => ['nullable', 'string', 'max:48'],
            'address' => ['required', 'string', 'max:200'],
            'barangay' => ['nullable', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:64'],
            'zip_code' => ['nullable', 'string', 'max:24'],
            'country' => ['nullable', 'string', 'max:64'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,jfif,png,webp,gif,avif', 'max:10240'],
            'gallery_images' => ['nullable', 'array', 'max:20'],
            'gallery_images.*' => ['image', 'mimes:jpg,jpeg,jfif,png,webp,gif,avif', 'max:10240'],
            'remove_image_ids' => ['nullable', 'array'],
            'remove_image_ids.*' => ['integer'],
            'preset_image' => ['nullable', 'string', Rule::in(array_keys($this->presetImages()))],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['string', 'max:60'],
            'is_featured' => ['nullable', 'boolean'],
            'airbnb_ical_url' => ['nullable', 'url', 'max:1000'],
            'booking_ical_url' => ['nullable', 'url', 'max:1000'],
        ]);
    }

    private function deleteStoredImage(?string $path): void
    {
        if (blank($path)) {
            return;
        }

        if (Str::startsWith($path, ['http://', 'https://', 'images/', '/images/'])) {
            return;
        }

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function presetImages(): array
    {
        return [
            'images/properties/amalfi-villa.jpg' => 'Coastal Cliffside Villa',
            'images/properties/soho-loft.jpg' => 'Modern Urban Skylight Loft',
            'images/properties/kyoto-machiya.jpg' => 'Tropical Timber Sanctuary',
            'images/properties/aspen-chalet.jpg' => 'Highland Mountain Chalet (Baguio / Tagaytay)',
            'images/properties/lisbon-penthouse.jpg' => 'Sunlit City Rooftop Penthouse',
            'images/properties/joshua-tree-pavilion.jpg' => 'Minimalist Private Villa Pavilion',
            'images/properties/cotswolds-barn.jpg' => 'Heritage Stone & Wood Villa',
        ];
    }
}
