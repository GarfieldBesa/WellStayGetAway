<?php

namespace App\Services\ChannelSync;

use App\Models\CalendarBlock;
use App\Models\Property;
use Illuminate\Support\Collection;

class ICalExporter
{
    /**
     * Generate a standard RFC 5545 .ics calendar feed for a property.
     * Airbnb, Booking.com, and Vrbo import this URL to block dates booked elsewhere.
     *
     * @param  Collection<int, CalendarBlock>|null  $blocks
     */
    public function exportProperty(Property $property, ?Collection $blocks = null): string
    {
        $blocks ??= $property->calendarBlocks()
            ->active()
            ->whereDate('end_date', '>=', now()->subDays(7)->toDateString())
            ->orderBy('start_date')
            ->get();

        $dtStamp = now()->utc()->format('Ymd\THis\Z');
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Property Management System//Channel Manager//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:'.$this->escapeText($property->title.' — PMS Availability'),
        ];

        foreach ($blocks as $block) {
            $uid = $block->external_uid
                ? "pms-{$property->id}-{$block->id}-".md5($block->external_uid).'@pms.local'
                : "pms-block-{$block->id}@pms.local";

            $summary = $block->source === 'manual'
                ? 'Not Available (Owner Block)'
                : 'Reserved ('.$block->source_label.')';

            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:'.$uid;
            $lines[] = 'DTSTAMP:'.$dtStamp;
            $lines[] = 'DTSTART;VALUE=DATE:'.$block->start_date->format('Ymd');
            $lines[] = 'DTEND;VALUE=DATE:'.$block->end_date->format('Ymd');
            $lines[] = 'SUMMARY:'.$this->escapeText($summary);
            $lines[] = 'DESCRIPTION:'.$this->escapeText(
                'Blocked automatically by Property Management System from '.$block->source_label.'.'
            );
            $lines[] = 'STATUS:CONFIRMED';
            $lines[] = 'END:VEVENT';
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", $lines)."\r\n";
    }

    private function escapeText(string $text): string
    {
        return str_replace(
            ['\\', ';', ',', "\r\n", "\n", "\r"],
            ['\\\\', '\\;', '\\,', '\\n', '\\n', '\\n'],
            $text
        );
    }
}
