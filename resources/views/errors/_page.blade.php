{{--
    Last-resort error page. Laravel resolves `errors::<status>` from this
    directory before its own bundled views, so this replaces the framework's
    default template everywhere.

    Deliberately self-contained: no @vite, no Inertia, no database. It renders
    when the themed Inertia `Error` page cannot — a dead database, a missing
    build manifest, a boot-time failure — so it may not depend on any of them.
    That is why the CSS is inline here instead of living in a .css file with
    @apply like the rest of the project.
--}}
@php
    $status = isset($exception) && method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : 500;

    /** Status codes with copy of their own; anything else falls back to `generic`. */
    $described = [400, 401, 403, 404, 405, 419, 429, 500, 502, 503];
    $key = in_array($status, $described, true) ? (string) $status : 'generic';

    $title = __("messages.errors.{$key}.title");
    $description = __("messages.errors.{$key}.description");
    /** The catalog is shared with vue-i18n, so the placeholder is `{status}`, not Laravel's `:status`. */
    $reference = str_replace('{status}', (string) $status, __('messages.errors.reference'));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>{{ $status }} — {{ $title }}</title>

    {{-- Same pre-paint theme resolution as app.blade.php, so the fallback honours the user's choice too. --}}
    <script>
        (function () {
            const t = localStorage.getItem('theme')
            const d = window.matchMedia('(prefers-color-scheme: dark)').matches
            if (t === 'dark' || (!t && d) || (t === 'system' && d)) {
                document.documentElement.classList.add('dark')
            }
        })()
    </script>

    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }

        body {
            min-height: 100vh;
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
            background: #fff;
            color: #18181b;
        }
        html.dark body { background: #09090b; color: #fafafa; }

        .shell { display: grid; min-height: 100vh; }
        @media (min-width: 1024px) { .shell { grid-template-columns: 1fr 1fr; } }

        /* ---------------------------------------------- Left panel (galaxy) */

        .branding {
            display: none;
            position: relative;
            overflow: hidden;
            padding: 2.5rem;
            color: #fafafa;
            background:
                radial-gradient(120% 120% at 15% 10%, #1a1040 0%, transparent 55%),
                radial-gradient(120% 120% at 85% 90%, #0b1a3a 0%, transparent 55%),
                radial-gradient(100% 100% at 50% 50%, #070317 0%, #030109 100%);
        }
        @media (min-width: 1024px) { .branding { display: flex; flex-direction: column; justify-content: space-between; } }

        .cosmos { position: absolute; inset: 0; pointer-events: none; }

        .stars { position: absolute; inset: 0; background-repeat: repeat; }
        .stars-1 {
            background-image:
                radial-gradient(1px 1px at 20px 30px, #fff, transparent),
                radial-gradient(1px 1px at 90px 70px, rgba(255, 255, 255, 0.8), transparent),
                radial-gradient(1px 1px at 140px 120px, #fff, transparent),
                radial-gradient(1px 1px at 50px 160px, rgba(199, 210, 254, 0.9), transparent);
            background-size: 180px 180px;
        }
        .stars-2 {
            background-image:
                radial-gradient(1.5px 1.5px at 60px 40px, #fff, transparent),
                radial-gradient(1.5px 1.5px at 180px 130px, rgba(165, 243, 252, 0.9), transparent),
                radial-gradient(1.5px 1.5px at 120px 200px, #fff, transparent);
            background-size: 260px 260px;
        }

        .nebula { position: absolute; border-radius: 9999px; filter: blur(72px); mix-blend-mode: screen; }
        .nebula-1 { top: -8rem; left: -6rem; width: 32rem; height: 32rem; background: radial-gradient(circle, rgba(139, 92, 246, 0.55), transparent 65%); }
        .nebula-2 { right: -6rem; bottom: -10rem; width: 28rem; height: 28rem; background: radial-gradient(circle, rgba(34, 211, 238, 0.45), transparent 65%); }
        .nebula-3 { top: 35%; left: 40%; width: 22rem; height: 22rem; background: radial-gradient(circle, rgba(217, 70, 239, 0.4), transparent 65%); }

        .vignette { position: absolute; inset: 0; background: radial-gradient(circle at 50% 45%, transparent 40%, rgba(3, 1, 9, 0.6) 100%); }

        .brand { position: relative; z-index: 10; display: flex; align-items: center; gap: 0.75rem; }
        .brand-name {
            font-size: 1.25rem;
            font-weight: 700;
            letter-spacing: -0.025em;
            background: linear-gradient(to right, #fff, #c7d2fe);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .brand-tagline { position: relative; z-index: 10; max-width: 28rem; font-size: 0.875rem; line-height: 1.7; color: #a1a1aa; }

        /* -------------------------------------------- Right panel (content) */

        .panel { display: flex; align-items: center; justify-content: center; padding: 1.5rem; }
        @media (min-width: 1024px) { .panel { padding: 2rem; } }

        .content { width: 100%; max-width: 22rem; margin: 0 auto; text-align: center; }

        .logo-mark {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 3.5rem;
            height: 3.5rem;
            border-radius: 1rem;
            color: #fff;
            background: linear-gradient(135deg, #8b5cf6, #22d3ee);
        }
        .badge { margin-bottom: 1.5rem; }

        .code {
            margin: 0;
            font-size: 3.75rem;
            font-weight: 700;
            line-height: 1.1;
            letter-spacing: -0.025em;
            font-variant-numeric: tabular-nums;
            background: linear-gradient(to bottom right, #8b5cf6, #22d3ee);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .title { margin: 0.5rem 0 0; font-size: 1.5rem; font-weight: 600; letter-spacing: -0.025em; color: #18181b; }
        html.dark .title { color: #fafafa; }

        .description { margin: 0.75rem 0 0; font-size: 0.875rem; line-height: 1.7; text-wrap: balance; color: #71717a; }
        html.dark .description { color: #a1a1aa; }

        .actions { display: flex; flex-direction: column; gap: 0.5rem; margin-top: 2rem; }
        @media (min-width: 640px) { .actions { flex-direction: row; justify-content: center; } }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.5rem 1.25rem;
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
            border-radius: 0.5rem;
            transition: background-color 0.15s, color 0.15s;
        }
        .btn-primary { background: #18181b; color: #fff; }
        .btn-primary:hover { background: #27272a; }
        html.dark .btn-primary { background: #fafafa; color: #18181b; }
        html.dark .btn-primary:hover { background: #e4e4e7; }

        .btn-secondary { border: 1px solid #d4d4d8; color: #3f3f46; }
        .btn-secondary:hover { background: #fafafa; }
        html.dark .btn-secondary { border-color: #27272a; color: #d4d4d8; }
        html.dark .btn-secondary:hover { background: #27272a; }

        .reference { margin-top: 1.5rem; font-size: 0.75rem; font-variant-numeric: tabular-nums; color: #a1a1aa; }
        html.dark .reference { color: #52525b; }
    </style>
</head>
<body>
    <div class="shell">
        {{-- Left Panel: branding, decorative only so it needs no translations --}}
        <div class="branding">
            <div class="cosmos" aria-hidden="true">
                <div class="stars stars-1"></div>
                <div class="stars stars-2"></div>
                <div class="nebula nebula-1"></div>
                <div class="nebula nebula-2"></div>
                <div class="nebula nebula-3"></div>
                <div class="vignette"></div>
            </div>

            <div class="brand">
                <span class="logo-mark" style="width: 2.25rem; height: 2.25rem; border-radius: 0.75rem;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a9 9 0 1 0 9 9"/><path d="M12 7a5 5 0 1 0 5 5"/></svg>
                </span>
                <span class="brand-name">{{ config('app.name') }}</span>
            </div>

            <p class="brand-tagline">{{ $description }}</p>
        </div>

        {{-- Right Panel: error detail --}}
        <div class="panel">
            <div class="content">
                <div class="badge">
                    <span class="logo-mark">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4"/><path d="M10.363 3.591 2.257 17.125a1.914 1.914 0 0 0 1.636 2.871h16.214a1.914 1.914 0 0 0 1.636-2.87L13.637 3.59a1.914 1.914 0 0 0-3.274 0z"/><path d="M12 16h.01"/></svg>
                    </span>
                </div>

                <p class="code">{{ $status }}</p>
                <h1 class="title">{{ $title }}</h1>
                <p class="description">{{ $description }}</p>

                <div class="actions">
                    <a href="{{ url('/') }}" class="btn btn-primary">{{ __('messages.errors.home') }}</a>
                    @if ($status >= 500)
                        <a href="{{ url()->current() }}" class="btn btn-secondary">{{ __('messages.errors.reload') }}</a>
                    @endif
                </div>

                <p class="reference">{{ $reference }}</p>
            </div>
        </div>
    </div>
</body>
</html>
