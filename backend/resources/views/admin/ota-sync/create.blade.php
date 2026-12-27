@extends('layouts.admin')

@section('title', 'Add OTA-Only Listing')
@section('heading', 'Add OTA-Only Listing (Calendar Sync Only)')
@section('subheading', 'Connect Airbnb, Agoda, Booking.com, Expedia, Trip.com & Vrbo calendars for a property without displaying it on the public Vue.js website.')

@section('header-actions')
    <a href="{{ route('admin.ota-sync.index') }}" class="btn btn-secondary">&larr; Back to OTA-Only Listings</a>
    <a href="{{ route('admin.calendar.master') }}" class="btn btn-secondary">Master Calendar</a>
@endsection

@section('content')
    @php
        $channelRows = old('channels', [
            ['channel' => 'airbnb', 'external_listing_url' => '', 'ical_import_url' => ''],
            ['channel' => 'agoda', 'external_listing_url' => '', 'ical_import_url' => ''],
            ['channel' => 'booking_com', 'external_listing_url' => '', 'ical_import_url' => ''],
        ]);
        $initialBlocks = old('initial_blocks', [
            ['source' => 'airbnb', 'start_date' => '', 'end_date' => '', 'guest_name' => ''],
        ]);
    @endphp

    <div class="card" style="margin-bottom: 20px; background: #fdfcf7; border-color: #e4d88f;">
        <div class="card-body" style="padding: 16px 22px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;">
            <div>
                <div style="font-weight: 700; font-size: 15px; color: #171717;">
                    Calendar Sync Only &mdash; Will NOT Appear on the Public Frontend
                </div>
                <div style="font-size: 13px; color: var(--text-muted);">
                    Only <strong>Property Name</strong> is required. Add your OTA iCal links below to immediately sync bookings, view them on the Master Calendar, and get a unified Outbound <code>.ics</code> link to paste back into every website.
                </div>
            </div>
            <span class="badge badge-draft">Hidden from Vue.js Website</span>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.ota-sync.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="card-body">

                <!-- 1. Property Identity -->
                <div class="form-section">
                    <div class="form-section-head">
                        <h3>1. Property Identity (Internal Calendar Reference)</h3>
                        <p>Give this property a clear name so you can recognize it on the Master Calendar. Location and notes are optional.</p>
                    </div>

                    <div class="form-grid">
                        <div class="field col-span-2">
                            <label for="title">Property Name *</label>
                            <input
                                id="title"
                                type="text"
                                name="title"
                                class="input"
                                value="{{ old('title') }}"
                                placeholder="e.g., One Serendra Unit 12C (Airbnb/Agoda) or Siargao Surf Villa #2"
                                required
                                autofocus
                            >
                            @error('title')<span class="field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="field">
                            <label for="address">Unit / Building / Street (Optional)</label>
                            <input
                                id="address"
                                type="text"
                                name="address"
                                class="input"
                                value="{{ old('address') }}"
                                placeholder="e.g., Unit 12C, Tower B, BGC"
                            >
                            @error('address')<span class="field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="field">
                            <label for="barangay">Barangay (Optional)</label>
                            <input
                                id="barangay"
                                type="text"
                                name="barangay"
                                class="input"
                                value="{{ old('barangay') }}"
                                placeholder="e.g., Fort Bonifacio, Poblacion"
                            >
                            @error('barangay')<span class="field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="field">
                            <label for="city">City / Municipality (Optional)</label>
                            <input
                                id="city"
                                type="text"
                                name="city"
                                class="input"
                                value="{{ old('city') }}"
                                placeholder="e.g., Taguig City, Makati, General Luna, Cebu City"
                            >
                            @error('city')<span class="field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="field">
                            <label for="state">Province / Region (Optional)</label>
                            <input
                                id="state"
                                type="text"
                                name="state"
                                list="ota-sync-ph-provinces"
                                class="input"
                                value="{{ old('state') }}"
                                placeholder="Select or type Philippine Province"
                            >
                            <datalist id="ota-sync-ph-provinces">
                                @foreach($provinces as $prov)
                                    <option value="{{ $prov }}"></option>
                                @endforeach
                            </datalist>
                            @error('state')<span class="field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="field col-span-2">
                            <label for="notes">Internal Notes (Optional)</label>
                            <textarea
                                id="notes"
                                name="notes"
                                style="min-height: 76px;"
                                placeholder="Owner name, caretaker contact, lockbox code reminder, or OTA account notes (visible to admins only)..."
                            >{{ old('notes') }}</textarea>
                            @error('notes')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>

                <!-- 2. Connected OTA Websites & Existing Booked Dates -->
                <div class="form-section" style="border-bottom: none; padding-bottom: 0; margin-bottom: 0;">
                    <div class="form-section-head" style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                        <div>
                            <h3>2. Connect Booking Websites &amp; Calendars</h3>
                            <p>Paste the iCal Export URL (<code>.ics</code>) or upload an <code>.ics</code> file from each platform where this property is listed. Leave unused rows blank.</p>
                        </div>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="addSyncChannelRow()">+ Add Another Platform</button>
                    </div>

                    <div id="ota-sync-channels-list" style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 22px;">
                        @foreach($channelRows as $idx => $chRow)
                            <div class="ota-channel-row" style="padding: 14px; background: var(--surface-muted); border: 1px solid var(--border); border-radius: var(--radius-sm);">
                                <div style="display: grid; grid-template-columns: 165px 1fr 1fr auto; gap: 10px; align-items: end;">
                                    <div class="field">
                                        <label style="font-size: 12px;">Website / Platform</label>
                                        <select name="channels[{{ $idx }}][channel]">
                                            @foreach($channels as $chKey => $chLabel)
                                                <option value="{{ $chKey }}" @selected(($chRow['channel'] ?? 'airbnb') === $chKey)>{{ $chLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label style="font-size: 12px;">Listing URL on Website (Optional)</label>
                                        <input
                                            type="url"
                                            name="channels[{{ $idx }}][external_listing_url]"
                                            class="input"
                                            value="{{ $chRow['external_listing_url'] ?? '' }}"
                                            placeholder="https://www.airbnb.com/rooms/... or agoda.com/..."
                                        >
                                    </div>
                                    <div class="field">
                                        <label style="font-size: 12px;">iCal Export URL (.ics) &mdash; Auto-Syncs</label>
                                        <input
                                            type="url"
                                            name="channels[{{ $idx }}][ical_import_url]"
                                            class="input"
                                            value="{{ $chRow['ical_import_url'] ?? '' }}"
                                            placeholder="Paste .ics export link from Airbnb / Agoda / Booking.com"
                                        >
                                    </div>
                                    <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.ota-channel-row').remove()">Remove</button>
                                </div>
                                <div style="margin-top: 10px; display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                    <label style="font-size: 12px; color: var(--text-muted); margin: 0;">Or upload downloaded <code>.ics</code> file:</label>
                                    <input type="file" name="channels[{{ $idx }}][ics_file]" accept=".ics,text/calendar" style="font-size: 12px;">
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Manual Booked Dates -->
                    <div>
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 8px; flex-wrap: wrap;">
                            <div>
                                <label style="margin: 0;">Existing Booked Dates to Block Immediately (Optional)</label>
                                <div class="field-hint">Manually block current reservations from Airbnb, Agoda, Booking.com, or Owner Holds right away.</div>
                            </div>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="addSyncBookedRow()">+ Add Booked Stay</button>
                        </div>

                        <div id="ota-sync-blocks-list" style="display: flex; flex-direction: column; gap: 10px;">
                            @foreach($initialBlocks as $idx => $row)
                                <div class="booked-row" style="display: grid; grid-template-columns: 160px 1fr 1fr 1.1fr auto; gap: 10px; align-items: end; padding: 12px; background: var(--surface-muted); border: 1px solid var(--border); border-radius: var(--radius-sm);">
                                    <div class="field">
                                        <label style="font-size: 12px;">Booked On</label>
                                        <select name="initial_blocks[{{ $idx }}][source]">
                                            @foreach($blockSources as $sKey => $sLabel)
                                                <option value="{{ $sKey }}" @selected(($row['source'] ?? 'airbnb') === $sKey)>{{ $sLabel }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label style="font-size: 12px;">Check-in Date</label>
                                        <input type="date" name="initial_blocks[{{ $idx }}][start_date]" class="input" value="{{ $row['start_date'] ?? '' }}">
                                    </div>
                                    <div class="field">
                                        <label style="font-size: 12px;">Check-out Date</label>
                                        <input type="date" name="initial_blocks[{{ $idx }}][end_date]" class="input" value="{{ $row['end_date'] ?? '' }}">
                                        @error("initial_blocks.{$idx}.end_date")<span class="field-error">{{ $message }}</span>@enderror
                                    </div>
                                    <div class="field">
                                        <label style="font-size: 12px;">Guest Name (Optional)</label>
                                        <input type="text" name="initial_blocks[{{ $idx }}][guest_name]" class="input" value="{{ $row['guest_name'] ?? '' }}" placeholder="e.g., Juan Dela Cruz">
                                    </div>
                                    <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.booked-row').remove()">Remove</button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-header" style="border-top: 1px solid var(--border); border-bottom: none; justify-content: flex-end;">
                <a href="{{ route('admin.ota-sync.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save OTA-Only Listing &amp; Sync Calendar</button>
            </div>
        </form>
    </div>

    <script>
        let syncChannelIdx = {{ count($channelRows) }};
        let syncBlockIdx = {{ count($initialBlocks) }};

        const syncChannelOptions = `@foreach($channels as $chKey => $chLabel)<option value="{{ $chKey }}">{{ $chLabel }}</option>@endforeach`;
        const syncSourceOptions = `@foreach($blockSources as $sKey => $sLabel)<option value="{{ $sKey }}">{{ $sLabel }}</option>@endforeach`;

        function addSyncChannelRow() {
            const container = document.getElementById('ota-sync-channels-list');
            const idx = syncChannelIdx++;
            const row = document.createElement('div');
            row.className = 'ota-channel-row';
            row.style.cssText = 'padding: 14px; background: var(--surface-muted); border: 1px solid var(--border); border-radius: var(--radius-sm);';
            row.innerHTML = `
                <div style="display: grid; grid-template-columns: 165px 1fr 1fr auto; gap: 10px; align-items: end;">
                    <div class="field">
                        <label style="font-size: 12px;">Website / Platform</label>
                        <select name="channels[${idx}][channel]">${syncChannelOptions}</select>
                    </div>
                    <div class="field">
                        <label style="font-size: 12px;">Listing URL on Website (Optional)</label>
                        <input type="url" name="channels[${idx}][external_listing_url]" class="input" placeholder="https://...">
                    </div>
                    <div class="field">
                        <label style="font-size: 12px;">iCal Export URL (.ics) &mdash; Auto-Syncs</label>
                        <input type="url" name="channels[${idx}][ical_import_url]" class="input" placeholder="Paste .ics export link">
                    </div>
                    <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.ota-channel-row').remove()">Remove</button>
                </div>
                <div style="margin-top: 10px; display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <label style="font-size: 12px; color: var(--text-muted); margin: 0;">Or upload downloaded <code>.ics</code> file:</label>
                    <input type="file" name="channels[${idx}][ics_file]" accept=".ics,text/calendar" style="font-size: 12px;">
                </div>
            `;
            container.appendChild(row);
        }

        function addSyncBookedRow() {
            const container = document.getElementById('ota-sync-blocks-list');
            const idx = syncBlockIdx++;
            const row = document.createElement('div');
            row.className = 'booked-row';
            row.style.cssText = 'display: grid; grid-template-columns: 160px 1fr 1fr 1.1fr auto; gap: 10px; align-items: end; padding: 12px; background: var(--surface-muted); border: 1px solid var(--border); border-radius: var(--radius-sm);';
            row.innerHTML = `
                <div class="field">
                    <label style="font-size: 12px;">Booked On</label>
                    <select name="initial_blocks[${idx}][source]">${syncSourceOptions}</select>
                </div>
                <div class="field">
                    <label style="font-size: 12px;">Check-in Date</label>
                    <input type="date" name="initial_blocks[${idx}][start_date]" class="input">
                </div>
                <div class="field">
                    <label style="font-size: 12px;">Check-out Date</label>
                    <input type="date" name="initial_blocks[${idx}][end_date]" class="input">
                </div>
                <div class="field">
                    <label style="font-size: 12px;">Guest Name (Optional)</label>
                    <input type="text" name="initial_blocks[${idx}][guest_name]" class="input" placeholder="e.g., Juan Dela Cruz">
                </div>
                <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.booked-row').remove()">Remove</button>
            `;
            container.appendChild(row);
        }
    </script>
@endsection
