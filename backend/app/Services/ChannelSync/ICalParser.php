<?php

namespace App\Services\ChannelSync;

use Carbon\CarbonImmutable;

class ICalParser
{
    /**
     * Parse RFC 5545 iCalendar content into normalized booking/block arrays.
     *
     * @return list<array{uid: string, start_date: string, end_date: string, summary: string, description: ?string}>
     */
    public function parse(string $icsContent): array
    {
        // Normalize newlines and unfold RFC 5545 continuation lines (CRLF/LF followed by space or tab)
        $normalized = str_replace(["\r\n", "\r"], "\n", $icsContent);
        $unfolded = preg_replace("/\n[ \t]/", '', $normalized) ?? $normalized;
        $lines = explode("\n", $unfolded);

        $events = [];
        $inEvent = false;
        $current = [];

        foreach ($lines as $rawLine) {
            $line = trim($rawLine);
            if ($line === '') {
                continue;
            }

            if (strcasecmp($line, 'BEGIN:VEVENT') === 0) {
                $inEvent = true;
                $current = [];
                continue;
            }

            if (strcasecmp($line, 'END:VEVENT') === 0) {
                if ($inEvent) {
                    $event = $this->normalizeEvent($current);
                    if ($event !== null) {
                        $events[] = $event;
                    }
                }
                $inEvent = false;
                $current = [];
                continue;
            }

            if (! $inEvent) {
                continue;
            }

            $colonPos = strpos($line, ':');
            if ($colonPos === false) {
                continue;
            }

            $left = substr($line, 0, $colonPos);
            $value = substr($line, $colonPos + 1);

            // Strip parameter list like DTSTART;VALUE=DATE or DTSTART;TZID=America/New_York
            $semiPos = strpos($left, ';');
            $propName = strtoupper($semiPos === false ? $left : substr($left, 0, $semiPos));

            $current[$propName] = $this->unescapeText($value);
        }

        return $events;
    }

    /**
     * @param  array<string, string>  $raw
     * @return array{uid: string, start_date: string, end_date: string, summary: string, description: ?string}|null
     */
    private function normalizeEvent(array $raw): ?array
    {
        if (isset($raw['STATUS']) && strtoupper(trim($raw['STATUS'])) === 'CANCELLED') {
            return null;
        }

        if (empty($raw['DTSTART'])) {
            return null;
        }

        $start = $this->parseDate($raw['DTSTART']);
        if ($start === null) {
            return null;
        }

        $end = ! empty($raw['DTEND']) ? $this->parseDate($raw['DTEND']) : null;
        if ($end === null || $end->lessThanOrEqualTo($start)) {
            $end = $start->addDay();
        }

        $summary = trim($raw['SUMMARY'] ?? 'Reserved');
        if ($summary === '') {
            $summary = 'Reserved';
        }

        $uid = trim($raw['UID'] ?? '');
        if ($uid === '') {
            $uid = 'generated-'.sha1($start->toDateString().'|'.$end->toDateString().'|'.$summary);
        }

        return [
            'uid' => substr($uid, 0, 250),
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'summary' => substr($summary, 0, 190),
            'description' => isset($raw['DESCRIPTION']) ? trim($raw['DESCRIPTION']) : null,
        ];
    }

    private function parseDate(string $value): ?CarbonImmutable
    {
        $clean = trim($value);

        // Date-only format: 20261224
        if (preg_match('/^(\d{4})(\d{2})(\d{2})$/', $clean, $m)) {
            return CarbonImmutable::createFromDate((int) $m[1], (int) $m[2], (int) $m[3])->startOfDay();
        }

        // Date-time format: 20261224T150000Z or 20261224T150000
        if (preg_match('/^(\d{4})(\d{2})(\d{2})T(\d{2})(\d{2})(\d{2})(Z?)$/', $clean, $m)) {
            return CarbonImmutable::createFromDate((int) $m[1], (int) $m[2], (int) $m[3])->startOfDay();
        }

        try {
            return CarbonImmutable::parse($clean)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    private function unescapeText(string $text): string
    {
        return str_replace(
            ['\\n', '\\N', '\\,', '\\;', '\\\\'],
            ["\n", "\n", ',', ';', '\\'],
            $text
        );
    }
}
