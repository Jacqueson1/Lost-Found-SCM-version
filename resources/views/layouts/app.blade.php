<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Lost & Found') · {{ config('app.name', 'Lost & Found') }}</title>
    <style>
        :root { color-scheme: light; font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; color: #17231d; background: #f5f7f4; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; }
        a { color: inherit; }
        .topbar { background: #163d2b; color: #fff; }
        .nav, .container { width: min(1080px, calc(100% - 40px)); margin: 0 auto; }
        .nav { min-height: 68px; display: flex; align-items: center; justify-content: space-between; gap: 20px; }
        .brand { color: white; text-decoration: none; font-size: 1.15rem; font-weight: 750; letter-spacing: -.03em; }
        .nav-actions { display: flex; align-items: center; gap: 16px; }
        .nav-actions form { margin: 0; }
        .nav-link { color: #e4efe8; text-decoration: none; font-size: .92rem; }
        .container { padding: 38px 0 64px; }
        .page-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 20px; margin-bottom: 24px; }
        h1 { margin: 0; font-size: clamp(1.7rem, 3vw, 2.2rem); letter-spacing: -.045em; }
        h2 { margin: 0 0 18px; font-size: 1.2rem; }
        p { line-height: 1.6; }
        .muted { color: #69766d; }
        .card { background: white; border: 1px solid #e1e8e2; border-radius: 14px; padding: 24px; box-shadow: 0 8px 26px rgb(22 61 43 / 4%); }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 18px; }
        .item-card { overflow: hidden; padding: 0; }
        .item-card-body { padding: 18px; }
        .item-image { display: block; width: 100%; height: 190px; object-fit: cover; background: #e9eee9; }
        .item-image-placeholder { height: 190px; display: grid; place-items: center; background: #e9eee9; color: #718076; }
        .item-title { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; }
        .item-title h2 { margin: 0; font-size: 1.08rem; }
        .badge { display: inline-flex; align-items: center; padding: 5px 9px; border-radius: 999px; background: #e7f3e9; color: #24633d; font-size: .75rem; font-weight: 700; white-space: nowrap; text-transform: capitalize; }
        .badge.claimed { background: #edf0f3; color: #59636d; }
        .button { display: inline-flex; justify-content: center; align-items: center; gap: 8px; border: 0; border-radius: 9px; padding: 10px 15px; background: #237044; color: white; font: inherit; font-weight: 650; text-decoration: none; cursor: pointer; }
        .button:hover { background: #1b5b36; }
        .button.secondary { background: #edf2ee; color: #264331; }
        .button.secondary:hover { background: #e1e9e3; }
        .button.danger { background: #a63d37; }
        .button.small { padding: 8px 11px; font-size: .88rem; }
        .actions { display: flex; flex-wrap: wrap; align-items: center; gap: 9px; }
        .field { margin-bottom: 18px; }
        label { display: block; margin-bottom: 7px; font-size: .9rem; font-weight: 650; }
        input, textarea, select { width: 100%; border: 1px solid #cfd9d1; border-radius: 8px; padding: 11px 12px; background: #fff; color: #17231d; font: inherit; }
        textarea { min-height: 130px; resize: vertical; }
        input:focus, textarea:focus, select:focus { outline: 3px solid rgb(35 112 68 / 17%); border-color: #237044; }
        .error { margin: 6px 0 0; color: #a63d37; font-size: .87rem; }
        .notice { margin-bottom: 20px; padding: 13px 16px; border-radius: 9px; background: #e7f3e9; color: #24633d; }
        .empty { padding: 50px 20px; text-align: center; }
        .login-wrap { width: min(440px, calc(100% - 40px)); margin: 52px auto; }
        .login-brand { margin: 0 0 8px; color: #163d2b; font-size: 1.7rem; font-weight: 800; letter-spacing: -.04em; }
        .pagination { margin-top: 24px; }
        @media (max-width: 600px) { .nav, .container { width: min(100% - 28px, 1080px); } .container { padding-top: 27px; } .page-heading { align-items: center; } .nav { min-height: 60px; } }
    </style>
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
                        <a class="nav-link" href="{{ route('admin.claims.index') }}">Review claims</a>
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
