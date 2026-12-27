@php
    $selectedAmenities = old('amenities', $property->amenities ?? []);
    if (! is_array($selectedAmenities)) {
        $selectedAmenities = [];
    }
    $currentCurrency = old('currency', $property->currency ?: 'PHP');
@endphp

<!-- 1. Listing Overview -->
<div class="form-section">
    <div class="form-section-head">
        <h3>1. Listing Overview</h3>
        <p>Core title, property classification, badge, and publication visibility on the Vue.js storefront.</p>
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
                placeholder="e.g., BGC High Street Skyview Loft or Siargao Palm Beachfront Villa"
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
                    <option value="{{ $key }}" @selected(old('category', $property->category ?? 'villas') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            @error('category')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="listing_type">Listing Type *</label>
            <select id="listing_type" name="listing_type" required>
                @foreach($listingTypes as $key => $label)
                    <option value="{{ $key }}" @selected(old('listing_type', $property->listing_type) === $key)>{{ $label }}</option>
                @endforeach
            </select>
            @error('listing_type')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="status">Publication Status *</label>
            <select id="status" name="status" required>
                @foreach($statuses as $key => $label)
                    <option value="{{ $key }}" @selected(old('status', $property->status) === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <span class="field-hint">Only <strong>Published</strong> listings appear immediately on the Vue.js public portal.</span>
            @error('status')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="badge_label">Highlight Badge</label>
            <input
                id="badge_label"
                type="text"
                name="badge_label"
                class="input"
                value="{{ old('badge_label', $property->badge_label) }}"
                placeholder="Gold Managed, Signature Residence, Beachfront..."
            >
            @error('badge_label')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field" style="justify-content: flex-end;">
            <label>&nbsp;</label>
            <label class="check-chip">
                <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $property->is_featured))>
                <span>Feature as Spotlight Signature Residence</span>
            </label>
        </div>
    </div>
</div>

<!-- 2. Philippines Location & Nearby Landmarks -->
<div class="form-section">
    <div class="form-section-head">
        <h3>2. Philippines Location &amp; Nearby Landmarks</h3>
        <p>Complete Philippine address format including unit/building, barangay, city/municipality, and province/region.</p>
    </div>

    <div class="form-grid">
        <div class="field col-span-2">
            <label for="address">Unit / Building / Street Address *</label>
            <input
                id="address"
                type="text"
                name="address"
                class="input"
                value="{{ old('address', $property->address) }}"
                placeholder="e.g., Unit 24A, One Serendra, 11th Avenue, BGC"
                required
            >
            @error('address')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="barangay">Barangay</label>
            <input
                id="barangay"
                type="text"
                name="barangay"
                class="input"
                value="{{ old('barangay', $property->barangay) }}"
                placeholder="e.g., Fort Bonifacio, Poblacion, General Luna"
            >
            @error('barangay')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="city">City / Municipality *</label>
            <input
                id="city"
                type="text"
                name="city"
                class="input"
                value="{{ old('city', $property->city) }}"
                placeholder="e.g., Taguig City, Makati, El Nido, Siargao, Cebu City"
                required
            >
            @error('city')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="state">Province / Region *</label>
            <input
                id="state"
                type="text"
                name="state"
                list="ph-provinces-list"
                class="input"
                value="{{ old('state', $property->state) }}"
                placeholder="Select or type Philippine Province / Region"
            >
            <datalist id="ph-provinces-list">
                @foreach($provinces as $prov)
                    <option value="{{ $prov }}"></option>
                @endforeach
            </datalist>
            @error('state')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="form-grid" style="gap: 12px;">
            <div class="field">
                <label for="zip_code">ZIP Code</label>
                <input
                    id="zip_code"
                    type="text"
                    name="zip_code"
                    class="input"
                    value="{{ old('zip_code', $property->zip_code) }}"
                    placeholder="e.g., 1634"
                >
                @error('zip_code')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="field">
                <label for="country">Country</label>
                <input
                    id="country"
                    type="text"
                    name="country"
                    class="input"
                    value="{{ old('country', $property->country ?: 'Philippines') }}"
                    placeholder="Philippines"
                >
                @error('country')<span class="field-error">{{ $message }}</span>@enderror
            </div>
        </div>

        <div class="field col-span-2">
            <label for="landmarks">Nearby Landmarks &amp; Access Notes</label>
            <textarea
                id="landmarks"
                name="landmarks"
                rows="2"
                style="min-height: 76px;"
                placeholder="e.g., 3 mins walk to Bonifacio High Street &amp; SM Aura, 20 mins to NAIA Terminal 3 via Skyway..."
            >{{ old('landmarks', $property->landmarks) }}</textarea>
            @error('landmarks')<span class="field-error">{{ $message }}</span>@enderror
        </div>
    </div>
