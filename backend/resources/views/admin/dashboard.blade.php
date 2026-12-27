@extends('layouts.admin')

@section('title', 'Dashboard')
@section('heading', 'Portfolio Overview')
@section('subheading', 'Monitor published listings and multi-channel availability across Airbnb and Booking.com.')

@section('header-actions')
    <a href="{{ route('admin.ota-sync.create') }}" class="btn btn-secondary">+ OTA-Only Sync</a>
    <a href="{{ route('admin.calendar.master') }}" class="btn btn-secondary">Master Calendar</a>
    <a href="{{ route('admin.properties.create') }}" class="btn btn-primary">+ Submit New Listing</a>
@endsection

@section('content')
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Website Properties</div>
            <div class="stat-value">{{ $stats['total_properties'] }}</div>
            <div class="stat-meta">{{ $stats['published_properties'] }} published &middot; {{ $stats['draft_properties'] }} draft</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">OTA-Only Sync Units</div>
            <div class="stat-value">{{ $stats['ota_only_properties'] }}</div>
            <div class="stat-meta">Calendar sync only (hidden from site)</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Connected OTA Channels</div>
            <div class="stat-value">{{ $stats['connected_channels'] }}</div>
            <div class="stat-meta">Airbnb, Agoda, Booking.com &amp; more</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Active Calendar Blocks</div>
            <div class="stat-value">{{ $stats['active_blocks'] }}</div>
            <div class="stat-meta">{{ $stats['conflict_count'] }} overlap conflict(s)</div>
        </div>
    </div>

    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Recent Property Listings</h2>
            <a href="{{ route('admin.properties.index') }}" class="btn btn-secondary btn-sm">Manage all</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Property</th>
                        <th>Rate</th>
                        <th>Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentProperties as $property)
                        <tr>
                            <td>
                                <div class="prop-cell">
                                    <img src="{{ $property->image_url }}" alt="{{ $property->title }}" class="prop-thumb">
                                    <div>
                                        <a href="{{ route('admin.properties.edit', $property) }}" class="prop-name">{{ $property->title }}</a>
                                        <div class="prop-sub">
                                            {{ $property->city }}@if($property->state), {{ $property->state }}@endif &middot; {{ \App\Models\Property::LISTING_TYPES[$property->listing_type] ?? $property->listing_type }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td style="white-space: nowrap;">
                                <div style="font-weight: 700;">{{ $property->formatted_nightly_rate }}/night</div>
                                <div class="prop-sub">{{ $property->formatted_price }}{{ $property->price_suffix }}</div>
                            </td>
                            <td>
                                <span class="badge badge-{{ $property->status }}">
                                    {{ \App\Models\Property::STATUSES[$property->status] ?? $property->status }}
                                </span>
                            </td>
                            <td>
                                <div class="actions-row" style="justify-content: flex-end;">
                                    <a href="{{ route('admin.properties.calendar', $property) }}" class="btn btn-secondary btn-sm">Calendar</a>
                                    <a href="{{ route('admin.properties.edit', $property) }}" class="btn btn-secondary btn-sm">Edit</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty-state">No properties yet. Submit your first listing!</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
