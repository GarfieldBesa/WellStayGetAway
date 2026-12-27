@extends('layouts.admin')

@section('title', 'Submit New Listing — Philippines')
@section('heading', 'Submit New Listing (Philippines)')
@section('subheading', 'Publish a new Philippine residence, condo, or resort villa directly to your Vue.js storefront with optional Airbnb & Booking.com calendar sync.')

@section('header-actions')
    <a href="{{ route('admin.properties.index') }}" class="btn btn-secondary">Back to Listings</a>
@endsection

@section('content')
    <div class="card">
        <form method="POST" action="{{ route('admin.properties.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="card-body">
                @include('admin.properties._form')
            </div>
            <div class="card-header" style="border-top: 1px solid var(--border); border-bottom: none; justify-content: flex-end;">
                <a href="{{ route('admin.properties.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Submit &amp; Publish Listing</button>
            </div>
        </form>
    </div>
@endsection
