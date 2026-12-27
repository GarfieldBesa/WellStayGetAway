@extends('layouts.admin')

@section('title', 'Channel Sync & Master Calendar')
@section('heading', 'Master Calendar & Channel Sync')
@section('subheading', 'Unified availability across Airbnb, Agoda, Booking.com, Expedia, Trip.com, Vrbo, Direct bookings, and Owner blocks.')

@section('header-actions')
    <a href="{{ route('admin.ota-sync.create') }}" class="btn btn-secondary">+ Add OTA-Only Listing</a>
    <form method="POST" action="{{ route('admin.calendar.sync-all') }}">
        @csrf
        <button type="submit" class="btn btn-primary">&#8635; Sync All Channels Now</button>
    </form>
@endsection

@section('content')
    @if($stats['conflict_count'] > 0)
        <div class="alert alert-danger" style="display: flex; align-items: center; justify-content: space-between; gap: 12px;">
            <div>
                <strong>Double-Booking Alert:</strong> {{ $stats['conflict_count'] }} overlapping calendar block(s) detected across channels. Review the highlighted red cells below immediately.
            </div>
        </div>
    @endif

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Connected Channels</div>
            <div class="stat-value">{{ $stats['connected_channels'] }}</div>
            <div class="stat-meta">{{ $stats['airbnb_connections'] }} Airbnb &middot; {{ $stats['agoda_connections'] }} Agoda &middot; {{ $stats['booking_connections'] }} Booking.com</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Active Synced Blocks</div>
            <div class="stat-value">{{ $stats['active_blocks'] }}</div>
            <div class="stat-meta">Auto-blocking Vue.js &amp; outbound iCal</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Auto-Sync Cadence</div>
            <div class="stat-value">15m</div>
            <div class="stat-meta">Plus instant OTA webhooks</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Overlap Conflicts</div>
            <div class="stat-value" style="color: {{ $stats['conflict_count'] > 0 ? 'var(--danger)' : 'var(--primary)' }};">
                {{ $stats['conflict_count'] }}
            </div>
            <div class="stat-meta">{{ $stats['conflict_count'] > 0 ? 'Action required' : 'All channels conflict-free' }}</div>
        </div>
    </div>

    <!-- Multi-Property Tape Chart -->
    <section class="card" style="margin-bottom: 24px;">
        <div class="card-header" style="flex-wrap: wrap;">
            <div>
                <h2 class="card-title">Multi-Property Availability Tape Chart</h2>
                <div class="prop-sub">
                    {{ $windowStart->format('M j, Y') }} &ndash; {{ $windowEnd->subDay()->format('M j, Y') }}
                </div>
            </div>

            <div class="actions-row">
                <div class="channel-legend">
                    <span class="legend-item"><span class="channel-dot" style="background: #ff385c;"></span>Airbnb</span>
                    <span class="legend-item"><span class="channel-dot" style="background: #e04f16;"></span>Agoda</span>
                    <span class="legend-item"><span class="channel-dot" style="background: #003580;"></span>Booking.com</span>
                    <span class="legend-item"><span class="channel-dot" style="background: #0f766e;"></span>Expedia</span>
                    <span class="legend-item"><span class="channel-dot" style="background: #059669;"></span>Direct</span>
                    <span class="legend-item"><span class="channel-dot" style="background: #475569;"></span>Owner</span>
                </div>

                <a href="{{ route('admin.calendar.master', ['scope' => 'all', 'start' => $windowStart->toDateString()]) }}" class="btn {{ ($scope ?? 'all') === 'all' ? 'btn-primary' : 'btn-secondary' }} btn-sm">All</a>
                <a href="{{ route('admin.calendar.master', ['scope' => 'storefront', 'start' => $windowStart->toDateString()]) }}" class="btn {{ ($scope ?? 'all') === 'storefront' ? 'btn-primary' : 'btn-secondary' }} btn-sm">Website</a>
                <a href="{{ route('admin.calendar.master', ['scope' => 'ota_only', 'start' => $windowStart->toDateString()]) }}" class="btn {{ ($scope ?? 'all') === 'ota_only' ? 'btn-primary' : 'btn-secondary' }} btn-sm">OTA-Only</a>

                <a href="{{ route('admin.calendar.master', ['scope' => $scope ?? 'all', 'start' => $windowStart->subDays(14)->toDateString()]) }}" class="btn btn-secondary btn-sm">&larr; 2w</a>
                <a href="{{ route('admin.calendar.master', ['scope' => $scope ?? 'all']) }}" class="btn btn-secondary btn-sm">Today</a>
                <a href="{{ route('admin.calendar.master', ['scope' => $scope ?? 'all', 'start' => $windowStart->addDays(14)->toDateString()]) }}" class="btn btn-secondary btn-sm">2w &rarr;</a>
            </div>
        </div>

        <div class="tape-scroll">
            <table class="tape-table">
                <thead>
                    <tr>
                        <th class="tape-sticky-col">Property &amp; Channels</th>
                        @foreach($days as $day)
                            @php
                                $isToday = $day->isToday();
                                $isWeekend = $day->isWeekend();
                            @endphp
                            <th class="tape-day-head {{ $isToday ? 'is-today' : '' }} {{ $isWeekend ? 'is-weekend' : '' }}">
                                <div class="tape-dow">{{ $day->format('D') }}</div>
                                <div class="tape-dom">{{ $day->format('j') }}</div>
                                @if($day->day === 1 || $loop->first)
                                    <div class="tape-mon">{{ $day->format('M') }}</div>
                                @endif
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($properties as $property)
                        <tr>
                            <td class="tape-sticky-col">
                                <a href="{{ route('admin.properties.calendar', $property) }}" class="prop-name" style="color: var(--text);">
                                    {{ $property->title }}
                                </a>
                                @if($property->is_ota_only)
                                    <span class="badge badge-draft" style="margin-left: 5px; font-size: 10px; padding: 1px 6px;">OTA Only</span>
                                @endif
                                <div class="tape-channels">
                                    @forelse($property->channelConnections->where('is_active', true) as $conn)
                                        <span class="mini-channel-pill" style="border-color: {{ $conn->channel_color }}33; color: {{ $conn->channel_color }}; background: {{ $conn->channel_color }}12;">
                                            <span class="channel-dot" style="background: {{ $conn->channel_color }};"></span>
                                            {{ $conn->channel_label }}
                                        </span>
                                    @empty
                                        <span class="prop-sub">No channels linked</span>
                                    @endforelse
                                    <a href="{{ route('admin.properties.calendar', $property) }}" class="tape-manage-link">Manage &rarr;</a>
                                </div>
                            </td>

                            @foreach($days as $day)
                                @php
                                    $key = $day->format('Y-m-d');
                                    $blocksToday = $dayGrid[$property->id][$key] ?? [];
                                    $primary = $blocksToday[0] ?? null;
                                    $hasConflict = count($blocksToday) > 1;
                                    $isStart = $primary && $primary->start_date->format('Y-m-d') === $key;
                                    $isEndNight = $primary && $primary->end_date->copy()->subDay()->format('Y-m-d') === $key;
                                @endphp
                                <td class="tape-cell {{ $day->isToday() ? 'is-today' : '' }} {{ $day->isWeekend() ? 'is-weekend' : '' }}">
                                    @if($primary)
                                        <a
                                            href="{{ route('admin.properties.calendar', $property) }}"
                                            class="tape-bar {{ $isStart ? 'bar-start' : '' }} {{ $isEndNight ? 'bar-end' : '' }} {{ $hasConflict ? 'bar-conflict' : '' }}"
                                            style="background: {{ $hasConflict ? '#dc2626' : $primary->source_color }};"
                                            title="{{ $hasConflict ? 'CONFLICT: Multiple bookings! ' : '' }}{{ $primary->source_label }}: {{ $primary->summary }} ({{ $primary->start_date->format('M j') }} – {{ $primary->end_date->format('M j') }})"
                                        >
                                            @if($isStart || $loop->first)
                                                <span>{{ $hasConflict ? '!' : $primary->source_code }}</span>
                                            @endif
                                        </a>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $days->count() + 1 }}" class="empty-state">No properties found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <!-- Quick Simulate External Booking (Airbnb / Booking.com) -->
    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Test Automatic Channel Blocking (Simulate OTA Reservation)</h2>
                <div class="prop-sub">Simulate an incoming booking from Airbnb, Agoda, Booking.com, Expedia, Trip.com, or Vrbo to see dates automatically block across this calendar, the outbound .ics feed, and the Vue.js public listing page.</div>
            </div>
        </div>
        <div class="card-body">
            <form id="quick-sim-form" method="POST" action="{{ $properties->first() ? route('admin.properties.blocks.store', $properties->first()) : '#' }}" class="form-grid-3">
                @csrf
                <div class="field">
                    <label for="sim-property">Listing *</label>
                    <select id="sim-property" onchange="document.getElementById('quick-sim-form').action = this.value;">
                        @foreach($properties as $prop)
                            <option value="{{ route('admin.properties.blocks.store', $prop) }}">{{ $prop->title }} ({{ $prop->city }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="sim-source">Source Channel *</label>
                    <select id="sim-source" name="source" required>
                        <option value="airbnb">Airbnb (Auto-Sync)</option>
                        <option value="agoda">Agoda (Auto-Sync)</option>
                        <option value="booking_com">Booking.com (Auto-Sync)</option>
                        <option value="expedia">Expedia (Auto-Sync)</option>
                        <option value="trip_com">Trip.com (Auto-Sync)</option>
                        <option value="vrbo">Vrbo (Auto-Sync)</option>
                        <option value="manual">Manual Owner Block</option>
                    </select>
                </div>

                <div class="field">
                    <label for="sim-guest">Guest Name</label>
                    <input id="sim-guest" type="text" name="guest_name" class="input" placeholder="e.g., Marcus Vance">
                </div>

                <div class="field">
                    <label for="sim-start">Check-in Date *</label>
                    <input id="sim-start" type="date" name="start_date" class="input" value="{{ now()->addDays(6)->toDateString() }}" required>
                </div>

                <div class="field">
                    <label for="sim-end">Check-out Date *</label>
                    <input id="sim-end" type="date" name="end_date" class="input" value="{{ now()->addDays(9)->toDateString() }}" required>
                </div>

                <div class="field" style="justify-content: flex-end;">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary">Record &amp; Auto-Block Calendar</button>
                </div>
            </form>
        </div>
    </section>
@endsection