</div>

<!-- 3. Pricing & Stay Policies -->
<div class="form-section">
    <div class="form-section-head">
        <h3>3. Pricing &amp; Stay Policies</h3>
        <p>Set Philippine Peso (&#8369;) rates, cleaning fee, deposit, check-in/out schedule, and local host contact.</p>
    </div>

    <div class="form-grid-3">
        <div class="field">
            <label for="currency">Currency *</label>
            <select id="currency" name="currency">
                @foreach($currencies as $code => $label)
                    <option value="{{ $code }}" @selected($currentCurrency === $code)>{{ $label }}</option>
                @endforeach
            </select>
            @error('currency')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="nightly_rate">Nightly Rate (Short-Term Stay) *</label>
            <input
                id="nightly_rate"
                type="number"
                step="0.01"
                min="0"
                name="nightly_rate"
                class="input"
                value="{{ old('nightly_rate', $property->nightly_rate) }}"
                placeholder="e.g., 5500"
            >
            <span class="field-hint">Displayed per night on the storefront &amp; availability calculator.</span>
            @error('nightly_rate')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="price">Monthly Lease / Selling Price</label>
            <input
                id="price"
                type="number"
                step="0.01"
                min="0"
                name="price"
                class="input"
                value="{{ old('price', $property->price) }}"
                placeholder="e.g., 75000 (auto-calculated if blank)"
            >
            <span class="field-hint">Leave blank to auto-calculate from nightly rate.</span>
            @error('price')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="cleaning_fee">Cleaning Fee</label>
            <input
                id="cleaning_fee"
                type="number"
                step="0.01"
                min="0"
                name="cleaning_fee"
                class="input"
                value="{{ old('cleaning_fee', $property->cleaning_fee) }}"
                placeholder="e.g., 1500"
            >
            @error('cleaning_fee')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="security_deposit">Refundable Security Deposit</label>
            <input
                id="security_deposit"
                type="number"
                step="0.01"
                min="0"
                name="security_deposit"
                class="input"
                value="{{ old('security_deposit', $property->security_deposit) }}"
                placeholder="e.g., 10000"
            >
            @error('security_deposit')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="min_nights">Minimum Stay (Nights)</label>
            <input
                id="min_nights"
                type="number"
                min="1"
                max="90"
                name="min_nights"
                class="input"
                value="{{ old('min_nights', $property->min_nights ?? 1) }}"
            >
            @error('min_nights')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="check_in_time">Standard Check-in Time</label>
            <input
                id="check_in_time"
                type="time"
                name="check_in_time"
                class="input"
                value="{{ old('check_in_time', $property->check_in_time ?: '14:00') }}"
            >
            @error('check_in_time')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="check_out_time">Standard Check-out Time</label>
            <input
                id="check_out_time"
                type="time"
                name="check_out_time"
                class="input"
                value="{{ old('check_out_time', $property->check_out_time ?: '12:00') }}"
            >
            @error('check_out_time')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="host_contact_phone">Property Manager / Host Mobile</label>
            <input
                id="host_contact_phone"
                type="text"
                name="host_contact_phone"
                class="input"
                value="{{ old('host_contact_phone', $property->host_contact_phone) }}"
                placeholder="+63 917 123 4567"
            >
            @error('host_contact_phone')<span class="field-error">{{ $message }}</span>@enderror
        </div>
    </div>
</div>

<!-- 4. Space & Capacity -->
<div class="form-section">
    <div class="form-section-head">
        <h3>4. Space &amp; Guest Capacity</h3>
        <p>Room count, floor area in square meters (sqm), and guest limits.</p>
    </div>

    <div class="form-grid-3">
        <div class="field">
            <label for="bedrooms">Bedrooms *</label>
            <input id="bedrooms" type="number" min="0" max="30" name="bedrooms" class="input" value="{{ old('bedrooms', $property->bedrooms ?? 1) }}" required>
            @error('bedrooms')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="bathrooms">Bathrooms *</label>
            <input id="bathrooms" type="number" step="0.5" min="0" max="30" name="bathrooms" class="input" value="{{ old('bathrooms', $property->bathrooms ?? 1) }}" required>
            @error('bathrooms')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="max_guests">Max Guests *</label>
            <input id="max_guests" type="number" min="1" max="40" name="max_guests" class="input" value="{{ old('max_guests', $property->max_guests ?? 4) }}">
            @error('max_guests')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="area_sqm">Floor Area (sqm)</label>
            <input id="area_sqm" type="number" min="10" name="area_sqm" class="input" value="{{ old('area_sqm', $property->area_sqm) }}" placeholder="e.g., 85">
            @error('area_sqm')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="rating">Guest Rating (1.0 &ndash; 5.0)</label>
            <input id="rating" type="number" step="0.01" min="1" max="5" name="rating" class="input" value="{{ old('rating', $property->rating ?? 4.95) }}">
            @error('rating')<span class="field-error">{{ $message }}</span>@enderror
        </div>
    </div>
</div>

<!-- 5. Description, House Rules & Amenities -->
<div class="form-section">
    <div class="form-section-head">
        <h3>5. Description, House Rules &amp; Amenities</h3>
        <p>Highlight the space, condo/resort guest registration notes, and available amenities.</p>
    </div>

    <div class="form-grid">
        <div class="field col-span-2">
            <label for="description">Property Description *</label>
            <textarea
                id="description"
                name="description"
                required
                placeholder="Describe the interior finishes, view, neighborhood vibe, and what guests love about staying here..."
            >{{ old('description', $property->description) }}</textarea>
            @error('description')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field col-span-2">
            <label for="house_rules">House Rules &amp; Guest Check-in Instructions</label>
            <textarea
                id="house_rules"
                name="house_rules"
                style="min-height: 92px;"
                placeholder="e.g., Valid government ID required for condo lobby authorization. Quiet hours from 10:00 PM to 7:00 AM. Strictly no smoking indoors."
            >{{ old('house_rules', $property->house_rules) }}</textarea>
            @error('house_rules')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field col-span-2">
            <label>Amenities &amp; Features</label>
            <div class="amenities-grid">
                @foreach($amenityOptions as $amenity)
                    <label class="check-chip">
                        <input
                            type="checkbox"
                            name="amenities[]"
                            value="{{ $amenity }}"
                            @checked(in_array($amenity, $selectedAmenities, true))
                        >
                        <span>{{ $amenity }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    </div>
</div>

<!-- 6. Cover Media -->
<div class="form-section">
    <div class="form-section-head">
        <h3>6. Cover Photography</h3>
        <p>Upload a high-resolution property photo or select a portfolio preset image.</p>
    </div>

    <div class="form-grid">
        <div class="field">
            <label for="image">Upload Cover Photo</label>
            <input id="image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp" class="input" onchange="previewCoverPhoto(event)">
            <span class="field-hint">JPG, PNG, or WebP up to 4MB. Overrides preset image.</span>
            @error('image')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="preset_image">Or Choose Preset Photography</label>
            <select id="preset_image" name="preset_image">
                <option value="">Keep current / default</option>
                @foreach($presetImages as $path => $label)
                    <option value="{{ $path }}" @selected(old('preset_image', $property->image_path) === $path)>{{ $label }}</option>
                @endforeach
            </select>
            @error('preset_image')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="col-span-2">
            <div id="cover-preview-wrap" style="display: {{ $property->exists && $property->image_path ? 'flex' : 'none' }}; align-items: center; gap: 14px;">
                <img
                    id="cover-preview-img"
                    src="{{ $property->exists && $property->image_path ? $property->image_url : '' }}"
                    alt="Cover preview"
                    class="prop-thumb"
                    style="width: 150px; height: 98px; border-radius: 10px;"
                >
                <span class="field-hint">Live cover photo preview</span>
            </div>
        </div>

        @if($property->exists && $property->images->isNotEmpty())
            <div class="field col-span-2">
                <label>Existing Gallery Photos ({{ $property->images->count() }})</label>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(135px, 1fr)); gap: 12px;">
                    @foreach($property->images as $img)
                        <div style="border: 1px solid var(--border); border-radius: 10px; overflow: hidden; background: var(--surface);">
                            <img src="{{ $img->image_url }}" alt="{{ $img->caption ?: $property->title }}" style="width: 100%; aspect-ratio: 4/3; object-fit: cover; display: block;">
                            <label style="display: flex; align-items: center; gap: 6px; padding: 7px 9px; font-size: 12px; color: var(--danger); cursor: pointer; margin: 0;">
                                <input type="checkbox" name="remove_image_ids[]" value="{{ $img->id }}" style="accent-color: var(--danger);">
                                <span>Remove</span>
                            </label>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="field col-span-2">
            <label for="gallery_images">Upload Additional Gallery Photos (Multiple &mdash; up to 20, max 10MB each)</label>
            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <input id="gallery_images" type="file" name="gallery_images[]" accept=".jpg,.jpeg,.jfif,.png,.webp,.gif,.avif,image/*" multiple class="input" style="max-width: 420px;" onchange="addEditGalleryFiles(event)">
                <span id="edit-gallery-count" class="field-hint" style="font-weight: 600;">No new photos selected</span>
            </div>
            <span class="field-hint">Select multiple photos at once or click again to add more photos before saving.</span>
            @error('gallery_images')<span class="field-error">{{ $message }}</span>@enderror
            @error('gallery_images.*')<span class="field-error">{{ $message }}</span>@enderror
            <div id="edit-gallery-preview" style="display: none; grid-template-columns: repeat(auto-fill, minmax(126px, 1fr)); gap: 10px; margin-top: 10px;"></div>
        </div>
    </div>
</div>

@if(! $property->exists)
<!-- 7. Optional Multi-Channel Sync on Submission -->
<div class="form-section" style="border-bottom: none; padding-bottom: 0; margin-bottom: 0;">
    <div class="form-section-head">
        <h3>7. Connect Airbnb &amp; Booking.com Calendars (Optional)</h3>
        <p>Paste existing iCal export URLs now to start blocking external bookings automatically as soon as this listing is submitted.</p>
    </div>

    <div class="form-grid">
        <div class="field">
            <label for="airbnb_ical_url">Airbnb iCal Import URL (.ics)</label>
            <input
                id="airbnb_ical_url"
                type="url"
                name="airbnb_ical_url"
                class="input"
                value="{{ old('airbnb_ical_url') }}"
                placeholder="https://www.airbnb.com/calendar/ical/123456.ics?s=..."
            >
            @error('airbnb_ical_url')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <div class="field">
            <label for="booking_ical_url">Booking.com iCal Import URL (.ics)</label>
            <input
                id="booking_ical_url"
                type="url"
                name="booking_ical_url"
                class="input"
                value="{{ old('booking_ical_url') }}"
                placeholder="https://admin.booking.com/hotel/hoteladmin/ical.html?t=..."
            >
            @error('booking_ical_url')<span class="field-error">{{ $message }}</span>@enderror
        </div>
    </div>
</div>
@endif

<script>
function previewCoverPhoto(event) {
    const file = event.target.files && event.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function(e) {
        const wrap = document.getElementById('cover-preview-wrap');
        const img = document.getElementById('cover-preview-img');
        if (img && wrap) {
            img.src = e.target.result;
            wrap.style.display = 'flex';
        }
    };
    reader.readAsDataURL(file);
}

let editGalleryFiles = [];

function syncEditGalleryInput() {
    const input = document.getElementById('gallery_images');
    const container = document.getElementById('edit-gallery-preview');
    const countEl = document.getElementById('edit-gallery-count');
    if (!input || !container) return;

    const dt = new DataTransfer();
    editGalleryFiles.forEach(function(file) { dt.items.add(file); });
    input.files = dt.files;

    if (countEl) {
        countEl.textContent = editGalleryFiles.length > 0
            ? `${editGalleryFiles.length} new photo${editGalleryFiles.length === 1 ? '' : 's'} ready to upload`
            : 'No new photos selected';
    }

    container.innerHTML = '';
    if (editGalleryFiles.length === 0) {
        container.style.display = 'none';
        return;
    }
    container.style.display = 'grid';
    editGalleryFiles.forEach(function(file, idx) {
        const url = URL.createObjectURL(file);
        const card = document.createElement('div');
        card.style.cssText = 'position: relative; border-radius: 10px; overflow: hidden; border: 1px solid var(--border); aspect-ratio: 4/3; background: var(--surface-muted);';
        card.innerHTML = `
            <img src="${url}" alt="${file.name}" style="width: 100%; height: 100%; object-fit: cover;">
            <span style="position: absolute; bottom: 5px; left: 5px; background: rgba(23,23,23,0.78); color: #fff; font-size: 10px; font-weight: 700; padding: 2px 6px; border-radius: 999px;">New #${idx + 1}</span>
            <button type="button" onclick="removeEditGalleryFile(${idx})" style="position: absolute; top: 5px; right: 5px; width: 22px; height: 22px; border-radius: 999px; border: none; background: rgba(220,38,38,0.92); color: #fff; font-size: 13px; line-height: 1; cursor: pointer;" title="Remove photo">&times;</button>
        `;
        container.appendChild(card);
    });
}

function addEditGalleryFiles(event) {
    const newlyPicked = Array.from(event.target.files || []);
    newlyPicked.forEach(function(file) {
        if (editGalleryFiles.length < 20) {
            editGalleryFiles.push(file);
        }
    });
    syncEditGalleryInput();
}

function removeEditGalleryFile(index) {
    editGalleryFiles.splice(index, 1);
    syncEditGalleryInput();
}
</script>
