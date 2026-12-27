<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin Portal') — {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<div class="admin-layout">
    <aside class="sidebar">
        <div>
            <a href="{{ route('admin.dashboard') }}" class="sidebar-brand">
                <div class="brand-mark" style="background: #f4df6d; color: #171717;">WS</div>
                <div>
                    <div class="sidebar-brand-title">WellStay GetAway</div>
                    <div class="sidebar-brand-sub">Laravel Admin Portal</div>
                </div>
            </a>

            <div class="nav-section-label">Storefront Listings</div>
            <ul class="nav-list">
                <li>
                    <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.properties.index') }}" class="nav-link {{ request()->routeIs('admin.properties.index', 'admin.properties.edit') ? 'active' : '' }}">
                        <span>Website Properties</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.ota.create') }}" class="nav-link {{ request()->routeIs('admin.ota.*', 'admin.airbnb.*', 'admin.properties.create') ? 'active' : '' }}">
                        <span>+ Add Listing</span>
                    </a>
                </li>
            </ul>

            <div class="nav-section-label" style="margin-top: 22px;">OTA Calendar Sync</div>
            <ul class="nav-list">
                <li>
                    <a href="{{ route('admin.ota-sync.index') }}" class="nav-link {{ request()->routeIs('admin.ota-sync.*') ? 'active' : '' }}">
                        <span style="display: inline-flex; align-items: center; gap: 7px;">
                            <span class="channel-dot" style="background: #ff385c;"></span>
                            OTA-Only Listings
                        </span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.calendar.master') }}" class="nav-link {{ request()->routeIs('admin.calendar.*', 'admin.properties.calendar') ? 'active' : '' }}">
                        <span>Calendar &amp; Channel Sync</span>
                    </a>
                </li>
            </ul>

            <div class="nav-section-label" style="margin-top: 24px;">Public Frontend</div>
            <ul class="nav-list">
                <li>
                    <a href="{{ config('app.frontend_url') }}" target="_blank" rel="noopener noreferrer" class="nav-link">
                        <span>Vue.js Listings Site</span>
                        <span style="font-size: 12px;">&#8599;</span>
                    </a>
                </li>
            </ul>
        </div>

        <div class="sidebar-footer">
            <div class="user-chip">
                <div class="user-avatar">{{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 2)) }}</div>
                <div style="min-width: 0;">
                    <div class="user-name">{{ auth()->user()->name }}</div>
                    <div class="user-email">{{ auth()->user()->email }}</div>
                </div>
            </div>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="btn btn-ghost">Sign out</button>
            </form>
        </div>
    </aside>

    <div class="main-area">
        <header class="topbar">
            <div>
                <h1 class="page-title">@yield('heading', 'Dashboard')</h1>
                @hasSection('subheading')
                    <p class="page-subtitle">@yield('subheading')</p>
                @endif
            </div>
            <div class="topbar-actions">
                <a href="{{ config('app.frontend_url') }}" target="_blank" rel="noopener noreferrer" class="btn btn-secondary">
                    View Public Listings &#8599;
                </a>
                @yield('header-actions')
            </div>
        </header>

        <main class="content">
            @if(session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger">
                    <strong>Please fix the following before saving:</strong>
                    <ul style="margin: 6px 0 0; padding-left: 18px;">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                    <div style="margin-top: 6px; font-size: 12px;">
                        Tip: If you selected photo files, please re-select them before submitting again.
                    </div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
