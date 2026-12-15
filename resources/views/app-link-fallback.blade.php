<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | Antropometri</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/png" href="{{ asset('landing-assets/images/icon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('landing-assets/images/icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --brand-900: #1B4332;
            --brand-700: #246B4A;
            --brand-100: #E7F3EC;
            --brand-50: #F4F9F6;
            --canvas: #F5F6F4;
            --surface: #FFFFFF;
            --ink-900: #0F172A;
            --ink-700: #334155;
            --ink-500: #64748B;
            --border: #E2E8F0;
            --border-strong: #CBD5E1;
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-block-size: 100dvh;
            display: grid;
            place-items: center;
            background: var(--canvas);
            color: var(--ink-900);
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            padding: 20px;
            -webkit-font-smoothing: antialiased;
        }

        :where(a:any-link, button):focus-visible {
            outline: 2px solid var(--brand-700);
            outline-offset: 2px;
        }

        main {
            width: min(440px, 100%);
            background: var(--surface);
            border: 1px solid var(--border);
            border-top: 4px solid var(--brand-900);
            border-radius: 16px;
            padding: 28px 24px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        }

        .brand-row {
            display: flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 18px;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--border);
        }

        .brand-row img {
            width: 42px;
            height: 42px;
            aspect-ratio: 1;
            border-radius: 10px;
            object-fit: cover;
            border: 1px solid var(--border);
        }

        .brand-title {
            font-size: 1rem;
            font-weight: 800;
            color: var(--brand-900);
            line-height: 1.2;
        }

        .brand-sub {
            font-size: 0.75rem;
            color: var(--ink-500);
            font-weight: 600;
        }

        h1 {
            margin: 0 0 8px;
            font-size: clamp(1.2rem, 1.05rem + 0.6vw, 1.4rem);
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--ink-900);
            line-height: 1.3;
        }

        p {
            margin: 0 0 22px;
            color: var(--ink-700);
            font-size: 0.875rem;
            line-height: 1.6;
        }

        .btn-stack {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        a.btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-block-size: 46px;
            padding: 0 16px;
            border-radius: 10px;
            font-size: 0.875rem;
            font-weight: 700;
            text-decoration: none;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .btn-primary {
            background: var(--brand-900);
            color: #FFFFFF;
        }

        .btn-primary:hover {
            background: var(--brand-700);
        }

        .btn-secondary {
            background: var(--brand-50);
            color: var(--brand-900);
            border: 1px solid var(--brand-100);
        }

        .btn-secondary:hover {
            background: var(--brand-100);
        }

        .footer-note {
            margin-top: 20px;
            padding-top: 14px;
            border-top: 1px solid var(--border);
            font-size: 0.72rem;
            color: var(--ink-500);
            line-height: 1.5;
        }

        .footer-note a {
            color: var(--brand-700);
            font-weight: 700;
        }
    </style>
</head>
<body>
    <main>
        <div class="brand-row">
            <img src="{{ asset('landing-assets/images/icon.png') }}" alt="Logo Antropometri" width="42" height="42">
            <div>
                <div class="brand-title">Antropometri</div>
                <div class="brand-sub">Aplikasi Independen Pemantauan Status Gizi</div>
            </div>
        </div>

        <h1>{{ $title }}</h1>
        <p>{{ $message }} Jika aplikasi tidak terbuka secara otomatis, pilih salah satu tombol di bawah untuk melanjutkan.</p>

        <div class="btn-stack">
            <a class="btn btn-primary" href="{{ $appUrl }}">
                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect>
                    <line x1="12" y1="18" x2="12.01" y2="18"></line>
                </svg>
                Buka di Aplikasi
            </a>
            <a class="btn btn-secondary" href="{{ $playStoreUrl }}">
                <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="7 10 12 15 17 10"></polyline>
                    <line x1="12" y1="15" x2="12" y2="3"></line>
                </svg>
                Unduh di Google Play
            </a>
        </div>

        <div class="footer-note">
            Dikembangkan secara independen oleh SAMRIFA Studio Teknologi (non-pemerintah).
            <a href="/privacy-policy">Kebijakan Privasi</a> &bull;
            <a href="/terms">Syarat &amp; Ketentuan</a>
        </div>
    </main>

    <script>
        (function () {
            var appOpened = false;
            document.addEventListener('visibilitychange', function () {
                if (document.hidden) appOpened = true;
            });
            window.addEventListener('blur', function () {
                appOpened = true;
            });
            window.location.href = @json($appUrl);
            setTimeout(function () {
                if (!appOpened && !document.hidden) {
                    window.location.href = @json($playStoreUrl);
                }
            }, 1800);
        })();
    </script>
</body>
</html>
