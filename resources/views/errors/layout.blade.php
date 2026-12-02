{{--
    Layout halaman error MANDIRI: CSS inline, tanpa @vite, tanpa query DB,
    tanpa auth()/session — supaya tetap tampil walau database, build aset,
    atau sesi sedang bermasalah (tidak ada white screen).
--}}
@php
    $appName = config('app.name', 'Kos Sync');
    $code = trim($__env->yieldContent('code'));
    $home = url('/');
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="robots" content="noindex, nofollow" />
    <meta name="theme-color" content="#0f766e" />
    <title>{{ html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES | ENT_HTML5, 'UTF-8') }} | {{ $appName }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48" />
    <style>
        :root { --brand: #0f766e; --brand-2: #14b8a6; --ink: #0f172a; --muted: #64748b; --bg: #f8fafc; --card: #ffffff; --line: #e2e8f0; }
        @media (prefers-color-scheme: dark) { :root { --ink: #f1f5f9; --muted: #94a3b8; --bg: #0b1220; --card: #111a2e; --line: #1e293b; } }
        * { box-sizing: border-box; }
        html, body { margin: 0; height: 100%; }
        body { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; background: var(--bg); color: var(--ink); display: flex; min-height: 100vh; align-items: center; justify-content: center; padding: 24px 16px; }
        .wrap { width: 100%; max-width: 520px; text-align: center; }
        .card { background: var(--card); border: 1px solid var(--line); border-radius: 24px; padding: 40px 28px 32px; box-shadow: 0 20px 50px -24px rgba(15, 23, 42, .25); }
        .brand { display: inline-flex; align-items: center; gap: 10px; color: var(--ink); text-decoration: none; font-weight: 800; font-size: 18px; margin-bottom: 28px; }
        .brand svg { width: 40px; height: 40px; }
        .code { font-size: clamp(64px, 18vw, 96px); font-weight: 800; line-height: 1; letter-spacing: -.04em; margin: 0 auto 12px;
            background: linear-gradient(135deg, var(--brand-2), var(--brand)); -webkit-background-clip: text; background-clip: text; color: transparent; }
        h1 { font-size: 22px; margin: 0 0 10px; }
        p { color: var(--muted); line-height: 1.6; margin: 0 auto; max-width: 400px; font-size: 15px; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin-top: 28px; }
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 12px 20px; border-radius: 12px; font-weight: 700; font-size: 14px; text-decoration: none; border: 1px solid var(--line); color: var(--ink); background: transparent; cursor: pointer; font-family: inherit; }
        .btn-primary { background: var(--brand); border-color: var(--brand); color: #fff; }
        .btn:focus-visible { outline: 2px solid var(--brand-2); outline-offset: 2px; }
        footer { margin-top: 20px; font-size: 12px; color: var(--muted); }
    </style>
</head>

<body>
    <main class="wrap">
        <div class="card">
            <a class="brand" href="{{ $home }}" aria-label="{{ $appName }} — beranda">
                <svg viewBox="0 0 64 64" role="img" aria-label="{{ $appName }}">
                    <defs><linearGradient id="eg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#14b8a6" /><stop offset="1" stop-color="#0f766e" /></linearGradient></defs>
                    <rect width="64" height="64" rx="15" fill="url(#eg)" />
                    <path d="M11.5 28.5 32 13l20.5 15.5" fill="none" stroke="#fff" stroke-width="4.6" stroke-linecap="round" stroke-linejoin="round" />
                    <circle cx="46.5" cy="15" r="3.6" fill="#f59e0b" />
                    <path d="M18.5 34v17M29 34l-9 8.5 9 8.5" fill="none" stroke="#fff" stroke-width="3.8" stroke-linecap="round" stroke-linejoin="round" />
                    <path d="M46 36.6c-1.1-1.8-3.1-2.8-5.4-2.8-3.1 0-5.3 1.8-5.3 4.3 0 5.9 11 3.3 11 9.3 0 2.7-2.4 4.6-5.7 4.6-2.5 0-4.7-1.1-5.9-3" fill="none" stroke="#fff" stroke-width="3.8" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <span>{{ $appName }}</span>
            </a>

            <p class="code">{{ $code }}</p>
            <h1>@yield('heading')</h1>
            <p>@yield('message')</p>

            <div class="actions">
                @hasSection('action')
                    @yield('action')
                @else
                    <button type="button" class="btn" onclick="history.length > 1 ? history.back() : (location.href = '{{ $home }}')">← Kembali</button>
                @endif
                <a class="btn btn-primary" href="{{ $home }}">Ke Beranda</a>
            </div>
        </div>
        <footer>&copy; {{ now()->year }} {{ $appName }}. All rights reserved.</footer>
    </main>
</body>

</html>
