@extends('layouts.admin')

@section('title', 'Inquiries — Under Construction')
@section('heading', 'Inquiries')
@section('subheading', 'This module is currently under construction.')

@section('content')
    <section class="card" style="max-width: 640px; margin: 24px auto; text-align: center;">
        <div class="card-body" style="padding: 52px 32px;">
            <div style="width: 56px; height: 56px; margin: 0 auto 18px; border-radius: 16px; background: var(--primary-soft); border: 1px solid #e4d88f; color: var(--gold-deep); display: grid; place-items: center; font-size: 24px; font-weight: 700;">
                &#9881;
            </div>
            <h2 style="margin: 0 0 8px; font-size: 22px; font-weight: 700;">Under Construction</h2>
            <p style="margin: 0 auto 24px; max-width: 420px; color: var(--text-muted); font-size: 14px;">
                The Inquiries inbox is temporarily hidden while it is being finalized. You can continue managing property listings and synced calendars normally.
            </p>
            <div class="actions-row" style="justify-content: center;">
                <a href="{{ route('admin.dashboard') }}" class="btn btn-primary">Return to Dashboard</a>
                <a href="{{ route('admin.properties.index') }}" class="btn btn-secondary">Manage Properties</a>
            </div>
        </div>
    </section>
@endsection
