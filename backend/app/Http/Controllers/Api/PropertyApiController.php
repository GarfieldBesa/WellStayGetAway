<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PropertyResource;
use App\Models\Property;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PropertyApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only([
            'search',
            'listing_type',
            'property_type',
            'category',
            'city',
            'min_price',
            'max_price',
            'bedrooms',
            'featured',
        ]);

        $query = Property::query()
            ->with(['channelConnections', 'images'])
            ->published()
            ->filter($filters);

        $checkIn = $request->string('check_in')->toString();
        $checkOut = $request->string('check_out')->toString();
        if ($checkIn !== '' && $checkOut !== '' && $checkOut > $checkIn) {
            $query->availableBetween($checkIn, $checkOut);
        }

        $sort = $request->string('sort', 'newest')->toString();
        match ($sort) {
            'price_asc' => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            'area_desc' => $query->orderByDesc('area_sqft'),
            default => $query->orderByDesc('is_featured')->orderByDesc('published_at')->orderByDesc('id'),
        };

        $perPage = max(1, min((int) $request->integer('per_page', 9), 24));
        $paginator = $query->paginate($perPage)->withQueryString();

        $cities = Property::query()
            ->published()
            ->select('city')
            ->distinct()
            ->orderBy('city')
            ->pluck('city')
            ->values();

        return response()->json([
            'data' => PropertyResource::collection($paginator->items())->resolve($request),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'filters' => [
                'cities' => $cities,
                'categories' => Property::CATEGORIES,
                'property_types' => Property::PROPERTY_TYPES,
                'listing_types' => Property::LISTING_TYPES,
            ],
        ]);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $property = Property::query()
            ->with(['channelConnections', 'images'])
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        $related = Property::query()
            ->with(['channelConnections', 'images'])
            ->published()
            ->where('id', '!=', $property->id)
            ->where(function ($q) use ($property): void {
                $q->where('city', $property->city)
                    ->orWhere('property_type', $property->property_type);
            })
            ->orderByDesc('is_featured')
            ->limit(3)
            ->get();

        return response()->json([
            'data' => (new PropertyResource($property))->resolve($request),
            'related' => PropertyResource::collection($related)->resolve($request),
        ]);
    }

    public function availability(Request $request, string $slug): JsonResponse
    {
        $property = Property::query()
            ->with('channelConnections')
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        $from = $request->string('from', now()->startOfMonth()->toDateString())->toString();
        $to = $request->string('to', now()->addMonths(6)->endOfMonth()->toDateString())->toString();

        $blocks = $property->calendarBlocks()
            ->active()
            ->overlapping($from, $to)
            ->orderBy('start_date')
            ->get();

        $blockedDates = [];
        $blockedRanges = [];

        foreach ($blocks as $block) {
            $blockedRanges[] = [
                'id' => $block->id,
                'start_date' => $block->start_date->toDateString(),
                'end_date' => $block->end_date->toDateString(),
                'nights' => $block->nights,
                'source' => $block->source,
                'source_label' => $block->source_label,
                'color' => $block->source_color,
            ];

            // Standard hospitality convention: end_date is check-out day (free for next check-in)
            $lastNight = $block->end_date->copy()->subDay();
            if ($lastNight->gte($block->start_date)) {
                foreach (CarbonPeriod::create($block->start_date, $lastNight) as $date) {
                    $key = $date->toDateString();
                    $blockedDates[$key] = [
                        'date' => $key,
                        'source' => $block->source,
                        'source_label' => $block->source_label,
                    ];
                }
            }
        }

        $activeConnections = $property->channelConnections->where('is_active', true);
        $lastSyncedAt = $activeConnections->max('last_synced_at');

        return response()->json([
            'property_id' => $property->id,
            'slug' => $property->slug,
            'currency' => strtoupper((string) ($property->currency ?: 'PHP')),
            'currency_symbol' => $property->currency_symbol,
            'nightly_rate' => $property->effective_nightly_rate,
            'cleaning_fee' => $property->cleaning_fee !== null ? (float) $property->cleaning_fee : 0,
            'min_nights' => (int) ($property->min_nights ?? 1),
            'connected_channels' => $activeConnections->map(fn ($c) => [
                'channel' => $c->channel,
                'label' => $c->channel_label,
                'color' => $c->channel_color,
                'last_synced_at' => $c->last_synced_at?->toISOString(),
                'last_sync_status' => $c->last_sync_status,
            ])->values(),
            'last_synced_at' => $lastSyncedAt?->toISOString(),
            'blocked_ranges' => $blockedRanges,
            'blocked_dates' => array_values($blockedDates),
        ]);
    }

    public function stats(): JsonResponse
    {
        $base = Property::query()->published();

        return response()->json([
            'total_listings' => (clone $base)->count(),
            'for_rent' => (clone $base)->where('listing_type', 'rent')->count(),
            'for_sale' => (clone $base)->where('listing_type', 'sale')->count(),
            'featured_count' => (clone $base)->where('is_featured', true)->count(),
            'cities_count' => (clone $base)->distinct('city')->count('city'),
        ]);
    }
}
