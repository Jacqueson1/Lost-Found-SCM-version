<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Lost & Found') · {{ config('app.name', 'Lost & Found') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="topbar">
        <nav class="nav" aria-label="Main navigation">
            <a class="brand" href="{{ route('items.index') }}">Lost &amp; Found</a>
            @auth
                <div class="nav-actions">
                    <span class="nav-link">{{ auth()->user()->name }}</span>
                    <a class="nav-link" href="{{ route('profile.edit') }}">Profile</a>
                    <a class="nav-link" href="{{ route('claims.index') }}">My claims</a>
                    @if (auth()->user()->hasRole('admin'))
                        <a class="nav-link {{ request()->routeIs('admin.claims.*') ? 'active' : '' }}" href="{{ route('admin.claims.index') }}">Review claims</a>
                        <a class="nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}" href="{{ route('admin.reports.index') }}">Reports</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="button secondary small" type="submit">Log out</button>
                    </form>
                </div>
            @else
                <div class="nav-actions">
                    <a class="nav-link" href="{{ route('login') }}">Log in</a>
                    <a class="nav-link" href="{{ route('register') }}">Register</a>
                </div>
            @endauth
        </nav>
    </header>

    <main>
        @if (session('status'))
            <div class="container" style="padding-bottom: 0">
                <div class="notice" role="status">{{ session('status') }}</div>
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>
