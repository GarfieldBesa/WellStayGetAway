<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CalendarBlock;
use App\Models\ChannelConnection;
use App\Models\Property;
use App\Services\ChannelSync\ChannelSyncService;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ChannelCalendarController extends Controller
{
    public function masterCalendar(Request $request, ChannelSyncService $syncService): View
    {
        $startParam = $request->string('start')->toString();
        $windowStart = $startParam !== ''
            ? CarbonImmutable::parse($startParam)->startOfDay()
            : CarbonImmutable::today()->subDays(2);

        $daysCount = 28;
        $windowEnd = $windowStart->addDays($daysCount);
        $days = collect(CarbonPeriod::create($windowStart, $windowEnd->subDay()))
            ->map(fn ($d) => CarbonImmutable::instance($d));

        $scope = $request->string('scope', 'all')->toString();

        $properties = Property::query()
            ->when($scope === 'storefront', fn ($q) => $q->storefront())
            ->when($scope === 'ota_only', fn ($q) => $q->otaOnly())
            ->with([
                'channelConnections',
                'calendarBlocks' => fn ($q) => $q->active()->overlapping($windowStart, $windowEnd)->orderBy('start_date'),
            ])
            ->orderByDesc('is_featured')
            ->orderBy('title')
            ->get();

        $allUpcomingBlocks = CalendarBlock::query()
            ->active()
            ->whereDate('end_date', '>=', CarbonImmutable::today()->toDateString())
            ->get();

        $conflictBlockIds = $syncService->findConflictingBlockIds($allUpcomingBlocks);

        // Build fast lookup: [property_id][Y-m-d] => list of active blocks covering that night
        $dayGrid = [];
        foreach ($properties as $property) {
            foreach ($property->calendarBlocks as $block) {
                $effectiveStart = $block->start_date->lt($windowStart) ? $windowStart : CarbonImmutable::instance($block->start_date);
                $effectiveEnd = $block->end_date->gt($windowEnd) ? $windowEnd : CarbonImmutable::instance($block->end_date);
                $lastNight = $effectiveEnd->subDay();

                if ($lastNight->gte($effectiveStart)) {
                    foreach (CarbonPeriod::create($effectiveStart, $lastNight) as $date) {
                        $dayKey = $date->format('Y-m-d');
                        $dayGrid[$property->id][$dayKey][] = $block;
                    }
                }
            }
        }

        $stats = [
            'connected_channels' => ChannelConnection::query()->where('is_active', true)->count(),
            'airbnb_connections' => ChannelConnection::query()->where('is_active', true)->where('channel', 'airbnb')->count(),
            'agoda_connections' => ChannelConnection::query()->where('is_active', true)->where('channel', 'agoda')->count(),
            'booking_connections' => ChannelConnection::query()->where('is_active', true)->where('channel', 'booking_com')->count(),
            'other_connections' => ChannelConnection::query()->where('is_active', true)->whereNotIn('channel', ['airbnb', 'agoda', 'booking_com'])->count(),
            'active_blocks' => $allUpcomingBlocks->count(),
            'conflict_count' => count($conflictBlockIds),
        ];

        $connections = ChannelConnection::query()
            ->with('property')
            ->when($scope === 'storefront', fn ($q) => $q->whereHas('property', fn ($pq) => $pq->storefront()))
            ->when($scope === 'ota_only', fn ($q) => $q->whereHas('property', fn ($pq) => $pq->otaOnly()))
            ->latest()
            ->get();

        return view('admin.calendar.master', [
            'properties' => $properties,
            'connections' => $connections,
            'days' => $days,
            'dayGrid' => $dayGrid,
            'windowStart' => $windowStart,
            'windowEnd' => $windowEnd,
            'scope' => $scope,
            'stats' => $stats,
            'conflictBlockIds' => $conflictBlockIds,
            'channels' => ChannelConnection::CHANNELS,
            'sources' => CalendarBlock::SOURCES,
        ]);
    }

    public function propertyCalendar(Property $property, Request $request, ChannelSyncService $syncService): View
    {
        $monthParam = $request->string('month')->toString();
        $currentMonth = $monthParam !== ''
            ? CarbonImmutable::parse($monthParam.'-01')->startOfMonth()
            : CarbonImmutable::today()->startOfMonth();

        $calendarStart = $currentMonth->startOfWeek(CarbonImmutable::SUNDAY);
        $calendarEnd = $currentMonth->endOfMonth()->endOfWeek(CarbonImmutable::SATURDAY);
        $calendarDays = collect(CarbonPeriod::create($calendarStart, $calendarEnd))
            ->map(fn ($d) => CarbonImmutable::instance($d));

        $property->load('channelConnections');

        $blocks = $property->calendarBlocks()
            ->with('channelConnection')
            ->active()
            ->orderBy('start_date')
            ->get();

        $conflictBlockIds = $syncService->findConflictingBlockIds($blocks);

        // Map each day in calendar grid to covering blocks
        $dayMap = [];
        foreach ($blocks as $block) {
            $lastNight = $block->end_date->copy()->subDay();
            if ($lastNight->lt($calendarStart) || $block->start_date->gt($calendarEnd)) {
                continue;
            }
            $s = $block->start_date->lt($calendarStart) ? $calendarStart : CarbonImmutable::instance($block->start_date);
            $e = $lastNight->gt($calendarEnd) ? $calendarEnd : CarbonImmutable::instance($lastNight);
            foreach (CarbonPeriod::create($s, $e) as $day) {
                $dayMap[$day->format('Y-m-d')][] = $block;
            }
        }

        return view('admin.calendar.property', [
            'property' => $property,
            'currentMonth' => $currentMonth,
            'calendarDays' => $calendarDays,
            'dayMap' => $dayMap,
            'blocks' => $blocks,
            'conflictBlockIds' => $conflictBlockIds,
            'channels' => ChannelConnection::CHANNELS,
            'sources' => CalendarBlock::SOURCES,
        ]);
    }

    public function syncAll(ChannelSyncService $syncService): RedirectResponse
    {
        $result = $syncService->syncAllActive();

        $msg = "Synced {$result['synced']} channel feed(s) ({$result['imported']} events imported).";
        if ($result['failed'] > 0) {
            $msg .= " {$result['failed']} feed(s) could not be reached — check individual channel URLs.";
        }

        return back()->with('status', $msg);
    }

    public function storeConnection(Request $request, Property $property, ChannelSyncService $syncService): RedirectResponse
    {
        $channelKeys = array_keys(ChannelConnection::CHANNELS);

        // Multi-platform batch submission (channels[])
        if (is_array($request->input('channels'))) {
            $validated = $request->validate([
                'channels' => ['required', 'array', 'min:1'],
                'channels.*.channel' => ['required', Rule::in($channelKeys)],
                'channels.*.name' => ['nullable', 'string', 'max:120'],
                'channels.*.external_listing_url' => ['nullable', 'url', 'max:500'],
                'channels.*.ical_import_url' => ['nullable', 'url', 'max:1000'],
            ]);

            $existingChannels = $property->channelConnections()->pluck('channel')->all();
            $seenInRequest = [];
            $duplicateErrors = [];

            foreach ($validated['channels'] as $idx => $row) {
                $channelKey = $row['channel'];
                $label = ChannelConnection::CHANNELS[$channelKey];

                if (in_array($channelKey, $existingChannels, true)) {
                    $duplicateErrors["channels.{$idx}.channel"] = "{$label} is already connected to {$property->title}. Edit the existing connection instead.";
                } elseif (in_array($channelKey, $seenInRequest, true)) {
                    $duplicateErrors["channels.{$idx}.channel"] = "Duplicate platform selected: {$label} can only be added once per listing.";
                }

                $seenInRequest[] = $channelKey;
            }

            if ($duplicateErrors !== []) {
                return back()->withErrors($duplicateErrors)->withInput();
            }

            $created = [];
            $syncedEvents = 0;

            foreach ($validated['channels'] as $row) {
                $channelKey = $row['channel'];
                $label = ChannelConnection::CHANNELS[$channelKey];
                $name = trim((string) ($row['name'] ?? '')) ?: "{$label} — {$property->title}";
                $icalUrl = trim((string) ($row['ical_import_url'] ?? '')) ?: null;
                $extUrl = trim((string) ($row['external_listing_url'] ?? '')) ?: null;

                $connection = $property->channelConnections()->create([
                    'channel' => $channelKey,
                    'name' => $name,
                    'external_listing_url' => $extUrl,
                    'ical_import_url' => $icalUrl,
                    'is_active' => true,
                ]);

                if ($icalUrl) {
                    $res = $syncService->syncConnection($connection);
                    if ($res['status'] === 'success') {
                        $syncedEvents += $res['imported'];
                    }
                }

                $created[] = $connection->channel_label;
            }

            $msg = 'Connected '.count($created).' platform(s) ('.implode(', ', array_unique($created)).") to {$property->title}.";
            if ($syncedEvents > 0) {
                $msg .= " Synced {$syncedEvents} booking(s) automatically.";
            }

            return back()->with('status', $msg);
        }

        // Single-platform submission
        $validated = $request->validate([
            'channel' => ['required', Rule::in($channelKeys)],
            'name' => ['required', 'string', 'max:120'],
            'external_listing_url' => ['nullable', 'url', 'max:500'],
            'ical_import_url' => ['nullable', 'url', 'max:1000'],
        ]);

        if ($property->channelConnections()->where('channel', $validated['channel'])->exists()) {
            $label = ChannelConnection::CHANNELS[$validated['channel']];

            return back()
                ->withErrors(['channel' => "{$label} is already connected to {$property->title}. Edit the existing connection instead."])
                ->withInput();
        }

        $connection = $property->channelConnections()->create([
            'channel' => $validated['channel'],
            'name' => $validated['name'],
            'external_listing_url' => $validated['external_listing_url'] ?? null,
            'ical_import_url' => $validated['ical_import_url'] ?? null,
            'is_active' => true,
        ]);

        if (filled($connection->ical_import_url)) {
            $syncService->syncConnection($connection);
        }

        return back()->with('status', "Connected {$connection->channel_label} (\"{$connection->name}\") to {$property->title}.");
    }

    public function updateConnection(Request $request, ChannelConnection $channelConnection, ChannelSyncService $syncService): RedirectResponse
    {
        $validated = $request->validate([
            'channel' => ['required', Rule::in(array_keys(ChannelConnection::CHANNELS))],
            'name' => ['required', 'string', 'max:120'],
            'external_listing_url' => ['nullable', 'url', 'max:500'],
            'ical_import_url' => ['nullable', 'url', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $duplicateExists = ChannelConnection::query()
            ->where('property_id', $channelConnection->property_id)
            ->where('channel', $validated['channel'])
            ->where('id', '!=', $channelConnection->id)
            ->exists();

        if ($duplicateExists) {
            $label = ChannelConnection::CHANNELS[$validated['channel']];

            return back()
                ->withErrors(['channel' => "{$label} is already connected to this listing."])
                ->withInput();
        }

        $oldChannel = $channelConnection->channel;
        $oldUrl = $channelConnection->ical_import_url;

        $channelConnection->update([
            'channel' => $validated['channel'],
            'name' => trim($validated['name']),
            'external_listing_url' => trim((string) ($validated['external_listing_url'] ?? '')) ?: null,
            'ical_import_url' => trim((string) ($validated['ical_import_url'] ?? '')) ?: null,
            'is_active' => $request->boolean('is_active'),
        ]);

        if ($oldChannel !== $channelConnection->channel) {
            $channelConnection->calendarBlocks()->update(['source' => $channelConnection->channel]);
        }

        if ($channelConnection->is_active && filled($channelConnection->ical_import_url) && $oldUrl !== $channelConnection->ical_import_url) {
            $syncService->syncConnection($channelConnection);
        }

        return back()->with('status', "Updated {$channelConnection->channel_label} connection (\"{$channelConnection->name}\").");
    }

    public function syncConnection(ChannelConnection $channelConnection, ChannelSyncService $syncService): RedirectResponse
    {
        $result = $syncService->syncConnection($channelConnection);

        if ($result['status'] !== 'success') {
            return back()->withErrors([
                'sync' => "{$channelConnection->name} sync failed: {$result['error']}",
            ]);
        }

        $msg = "Synced {$channelConnection->name}: {$result['imported']} reservation(s) blocked, {$result['removed']} cancelled/released.";
        if ($result['conflicts'] > 0) {
            $msg .= " Warning: {$result['conflicts']} overlapping block(s) require attention!";
        }

        return back()->with('status', $msg);
    }

    public function importRawIcs(Request $request, ChannelConnection $channelConnection, ChannelSyncService $syncService): RedirectResponse
    {
        $validated = $request->validate([
            'ical_content' => ['required', 'string', 'min:30'],
        ]);

        if (! str_contains($validated['ical_content'], 'BEGIN:VCALENDAR')) {
            return back()->withErrors(['ical_content' => 'Please paste a valid RFC 5545 iCalendar (.ics) document starting with BEGIN:VCALENDAR.']);
        }

        $result = $syncService->syncFromIcalContent($channelConnection, $validated['ical_content']);

        return back()->with(
            'status',
            "Imported iCal feed into {$channelConnection->name}: {$result['imported']} blocked event(s) synced, {$result['removed']} released."
        );
    }

    public function destroyConnection(ChannelConnection $channelConnection): RedirectResponse
    {
        $name = $channelConnection->name;
        $channelConnection->calendarBlocks()->delete();
        $channelConnection->delete();

        return back()->with('status', "Disconnected \"{$name}\" and cleared its synced blocks.");
    }

    public function storeBlock(Request $request, Property $property, ChannelSyncService $syncService): RedirectResponse
    {
        $validated = $request->validate([
            'source' => ['required', Rule::in(array_keys(CalendarBlock::SOURCES))],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'guest_name' => ['nullable', 'string', 'max:140'],
            'summary' => ['nullable', 'string', 'max:190'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'allow_overlap' => ['nullable', 'boolean'],
        ]);

        $hasOverlap = $property->hasConflictBetween($validated['start_date'], $validated['end_date']);
        $isExternalSimulation = array_key_exists($validated['source'], ChannelConnection::CHANNELS);

        if ($hasOverlap && ! $isExternalSimulation && ! $request->boolean('allow_overlap')) {
            return back()
                ->withErrors(['start_date' => 'Those dates already overlap an existing reservation or block on this property.'])
                ->withInput();
        }

        if ($isExternalSimulation) {
            $connection = $property->channelConnections()
                ->where('channel', $validated['source'])
                ->first();

            if (! $connection) {
                $connection = $property->channelConnections()->create([
                    'channel' => $validated['source'],
                    'name' => (ChannelConnection::CHANNELS[$validated['source']] ?? ucfirst($validated['source'])).' — '.$property->title,
                    'is_active' => true,
                ]);
            }

            $syncService->recordExternalBooking(
                connection: $connection,
                startDate: $validated['start_date'],
                endDate: $validated['end_date'],
                guestName: $validated['guest_name'] ?? null,
                summary: $validated['summary'] ?? null,
                notes: $validated['notes'] ?? "Auto-blocked via {$connection->channel_label} channel sync.",
            );

            $statusMsg = "Received {$connection->channel_label} booking ({$validated['start_date']} → {$validated['end_date']}) — calendar automatically blocked across PMS, Vue.js frontend, and outbound iCal feed!";
            if ($hasOverlap) {
                $statusMsg .= ' Double-booking conflict flagged!';
            }

            return back()->with('status', $statusMsg);
        }

        $label = $validated['summary']
            ?: ($validated['source'] === 'manual'
                ? 'Owner Block / Unavailable'
                : ($validated['guest_name'] ? "Direct Booking — {$validated['guest_name']}" : 'Direct Reservation'));

        CalendarBlock::query()->create([
            'property_id' => $property->id,
            'source' => $validated['source'],
            'guest_name' => $validated['guest_name'] ?? null,
            'summary' => $label,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'status' => $validated['source'] === 'manual' ? 'blocked' : 'confirmed',
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('status', "Calendar blocked from {$validated['start_date']} to {$validated['end_date']}.");
    }

    public function destroyBlock(CalendarBlock $calendarBlock): RedirectResponse
    {
        $range = $calendarBlock->start_date->format('M j').' – '.$calendarBlock->end_date->format('M j');
        $calendarBlock->delete();

        return back()->with('status', "Released calendar block ({$range}). Dates are now open.");
    }
}
