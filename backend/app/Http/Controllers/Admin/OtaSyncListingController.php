<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CalendarBlock;
use App\Models\ChannelConnection;
use App\Models\Property;
use App\Services\ChannelSync\ChannelSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OtaSyncListingController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $channel = trim($request->string('channel')->toString());

        $listings = Property::query()
            ->otaOnly()
            ->with('channelConnections')
            ->withCount([
                'calendarBlocks' => fn ($q) => $q->active()->whereDate('end_date', '>=', now()->toDateString()),
            ])
            ->when($search !== '', function ($q) use ($search): void {
                $term = '%'.$search.'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('title', 'like', $term)
                        ->orWhere('address', 'like', $term)
                        ->orWhere('city', 'like', $term)
                        ->orWhere('state', 'like', $term);
                });
            })
            ->when($channel !== '', fn ($q) => $q->whereHas('channelConnections', fn ($cq) => $cq->where('channel', $channel)))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.ota-sync.index', [
            'listings' => $listings,
            'channels' => ChannelConnection::CHANNELS,
            'channelColors' => ChannelConnection::CHANNEL_COLORS,
            'filters' => [
                'search' => $search,
                'channel' => $channel,
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.ota-sync.create', [
            'channels' => ChannelConnection::CHANNELS,
            'channelColors' => ChannelConnection::CHANNEL_COLORS,
            'blockSources' => CalendarBlock::SOURCES,
            'provinces' => Property::PHILIPPINE_PROVINCES,
        ]);
    }

    public function store(Request $request, ChannelSyncService $syncService): RedirectResponse
    {
        $channelKeys = array_keys(ChannelConnection::CHANNELS);
        $sourceKeys = array_keys(CalendarBlock::SOURCES);

        $validated = $request->validate(
            [
                'title' => ['required', 'string', 'max:160'],
                'address' => ['nullable', 'string', 'max:200'],
                'barangay' => ['nullable', 'string', 'max:120'],
                'city' => ['nullable', 'string', 'max:100'],
                'state' => ['nullable', 'string', 'max:64'],
                'notes' => ['nullable', 'string', 'max:2000'],

                'channels' => ['nullable', 'array'],
                'channels.*.channel' => ['nullable', Rule::in($channelKeys)],
                'channels.*.external_listing_url' => ['nullable', 'url', 'max:500'],
                'channels.*.ical_import_url' => ['nullable', 'url', 'max:1000'],
                'channels.*.ics_file' => ['nullable', 'file', 'max:2048'],

                'initial_blocks' => ['nullable', 'array'],
                'initial_blocks.*.source' => ['nullable', Rule::in($sourceKeys)],
                'initial_blocks.*.start_date' => ['nullable', 'date'],
                'initial_blocks.*.end_date' => ['nullable', 'date'],
                'initial_blocks.*.guest_name' => ['nullable', 'string', 'max:120'],
            ],
            [
                'title.required' => 'Property Name is required.',
            ]
        );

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

        $property = Property::query()->create([
            'user_id' => $request->user()?->id,
            'title' => trim($validated['title']),
            'description' => trim((string) ($validated['notes'] ?? '')) !== ''
                ? trim((string) $validated['notes'])
                : 'OTA-only calendar sync property (hidden from public storefront).',
            'property_type' => 'condo',
            'category' => 'villas',
            'listing_type' => 'rent',
            'status' => 'ota_only',
            'is_ota_only' => true,
            'currency' => 'PHP',
            'price' => 0,
            'nightly_rate' => 0,
            'bedrooms' => 1,
            'bathrooms' => 1.0,
            'max_guests' => 2,
            'address' => trim((string) ($validated['address'] ?? '')) ?: 'OTA Calendar Sync Unit',
            'barangay' => trim((string) ($validated['barangay'] ?? '')) ?: null,
            'city' => trim((string) ($validated['city'] ?? '')) ?: 'Philippines',
            'state' => trim((string) ($validated['state'] ?? '')) ?: null,
            'country' => 'Philippines',
            'is_featured' => false,
            'published_at' => null,
        ]);

        /** @var array<string, ChannelConnection> $connectionsByChannel */
        $connectionsByChannel = [];
        $linkedLabels = [];
        $blockedCount = 0;
        $syncNotes = [];

        foreach ($request->input('channels', []) as $idx => $row) {
            $channelKey = $row['channel'] ?? null;
            if (! $channelKey || ! array_key_exists($channelKey, ChannelConnection::CHANNELS)) {
                continue;
            }

            $extUrl = trim((string) ($row['external_listing_url'] ?? '')) ?: null;
            $icalUrl = trim((string) ($row['ical_import_url'] ?? '')) ?: null;
            $uploadedIcs = $request->file("channels.{$idx}.ics_file");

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
                    $syncNotes[] = "{$label}: {$res['imported']} booking(s) imported";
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
                    notes: "Added on OTA-only listing setup ({$conn->channel_label}).",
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
        $message = "OTA-only listing \"{$property->title}\" created (hidden from public website) and added to the Master Calendar.";
        if (! empty($linkedUnique)) {
            $message .= ' Linked channels: '.implode(', ', $linkedUnique).'.';
        }
        if ($blockedCount > 0) {
            $message .= " {$blockedCount} booking(s) blocked on the calendar.";
        }
        if (! empty($syncNotes)) {
            $message .= ' ('.implode(' · ', $syncNotes).')';
        }

        return redirect()
            ->route('admin.properties.calendar', $property)
            ->with('status', $message);
    }

    public function edit(Property $property): View
    {
        abort_unless($property->is_ota_only, 404);

        return view('admin.ota-sync.edit', [
            'property' => $property,
            'provinces' => Property::PHILIPPINE_PROVINCES,
        ]);
    }

    public function update(Request $request, Property $property): RedirectResponse
    {
        abort_unless($property->is_ota_only, 404);

        $validated = $request->validate(
            [
                'title' => ['required', 'string', 'max:160'],
                'address' => ['nullable', 'string', 'max:200'],
                'barangay' => ['nullable', 'string', 'max:120'],
                'city' => ['nullable', 'string', 'max:100'],
                'state' => ['nullable', 'string', 'max:64'],
                'notes' => ['nullable', 'string', 'max:2000'],
            ],
            [
                'title.required' => 'Property Name is required.',
            ]
        );

        $title = trim($validated['title']);
        $updates = [
            'title' => $title,
            'address' => trim((string) ($validated['address'] ?? '')) ?: 'OTA Calendar Sync Unit',
            'barangay' => trim((string) ($validated['barangay'] ?? '')) ?: null,
            'city' => trim((string) ($validated['city'] ?? '')) ?: 'Philippines',
            'state' => trim((string) ($validated['state'] ?? '')) ?: null,
            'description' => trim((string) ($validated['notes'] ?? '')) !== ''
                ? trim((string) $validated['notes'])
                : 'OTA-only calendar sync property (hidden from public storefront).',
        ];

        if ($property->title !== $title) {
            $updates['slug'] = Property::generateUniqueSlug($title, $property->id);
        }

        $property->update($updates);

        return redirect()
            ->route('admin.ota-sync.index')
            ->with('status', "OTA-only listing \"{$property->title}\" updated.");
    }

    public function sync(Property $property, ChannelSyncService $syncService): RedirectResponse
    {
        abort_unless($property->is_ota_only, 404);

        $result = $syncService->syncProperty($property);

        $msg = "Synced \"{$property->title}\": {$result['synced']} feed(s) updated, {$result['imported']} booking(s) processed.";
        if ($result['failed'] > 0) {
            $msg .= " {$result['failed']} feed(s) failed — inspect the property calendar for details.";
        }

        return back()->with('status', $msg);
    }

    public function promote(Property $property): RedirectResponse
    {
        abort_unless($property->is_ota_only, 404);

        $property->update([
            'is_ota_only' => false,
            'status' => 'draft',
        ]);

        return redirect()
            ->route('admin.properties.edit', $property)
            ->with('status', "\"{$property->title}\" converted to a Draft storefront listing. Complete its public details and set status to Published when ready.");
    }

    public function destroy(Property $property): RedirectResponse
    {
        abort_unless($property->is_ota_only, 404);

        $title = $property->title;
        $property->delete();

        return redirect()
            ->route('admin.ota-sync.index')
            ->with('status', "OTA-only listing \"{$title}\" and its synced calendar blocks were deleted.");
    }
}
