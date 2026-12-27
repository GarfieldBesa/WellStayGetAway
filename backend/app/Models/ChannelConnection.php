<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ChannelConnection extends Model
{
    use HasFactory;

    public const CHANNELS = [
        'airbnb' => 'Airbnb',
        'agoda' => 'Agoda',
        'booking_com' => 'Booking.com',
        'expedia' => 'Expedia',
        'trip_com' => 'Trip.com',
        'vrbo' => 'Vrbo',
        'other' => 'Other iCal',
    ];

    public const CHANNEL_COLORS = [
        'airbnb' => '#ff385c',
        'agoda' => '#e04f16',
        'booking_com' => '#003580',
        'expedia' => '#0f766e',
        'trip_com' => '#2563eb',
        'vrbo' => '#4f46e5',
        'other' => '#7c3aed',
    ];

    public const CHANNEL_CODES = [
        'airbnb' => 'A',
        'agoda' => 'AG',
        'booking_com' => 'B',
        'expedia' => 'E',
        'trip_com' => 'T',
        'vrbo' => 'V',
        'other' => 'O',
    ];

    protected $fillable = [
        'property_id',
        'channel',
        'name',
        'external_listing_url',
        'ical_import_url',
        'webhook_token',
        'is_active',
        'last_sync_status',
        'last_synced_at',
        'last_synced_events',
        'last_sync_error',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_synced_at' => 'datetime',
            'last_synced_events' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ChannelConnection $connection): void {
            if (blank($connection->webhook_token)) {
                $connection->webhook_token = Str::random(40);
            }
        });
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function calendarBlocks(): HasMany
    {
        return $this->hasMany(CalendarBlock::class);
    }

    public function getChannelLabelAttribute(): string
    {
        return self::CHANNELS[$this->channel] ?? ucfirst($this->channel);
    }

    public function getChannelColorAttribute(): string
    {
        return self::CHANNEL_COLORS[$this->channel] ?? '#475569';
    }

    public function getChannelCodeAttribute(): string
    {
        return self::CHANNEL_CODES[$this->channel] ?? strtoupper(substr($this->channel, 0, 1));
    }

    public function getWebhookUrlAttribute(): string
    {
        return url('/api/webhooks/channels/'.$this->webhook_token);
    }
}
