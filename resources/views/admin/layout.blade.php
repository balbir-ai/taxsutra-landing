<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') · Taxsutra Landing Pages</title>
    <style>
        :root {
            --navy: #101b48;
            --navy-dark: #091332;
            --orange: #f58220;
            --ink: #1f2430;
            --muted: #646b78;
            --line: #e2e6ef;
            --bg: #f5f6fa;
            --white: #ffffff;
            --green: #166534;
            --green-bg: #dcfce7;
            --red: #991b1b;
            --red-bg: #fee2e2;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; background: var(--bg); color: var(--ink); font-size: 14px; line-height: 1.5; }
        a { color: var(--navy); text-decoration: none; }
        a:hover { text-decoration: underline; }
        .topbar { background: var(--navy-dark); color: #fff; padding: 0 24px; height: 58px; display: flex; align-items: center; justify-content: space-between; }
        .brand { font-weight: 700; font-size: 16px; display: flex; align-items: center; gap: 10px; color: #fff; }
        .brand-badge { background: var(--orange); color: #fff; font-size: 11px; padding: 2px 8px; border-radius: 999px; font-weight: 700; }
        .nav { display: flex; align-items: center; gap: 20px; }
        .nav a { color: #dce3f5; font-weight: 600; font-size: 13px; }
        .nav a.active { color: #fff; border-bottom: 2px solid var(--orange); padding-bottom: 4px; }
        .logout-btn { background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.22); color: #fff; padding: 6px 12px; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 600; }
        .logout-btn:hover { background: rgba(255,255,255,.2); }
        .container { max-width: 1120px; margin: 28px auto; padding: 0 20px; }
        .page-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 20px; flex-wrap: wrap; }
        .page-head h1 { margin: 0; font-size: 22px; color: var(--navy); }
        .card { background: var(--white); border: 1px solid var(--line); border-radius: 12px; padding: 22px; box-shadow: 0 4px 18px rgba(16,27,72,.04); }
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 9px 16px; border-radius: 7px; border: 1px solid var(--orange); background: var(--orange); color: #fff; font-weight: 600; font-size: 13px; cursor: pointer; text-decoration: none; }
        .btn:hover { background: #e17212; text-decoration: none; }
        .btn.secondary { background: #fff; color: var(--navy); border-color: #cbd2e1; }
        .btn.secondary:hover { background: #f8f9fc; }
        .btn.danger { background: #fff; color: var(--red); border-color: #fecaca; }
        .btn.danger:hover { background: var(--red-bg); }
        .btn.sm { padding: 5px 10px; font-size: 12px; }
        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; font-size: 13px; }
        .alert.success { background: var(--green-bg); color: var(--green); border: 1px solid #bbf7d0; }
        .alert.error { background: var(--red-bg); color: var(--red); border: 1px solid #fecaca; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 12px 10px; border-bottom: 1px solid var(--line); vertical-align: middle; }
        th { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); font-weight: 700; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; }
        .badge.green { background: var(--green-bg); color: var(--green); }
        .badge.gray { background: #eef1f6; color: var(--muted); }
        .form-grid { display: grid; gap: 16px; }
        .field label { display: block; font-weight: 600; margin-bottom: 6px; color: var(--navy); font-size: 13px; }
        .field input[type="text"],
        .field input[type="url"],
        .field input[type="email"],
        .field input[type="password"],
        .field input[type="file"],
        .field textarea { width: 100%; padding: 10px 12px; border: 1px solid #cfd6e4; border-radius: 7px; font-size: 14px; font-family: inherit; background: #fff; }
        .field textarea { min-height: 90px; resize: vertical; }
        .help { font-size: 12px; color: var(--muted); margin-top: 5px; }
        .checkbox-row { display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: var(--ink); }
        .actions { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        code { background: #f0f2f8; padding: 2px 6px; border-radius: 4px; font-size: 12px; }
    </style>
</head>
<body>
    <header class="topbar">
        <a class="brand" href="{{ route('admin.pages.index') }}">
            Taxsutra Landing CMS <span class="brand-badge">ADMIN</span>
        </a>
        <nav class="nav">
            <a href="{{ route('admin.pages.index') }}" class="{{ request()->routeIs('admin.pages.*') ? 'active' : '' }}">Pages</a>
            <a href="{{ route('admin.settings.edit') }}" class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">DataCX &amp; SEO Settings</a>
            <a href="{{ url('/sitemap.xml') }}" target="_blank">sitemap.xml ↗</a>
            <a href="{{ url('/robots.txt') }}" target="_blank">robots.txt ↗</a>
            <form method="POST" action="{{ route('admin.logout') }}" style="margin:0">
                @csrf
                <button type="submit" class="logout-btn">Logout</button>
            </form>
        </nav>
    </header>

    <main class="container">
        @if (session('status'))
            <div class="alert success">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert error">
                <ul style="margin:0;padding-left:18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
