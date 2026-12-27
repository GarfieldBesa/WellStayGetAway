<?php

namespace App\Services\ChannelSync;

use App\Models\CalendarBlock;
use App\Models\ChannelConnection;
use App\Models\Property;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ChannelSyncService
{
    public function __construct(
        private readonly ICalParser $parser
    ) {}

    /**
     * Fetch the remote iCal URL for a channel connection and sync its blocked dates.
     *
     * @return array{status: string, imported: int, removed: int, conflicts: int, error: ?string}
     */
    public function syncConnection(ChannelConnection $connection): array
    {
        if (blank($connection->ical_import_url)) {
            $error = 'No iCal import URL configured for this channel connection.';
            $connection->update([
                'last_sync_status' => 'error',
                'last_synced_at' => now(),
                'last_sync_error' => $error,
            ]);

            return [
                'status' => 'error',
                'imported' => 0,
                'removed' => 0,
                'conflicts' => 0,
                'error' => $error,
            ];
        }

        try {
            $response = Http::timeout(15)
                ->withHeaders(['User-Agent' => 'PropertyManagementSystem-ChannelSync/1.0'])
                ->get($connection->ical_import_url);

            if (! $response->successful()) {
                throw new RuntimeException("Remote feed returned HTTP {$response->status()}.");
            }

            $body = $response->body();
            if (! str_contains($body, 'BEGIN:VCALENDAR')) {
                throw new RuntimeException('Remote URL did not return a valid iCalendar (.ics) document.');
            }

            return $this->syncFromIcalContent($connection, $body);
        } catch (\Throwable $e) {
            $connection->update([
                'last_sync_status' => 'error',
                'last_synced_at' => now(),
                'last_sync_error' => substr($e->getMessage(), 0, 500),
            ]);

            return [
                'status' => 'error',
                'imported' => 0,
                'removed' => 0,
                'conflicts' => 0,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Reconcile raw RFC 5545 iCal content for a channel connection.
     * Automatically blocks newly booked dates and frees dates cancelled on the external channel.
     *
     * @return array{status: string, imported: int, removed: int, conflicts: int, error: ?string}
     */
    public function syncFromIcalContent(ChannelConnection $connection, string $icsContent): array
    {
        $events = $this->parser->parse($icsContent);

        $result = DB::transaction(function () use ($connection, $events): array {
            $seenUids = [];
            $imported = 0;

            foreach ($events as $event) {
                $seenUids[] = $event['uid'];

                CalendarBlock::query()->updateOrCreate(
                    [
                        'channel_connection_id' => $connection->id,
                        'external_uid' => $event['uid'],
                    ],
                    [
                        'property_id' => $connection->property_id,
                        'source' => $connection->channel,
                        'summary' => $event['summary'],
                        'guest_name' => $this->extractGuestName($event['summary']),
                        'start_date' => $event['start_date'],
                        'end_date' => $event['end_date'],
                        'status' => 'confirmed',
                        'notes' => $event['description'],
                    ]
                );

                $imported++;
            }

            // Release any stale external bookings from this connection that were cancelled on the OTA
            $staleQuery = CalendarBlock::query()
                ->where('channel_connection_id', $connection->id)
                ->whereNotNull('external_uid');

            if (! empty($seenUids)) {
                $staleQuery->whereNotIn('external_uid', $seenUids);
            }

            $removed = $staleQuery->delete();

            $connection->update([
                'last_sync_status' => 'success',
                'last_synced_at' => now(),
                'last_synced_events' => $imported,
                'last_sync_error' => null,
            ]);

            return ['imported' => $imported, 'removed' => $removed];
        });

        $activeBlocks = CalendarBlock::query()
            ->where('property_id', $connection->property_id)
            ->active()
            ->get();

        $conflicts = $this->findConflictingBlockIds($activeBlocks);

        return [
            'status' => 'success',
            'imported' => $result['imported'],
            'removed' => $result['removed'],
            'conflicts' => count($conflicts),
            'error' => null,
        ];
    }

    /**
     * Record a real-time external booking (via OTA webhook or channel simulator) and immediately block dates.
     */
    public function recordExternalBooking(
        ChannelConnection $connection,
        string $startDate,
        string $endDate,
        ?string $guestName = null,
        ?string $externalUid = null,
        ?string $summary = null,
        ?string $notes = null,
    ): CalendarBlock {
        $uid = $externalUid ?: $connection->channel.'-'.uniqid('', true);
        $label = $summary ?: ($guestName
            ? "{$connection->channel_label} Reservation — {$guestName}"
            : "Reserved ({$connection->channel_label})");

        $block = CalendarBlock::query()->updateOrCreate(
            [
                'channel_connection_id' => $connection->id,
                'external_uid' => $uid,
            ],
            [
                'property_id' => $connection->property_id,
                'source' => $connection->channel,
                'guest_name' => $guestName,
                'summary' => substr($label, 0, 190),
                'start_date' => $startDate,
                'end_date' => $endDate,
                'status' => 'confirmed',
                'notes' => $notes ?? "Synced automatically from {$connection->channel_label}.",
            ]
        );

        $connection->update([
            'last_sync_status' => 'success',
            'last_synced_at' => now(),
            'last_synced_events' => $connection->calendarBlocks()->active()->count(),
            'last_sync_error' => null,
        ]);

        return $block;
    }

    /**
     * Cancel an external booking received via webhook.
     */
    public function cancelExternalBooking(ChannelConnection $connection, string $externalUid): int
    {
        $deleted = CalendarBlock::query()
            ->where('channel_connection_id', $connection->id)
            ->where('external_uid', $externalUid)
            ->delete();

        $connection->update([
            'last_sync_status' => 'success',
            'last_synced_at' => now(),
            'last_synced_events' => $connection->calendarBlocks()->active()->count(),
        ]);

        return $deleted;
    }

    /**
     * Sync all active channel connections for a given property.
     *
     * @return array{synced: int, failed: int, imported: int}
     */
    public function syncProperty(Property $property): array
    {
        $connections = $property->channelConnections()
            ->where('is_active', true)
            ->whereNotNull('ical_import_url')
            ->where('ical_import_url', '!=', '')
            ->get();

        $synced = 0;
        $failed = 0;
        $imported = 0;

        foreach ($connections as $connection) {
            $res = $this->syncConnection($connection);
            if ($res['status'] === 'success') {
                $synced++;
                $imported += $res['imported'];
            } else {
                $failed++;
            }
        }

        return compact('synced', 'failed', 'imported');
    }

    /**
     * Sync every active channel connection with an iCal URL across the portfolio.
     *
     * @return array{synced: int, failed: int, imported: int}
     */
    public function syncAllActive(): array
    {
        $connections = ChannelConnection::query()
            ->where('is_active', true)
            ->whereNotNull('ical_import_url')
            ->where('ical_import_url', '!=', '')
            ->get();

        $synced = 0;
        $failed = 0;
        $imported = 0;

        foreach ($connections as $connection) {
            $res = $this->syncConnection($connection);
            if ($res['status'] === 'success') {
                $synced++;
                $imported += $res['imported'];
            } else {
                $failed++;
            }
        }

        return compact('synced', 'failed', 'imported');
    }

    /**
     * Identify block IDs that overlap another active block on the same property.
     *
     * @param  Collection<int, CalendarBlock>  $blocks
     * @return list<int>
     */
    public function findConflictingBlockIds(Collection $blocks): array
    {
        $conflicts = [];
        $grouped = $blocks->groupBy('property_id');

        foreach ($grouped as $propertyBlocks) {
            $items = $propertyBlocks->values();
            $count = $items->count();

            for ($i = 0; $i < $count; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {
                    $a = $items[$i];
                    $b = $items[$j];

                    if ($a->start_date->lt($b->end_date) && $a->end_date->gt($b->start_date)) {
                        $conflicts[$a->id] = true;
                        $conflicts[$b->id] = true;
                    }
                }
            }
        }

        return array_keys($conflicts);
    }

    private function extractGuestName(string $summary): ?string
    {
        if (preg_match('/(?:Reserved|Booking|Airbnb)\s*[-–—:]\s*(.+)$/i', $summary, $matches)) {
            $name = trim($matches[1]);
            if ($name !== '' && ! preg_match('/not available|blocked|closed/i', $name)) {
                return substr($name, 0, 120);
            }
        }

        return null;
    }
}
