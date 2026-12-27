@extends('layouts.admin')

@section('title', 'Properties')
@section('heading', 'Property Listings')
@section('subheading', 'Create, update, publish, or feature properties displayed on the Vue.js listings portal.')

@section('header-actions')
    <a href="{{ route('admin.properties.create') }}" class="btn btn-primary">+ New Listing</a>
@endsection

@section('content')
    <section class="card">
        <form method="GET" action="{{ route('admin.properties.index') }}" class="filter-bar">
            <input
                type="text"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Search title, city, or address..."
                class="input"
                style="max-width: 280px;"
            >

            <select name="listing_type" style="max-width: 150px;">
                <option value="">All Listing Types</option>
                @foreach($listingTypes as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['listing_type'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>

            <select name="property_type" style="max-width: 165px;">
                <option value="">All Property Types</option>
                @foreach($propertyTypes as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['property_type'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>

            <select name="status" style="max-width: 150px;">
                <option value="">All Statuses</option>
                @foreach($statuses as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-secondary">Filter</button>
            @if(collect($filters)->filter()->isNotEmpty())
                <a href="{{ route('admin.properties.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Property</th>
                        <th>Type</th>
                        <th>Price</th>
                        <th>Channels</th>
                        <th>Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($properties as $property)
                        <tr>
                            <td>
                                <div class="prop-cell">
                                    <img src="{{ $property->image_url }}" alt="{{ $property->title }}" class="prop-thumb">
                                    <div>
                                        <div class="prop-name">
                                            {{ $property->title }}
                                            @if($property->is_featured)
                                                <span class="badge badge-featured" style="margin-left: 6px;">Featured</span>
                                            @endif
                                        </div>
                                        <div class="prop-sub">
                                            {{ $property->address }}@if($property->barangay), Brgy. {{ $property->barangay }}@endif, {{ $property->city }}@if($property->state), {{ $property->state }}@endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div>{{ $propertyTypes[$property->property_type] ?? ucfirst($property->property_type) }}</div>
                                <div class="prop-sub">{{ $listingTypes[$property->listing_type] ?? ucfirst($property->listing_type) }}</div>
                            </td>
                            <td style="white-space: nowrap;">
                                <div style="font-weight: 700;">{{ $property->formatted_nightly_rate }}/night</div>
                                <div class="prop-sub">{{ $property->formatted_price }}{{ $property->price_suffix }}</div>
                            </td>
                            <td>
                                <div style="display: flex; flex-wrap: wrap; gap: 4px; max-width: 190px;">
                                    @forelse($property->channelConnections->where('is_active', true) as $conn)
                                        <span class="mini-channel-pill" style="border-color: {{ $conn->channel_color }}33; color: {{ $conn->channel_color }}; background: {{ $conn->channel_color }}12;">
                                            <span class="channel-dot" style="background: {{ $conn->channel_color }};"></span>
                                            {{ $conn->channel_label }}
                                        </span>
                                    @empty
                                        <span class="prop-sub">Not linked</span>
                                    @endforelse
                                </div>
                                <div class="prop-sub" style="margin-top: 3px;">{{ $property->calendar_blocks_count }} blocked stay(s)</div>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.properties.status', $property) }}">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" onchange="this.form.submit()" style="padding: 5px 8px; font-size: 12px; width: auto;">
                                        @foreach($statuses as $key => $label)
                                            <option value="{{ $key }}" @selected($property->status === $key)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            </td>
                            <td>
                                <div class="actions-row" style="justify-content: flex-end;">
                                    <form method="POST" action="{{ route('admin.properties.toggle-featured', $property) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-secondary btn-sm" title="Toggle Featured">
                                            {{ $property->is_featured ? 'Unfeature' : 'Feature' }}
                                        </button>
                                    </form>
                                    <a href="{{ route('admin.properties.calendar', $property) }}" class="btn btn-secondary btn-sm">Calendar</a>
                                    <a href="{{ route('admin.properties.edit', $property) }}" class="btn btn-secondary btn-sm">Edit</a>
                                    <form method="POST" action="{{ route('admin.properties.destroy', $property) }}" onsubmit="return confirm('Delete this property listing permanently?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-state">
                                No properties match your current filters.
                                <div style="margin-top: 12px;">
                                    <a href="{{ route('admin.properties.create') }}" class="btn btn-primary btn-sm">Add First Listing</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($properties->hasPages())
            <div class="pagination">
                <div>
                    Showing {{ $properties->firstItem() }}–{{ $properties->lastItem() }} of {{ $properties->total() }} properties
                </div>
                <div class="pagination-links">
                    @if($properties->onFirstPage())
                        <span class="btn btn-secondary btn-sm" style="opacity: 0.5;">Previous</span>
                    @else
                        <a href="{{ $properties->previousPageUrl() }}" class="btn btn-secondary btn-sm">Previous</a>
                    @endif

                    @if($properties->hasMorePages())
                        <a href="{{ $properties->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next</a>
                    @else
                        <span class="btn btn-secondary btn-sm" style="opacity: 0.5;">Next</span>
                    @endif
                </div>
            </div>
        @endif
    </section>
@endsection
