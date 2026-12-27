<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CalendarBlock;
use App\Models\ChannelConnection;
use App\Models\Inquiry;
use App\Models\Property;
use App\Services\ChannelSync\ChannelSyncService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(ChannelSyncService $syncService): View
    {
        $upcomingBlocks = CalendarBlock::query()
            ->active()
            ->whereDate('end_date', '>=', now()->toDateString())
            ->get();

        $stats = [
            'total_properties' => Property::query()->storefront()->count(),
            'published_properties' => Property::query()->published()->count(),
            'draft_properties' => Property::query()->storefront()->where('status', 'draft')->count(),
            'ota_only_properties' => Property::query()->otaOnly()->count(),
            'for_rent' => Property::query()->published()->where('listing_type', 'rent')->count(),
            'for_sale' => Property::query()->published()->where('listing_type', 'sale')->count(),
            'total_inquiries' => Inquiry::query()->count(),
            'new_inquiries' => Inquiry::query()->where('status', 'new')->count(),
            'scheduled_tours' => Inquiry::query()->where('status', 'scheduled')->count(),
            'connected_channels' => ChannelConnection::query()->where('is_active', true)->count(),
            'active_blocks' => $upcomingBlocks->count(),
            'conflict_count' => count($syncService->findConflictingBlockIds($upcomingBlocks)),
        ];

        $recentProperties = Property::query()
            ->storefront()
            ->withCount(['inquiries', 'channelConnections'])
            ->latest()
            ->limit(6)
            ->get();

        $recentInquiries = Inquiry::query()
            ->with('property')
            ->latest()
            ->limit(6)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentProperties', 'recentInquiries'));
    }
}
