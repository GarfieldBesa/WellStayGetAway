@extends('layouts.admin')

@section('title', 'Inquiry from '.$inquiry->name)
@section('heading', 'Inquiry Details')
@section('subheading', 'Submitted '.$inquiry->created_at->format('F j, Y \a\t g:i A'))

@section('header-actions')
    <a href="{{ route('admin.inquiries.index') }}" class="btn btn-secondary">Back to Inquiries</a>
@endsection

@section('content')
    <div class="grid-2">
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Lead Information</h2>
                <span class="badge badge-{{ $inquiry->status }}">{{ $statuses[$inquiry->status] ?? $inquiry->status }}</span>
            </div>
            <div class="card-body" style="display: flex; flex-direction: column; gap: 16px;">
                <div>
                    <div class="prop-sub">Name</div>
                    <div class="prop-name" style="font-size: 16px;">{{ $inquiry->name }}</div>
                </div>
                <div>
                    <div class="prop-sub">Email</div>
                    <div><a href="mailto:{{ $inquiry->email }}" style="color: var(--primary); font-weight: 500;">{{ $inquiry->email }}</a></div>
                </div>
                @if($inquiry->phone)
                    <div>
                        <div class="prop-sub">Phone</div>
                        <div>{{ $inquiry->phone }}</div>
                    </div>
                @endif
                @if($inquiry->check_in && $inquiry->check_out)
                    <div>
                        <div class="prop-sub">Requested Stay Dates</div>
                        <div style="font-weight: 600;">
                            {{ $inquiry->check_in->format('M j, Y') }} &rarr; {{ $inquiry->check_out->format('M j, Y') }}
                            @if($inquiry->guests)
                                &middot; {{ $inquiry->guests }} guest(s)
                            @endif
                        </div>
                    </div>
                @endif
                <div>
                    <div class="prop-sub">Message</div>
                    <div style="margin-top: 6px; padding: 14px; background: var(--surface-muted); border-radius: var(--radius-sm); white-space: pre-line;">{{ $inquiry->message }}</div>
                </div>

                @if($inquiry->property)
                    <div style="padding-top: 12px; border-top: 1px solid var(--border);">
                        <div class="prop-sub" style="margin-bottom: 8px;">Regarding Property</div>
                        <div class="prop-cell">
                            <img src="{{ $inquiry->property->image_url }}" alt="{{ $inquiry->property->title }}" class="prop-thumb">
                            <div>
                                <a href="{{ route('admin.properties.edit', $inquiry->property) }}" class="prop-name" style="color: var(--primary);">
                                    {{ $inquiry->property->title }}
                                </a>
                                <div class="prop-sub">
                                    {{ $inquiry->property->formatted_price }}{{ $inquiry->property->price_suffix }} &middot; {{ $inquiry->property->city }}
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Follow-Up & Status</h2>
            </div>
            <form method="POST" action="{{ route('admin.inquiries.update', $inquiry) }}">
                @csrf
                @method('PATCH')
                <div class="card-body" style="display: flex; flex-direction: column; gap: 16px;">
                    <div class="field">
                        <label for="status">Lead Status</label>
                        <select id="status" name="status">
                            @foreach($statuses as $key => $label)
                                <option value="{{ $key }}" @selected(old('status', $inquiry->status) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label for="admin_notes">Internal Admin Notes</label>
                        <textarea id="admin_notes" name="admin_notes" placeholder="Log call outcomes, scheduled tour date, or follow-up items...">{{ old('admin_notes', $inquiry->admin_notes) }}</textarea>
                    </div>

                    <div class="actions-row" style="justify-content: flex-end;">
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </div>
            </form>
        </section>
    </div>
@endsection
