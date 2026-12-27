@extends('layouts.admin')

@section('title', 'Edit Property')
@section('heading', 'Edit: '.$property->title)
@section('subheading', 'Update listing details, pricing, publication status, or cover media.')

@section('header-actions')
    <a href="{{ route('admin.properties.index') }}" class="btn btn-secondary">Back to Listings</a>
@endsection

@section('content')
    <div class="card">
        <form method="POST" action="{{ route('admin.properties.update', $property) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="card-body">
                @include('admin.properties._form')
            </div>
            <div class="card-header" style="border-top: 1px solid var(--border); border-bottom: none; justify-content: flex-end;">
                <a href="{{ route('admin.properties.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Update Listing</button>
            </div>
        </form>
    </div>
@endsection
