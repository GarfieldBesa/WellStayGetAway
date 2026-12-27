@extends('layouts.admin')

@section('title', 'OTA-Only Listings (Calendar Sync)')
@section('heading', 'OTA-Only Sync Listings')
@section('subheading', 'Sync calendars across Airbnb, Agoda, Booking.com, Expedia, Trip.com & Vrbo without publishing these properties on the public Vue.js website.')

@section('header-actions')
    <form method="POST" action="{{ route('admin.calendar.sync-all') }}">
        @csrf
        <button type="submit" class="btn btn-secondary">&#8635; Sync All Channels</button>
    </form>
    <a href="{{ route('admin.ota-sync.create') }}" class="btn btn-primary">+ Add OTA-Only Listing</a>
@endsection

@section('content')
    <div class="card" style="margin-bottom: 20px; background: #fdfcf7; border-color: #e4d88f;">
        <div class="card-body" style="padding: 16px 20px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;">
            <div>
                <div style="font-weight: 700; font-size: 14.5px; color: #171717;">Hidden From Public Storefront &middot; Calendar Sync Only</div>
                <div style="font-size: 13px; color: var(--text-muted);">
                    Properties listed here <strong>never appear</strong> on the public Well Stay Get Aways website. Copy each property's <strong>Outbound .ics URL</strong> into Airbnb, Agoda, Booking.com, and other OTAs to keep all calendars blocked automatically.
                </div>
            </div>
            <a href="{{ route('admin.calendar.master', ['scope' => 'ota_only']) }}" class="btn btn-secondary btn-sm">
                View on Master Calendar &rarr;
            </a>
        </div>
    </div>

    <section class="card">
        <form method="GET" action="{{ route('admin.ota-sync.index') }}" class="filter-bar">
            <input
                type="text"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Search property name, unit, or city..."
                class="input"
                style="max-width: 300px;"
            >

            <select name="channel" style="max-width: 190px;">
                <option value="">All Connected Channels</option>
                @foreach($channels as $chKey => $chLabel)
                    <option value="{{ $chKey }}" @selected(($filters['channel'] ?? '') === $chKey)>{{ $chLabel }}</option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-secondary">Filter</button>
            @if(($filters['search'] ?? '') !== '' || ($filters['channel'] ?? '') !== '')
                <a href="{{ route('admin.ota-sync.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Property Name</th>
                        <th>Connected Websites</th>
                        <th>Blocked Stays</th>
                        <th>Outbound .ics Feed</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($listings as $listing)
                        <tr>
                            <td>
                                <div class="prop-name">
                                    {{ $listing->title }}
                                    <span class="badge badge-draft" style="margin-left: 6px;">OTA Only</span>
                                </div>
                                <div class="prop-sub">
                                    {{ collect([$listing->address, $listing->city, $listing->state])->filter()->implode(', ') }}
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; flex-wrap: wrap; gap: 5px; max-width: 240px;">
                                    @forelse($listing->channelConnections->where('is_active', true) as $conn)
                                        <span class="mini-channel-pill" style="border-color: {{ $conn->channel_color }}33; color: {{ $conn->channel_color }}; background: {{ $conn->channel_color }}12;">
                                            <span class="channel-dot" style="background: {{ $conn->channel_color }};"></span>
                                            {{ $conn->channel_label }}
                                        </span>
                                    @empty
                                        <span class="prop-sub">No channels linked yet</span>
                                    @endforelse
                                </div>
                                @php
                                    $latestSync = $listing->channelConnections->max('last_synced_at');
                                @endphp
                                <div class="prop-sub" style="margin-top: 4px;">
                                    {{ $latestSync ? 'Synced '.$latestSync->diffForHumans() : 'Not synced yet' }}
                                </div>
                            </td>
                            <td style="font-weight: 700; white-space: nowrap;">
                                {{ $listing->calendar_blocks_count }} active
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 6px;">
                                    <button
                                        type="button"
                                        class="btn btn-secondary btn-sm"
                                        onclick="navigator.clipboard.writeText('{{ $listing->ical_export_url }}'); this.textContent = 'Copied!'; setTimeout(() => this.textContent = 'Copy .ics URL', 1800);"
                                    >
                                        Copy .ics URL
                                    </button>
                                    <a href="{{ $listing->ical_export_url }}" target="_blank" rel="noopener noreferrer" class="prop-sub" title="Download .ics feed">&#8599;</a>
                                </div>
                            </td>
                            <td>
                                <div class="actions-row" style="justify-content: flex-end;">
                                    <form method="POST" action="{{ route('admin.ota-sync.sync', $listing) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-secondary btn-sm">&#8635; Sync</button>
                                    </form>
                                    <a href="{{ route('admin.properties.calendar', $listing) }}" class="btn btn-primary btn-sm">Calendar</a>
                                    <a href="{{ route('admin.ota-sync.edit', $listing) }}" class="btn btn-secondary btn-sm">Edit</a>
                                    <form method="POST" action="{{ route('admin.ota-sync.promote', $listing) }}" onsubmit="return confirm('Convert this OTA-only listing into a Draft storefront listing so you can publish it on the public website?');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-secondary btn-sm" title="Move to Storefront Listings">To Website</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.ota-sync.destroy', $listing) }}" onsubmit="return confirm('Delete this OTA-only listing and all of its synced calendar blocks?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="empty-state">
                                No OTA-only listings yet. Add a property strictly for Airbnb, Agoda, Booking.com, or Expedia calendar syncing without showing it on your public website.
                                <div style="margin-top: 14px;">
                                    <a href="{{ route('admin.ota-sync.create') }}" class="btn btn-primary btn-sm">+ Add First OTA-Only Listing</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($listings->hasPages())
            <div class="pagination">
                <div>Showing {{ $listings->firstItem() }}&ndash;{{ $listings->lastItem() }} of {{ $listings->total() }} OTA-only listings</div>
                <div class="pagination-links">
                    @if($listings->onFirstPage())
                        <span class="btn btn-secondary btn-sm" style="opacity: 0.5;">Previous</span>
                    @else
                        <a href="{{ $listings->previousPageUrl() }}" class="btn btn-secondary btn-sm">Previous</a>
                    @endif
                    @if($listings->hasMorePages())
                        <a href="{{ $listings->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next</a>
                    @else
                        <span class="btn btn-secondary btn-sm" style="opacity: 0.5;">Next</span>
                    @endif
                </div>
            </div>
        @endif
    </section>
@endsection
