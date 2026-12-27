<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Sign In — {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<div class="auth-shell">
    <div class="auth-card">
        <div class="auth-brand">
            <div class="brand-mark" style="background: #f4df6d; color: #171717;">WS</div>
            <div>
                <div style="font-weight: 700; font-size: 16px;">Well Stay Get Aways</div>
                <div style="font-size: 12px; color: var(--text-muted);">Property Management System &middot; Admin Portal</div>
            </div>
        </div>

        <h1 class="auth-title">Welcome back</h1>
        <p class="auth-subtitle">Sign in to manage property listings, pricing, and tenant inquiries.</p>

        @if(session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('admin.login.submit') }}" style="display: flex; flex-direction: column; gap: 16px;">
            @csrf

            <div class="field">
                <label for="email">Username or Email</label>
                <input id="email" type="text" name="email" class="input" value="{{ old('email') }}" required autofocus>
                @error('email')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" class="input" required>
                @error('password')
                    <span class="field-error">{{ $message }}</span>
                @enderror
            </div>

            <label style="display: flex; align-items: center; gap: 8px; font-weight: 500; cursor: pointer;">
                <input type="checkbox" name="remember" value="1" style="accent-color: var(--primary);">
                <span>Keep me signed in</span>
            </label>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 11px;">Sign In to Admin Portal</button>
        </form>

        <div class="demo-hint">
            <strong>Seeded Admin Credentials:</strong><br>
            Email: <code>admin@pms.local</code> &middot; Password: <code>password</code>
        </div>
    </div>
</div>
</body>
</html>
