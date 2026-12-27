<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalendarBlock extends Model
{
    use HasFactory;

    public const SOURCES = [
        'airbnb' => 'Airbnb',
        'agoda' => 'Agoda',
        'booking_com' => 'Booking.com',
        'expedia' => 'Expedia',
        'trip_com' => 'Trip.com',
        'vrbo' => 'Vrbo',
        'direct' => 'Direct Booking',
        'manual' => 'Owner Block',
        'other' => 'External iCal',
    ];

    public const SOURCE_COLORS = [
        'airbnb' => '#ff385c',
        'agoda' => '#e04f16',
        'booking_com' => '#003580',
        'expedia' => '#0f766e',
        'trip_com' => '#2563eb',
        'vrbo' => '#4f46e5',
        'direct' => '#059669',
        'manual' => '#475569',
        'other' => '#7c3aed',
    ];

    public const SOURCE_CODES = [
        'airbnb' => 'A',
        'agoda' => 'AG',
        'booking_com' => 'B',
        'expedia' => 'E',
        'trip_com' => 'T',
        'vrbo' => 'V',
        'direct' => 'D',
        'manual' => 'M',
        'other' => 'O',
    ];

    protected $fillable = [
        'property_id',
        'channel_connection_id',
        'source',
        'external_uid',
        'guest_name',
        'summary',
        'start_date',
        'end_date',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function channelConnection(): BelongsTo
    {
        return $this->belongsTo(ChannelConnection::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', '!=', 'cancelled');
    }

    /**
     * Standard hospitality overlap check: [start_date, end_date) overlaps [from, to)
     * iff start_date < to AND end_date > from.
     */
    public function scopeOverlapping(Builder $query, CarbonInterface|string $from, CarbonInterface|string $to): Builder
    {
        $fromDate = $from instanceof CarbonInterface ? $from->toDateString() : (string) $from;
        $toDate = $to instanceof CarbonInterface ? $to->toDateString() : (string) $to;

        return $query
            ->whereDate('start_date', '<', $toDate)
            ->whereDate('end_date', '>', $fromDate);
    }

    public function getSourceLabelAttribute(): string
    {
        return self::SOURCES[$this->source] ?? ucfirst($this->source);
    }

    public function getSourceColorAttribute(): string
    {
        return self::SOURCE_COLORS[$this->source] ?? '#475569';
    }

    public function getSourceCodeAttribute(): string
    {
        return self::SOURCE_CODES[$this->source] ?? strtoupper(substr($this->source, 0, 1));
    }

    public function getNightsAttribute(): int
    {
        return max(1, (int) $this->start_date->diffInDays($this->end_date));
    }
}
