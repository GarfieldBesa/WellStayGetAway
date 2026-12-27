@extends('layouts.admin')

@section('title', 'Edit OTA-Only Listing — '.$property->title)
@section('heading', 'Edit OTA-Only Listing: '.$property->title)
@section('subheading', 'Update internal calendar identity and location notes. Manage connected OTA channels and dates on the Calendar page.')

@section('header-actions')
    <a href="{{ route('admin.properties.calendar', $property) }}" class="btn btn-primary">Manage Channels &amp; Calendar</a>
    <a href="{{ route('admin.ota-sync.index') }}" class="btn btn-secondary">Back to OTA-Only Listings</a>
@endsection

@section('content')
    <div class="card">
        <form method="POST" action="{{ route('admin.ota-sync.update', $property) }}">
            @csrf
            @method('PUT')
            <div class="card-body">
                <div class="form-grid">
                    <div class="field col-span-2">
                        <label for="title">Property Name *</label>
                        <input
                            id="title"
                            type="text"
                            name="title"
                            class="input"
                            value="{{ old('title', $property->title) }}"
                            required
                        >
                        @error('title')<span class="field-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="address">Unit / Building / Street (Optional)</label>
                        <input id="address" type="text" name="address" class="input" value="{{ old('address', $property->address === 'OTA Calendar Sync Unit' ? '' : $property->address) }}">
                        @error('address')<span class="field-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="barangay">Barangay (Optional)</label>
                        <input id="barangay" type="text" name="barangay" class="input" value="{{ old('barangay', $property->barangay) }}">
                        @error('barangay')<span class="field-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="city">City / Municipality (Optional)</label>
                        <input id="city" type="text" name="city" class="input" value="{{ old('city', $property->city === 'Philippines' ? '' : $property->city) }}">
                        @error('city')<span class="field-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="state">Province / Region (Optional)</label>
                        <input id="state" type="text" name="state" list="ota-edit-ph-provinces" class="input" value="{{ old('state', $property->state) }}">
                        <datalist id="ota-edit-ph-provinces">
                            @foreach($provinces as $prov)
                                <option value="{{ $prov }}"></option>
                            @endforeach
                        </datalist>
                        @error('state')<span class="field-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field col-span-2">
                        <label for="notes">Internal Notes (Optional)</label>
                        <textarea id="notes" name="notes" style="min-height: 90px;">{{ old('notes', $property->description) }}</textarea>
                        @error('notes')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                </div>
            </div>

            <div class="card-header" style="border-top: 1px solid var(--border); border-bottom: none; justify-content: space-between;">
                <span class="badge badge-draft">Hidden from Public Website (OTA Sync Only)</span>
                <div class="actions-row">
                    <a href="{{ route('admin.ota-sync.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </div>
        </form>
    </div>
@endsection
