@extends('layouts.admin')

@section('title', 'Add Listing')
@section('heading', 'Add Listing')
@section('subheading', 'Publish a property to the WellStay GetAway website and optionally connect Airbnb, Agoda, Booking.com, Expedia, Trip.com & Vrbo calendars.')

@section('header-actions')
    <a href="{{ route('admin.calendar.master') }}" class="btn btn-secondary">View Master Calendar</a>
    <a href="{{ route('admin.properties.index') }}" class="btn btn-secondary">All Properties</a>
@endsection

@section('content')
    @php
        $selectedAmenities = old('amenities', $property->amenities ?? []);
        if (! is_array($selectedAmenities)) {
            $selectedAmenities = [];
        }
        $channelRows = old('channels', [
            ['channel' => 'airbnb', 'external_listing_url' => '', 'ical_import_url' => ''],
            ['channel' => 'agoda', 'external_listing_url' => '', 'ical_import_url' => ''],
            ['channel' => 'booking_com', 'external_listing_url' => '', 'ical_import_url' => ''],
        ]);
        $initialBlocks = old('initial_blocks', [
            ['source' => 'airbnb', 'start_date' => '', 'end_date' => '', 'guest_name' => ''],
        ]);
    @endphp

    <!-- Multi-OTA Hub Banner -->
    <div class="card" style="margin-bottom: 20px; background: #fdfcf7; border-color: #e4d88f;">
        <div class="card-body" style="padding: 18px 22px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px;">
            <div>
                <div style="font-weight: 700; font-size: 15.5px; color: #171717; margin-bottom: 4px;">
                    Hub-and-Spoke Multi-Channel Onboarding
                </div>
                <div style="font-size: 13px; color: var(--text-muted); max-width: 720px;">
                    Add your physical property <strong>once</strong> and link every platform where it is listed. Bookings from <strong>Airbnb, Agoda, Booking.com, Expedia, Trip.com, or Vrbo</strong> automatically block your Master Calendar, Vue.js storefront, and unified Outbound <code>.ics</code> feed.
                </div>
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                @foreach($channels as $chKey => $chLabel)
                    @if($chKey !== 'other')
                        <span class="mini-channel-pill" style="border-color: {{ $channelColors[$chKey] }}33; color: {{ $channelColors[$chKey] }}; background: {{ $channelColors[$chKey] }}12;">
                            <span class="channel-dot" style="background: {{ $channelColors[$chKey] }};"></span>
                            {{ $chLabel }}
                        </span>
                    @endif
                @endforeach
            </div>
        </div>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.ota.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="card-body">

                <!-- 1. Connected OTA Channels Repeater -->
                <div class="form-section">
                    <div class="form-section-head" style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                        <div>
                            <h3>1. Connect Booking Websites (Airbnb, Agoda, Booking.com, Expedia, etc.)</h3>
                            <p>Fill in only the platforms where this property is listed—leave unused rows blank or click <strong>+ Add Another Platform</strong> to connect more.</p>
                        </div>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="addChannelRow()">+ Add Another Platform</button>
                    </div>

                    <div id="ota-channels-list" style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 20px;">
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
                                        <label style="font-size: 12px;">iCal Export URL (.ics) — Auto-Syncs</label>
                                        <input
                                            type="url"
                                            name="channels[{{ $idx }}][ical_import_url]"
                                            class="input"
                                            value="{{ $chRow['ical_import_url'] ?? '' }}"
                                            placeholder="Paste .ics calendar link from Airbnb / Agoda / Booking.com"
                                        >
                                    </div>
                                    <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.ota-channel-row').remove()" title="Remove platform">Remove</button>
                                </div>
                                <div style="margin-top: 10px; display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                    <label style="font-size: 12px; color: var(--text-muted); margin: 0;">Or upload downloaded <code>.ics</code> file for this channel:</label>
                                    <input type="file" name="channels[{{ $idx }}][ics_file]" accept=".ics,text/calendar" style="font-size: 12px;">
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Dynamic Manual Booked Dates Across Any Channel -->
                    <div style="margin-top: 14px;">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 8px; flex-wrap: wrap;">
                            <div>
                                <label style="margin: 0;">Existing Booked Dates to Block Immediately (Optional)</label>
                                <div class="field-hint">Already have upcoming reservations on Agoda, Airbnb, or Booking.com? Add them here to block the calendar immediately even without an `.ics` link.</div>
                            </div>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="addBookedRow()">+ Add Booked Stay</button>
                        </div>

                        <div id="initial-blocks-list" style="display: flex; flex-direction: column; gap: 10px;">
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
                                        <input type="text" name="initial_blocks[{{ $idx }}][guest_name]" class="input" value="{{ $row['guest_name'] ?? '' }}" placeholder="Guest name">
                                    </div>
                                    <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.booked-row').remove()" title="Remove row">Remove</button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- 2. Listing Overview & Philippines Location -->
                <div class="form-section">
                    <div class="form-section-head">
                        <h3>2. Listing Details &amp; Philippines Location</h3>
                        <p>Enter the property details once—shared cleanly across your Vue.js storefront and Master Calendar.</p>
                    </div>

                    <div class="form-grid">
                        <div class="field col-span-2">
                            <label for="title">Listing Title *</label>
                            <input
                                id="title"
                                type="text"
                                name="title"
                                class="input"
                                value="{{ old('title', $property->title) }}"
                                placeholder="e.g., Siargao Palm Beachfront Villa or BGC High Street Skyview Loft"
                                required
                            >
                            @error('title')<span class="field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="field">
                            <label for="property_type">Property Type *</label>
                            <select id="property_type" name="property_type" required>
                                @foreach($propertyTypes as $key => $label)
                                    <option value="{{ $key }}" @selected(old('property_type', $property->property_type) === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('property_type')<span class="field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="field">
                            <label for="category">Portfolio Category</label>
                            <select id="category" name="category">
                                @foreach($categories as $key => $label)
                                    <option value="{{ $key }}" @selected(old('category', $property->category) === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('category')<span class="field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="field">
                            <label for="status">Storefront Status *</label>
                            <select id="status" name="status" required>
                                @foreach($statuses as $key => $label)
                                    <option value="{{ $key }}" @selected(old('status', $property->status) === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('status')<span class="field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="field">
                            <label for="badge_label">Card Badge Label</label>
                            <input id="badge_label" type="text" name="badge_label" class="input" value="{{ old('badge_label', 'Gold Managed') }}" placeholder="Gold Managed, Beachfront, Signature Residence">
                            @error('badge_label')<span class="field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="field col-span-2">
                            <label for="address">Unit / Building / Street Address *</label>
                            <input
                                id="address"
                                type="text"
                                name="address"
                                class="input"
                                value="{{ old('address') }}"
                                placeholder="e.g., Unit 24A, One Serendra, 11th Ave, BGC or Tourism Road, Cloud 9"
                                required
                            >
                            @error('address')<span class="field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="field">
                            <label for="barangay">Barangay</label>
                            <input id="barangay" type="text" name="barangay" class="input" value="{{ old('barangay') }}" placeholder="e.g., Fort Bonifacio, Catangnan, Poblacion">
                            @error('barangay')<span class="field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="field">
                            <label for="city">City / Municipality *</label>
                            <input id="city" type="text" name="city" class="input" value="{{ old('city') }}" placeholder="e.g., Taguig City, General Luna, El Nido, Cebu City" required>
                            @error('city')<span class="field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="field">
                            <label for="state">Province / Region</label>
                            <input id="state" type="text" name="state" list="ota-ph-provinces" class="input" value="{{ old('state', 'Metro Manila (NCR)') }}" placeholder="Select Philippine Province / Region">
                            <datalist id="ota-ph-provinces">
                                @foreach($provinces as $prov)
                                    <option value="{{ $prov }}"></option>
                                @endforeach
                            </datalist>
                            @error('state')<span class="field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="form-grid" style="gap: 12px;">
                            <div class="field">
                                <label for="zip_code">ZIP Code</label>
                                <input id="zip_code" type="text" name="zip_code" class="input" value="{{ old('zip_code') }}" placeholder="e.g., 1634">
                            </div>
                            <div class="field">
                                <label for="country">Country</label>
                                <input id="country" type="text" name="country" class="input" value="{{ old('country', 'Philippines') }}">
                            </div>
                        </div>

                        <div class="field col-span-2">
                            <label for="landmarks">Nearby Landmarks &amp; Directions</label>
                            <input id="landmarks" type="text" name="landmarks" class="input" value="{{ old('landmarks') }}" placeholder="e.g., 3 mins walk to Bonifacio High Street, 20 mins from NAIA Terminal 3">
                        </div>
                    </div>
                </div>

                <!-- 3. Pricing, Policies & Capacity -->
                <div class="form-section">
                    <div class="form-section-head">
                        <h3>3. Nightly Rate, Stay Policies &amp; Capacity</h3>
                        <p>Philippine Peso (&#8369;) pricing and guest capacity shown on the storefront and booking calculator.</p>
                    </div>

                    <div class="form-grid-3">
                        <div class="field">
                            <label for="currency">Currency</label>
                            <select id="currency" name="currency">
                                @foreach($currencies as $code => $label)
                                    <option value="{{ $code }}" @selected(old('currency', 'PHP') === $code)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field">
                            <label for="nightly_rate">Nightly Rate *</label>
                            <input id="nightly_rate" type="number" step="0.01" min="0" name="nightly_rate" class="input" value="{{ old('nightly_rate') }}" placeholder="e.g., 5500" required>
                            @error('nightly_rate')<span class="field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="field">
                            <label for="cleaning_fee">Cleaning Fee</label>
                            <input id="cleaning_fee" type="number" step="0.01" min="0" name="cleaning_fee" class="input" value="{{ old('cleaning_fee') }}" placeholder="e.g., 1500">
                        </div>

                        <div class="field">
                            <label for="security_deposit">Security Deposit</label>
                            <input id="security_deposit" type="number" step="0.01" min="0" name="security_deposit" class="input" value="{{ old('security_deposit') }}" placeholder="e.g., 5000">
                        </div>

                        <div class="field">
                            <label for="min_nights">Min Stay (Nights)</label>
                            <input id="min_nights" type="number" min="1" max="90" name="min_nights" class="input" value="{{ old('min_nights', 1) }}">
                        </div>

                        <div class="field">
                            <label for="host_contact_phone">Host / Caretaker Mobile</label>
                            <input id="host_contact_phone" type="text" name="host_contact_phone" class="input" value="{{ old('host_contact_phone') }}" placeholder="+63 917 123 4567">
                        </div>

                        <div class="field">
                            <label for="check_in_time">Check-in Time</label>
                            <input id="check_in_time" type="time" name="check_in_time" class="input" value="{{ old('check_in_time', '14:00') }}">
                        </div>

                        <div class="field">
                            <label for="check_out_time">Check-out Time</label>
                            <input id="check_out_time" type="time" name="check_out_time" class="input" value="{{ old('check_out_time', '12:00') }}">
                        </div>

                        <div class="field">
                            <label for="area_sqm">Floor Area (sqm)</label>
                            <input id="area_sqm" type="number" min="10" name="area_sqm" class="input" value="{{ old('area_sqm') }}" placeholder="e.g., 85">
                        </div>

                        <div class="field">
                            <label for="max_guests">Max Guests *</label>
                            <input id="max_guests" type="number" min="1" max="40" name="max_guests" class="input" value="{{ old('max_guests', 4) }}" required>
                        </div>

                        <div class="field">
                            <label for="bedrooms">Bedrooms *</label>
                            <input id="bedrooms" type="number" min="0" max="30" name="bedrooms" class="input" value="{{ old('bedrooms', 2) }}" required>
                        </div>

                        <div class="field">
                            <label for="bathrooms">Bathrooms *</label>
                            <input id="bathrooms" type="number" step="0.5" min="0" max="30" name="bathrooms" class="input" value="{{ old('bathrooms', 1) }}" required>
                        </div>
                    </div>
                </div>

                <!-- 4. Description, House Rules, Amenities & Cover Photo -->
                <div class="form-section" style="border-bottom: none; padding-bottom: 0; margin-bottom: 0;">
                    <div class="form-section-head">
                        <h3>4. Description, Amenities &amp; Cover Photo</h3>
                        <p>Add your property description, guest rules, amenities, and cover photography.</p>
                    </div>

                    <div class="form-grid">
                        <div class="field col-span-2">
                            <label for="description">Listing Description *</label>
                            <textarea id="description" name="description" required placeholder="Describe the space, view, and guest experience...">{{ old('description') }}</textarea>
                            @error('description')<span class="field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="field col-span-2">
                            <label for="house_rules">House Rules &amp; Check-in Notes</label>
                            <textarea id="house_rules" name="house_rules" style="min-height: 82px;" placeholder="e.g., Valid government ID required for lobby check-in. Quiet hours after 10 PM.">{{ old('house_rules') }}</textarea>
                        </div>

                        <div class="field">
                            <label for="image">Primary Cover Photo (Optional)</label>
                            <input id="image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="input" onchange="previewOtaCover(event)">
                            <span class="field-hint">Leave blank to automatically use the first photo from your gallery below.</span>
                            @error('image')<span class="field-error">{{ $message }}</span>@enderror
                        </div>

                        <div class="field">
                            <label for="preset_image">Or Choose Preset Photography</label>
                            <select id="preset_image" name="preset_image">
                                <option value="">Default cover</option>
                                @foreach($presetImages as $path => $label)
                                    <option value="{{ $path }}" @selected(old('preset_image') === $path)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-span-2" id="ota-preview-wrap" style="display: none; align-items: center; gap: 12px;">
                            <img id="ota-preview-img" src="" alt="Preview" class="prop-thumb" style="width: 150px; height: 98px; border-radius: 10px;">
                            <span class="field-hint">Live cover photo preview</span>
                        </div>

                        <div class="field col-span-2">
                            <label for="gallery_images">Upload Multiple Listing Photos (Gallery &mdash; up to 20 photos, max 10MB each)</label>
                            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                                <input
                                    id="gallery_images"
                                    type="file"
                                    name="gallery_images[]"
                                    accept=".jpg,.jpeg,.jfif,.png,.webp,.gif,.avif,image/*"
                                    multiple
                                    class="input"
                                    style="max-width: 420px;"
                                    onchange="addOtaGalleryFiles(event)"
                                >
                                <span id="ota-gallery-count" class="field-hint" style="font-weight: 600;">No gallery photos selected yet</span>
                            </div>
                            <span class="field-hint">Select multiple photos at once (Ctrl/Shift + Click) or click again to add more photos. Guests can browse all photos in the popup carousel.</span>
                            @error('gallery_images')<span class="field-error">{{ $message }}</span>@enderror
                            @error('gallery_images.*')<span class="field-error">{{ $message }}</span>@enderror

                            <div id="ota-gallery-preview" style="display: none; grid-template-columns: repeat(auto-fill, minmax(126px, 1fr)); gap: 10px; margin-top: 10px;"></div>
                        </div>

                        <div class="field col-span-2">
                            <label>Amenities</label>
                            <div class="amenities-grid">
                                @foreach($amenityOptions as $amenity)
                                    <label class="check-chip">
                                        <input type="checkbox" name="amenities[]" value="{{ $amenity }}" @checked(in_array($amenity, $selectedAmenities, true))>
                                        <span>{{ $amenity }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="field col-span-2">
                            <label class="check-chip" style="max-width: 360px;">
                                <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured'))>
                                <span>Feature this stay as Spotlight Signature Residence</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-header" style="border-top: 1px solid var(--border); border-bottom: none; justify-content: flex-end;">
                <a href="{{ route('admin.properties.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    Save Listing &amp; Sync All Connected Channels
                </button>
            </div>
        </form>
    </div>

    <script>
        let channelRowIndex = {{ count($channelRows) }};
        let bookedRowIndex = {{ count($initialBlocks) }};

        const channelOptionsHtml = `@foreach($channels as $chKey => $chLabel)<option value="{{ $chKey }}">{{ $chLabel }}</option>@endforeach`;
        const sourceOptionsHtml = `@foreach($blockSources as $sKey => $sLabel)<option value="{{ $sKey }}">{{ $sLabel }}</option>@endforeach`;

        function addChannelRow() {
            const container = document.getElementById('ota-channels-list');
            const idx = channelRowIndex++;
            const row = document.createElement('div');
            row.className = 'ota-channel-row';
            row.style.cssText = 'padding: 14px; background: var(--surface-muted); border: 1px solid var(--border); border-radius: var(--radius-sm);';
            row.innerHTML = `
                <div style="display: grid; grid-template-columns: 165px 1fr 1fr auto; gap: 10px; align-items: end;">
                    <div class="field">
                        <label style="font-size: 12px;">Website / Platform</label>
                        <select name="channels[${idx}][channel]">${channelOptionsHtml}</select>
                    </div>
                    <div class="field">
                        <label style="font-size: 12px;">Listing URL on Website (Optional)</label>
                        <input type="url" name="channels[${idx}][external_listing_url]" class="input" placeholder="https://...">
                    </div>
                    <div class="field">
                        <label style="font-size: 12px;">iCal Export URL (.ics) — Auto-Syncs</label>
                        <input type="url" name="channels[${idx}][ical_import_url]" class="input" placeholder="Paste .ics calendar link">
                    </div>
                    <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.ota-channel-row').remove()">Remove</button>
                </div>
                <div style="margin-top: 10px; display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <label style="font-size: 12px; color: var(--text-muted); margin: 0;">Or upload downloaded <code>.ics</code> file for this channel:</label>
                    <input type="file" name="channels[${idx}][ics_file]" accept=".ics,text/calendar" style="font-size: 12px;">
                </div>
            `;
            container.appendChild(row);
        }

        function addBookedRow() {
            const container = document.getElementById('initial-blocks-list');
            const idx = bookedRowIndex++;
            const row = document.createElement('div');
            row.className = 'booked-row';
            row.style.cssText = 'display: grid; grid-template-columns: 160px 1fr 1fr 1.1fr auto; gap: 10px; align-items: end; padding: 12px; background: var(--surface-muted); border: 1px solid var(--border); border-radius: var(--radius-sm);';
            row.innerHTML = `
                <div class="field">
                    <label style="font-size: 12px;">Booked On</label>
                    <select name="initial_blocks[${idx}][source]">${sourceOptionsHtml}</select>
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
                    <input type="text" name="initial_blocks[${idx}][guest_name]" class="input" placeholder="Guest name">
                </div>
                <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.booked-row').remove()">Remove</button>
            `;
            container.appendChild(row);
        }

        function previewOtaCover(event) {
            const file = event.target.files && event.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = function(e) {
                const wrap = document.getElementById('ota-preview-wrap');
                const img = document.getElementById('ota-preview-img');
                if (img && wrap) {
                    img.src = e.target.result;
                    wrap.style.display = 'flex';
                }
            };
            reader.readAsDataURL(file);
        }

        let otaGalleryFiles = [];

        function syncOtaGalleryInput() {
            const input = document.getElementById('gallery_images');
            const container = document.getElementById('ota-gallery-preview');
            const countEl = document.getElementById('ota-gallery-count');
            if (!input || !container) return;

            const dt = new DataTransfer();
            otaGalleryFiles.forEach(function(file) { dt.items.add(file); });
            input.files = dt.files;

            if (countEl) {
                countEl.textContent = otaGalleryFiles.length > 0
                    ? `${otaGalleryFiles.length} photo${otaGalleryFiles.length === 1 ? '' : 's'} ready to upload`
                    : 'No gallery photos selected yet';
            }

            container.innerHTML = '';
            if (otaGalleryFiles.length === 0) {
                container.style.display = 'none';
                return;
            }
            container.style.display = 'grid';
            otaGalleryFiles.forEach(function(file, idx) {
                const url = URL.createObjectURL(file);
                const card = document.createElement('div');
                card.style.cssText = 'position: relative; border-radius: 10px; overflow: hidden; border: 1px solid var(--border); aspect-ratio: 4/3; background: var(--surface-muted);';
                card.innerHTML = `
                    <img src="${url}" alt="${file.name}" style="width: 100%; height: 100%; object-fit: cover;">
                    <span style="position: absolute; bottom: 5px; left: 5px; background: rgba(23,23,23,0.78); color: #fff; font-size: 10px; font-weight: 700; padding: 2px 6px; border-radius: 999px;">#${idx + 1}</span>
                    <button type="button" onclick="removeOtaGalleryFile(${idx})" style="position: absolute; top: 5px; right: 5px; width: 22px; height: 22px; border-radius: 999px; border: none; background: rgba(220,38,38,0.92); color: #fff; font-size: 13px; line-height: 1; cursor: pointer;" title="Remove photo">&times;</button>
                `;
                container.appendChild(card);
            });
        }

        function addOtaGalleryFiles(event) {
            const newlyPicked = Array.from(event.target.files || []);
            newlyPicked.forEach(function(file) {
                if (otaGalleryFiles.length < 20) {
                    otaGalleryFiles.push(file);
                }
            });
            syncOtaGalleryInput();
        }

        function removeOtaGalleryFile(index) {
            otaGalleryFiles.splice(index, 1);
            syncOtaGalleryInput();
        }
    </script>
@endsection
