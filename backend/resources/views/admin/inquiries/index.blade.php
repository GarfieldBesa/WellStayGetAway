@extends('layouts.admin')

@section('title', 'Inquiries')
@section('heading', 'Prospective Tenant & Buyer Inquiries')
@section('subheading', 'Leads submitted from the Vue.js public listings frontend appear here in real time.')

@section('content')
    <section class="card">
        <form method="GET" action="{{ route('admin.inquiries.index') }}" class="filter-bar">
            <input
                type="text"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Search contact name, email, or property..."
                class="input"
                style="max-width: 300px;"
            >

            <select name="status" style="max-width: 170px;">
                <option value="">All Statuses</option>
                @foreach($statuses as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-secondary">Filter</button>
            @if(($filters['search'] ?? '') !== '' || ($filters['status'] ?? '') !== '')
                <a href="{{ route('admin.inquiries.index') }}" class="btn btn-secondary">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Prospective Client</th>
                        <th>Property</th>
                        <th>Message</th>
                        <th>Status</th>
                        <th>Received</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($inquiries as $inquiry)
                        <tr>
                            <td>
                                <div class="prop-name">{{ $inquiry->name }}</div>
                                <div class="prop-sub">{{ $inquiry->email }}@if($inquiry->phone) &middot; {{ $inquiry->phone }}@endif</div>
                            </td>
                            <td>
                                @if($inquiry->property)
                                    <a href="{{ route('admin.properties.edit', $inquiry->property) }}" class="prop-name" style="color: var(--primary);">
                                        {{ $inquiry->property->title }}
                                    </a>
                                    <div class="prop-sub">{{ $inquiry->property->formatted_price }}{{ $inquiry->property->price_suffix }}</div>
                                @else
                                    <span class="prop-sub">Deleted property</span>
                                @endif
                            </td>
                            <td style="max-width: 320px; color: var(--text-muted);">
                                {{ \Illuminate\Support\Str::limit($inquiry->message, 90) }}
                            </td>
                            <td>
                                <span class="badge badge-{{ $inquiry->status }}">
                                    {{ $statuses[$inquiry->status] ?? ucfirst($inquiry->status) }}
                                </span>
                            </td>
                            <td style="white-space: nowrap; color: var(--text-muted); font-size: 13px;">
                                {{ $inquiry->created_at->format('M j, Y') }}
                            </td>
                            <td>
                                <div class="actions-row" style="justify-content: flex-end;">
                                    <a href="{{ route('admin.inquiries.show', $inquiry) }}" class="btn btn-secondary btn-sm">Review</a>
                                    <form method="POST" action="{{ route('admin.inquiries.destroy', $inquiry) }}" onsubmit="return confirm('Delete this inquiry?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-state">No inquiries found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($inquiries->hasPages())
            <div class="pagination">
                <div>Showing {{ $inquiries->firstItem() }}–{{ $inquiries->lastItem() }} of {{ $inquiries->total() }} inquiries</div>
                <div class="pagination-links">
                    @if($inquiries->onFirstPage())
                        <span class="btn btn-secondary btn-sm" style="opacity: 0.5;">Previous</span>
                    @else
                        <a href="{{ $inquiries->previousPageUrl() }}" class="btn btn-secondary btn-sm">Previous</a>
                    @endif

                    @if($inquiries->hasMorePages())
                        <a href="{{ $inquiries->nextPageUrl() }}" class="btn btn-secondary btn-sm">Next</a>
                    @else
                        <span class="btn btn-secondary btn-sm" style="opacity: 0.5;">Next</span>
                    @endif
                </div>
            </div>
        @endif
    </section>
@endsection
