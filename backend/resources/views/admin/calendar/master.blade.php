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

    <!-- Connected Platforms Manager (Connect Multiple, Edit, Delete) -->
    <section class="card" style="margin-bottom: 24px;">
        <div class="card-header" style="flex-wrap: wrap;">
            <div>
                <h2 class="card-title">Connected Platforms ({{ $connections->count() }})</h2>
                <div class="prop-sub">Connect multiple booking websites per listing, edit iCal URLs or labels, pause/resume sync, or delete connections.</div>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Listing</th>
                        <th>Platform &amp; Label</th>
                        <th>iCal URL &amp; Listing Link</th>
                        <th>Sync Status</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($connections as $connection)
                        <tr>
                            <td>
                                @if($connection->property)
                                    <a href="{{ route('admin.properties.calendar', $connection->property) }}" class="prop-name" style="color: var(--text);">
                                        {{ $connection->property->title }}
                                    </a>
                                    @if($connection->property->is_ota_only)
                                        <span class="badge badge-draft" style="margin-left: 4px; font-size: 10px;">OTA Only</span>
                                    @endif
                                @else
                                    <span class="prop-sub">Unknown property</span>
                                @endif
                            </td>
                            <td>
                                <span class="mini-channel-pill" style="border-color: {{ $connection->channel_color }}33; color: {{ $connection->channel_color }}; background: {{ $connection->channel_color }}12; margin-bottom: 4px;">
                                    <span class="channel-dot" style="background: {{ $connection->channel_color }};"></span>
                                    {{ $connection->channel_label }}
                                </span>
                                <div class="prop-name">{{ $connection->name }}</div>
                            </td>
                            <td style="max-width: 340px;">
                                <div class="prop-sub" style="word-break: break-all;">
                                    <strong>iCal:</strong> {{ $connection->ical_import_url ?: 'Not set' }}
                                </div>
                                @if($connection->external_listing_url)
                                    <a href="{{ $connection->external_listing_url }}" target="_blank" rel="noopener noreferrer" style="font-size: 12px; font-weight: 600; color: {{ $connection->channel_color }};">
                                        Open on {{ $connection->channel_label }} &#8599;
                                    </a>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ ! $connection->is_active ? 'badge-rented' : ($connection->last_sync_status === 'success' ? 'badge-published' : ($connection->last_sync_status === 'error' ? 'badge-draft' : 'badge-rented')) }}">
                                    {{ ! $connection->is_active ? 'Paused' : ucfirst($connection->last_sync_status) }}
                                </span>
                                <div class="prop-sub" style="margin-top: 3px;">
                                    {{ $connection->last_synced_at ? $connection->last_synced_at->diffForHumans() : 'Not synced yet' }}
                                </div>
                            </td>
                            <td>
                                <div class="actions-row" style="justify-content: flex-end;">
                                    @if($connection->ical_import_url)
                                        <form method="POST" action="{{ route('admin.channels.sync', $connection) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-secondary btn-sm">&#8635; Sync</button>
                                        </form>
                                    @endif
                                    <button
                                        type="button"
                                        class="btn btn-secondary btn-sm"
                                        onclick="openEditChannelModal(this)"
                                        data-action="{{ route('admin.channels.update', $connection) }}"
                                        data-channel="{{ $connection->channel }}"
                                        data-name="{{ $connection->name }}"
                                        data-ical="{{ $connection->ical_import_url }}"
                                        data-ext="{{ $connection->external_listing_url }}"
                                        data-active="{{ $connection->is_active ? '1' : '0' }}"
                                    >
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.channels.destroy', $connection) }}" onsubmit="return confirm('Delete this platform connection and clear its synced calendar blocks?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="empty-state">No platforms connected yet. Use the form below to connect Airbnb, Agoda, Booking.com, Expedia, or others.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($properties->isNotEmpty())
            <div class="card-body" style="border-top: 1px solid var(--border); background: #fcfcfd;">
                <form id="master-multi-channel-form" method="POST" action="{{ route('admin.properties.channels.store', $properties->first()) }}" onsubmit="return validateMasterChannels(event)">
                    @csrf
                    <div style="display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 14px;">
                        <div class="field" style="min-width: 280px; flex: 1; max-width: 420px;">
                            <label for="connect-property">Connect Multiple Platforms to Listing *</label>
                            <select id="connect-property" onchange="onMasterPropertyChange(this)">
                                @foreach($properties as $prop)
                                    <option value="{{ route('admin.properties.channels.store', $prop) }}">{{ $prop->title }} ({{ $prop->city }})</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="addMasterChannelRow()">+ Add Another Platform</button>
                    </div>

                    <div id="master-channel-dup-error" class="alert alert-danger" style="display: none; margin-bottom: 12px;"></div>

                    <div id="master-channels-rows" style="display: flex; flex-direction: column; gap: 10px; margin-bottom: 14px;">
                        <div class="master-ch-row" style="display: grid; grid-template-columns: 155px 1fr 1.2fr 1fr auto; gap: 10px; align-items: end; padding: 12px; background: #ffffff; border: 1px solid var(--border); border-radius: var(--radius-sm);">
                            <div class="field">
                                <label style="font-size: 12px;">Platform *</label>
                                <select name="channels[0][channel]" required onchange="showMasterDupError('')">
                                    @foreach($channels as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label style="font-size: 12px;">Label (Optional)</label>
                                <input type="text" name="channels[0][name]" class="input" placeholder="e.g., Airbnb Main">
                            </div>
                            <div class="field">
                                <label style="font-size: 12px;">Inbound iCal URL (.ics)</label>
                                <input type="url" name="channels[0][ical_import_url]" class="input" placeholder="https://.../calendar.ics">
                            </div>
                            <div class="field">
                                <label style="font-size: 12px;">Listing URL (Optional)</label>
                                <input type="url" name="channels[0][external_listing_url]" class="input" placeholder="https://...">
                            </div>
                            <button type="button" class="btn btn-danger btn-sm" onclick="removeChannelRow(this, 'master-channels-rows')">Remove</button>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: flex-end;">
                        <button type="submit" class="btn btn-primary">+ Connect Platform(s)</button>
                    </div>
                </form>
            </div>
        @endif
    </section>

    <!-- Quick Manual Block / External Booking Entry -->
    @if($properties->isNotEmpty())
    <section class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Quick Calendar Block / Reservation Entry</h2>
                <div class="prop-sub">Manually record a reservation or owner hold to block dates across the Master Calendar, outbound .ics feed, and public website.</div>
            </div>
        </div>
        <div class="card-body">
            <form id="quick-sim-form" method="POST" action="{{ route('admin.properties.blocks.store', $properties->first()) }}" class="form-grid-3">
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
                        <option value="manual">Manual Owner Block</option>
                        <option value="direct">Direct Booking</option>
                        <option value="airbnb">Airbnb</option>
                        <option value="agoda">Agoda</option>
                        <option value="booking_com">Booking.com</option>
                        <option value="expedia">Expedia</option>
                        <option value="trip_com">Trip.com</option>
                        <option value="vrbo">Vrbo</option>
                    </select>
                </div>

                <div class="field">
                    <label for="sim-guest">Guest Name</label>
                    <input id="sim-guest" type="text" name="guest_name" class="input" placeholder="Guest name (optional)">
                </div>

                <div class="field">
                    <label for="sim-start">Check-in Date *</label>
                    <input id="sim-start" type="date" name="start_date" class="input" value="{{ now()->addDays(1)->toDateString() }}" required>
                </div>

                <div class="field">
                    <label for="sim-end">Check-out Date *</label>
                    <input id="sim-end" type="date" name="end_date" class="input" value="{{ now()->addDays(2)->toDateString() }}" required>
                </div>

                <div class="field" style="justify-content: flex-end;">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-primary">Block Calendar Dates</button>
                </div>
            </form>
        </div>
    </section>
    @endif

    <!-- Edit Channel Modal -->
    <div id="edit-channel-modal" class="admin-modal-backdrop" style="display: none;" onclick="if(event.target === this) closeEditChannelModal()">
        <div class="admin-modal-card">
            <div class="card-header">
                <h2 class="card-title">Edit Platform Connection</h2>
                <button type="button" class="btn btn-secondary btn-sm" onclick="closeEditChannelModal()">&times;</button>
            </div>
            <form id="edit-channel-form" method="POST" action="#">
                @csrf
                @method('PUT')
                <div class="card-body" style="display: flex; flex-direction: column; gap: 14px;">
                    <div class="form-grid">
                        <div class="field">
                            <label for="edit-ch-platform">Platform *</label>
                            <select id="edit-ch-platform" name="channel" required>
                                @foreach($channels as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="edit-ch-name">Connection Label *</label>
                            <input id="edit-ch-name" type="text" name="name" class="input" required>
                        </div>
                    </div>
                    <div class="field">
                        <label for="edit-ch-ical">Inbound iCal Import URL (.ics)</label>
                        <input id="edit-ch-ical" type="url" name="ical_import_url" class="input" placeholder="https://.../calendar.ics">
                    </div>
                    <div class="field">
                        <label for="edit-ch-ext">External Listing URL (Optional)</label>
                        <input id="edit-ch-ext" type="url" name="external_listing_url" class="input" placeholder="https://...">
                    </div>
                    <input type="hidden" name="is_active" value="0">
                    <label class="check-chip" style="max-width: 260px;">
                        <input id="edit-ch-active" type="checkbox" name="is_active" value="1">
                        <span>Active (Auto-Sync Enabled)</span>
                    </label>
                </div>
                <div class="card-header" style="border-top: 1px solid var(--border); border-bottom: none; justify-content: flex-end;">
                    <button type="button" class="btn btn-secondary" onclick="closeEditChannelModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let masterChIdx = 1;
        const masterChOpts = `@foreach($channels as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach`;
        const masterChannelLabels = @json($channels);
        const masterChannelKeys = Object.keys(masterChannelLabels);
        const masterConnectedMap = @json(
            $properties->mapWithKeys(fn ($p) => [
                route('admin.properties.channels.store', $p) => $p->channelConnections->pluck('channel')->values()->all(),
            ])
        );

        function getMasterConnected() {
            const sel = document.getElementById('connect-property');
            return sel ? (masterConnectedMap[sel.value] || []) : [];
        }

        function getNextMasterPlatform() {
            const used = new Set(getMasterConnected());
            document.querySelectorAll('#master-channels-rows select').forEach((s) => used.add(s.value));
            return masterChannelKeys.find((k) => !used.has(k)) || masterChannelKeys[0];
        }

        function showMasterDupError(msg) {
            const box = document.getElementById('master-channel-dup-error');
            if (!box) return;
            if (msg) {
                box.textContent = msg;
                box.style.display = 'block';
            } else {
                box.textContent = '';
                box.style.display = 'none';
            }
        }

        function onMasterPropertyChange(selectEl) {
            document.getElementById('master-multi-channel-form').action = selectEl.value;
            showMasterDupError('');
            const firstSel = document.querySelector('#master-channels-rows select');
            if (firstSel && getMasterConnected().includes(firstSel.value)) {
                firstSel.value = getNextMasterPlatform();
            }
        }

        function addMasterChannelRow() {
            const list = document.getElementById('master-channels-rows');
            if (!list) return;
            const nextKey = getNextMasterPlatform();
            const idx = masterChIdx++;
            const row = document.createElement('div');
            row.className = 'master-ch-row';
            row.style.cssText = 'display: grid; grid-template-columns: 155px 1fr 1.2fr 1fr auto; gap: 10px; align-items: end; padding: 12px; background: #ffffff; border: 1px solid var(--border); border-radius: var(--radius-sm);';
            row.innerHTML = `
                <div class="field">
                    <label style="font-size: 12px;">Platform *</label>
                    <select name="channels[${idx}][channel]" required onchange="showMasterDupError('')">${masterChOpts}</select>
                </div>
                <div class="field">
                    <label style="font-size: 12px;">Label (Optional)</label>
                    <input type="text" name="channels[${idx}][name]" class="input" placeholder="e.g., Agoda Listing">
                </div>
                <div class="field">
                    <label style="font-size: 12px;">Inbound iCal URL (.ics)</label>
                    <input type="url" name="channels[${idx}][ical_import_url]" class="input" placeholder="https://.../calendar.ics">
                </div>
                <div class="field">
                    <label style="font-size: 12px;">Listing URL (Optional)</label>
                    <input type="url" name="channels[${idx}][external_listing_url]" class="input" placeholder="https://...">
                </div>
                <button type="button" class="btn btn-danger btn-sm" onclick="removeChannelRow(this, 'master-channels-rows')">Remove</button>
            `;
            row.querySelector('select').value = nextKey;
            list.appendChild(row);
            showMasterDupError('');
        }

        function removeChannelRow(btn, listId) {
            const list = document.getElementById(listId);
            if (list && list.children.length > 1) {
                btn.closest('.master-ch-row').remove();
                showMasterDupError('');
            }
        }

        function validateMasterChannels(e) {
            const connected = getMasterConnected();
            const seen = new Set();
            const selects = document.querySelectorAll('#master-channels-rows select');
            for (const sel of selects) {
                const key = sel.value;
                const label = masterChannelLabels[key] || key;
                if (connected.includes(key)) {
                    e.preventDefault();
                    showMasterDupError(`${label} is already connected to this listing. Edit the existing connection instead.`);
                    sel.focus();
                    return false;
                }
                if (seen.has(key)) {
                    e.preventDefault();
                    showMasterDupError(`Duplicate platform selected: ${label} can only be added once per listing.`);
                    sel.focus();
                    return false;
                }
                seen.add(key);
            }
            showMasterDupError('');
            return true;
        }

        document.addEventListener('DOMContentLoaded', () => {
            const firstSel = document.querySelector('#master-channels-rows select');
            if (firstSel && getMasterConnected().includes(firstSel.value)) {
                firstSel.value = getNextMasterPlatform();
            }
        });

        function openEditChannelModal(btn) {
            document.getElementById('edit-channel-form').action = btn.dataset.action;
            document.getElementById('edit-ch-platform').value = btn.dataset.channel || 'airbnb';
            document.getElementById('edit-ch-name').value = btn.dataset.name || '';
            document.getElementById('edit-ch-ical').value = btn.dataset.ical || '';
            document.getElementById('edit-ch-ext').value = btn.dataset.ext || '';
            document.getElementById('edit-ch-active').checked = btn.dataset.active === '1';
            document.getElementById('edit-channel-modal').style.display = 'flex';
        }

        function closeEditChannelModal() {
            document.getElementById('edit-channel-modal').style.display = 'none';
        }
    </script>
@endsection
