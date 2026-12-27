<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChannelConnection;
use App\Services\ChannelSync\ChannelSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ChannelWebhookController extends Controller
{
    /**
     * Real-time OTA webhook receiver for Airbnb / Booking.com / channel manager integrations.
     * Supports:
     *  - event=booking.created | booking.updated (blocks dates immediately)
     *  - event=booking.cancelled (frees previously blocked dates)
     *  - event=ical.push (ingests raw RFC 5545 .ics payload directly)
     */
    public function handle(Request $request, string $webhookToken, ChannelSyncService $syncService): JsonResponse
    {
        $connection = ChannelConnection::query()
            ->with('property')
            ->where('webhook_token', $webhookToken)
            ->where('is_active', true)
            ->firstOrFail();

        $event = $request->string('event', 'booking.created')->toString();

        if ($event === 'ical.push') {
            $validated = $request->validate([
                'ical_content' => ['required', 'string'],
            ]);

            $result = $syncService->syncFromIcalContent($connection, $validated['ical_content']);

            return response()->json([
                'message' => "Synced {$result['imported']} calendar events from {$connection->channel_label}.",
                'channel' => $connection->channel,
                'property_slug' => $connection->property->slug,
                'sync' => $result,
            ]);
        }

        if ($event === 'booking.cancelled') {
            $validated = $request->validate([
                'external_uid' => ['required', 'string', 'max:250'],
            ]);

            $removed = $syncService->cancelExternalBooking($connection, $validated['external_uid']);

            return response()->json([
                'message' => $removed > 0
                    ? "Booking cancelled and dates reopened on {$connection->property->title}."
                    : 'No matching active booking found for cancellation.',
                'removed' => $removed,
            ]);
        }

        $validated = $request->validate([
            'event' => ['nullable', Rule::in(['booking.created', 'booking.updated'])],
            'check_in' => ['required', 'date'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'external_uid' => ['nullable', 'string', 'max:250'],
            'guest_name' => ['nullable', 'string', 'max:140'],
            'summary' => ['nullable', 'string', 'max:190'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $hadConflict = $connection->property->hasConflictBetween($validated['check_in'], $validated['check_out']);

        $block = $syncService->recordExternalBooking(
            connection: $connection,
            startDate: $validated['check_in'],
            endDate: $validated['check_out'],
            guestName: $validated['guest_name'] ?? null,
            externalUid: $validated['external_uid'] ?? null,
            summary: $validated['summary'] ?? null,
            notes: $validated['notes'] ?? null,
        );

        return response()->json([
            'message' => "Calendar automatically blocked for {$connection->property->title} from {$connection->channel_label}.",
            'conflict_detected' => $hadConflict,
            'data' => [
                'id' => $block->id,
                'property_id' => $block->property_id,
                'source' => $block->source,
                'source_label' => $block->source_label,
                'external_uid' => $block->external_uid,
                'start_date' => $block->start_date->toDateString(),
                'end_date' => $block->end_date->toDateString(),
                'nights' => $block->nights,
            ],
        ], 201);
    }
}
