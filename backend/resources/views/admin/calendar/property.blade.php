@extends('layouts.admin')

@section('title', 'Channels & Calendar — '.$property->title)
@section('heading', $property->title.' — Channel Sync & Calendar')
@section('subheading', 'Two-way Airbnb, Agoda, Booking.com, Expedia & Vrbo iCal sync, instant webhooks, and availability blocking.')

@section('header-actions')
    @if($property->is_ota_only)
        <a href="{{ route('admin.ota-sync.index') }}" class="btn btn-secondary">&larr; OTA-Only Listings</a>
        <a href="{{ route('admin.ota-sync.edit', $property) }}" class="btn btn-secondary">Edit Property</a>
    @else
        <a href="{{ route('admin.calendar.master') }}" class="btn btn-secondary">&larr; Master Calendar</a>
        <a href="{{ route('admin.properties.edit', $property) }}" class="btn btn-secondary">Edit Listing</a>
    @endif
@endsection

@section('content')
    @if($property->is_ota_only)
        <div class="alert" style="background: #fdfcf7; border-color: #e4d88f; color: #2a2407; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
            <div>
                <strong>OTA-Only Sync Listing:</strong> This property is hidden from your public Vue.js website and is used strictly for cross-platform calendar syncing.
            </div>
            <a href="{{ route('admin.calendar.master') }}" class="btn btn-secondary btn-sm">View Master Calendar &rarr;</a>
        </div>
    @endif
    @if(count($conflictBlockIds) > 0)
        <div class="alert alert-danger">
            <strong>Overlap Conflict Detected!</strong> {{ count($conflictBlockIds) }} calendar block(s) overlap on this property. Review and resolve the highlighted rows below.
        </div>
    @endif

    @if($errors->has('sync'))
        <div class="alert alert-danger">{{ $errors->first('sync') }}</div>
    @endif

    <!-- Outbound Export Feed Card -->
    <section class="card" style="margin-bottom: 20px;">
        <div class="card-header">
            <div>
                <h2 class="card-title">1. Outbound iCal Export Feed (Paste into Airbnb, Agoda, Booking.com &amp; Others)</h2>
                <div class="prop-sub">When a guest books on Airbnb, Agoda, Booking.com, Expedia, or your Vue.js site, this unified feed updates immediately so every other connected website blocks the same dates.</div>
            </div>
            <a href="{{ $property->ical_export_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary btn-sm">
                Download .ics Feed &#8599;
            </a>
        </div>
        <div class="card-body">
            <div class="copy-box">
                <input id="ical-export-input" type="text" readonly class="input" value="{{ $property->ical_export_url }}" style="font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 13px;">
                <button type="button" class="btn btn-primary" onclick="navigator.clipboard.writeText(document.getElementById('ical-export-input').value); this.textContent = 'Copied!'; setTimeout(() => this.textContent = 'Copy Export URL', 2000);">
                    Copy Export URL
                </button>
            </div>
            <div class="setup-steps" style="grid-template-columns: repeat(3, minmax(0, 1fr));">
                <div><strong>Airbnb:</strong> Listing &rarr; Availability &rarr; Connect to another website &rarr; Paste this URL under <em>Import calendar</em>.</div>
                <div><strong>Agoda Homes:</strong> Host Manage &rarr; Listings &rarr; Calendar &rarr; Sync Calendars &rarr; Paste this URL to import &amp; copy Agoda's export URL below.</div>
                <div><strong>Booking.com / Expedia / Vrbo:</strong> Extranet &rarr; Rates &amp; Availability &rarr; Sync calendars &rarr; Add calendar connection &rarr; Paste this URL.</div>
            </div>
        </div>
    </section>

    <div class="grid-2" style="margin-bottom: 24px; align-items: start;">
        <!-- Monthly Visual Calendar -->
        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">{{ $currentMonth->format('F Y') }}</h2>
                    <div class="prop-sub">Synced live with Vue.js availability calendar</div>
                </div>
                <div class="actions-row">
                    <a href="{{ route('admin.properties.calendar', [$property, 'month' => $currentMonth->subMonth()->format('Y-m')]) }}" class="btn btn-secondary btn-sm">&larr; Prev</a>
                    <a href="{{ route('admin.properties.calendar', $property) }}" class="btn btn-secondary btn-sm">Today</a>
                    <a href="{{ route('admin.properties.calendar', [$property, 'month' => $currentMonth->addMonth()->format('Y-m')]) }}" class="btn btn-secondary btn-sm">Next &rarr;</a>
                </div>
            </div>
            <div class="card-body" style="padding: 16px;">
                <div class="channel-legend" style="margin-bottom: 14px;">
                    <span class="legend-item"><span class="channel-dot" style="background: #ff385c;"></span>Airbnb</span>
                    <span class="legend-item"><span class="channel-dot" style="background: #e04f16;"></span>Agoda</span>
                    <span class="legend-item"><span class="channel-dot" style="background: #003580;"></span>Booking.com</span>
                    <span class="legend-item"><span class="channel-dot" style="background: #0f766e;"></span>Expedia</span>
                    <span class="legend-item"><span class="channel-dot" style="background: #059669;"></span>Direct</span>
                    <span class="legend-item"><span class="channel-dot" style="background: #475569;"></span>Owner</span>
                </div>

                <div class="month-grid">
                    @foreach(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $dow)
                        <div class="month-dow">{{ $dow }}</div>
                    @endforeach

                    @foreach($calendarDays as $day)
                        @php
                            $key = $day->format('Y-m-d');
                            $dayBlocks = $dayMap[$key] ?? [];
                            $isOtherMonth = $day->month !== $currentMonth->month;
                            $hasDayConflict = count($dayBlocks) > 1;
                        @endphp
                        <div class="month-cell {{ $isOtherMonth ? 'other-month' : '' }} {{ $day->isToday() ? 'is-today' : '' }} {{ $hasDayConflict ? 'cell-conflict' : '' }}">
                            <div class="month-day-num">{{ $day->day }}</div>
                            @foreach(array_slice($dayBlocks, 0, 2) as $blk)
                                <div class="month-pill" style="background: {{ $hasDayConflict ? '#dc2626' : $blk->source_color }};" title="{{ $blk->source_label }}: {{ $blk->summary }}">
                                    {{ $blk->source_label }}
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- Block Dates / Simulate External Booking -->
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Add Manual Block or Simulate OTA Booking</h2>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.properties.blocks.store', $property) }}" style="display: flex; flex-direction: column; gap: 14px;">
                    @csrf
                    <div class="field">
                        <label for="block-source">Booking Source *</label>
                        <select id="block-source" name="source" required>
                            <option value="airbnb" @selected(old('source') === 'airbnb')>Simulate Airbnb Booking (Auto-Block)</option>
                            <option value="agoda" @selected(old('source') === 'agoda')>Simulate Agoda Booking (Auto-Block)</option>
                            <option value="booking_com" @selected(old('source') === 'booking_com')>Simulate Booking.com Booking (Auto-Block)</option>
                            <option value="expedia" @selected(old('source') === 'expedia')>Simulate Expedia Booking (Auto-Block)</option>
                            <option value="trip_com" @selected(old('source') === 'trip_com')>Simulate Trip.com Booking (Auto-Block)</option>
                            <option value="vrbo" @selected(old('source') === 'vrbo')>Simulate Vrbo Booking (Auto-Block)</option>
                            <option value="manual" @selected(old('source') === 'manual')>Manual Owner / Maintenance Block</option>
                            <option value="direct" @selected(old('source') === 'direct')>Direct Reservation</option>
                        </select>
                    </div>

                    <div class="form-grid">
                        <div class="field">
                            <label for="block-start">Check-in Date *</label>
                            <input id="block-start" type="date" name="start_date" class="input" value="{{ old('start_date', now()->addDays(4)->toDateString()) }}" required>
                            @error('start_date')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                        <div class="field">
                            <label for="block-end">Check-out Date *</label>
                            <input id="block-end" type="date" name="end_date" class="input" value="{{ old('end_date', now()->addDays(7)->toDateString()) }}" required>
                            @error('end_date')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <div class="field">
                        <label for="block-guest">Guest Name (optional)</label>
                        <input id="block-guest" type="text" name="guest_name" class="input" value="{{ old('guest_name') }}" placeholder="e.g., Claire Beaumont">
                    </div>

                    <div class="field">
                        <label for="block-notes">Notes (optional)</label>
                        <input id="block-notes" type="text" name="notes" class="input" value="{{ old('notes') }}" placeholder="Reservation code, late check-in, or maintenance details">
                    </div>

                    <button type="submit" class="btn btn-primary">Block Calendar Dates</button>
                </form>
            </div>
        </section>
    </div>

    <!-- Connected OTA Channels Section -->
    <section class="card" style="margin-bottom: 24px;">
        <div class="card-header">
            <div>
                <h2 class="card-title">2. Connected External Channels (Inbound iCal &amp; Webhooks)</h2>
                <div class="prop-sub">Connect this property's Airbnb, Booking.com, or Vrbo iCal URLs. Sync runs automatically every 15 minutes or on demand.</div>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Channel</th>
                        <th>Inbound iCal URL &amp; Webhook</th>
                        <th>Sync Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($property->channelConnections as $connection)
                        <tr>
                            <td>
                                <span class="mini-channel-pill" style="border-color: {{ $connection->channel_color }}33; color: {{ $connection->channel_color }}; background: {{ $connection->channel_color }}12; margin-bottom: 4px;">
                                    <span class="channel-dot" style="background: {{ $connection->channel_color }};"></span>
                                    {{ $connection->channel_label }}
                                </span>
                                <div class="prop-name">{{ $connection->name }}</div>
                                @if($connection->external_listing_url)
                                    <a href="{{ $connection->external_listing_url }}" target="_blank" rel="noopener noreferrer" style="font-size: 12px; font-weight: 600; color: {{ $connection->channel_color }};">
                                        Open on {{ $connection->channel_label }} &#8599;
                                    </a>
                                @endif
                            </td>
                            <td style="max-width: 380px;">
                                <div class="prop-sub" style="word-break: break-all;">
                                    <strong>iCal:</strong> {{ $connection->ical_import_url ?: 'Not set (Webhook / Manual Sync only)' }}
                                </div>
                                <div class="prop-sub" style="word-break: break-all; margin-top: 4px;">
                                    <strong>Webhook:</strong> <code>{{ $connection->webhook_url }}</code>
                                </div>
                            </td>
                            <td>
                                <span class="badge {{ $connection->last_sync_status === 'success' ? 'badge-published' : ($connection->last_sync_status === 'error' ? 'badge-draft' : 'badge-rented') }}">
                                    {{ ucfirst($connection->last_sync_status) }}
                                </span>
                                <div class="prop-sub" style="margin-top: 4px;">
                                    @if($connection->last_synced_at)
                                        {{ $connection->last_synced_at->diffForHumans() }} &middot; {{ $connection->last_synced_events }} event(s)
                                    @else
                                        Never synced yet
                                    @endif
                                </div>
                                @if($connection->last_sync_error)
                                    <div class="field-error" style="margin-top: 4px;">{{ $connection->last_sync_error }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="actions-row" style="justify-content: flex-end;">
                                    @if($connection->ical_import_url)
                                        <form method="POST" action="{{ route('admin.channels.sync', $connection) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-secondary btn-sm">&#8635; Sync Now</button>
                                        </form>
                                    @endif
                                    <details class="inline-details">
                                        <summary class="btn btn-secondary btn-sm">Import .ics</summary>
                                        <form method="POST" action="{{ route('admin.channels.import-ics', $connection) }}" class="ics-popover">
                                            @csrf
                                            <label style="font-size: 12px;">Paste raw RFC 5545 .ics content:</label>
                                            <textarea name="ical_content" rows="5" placeholder="BEGIN:VCALENDAR&#10;VERSION:2.0&#10;BEGIN:VEVENT&#10;UID:test-1&#10;DTSTART;VALUE=DATE:20261224&#10;DTEND;VALUE=DATE:20261227&#10;SUMMARY:Reserved&#10;END:VEVENT&#10;END:VCALENDAR" required></textarea>
                                            <button type="submit" class="btn btn-primary btn-sm">Import &amp; Block Dates</button>
                                        </form>
                                    </details>
                                    <form method="POST" action="{{ route('admin.channels.destroy', $connection) }}" onsubmit="return confirm('Disconnect this channel and remove its synced blocks?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Disconnect</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="empty-state">No external channels connected yet. Connect Airbnb or Booking.com below!</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Add Channel Connection Form -->
        <div class="card-body" style="border-top: 1px solid var(--border); background: #fcfcfd;">
            <form method="POST" action="{{ route('admin.properties.channels.store', $property) }}" class="form-grid-3">
                @csrf
                <div class="field">
                    <label for="new-channel">Platform *</label>
                    <select id="new-channel" name="channel" required>
                        @foreach($channels as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="new-channel-name">Connection Label *</label>
                    <input id="new-channel-name" type="text" name="name" class="input" placeholder="e.g., Airbnb — Main Listing" required>
                </div>
                <div class="field">
                    <label for="new-channel-url">Inbound iCal Import URL (.ics)</label>
                    <input id="new-channel-url" type="url" name="ical_import_url" class="input" placeholder="https://www.airbnb.com/calendar/ical/....ics or Agoda / Booking.com .ics">
                </div>
                <div class="field col-span-2">
                    <label for="new-channel-ext">External Listing URL (Optional)</label>
                    <input id="new-channel-ext" type="url" name="external_listing_url" class="input" placeholder="https://www.agoda.com/... or https://www.airbnb.com/rooms/...">
                </div>
                <div style="display: flex; justify-content: flex-end;">
                    <button type="submit" class="btn btn-primary">+ Connect Channel</button>
                </div>
            </form>
        </div>
    </section>

    <!-- All Blocked Dates & Reservations Table -->
    <section class="card">
        <div class="card-header">
            <h2 class="card-title">Active Reservations &amp; Blocked Dates ({{ $blocks->count() }})</h2>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Source Channel</th>
                        <th>Reservation / Summary</th>
                        <th>Dates (Check-in &rarr; Check-out)</th>
                        <th>Nights</th>
                        <th>Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($blocks as $block)
                        @php $isConflict = in_array($block->id, $conflictBlockIds, true); @endphp
                        <tr style="{{ $isConflict ? 'background: #fef2f2;' : '' }}">
                            <td>
                                <span class="mini-channel-pill" style="border-color: {{ $block->source_color }}33; color: {{ $block->source_color }}; background: {{ $block->source_color }}12;">
                                    <span class="channel-dot" style="background: {{ $block->source_color }};"></span>
                                    {{ $block->source_label }}
                                </span>
                            </td>
                            <td>
                                <div class="prop-name">{{ $block->summary }}</div>
                                @if($block->notes)
                                    <div class="prop-sub">{{ $block->notes }}</div>
                                @endif
                            </td>
                            <td style="font-weight: 600; white-space: nowrap;">
                                {{ $block->start_date->format('M j, Y') }} &rarr; {{ $block->end_date->format('M j, Y') }}
                            </td>
                            <td>{{ $block->nights }}</td>
                            <td>
                                @if($isConflict)
                                    <span class="badge" style="background: #fee2e2; color: #991b1b;">Overlap Conflict</span>
                                @else
                                    <span class="badge badge-published">{{ ucfirst($block->status) }}</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                <form method="POST" action="{{ route('admin.blocks.destroy', $block) }}" onsubmit="return confirm('Release these blocked dates?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Release</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-state">No blocked dates yet — this listing is completely open.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
