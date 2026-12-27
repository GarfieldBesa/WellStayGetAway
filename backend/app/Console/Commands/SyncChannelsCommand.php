<?php

namespace App\Console\Commands;

use App\Models\Property;
use App\Services\ChannelSync\ChannelSyncService;
use Illuminate\Console\Command;

class SyncChannelsCommand extends Command
{
    protected $signature = 'pms:sync-calendars {--property= : Optional property ID or slug to sync}';

    protected $description = 'Pull latest Airbnb, Booking.com, and external iCal calendars to block booked dates automatically.';

    public function handle(ChannelSyncService $syncService): int
    {
        $propertyArg = $this->option('property');

        if ($propertyArg) {
            $property = Property::query()
                ->where('id', $propertyArg)
                ->orWhere('slug', $propertyArg)
                ->first();

            if (! $property) {
                $this->error("Property \"{$propertyArg}\" not found.");

                return self::FAILURE;
            }

            $result = $syncService->syncProperty($property);
            $this->info("Synced {$property->title}: {$result['synced']} ok, {$result['failed']} failed, {$result['imported']} events.");

            return self::SUCCESS;
        }

        $result = $syncService->syncAllActive();
        $this->info("Channel sync complete: {$result['synced']} feeds synced, {$result['failed']} failed, {$result['imported']} reservations/blocks processed.");

        return self::SUCCESS;
    }
}
