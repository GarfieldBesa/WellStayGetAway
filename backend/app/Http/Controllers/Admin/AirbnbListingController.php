<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CalendarBlock;
use App\Models\ChannelConnection;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Services\ChannelSync\ChannelSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AirbnbListingController extends Controller
{
    public function create(): View
    {
        return view('admin.airbnb.create', [
            'property' => new Property([
                'status' => 'published',
                'currency' => 'PHP',
                'country' => 'Philippines',
                'state' => 'Metro Manila (NCR)',
                'listing_type' => 'rent',
                'property_type' => 'condo',
                'category' => 'city-lofts',
                'badge_label' => 'Gold Managed',
                'bedrooms' => 2,
                'bathrooms' => 1.0,
                'max_guests' => 4,
                'min_nights' => 1,
                'check_in_time' => '14:00',
                'check_out_time' => '12:00',
                'rating' => 4.95,
                'amenities' => ['Fiber Wi-Fi / Starlink', 'Air Conditioning', '24/7 Security & Lobby'],
            ]),
            'channels' => ChannelConnection::CHANNELS,
            'channelColors' => ChannelConnection::CHANNEL_COLORS,
            'blockSources' => CalendarBlock::SOURCES,
            'statuses' => Property::STATUSES,
            'currencies' => Property::CURRENCIES,
            'provinces' => Property::PHILIPPINE_PROVINCES,
            'categories' => Property::CATEGORIES,
            'propertyTypes' => Property::PROPERTY_TYPES,
            'amenityOptions' => Property::AMENITY_OPTIONS,
            'presetImages' => $this->presetImages(),
        ]);
    }

    public function store(Request $request, ChannelSyncService $syncService): RedirectResponse
    {
        $channelKeys = array_keys(ChannelConnection::CHANNELS);
        $sourceKeys = array_keys(CalendarBlock::SOURCES);

        $validated = $request->validate([
            // Listing Details
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'min:3'],
            'house_rules' => ['nullable', 'string', 'max:3000'],
            'landmarks' => ['nullable', 'string', 'max:2000'],
            'host_contact_phone' => ['nullable', 'string', 'max:40'],
            'property_type' => ['required', Rule::in(array_keys(Property::PROPERTY_TYPES))],
            'category' => ['nullable', Rule::in(array_keys(Property::CATEGORIES))],
            'status' => ['required', Rule::in(array_keys(Property::STATUSES))],
            'currency' => ['nullable', Rule::in(array_keys(Property::CURRENCIES))],
            'nightly_rate' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'cleaning_fee' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'security_deposit' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'min_nights' => ['nullable', 'integer', 'min:1', 'max:90'],
            'check_in_time' => ['nullable', 'string', 'max:16'],
            'check_out_time' => ['nullable', 'string', 'max:16'],
            'bedrooms' => ['required', 'integer', 'min:0', 'max:30'],
            'bathrooms' => ['required', 'numeric', 'min:0', 'max:30'],
            'max_guests' => ['required', 'integer', 'min:1', 'max:40'],
            'area_sqm' => ['nullable', 'integer', 'min:10', 'max:100000'],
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
            'preset_image' => ['nullable', 'string', Rule::in(array_keys($this->presetImages()))],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['string', 'max:60'],
            'is_featured' => ['nullable', 'boolean'],

            // Universal Multi-OTA Channel Repeater (Airbnb, Agoda, Booking.com, Expedia, Trip.com, Vrbo, etc.)
            'channels' => ['nullable', 'array'],
            'channels.*.channel' => ['nullable', Rule::in($channelKeys)],
            'channels.*.external_listing_url' => ['nullable', 'url', 'max:500'],
            'channels.*.ical_import_url' => ['nullable', 'url', 'max:1000'],
            'channels.*.ics_file' => ['nullable', 'file', 'max:2048'],

            // Backward-compatible single-channel fields
            'airbnb_listing_url' => ['nullable', 'url', 'max:500'],
            'airbnb_ical_url' => ['nullable', 'url', 'max:1000'],
            'airbnb_ics_file' => ['nullable', 'file', 'max:2048'],
            'booking_ical_url' => ['nullable', 'url', 'max:1000'],

            // Manual Initial Booked Dates (any source channel)
            'initial_blocks' => ['nullable', 'array'],
            'initial_blocks.*.source' => ['nullable', Rule::in($sourceKeys)],
            'initial_blocks.*.start_date' => ['nullable', 'date'],
            'initial_blocks.*.end_date' => ['nullable', 'date'],
            'initial_blocks.*.guest_name' => ['nullable', 'string', 'max:120'],
        ]);

        // Reject duplicate platforms within the submitted channels[] repeater
        $seenChannels = [];
        $channelDuplicateErrors = [];
        foreach ($request->input('channels', []) as $idx => $row) {
            $channelKey = $row['channel'] ?? null;
            if (! $channelKey || ! array_key_exists($channelKey, ChannelConnection::CHANNELS)) {
                continue;
            }
            $hasDetails = trim((string) ($row['external_listing_url'] ?? '')) !== ''
                || trim((string) ($row['ical_import_url'] ?? '')) !== ''
                || $request->hasFile("channels.{$idx}.ics_file");
            if (! $hasDetails) {
                continue;
            }
            if (in_array($channelKey, $seenChannels, true)) {
                $label = ChannelConnection::CHANNELS[$channelKey];
                $channelDuplicateErrors["channels.{$idx}.channel"] = "Duplicate platform selected: {$label} can only be added once per listing.";
            }
            $seenChannels[] = $channelKey;
        }
        if ($channelDuplicateErrors !== []) {
            return back()->withErrors($channelDuplicateErrors)->withInput();
        }

        // Validate that each filled initial block has end_date > start_date
        $validInitialBlocks = [];
        foreach ($validated['initial_blocks'] ?? [] as $index => $row) {
            $start = trim((string) ($row['start_date'] ?? ''));
            $end = trim((string) ($row['end_date'] ?? ''));
            if ($start === '' && $end === '') {
                continue;
            }
            if ($start === '' || $end === '' || $end <= $start) {
                return back()
                    ->withErrors(["initial_blocks.{$index}.end_date" => 'Check-out date must be after the check-in date.'])
                    ->withInput();
            }
            $validInitialBlocks[] = [
                'source' => ($row['source'] ?? null) ?: 'airbnb',
                'start_date' => $start,
                'end_date' => $end,
                'guest_name' => trim((string) ($row['guest_name'] ?? '')) ?: null,
            ];
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('properties', 'public');
        } elseif (! empty($validated['preset_image'])) {
            $imagePath = $validated['preset_image'];
        }

        $storedGalleryPaths = [];
        if ($request->hasFile('gallery_images')) {
            foreach ($request->file('gallery_images') as $file) {
                if ($file && $file->isValid()) {
                    $storedGalleryPaths[] = $file->store('properties', 'public');
                }
            }
        }

        // If admin uploaded multiple photos without picking a separate cover, promote the first photo to cover
        if ($imagePath === null && ! empty($storedGalleryPaths)) {
            $imagePath = $storedGalleryPaths[0];
        }

        $nightlyRate = (float) $validated['nightly_rate'];

        $property = Property::query()->create([
            'user_id' => $request->user()?->id,
            'title' => $validated['title'],
            'description' => $validated['description'],
            'house_rules' => $validated['house_rules'] ?? null,
            'landmarks' => $validated['landmarks'] ?? null,
            'host_contact_phone' => $validated['host_contact_phone'] ?? null,
            'property_type' => $validated['property_type'],
            'category' => ($validated['category'] ?? null) ?: 'villas',
            'listing_type' => 'rent',
            'status' => $validated['status'],
            'currency' => ($validated['currency'] ?? null) ?: 'PHP',
            'price' => round($nightlyRate * 22, 2),
            'nightly_rate' => $nightlyRate,
            'cleaning_fee' => $validated['cleaning_fee'] ?? null,
            'security_deposit' => $validated['security_deposit'] ?? null,
            'min_nights' => $validated['min_nights'] ?? 1,
            'check_in_time' => ($validated['check_in_time'] ?? null) ?: '14:00',
            'check_out_time' => ($validated['check_out_time'] ?? null) ?: '12:00',
            'bedrooms' => $validated['bedrooms'],
            'bathrooms' => $validated['bathrooms'],
            'max_guests' => $validated['max_guests'],
            'area_sqm' => $validated['area_sqm'] ?? null,
            'reviews_count' => 0,
            'badge_label' => ($validated['badge_label'] ?? null) ?: 'Gold Managed',
            'address' => $validated['address'],
            'barangay' => $validated['barangay'] ?? null,
            'city' => $validated['city'],
            'state' => $validated['state'] ?? null,
            'zip_code' => $validated['zip_code'] ?? null,
            'country' => ($validated['country'] ?? null) ?: 'Philippines',
            'image_path' => $imagePath,
            'amenities' => array_values($validated['amenities'] ?? []),
            'is_featured' => $request->boolean('is_featured'),
        ]);

        foreach ($storedGalleryPaths as $order => $galleryPath) {
            PropertyImage::query()->create([
                'property_id' => $property->id,
                'image_path' => $galleryPath,
                'sort_order' => $order,
            ]);
        }

        /** @var array<string, ChannelConnection> $connectionsByChannel */
        $connectionsByChannel = [];
        $blockedCount = 0;
        $syncNotes = [];
        $linkedLabels = [];

        // 1. Process universal Multi-OTA channels[] rows
        foreach ($request->input('channels', []) as $idx => $row) {
            $channelKey = $row['channel'] ?? null;
            if (! $channelKey || ! array_key_exists($channelKey, ChannelConnection::CHANNELS)) {
                continue;
            }

            $extUrl = trim((string) ($row['external_listing_url'] ?? '')) ?: null;
            $icalUrl = trim((string) ($row['ical_import_url'] ?? '')) ?: null;
            $uploadedIcs = $request->file("channels.{$idx}.ics_file");

            // Skip completely blank extra rows unless it's the only row and user wants it linked
            if ($extUrl === null && $icalUrl === null && ! $uploadedIcs) {
                continue;
            }

            $label = ChannelConnection::CHANNELS[$channelKey];
            $connection = ChannelConnection::query()->create([
                'property_id' => $property->id,
                'channel' => $channelKey,
                'name' => "{$label} — {$property->title}",
                'external_listing_url' => $extUrl,
                'ical_import_url' => $icalUrl,
                'is_active' => true,
            ]);

            $connectionsByChannel[$channelKey] = $connection;
            $linkedLabels[] = $label;

            if ($uploadedIcs) {
                $icsRaw = (string) $uploadedIcs->get();
                if (str_contains($icsRaw, 'BEGIN:VCALENDAR')) {
                    $res = $syncService->syncFromIcalContent($connection, $icsRaw);
                    $blockedCount += $res['imported'];
                    $syncNotes[] = "{$label}: {$res['imported']} booking(s) imported from .ics";
                }
            } elseif ($icalUrl) {
                $res = $syncService->syncConnection($connection);
                if ($res['status'] === 'success') {
                    $blockedCount += $res['imported'];
                    $syncNotes[] = "{$label}: {$res['imported']} booking(s) synced";
                } else {
                    $syncNotes[] = "{$label}: linked (sync note: {$res['error']})";
                }
            }
        }

        // 2. Support backward-compatible airbnb_* & booking_ical_url fields
        $hasLegacyAirbnb = filled($validated['airbnb_listing_url'] ?? null)
            || filled($validated['airbnb_ical_url'] ?? null)
            || $request->hasFile('airbnb_ics_file');

        if ($hasLegacyAirbnb && ! isset($connectionsByChannel['airbnb'])) {
            $airbnbConn = ChannelConnection::query()->create([
                'property_id' => $property->id,
                'channel' => 'airbnb',
                'name' => 'Airbnb — '.$property->title,
                'external_listing_url' => $validated['airbnb_listing_url'] ?? null,
                'ical_import_url' => $validated['airbnb_ical_url'] ?? null,
                'is_active' => true,
            ]);
            $connectionsByChannel['airbnb'] = $airbnbConn;
            $linkedLabels[] = 'Airbnb';

            if ($request->hasFile('airbnb_ics_file')) {
                $icsRaw = (string) $request->file('airbnb_ics_file')->get();
                if (str_contains($icsRaw, 'BEGIN:VCALENDAR')) {
                    $res = $syncService->syncFromIcalContent($airbnbConn, $icsRaw);
                    $blockedCount += $res['imported'];
                    $syncNotes[] = "Airbnb: {$res['imported']} booking(s) imported from .ics";
                }
            } elseif (filled($validated['airbnb_ical_url'] ?? null)) {
                $res = $syncService->syncConnection($airbnbConn);
                if ($res['status'] === 'success') {
                    $blockedCount += $res['imported'];
                    $syncNotes[] = "Airbnb: {$res['imported']} booking(s) synced";
                }
            }
        }

        if (filled($validated['booking_ical_url'] ?? null) && ! isset($connectionsByChannel['booking_com'])) {
            $bookingConn = ChannelConnection::query()->create([
                'property_id' => $property->id,
                'channel' => 'booking_com',
                'name' => 'Booking.com — '.$property->title,
                'ical_import_url' => $validated['booking_ical_url'],
                'is_active' => true,
            ]);
            $connectionsByChannel['booking_com'] = $bookingConn;
            $linkedLabels[] = 'Booking.com';

            $res = $syncService->syncConnection($bookingConn);
            if ($res['status'] === 'success') {
                $blockedCount += $res['imported'];
                $syncNotes[] = "Booking.com: {$res['imported']} booking(s) synced";
            }
        }

        // 3. Record manually entered existing booked stays across any platform (Airbnb, Agoda, Booking.com, etc.)
        foreach ($validInitialBlocks as $blockRow) {
            $src = $blockRow['source'];

            if (array_key_exists($src, ChannelConnection::CHANNELS)) {
                $conn = $connectionsByChannel[$src] ?? ChannelConnection::query()->create([
                    'property_id' => $property->id,
                    'channel' => $src,
                    'name' => ChannelConnection::CHANNELS[$src].' — '.$property->title,
                    'is_active' => true,
                ]);
                $connectionsByChannel[$src] = $conn;
                if (! in_array($conn->channel_label, $linkedLabels, true)) {
                    $linkedLabels[] = $conn->channel_label;
                }

                $syncService->recordExternalBooking(
                    connection: $conn,
                    startDate: $blockRow['start_date'],
                    endDate: $blockRow['end_date'],
                    guestName: $blockRow['guest_name'],
                    notes: "Added during multi-channel onboarding ({$conn->channel_label}).",
                );
            } else {
                CalendarBlock::query()->create([
                    'property_id' => $property->id,
                    'source' => $src,
                    'guest_name' => $blockRow['guest_name'],
                    'summary' => $blockRow['guest_name']
                        ? (CalendarBlock::SOURCES[$src] ?? ucfirst($src))." — {$blockRow['guest_name']}"
                        : (CalendarBlock::SOURCES[$src] ?? ucfirst($src)),
                    'start_date' => $blockRow['start_date'],
                    'end_date' => $blockRow['end_date'],
                    'status' => $src === 'manual' ? 'blocked' : 'confirmed',
                ]);
            }

            $blockedCount++;
        }

        $linkedUnique = array_values(array_unique($linkedLabels));
        $summary = "\"{$property->title}\" has been added and automatically placed on the Master Calendar.";
        if (! empty($linkedUnique)) {
            $summary .= ' Connected channels: '.implode(', ', $linkedUnique).'.';
        }
        if ($blockedCount > 0) {
            $summary .= " {$blockedCount} existing booking(s) are already blocked on the calendar!";
        }
        if (! empty($syncNotes)) {
            $summary .= ' ('.implode(' · ', $syncNotes).')';
        }

        return redirect()
            ->route('admin.properties.calendar', $property)
            ->with('status', $summary);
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
