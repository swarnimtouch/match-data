@php
    $siteSettings = \App\Models\SiteSetting::current();
    $projectTitle = $siteSettings->project_title ?: config('app.name', 'Pharma Match Game');
    $faviconUrl = $siteSettings->favicon_path
        ? asset($siteSettings->favicon_path)
        : asset('favicon.ico');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') — {{ $projectTitle }}@else{{ $projectTitle }}@endif</title>
    <link rel="icon" href="{{ $faviconUrl }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=caveat:600,700|fredoka:400,500,600,700|plus-jakarta-sans:400,500,600,700,800|space-grotesk:400,500,600,700&display=swap" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --pharma-magenta: #a3238e;
            --pharma-magenta-dark: #781668;
            --pharma-magenta-light: #c94bb4;
            --pharma-navy: #02437a;
            --pharma-navy-dark: #012b50;
            --pharma-teal: #18a896;
            --pharma-teal-dark: #0e7568;
            --pharma-bg: #f4f9fc;
        }

        body {
            background-color: var(--pharma-bg);
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            color: #0f172a;
            overscroll-behavior: none;
            -webkit-tap-highlight-color: transparent;
        }

        img, button, a {
            -webkit-touch-callout: none;
            -webkit-user-drag: none;
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }

        .font-display {
            font-family: 'Fredoka', 'Plus Jakarta Sans', system-ui, sans-serif;
        }

        .font-mono-num {
            font-family: 'Space Grotesk', ui-monospace, monospace;
            font-variant-numeric: tabular-nums;
        }

        .bg-pharma-backdrop {
            position: fixed;
            inset: 0;
            z-index: -1;
            background-color: #f4f9fc;
            background-image: url('{{ asset('images/bg.png') }}');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            overflow: hidden;
            pointer-events: none;
        }
        .festive-kites-layer {
            position: absolute;
            inset: 0;
            pointer-events: none;
        }
        .festive-confetti-svg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            opacity: 0.85;
        }
        .bg-pharma-backdrop.is-gameplay-backdrop .festive-confetti-svg,
        .bg-pharma-backdrop.is-gameplay-backdrop .festive-kite {
            opacity: 0.26;
        }
        @keyframes kite-drift-a {
            0%, 100% { transform: translate3d(0, 0, 0) rotate(0deg); }
            50% { transform: translate3d(0.25rem, -0.55rem, 0) rotate(2deg); }
        }
        @keyframes kite-drift-b {
            0%, 100% { transform: translate3d(0, 0, 0) rotate(0deg); }
            50% { transform: translate3d(-0.25rem, -0.45rem, 0) rotate(-2deg); }
        }
        @keyframes cloud-glide-a {
            0%, 100% { transform: translate3d(0, 0, 0); }
            50% { transform: translate3d(0.75rem, -0.2rem, 0); }
        }
        @keyframes cloud-glide-b {
            0%, 100% { transform: translate3d(0, 0, 0); }
            50% { transform: translate3d(-0.75rem, 0.2rem, 0); }
        }
        .festive-cloud {
            position: absolute;
            height: auto;
            opacity: 1;
            filter: drop-shadow(0 8px 18px rgba(2, 67, 122, 0.1));
            will-change: transform;
        }
        .cloud-tl {
            top: clamp(5rem, 14dvh, 8.2rem);
            left: clamp(0.4rem, 1.4vw, 1.8rem);
            width: clamp(6.6rem, 10vw, 11.4rem);
            animation: cloud-glide-a 12s ease-in-out infinite;
        }
        .cloud-tr {
            top: clamp(4.6rem, 12.5dvh, 7.4rem);
            right: clamp(0.4rem, 1.5vw, 2rem);
            width: clamp(6.2rem, 9.5vw, 10.6rem);
            animation: cloud-glide-b 14s ease-in-out infinite;
        }
        .cloud-ml {
            top: 56%;
            left: clamp(-0.5rem, 1vw, 1.6rem);
            width: clamp(5.8rem, 8.8vw, 9.8rem);
            animation: cloud-glide-b 13s ease-in-out -2s infinite;
        }
        .cloud-mr {
            top: 54%;
            right: clamp(-0.5rem, 1vw, 1.6rem);
            width: clamp(5.8rem, 9vw, 10rem);
            animation: cloud-glide-a 13.5s ease-in-out -3.5s infinite;
        }
        .festive-kite {
            position: absolute;
            height: auto;
            opacity: 0.9;
            filter: drop-shadow(0 8px 14px rgba(2, 67, 122, 0.14));
            will-change: transform;
        }
        .kite-tl {
            top: clamp(12.2rem, 30dvh, 17.5rem);
            left: clamp(0.9rem, 2.6vw, 3rem);
            width: clamp(3.5rem, 5vw, 5.6rem);
            animation: kite-drift-a 6.8s ease-in-out infinite;
        }
        .kite-tr {
            top: clamp(11.5rem, 28.5dvh, 16.5rem);
            right: clamp(0.9rem, 2.6vw, 3rem);
            width: clamp(3.3rem, 4.7vw, 5.2rem);
            animation: kite-drift-b 7.4s ease-in-out infinite;
        }
        .kite-bl {
            bottom: clamp(1rem, 4.5dvh, 3rem);
            left: clamp(0.85rem, 2.8vw, 3.2rem);
            width: clamp(3rem, 4.3vw, 4.8rem);
            animation: kite-drift-b 7.8s ease-in-out infinite;
        }
        .kite-br {
            bottom: clamp(1.1rem, 5dvh, 3.2rem);
            right: clamp(0.85rem, 2.8vw, 3.2rem);
            width: clamp(3.1rem, 4.4vw, 4.9rem);
            animation: kite-drift-a 6.4s ease-in-out infinite;
        }
        @media (max-width: 767.98px) {
            .festive-confetti-svg,
            .festive-kite {
                opacity: 0.45;
            }
            .bg-pharma-backdrop.is-gameplay-backdrop .festive-confetti-svg,
            .bg-pharma-backdrop.is-gameplay-backdrop .festive-kite {
                opacity: 0.18;
            }
            .kite-tl {
                top: 9.2rem;
                left: 0.3rem;
                width: 2.35rem;
            }
            .kite-tr {
                top: 8.8rem;
                right: 0.3rem;
                width: 2.3rem;
            }
            .kite-bl {
                bottom: 0.45rem;
                left: 0.3rem;
                width: 2.15rem;
            }
            .kite-br {
                bottom: 0.45rem;
                right: 0.3rem;
                width: 2.2rem;
            }
            .cloud-tl {
                top: 4.4rem;
                left: -0.35rem;
                width: 4.2rem;
            }
            .cloud-tr {
                top: 4.1rem;
                right: -0.35rem;
                width: 4.1rem;
            }
            .cloud-ml {
                top: 52%;
                left: -0.65rem;
                width: 3.8rem;
            }
            .cloud-mr {
                top: 50%;
                right: -0.65rem;
                width: 3.8rem;
            }
        }

        /* Stylish Gradient-Border Showcase Card (no corner L-brackets) */
        .auth-showcase-card {
            position: relative;
            border-radius: 1.85rem;
            border: 2px solid transparent;
            background:
                linear-gradient(rgba(255, 255, 255, 0.96), rgba(255, 255, 255, 0.96)) padding-box,
                linear-gradient(135deg, rgba(2, 67, 122, 0.42), rgba(24, 168, 150, 0.48), rgba(163, 35, 142, 0.36)) border-box;
            box-shadow:
                0 24px 56px rgba(2, 67, 122, 0.13),
                0 6px 18px rgba(24, 168, 150, 0.08);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            overflow: hidden;
        }
        .auth-showcase-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 16%;
            right: 16%;
            height: 5px;
            border-radius: 0 0 999px 999px;
            background: linear-gradient(90deg, #02437a 0%, #18a896 55%, #a3238e 100%);
            pointer-events: none;
        }

        .pill-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.3rem 0.85rem;
            border-radius: 999px;
            border: 1px solid rgba(2, 67, 122, 0.2);
            background: rgba(24, 168, 150, 0.08);
            color: var(--pharma-navy);
            font-family: 'Fredoka', 'Plus Jakarta Sans', sans-serif;
            font-size: 0.72rem;
            font-weight: 500;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        .gradient-title {
            background: linear-gradient(90deg, var(--pharma-magenta), var(--pharma-navy), var(--pharma-teal));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .btn-arcade-primary {
            position: relative;
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            font-family: 'Fredoka', 'Plus Jakarta Sans', sans-serif;
            font-weight: 500;
            color: #ffffff;
            background: linear-gradient(90deg, #a3238e 0%, #b834a2 50%, #c94bb4 100%);
            border: none;
            border-bottom: 5px solid var(--pharma-magenta-dark);
            border-radius: 1rem;
            box-shadow: 0 12px 24px rgba(163, 35, 142, 0.25);
            transition: transform 0.14s ease, filter 0.14s ease, border-bottom-width 0.14s ease;
        }
        .btn-arcade-primary:hover {
            color: #ffffff;
            transform: translateY(-2px);
            filter: brightness(1.06);
        }
        .btn-arcade-primary:active {
            transform: translateY(2px);
            border-bottom-width: 2px;
        }

        .card {
            border: none;
            border-radius: 1rem;
        }

        label.error {
            color: #dc2626;
            font-size: 0.78rem;
            margin-top: 0.2rem;
            display: block;
            font-weight: 500;
        }
        .form-control.error {
            border-color: #dc2626;
        }

        /* Proportional LED Display Scaling (24", 32", 40", 43", 50", 55" FHD/QHD/4K)
           Leaves mobile, tablet, laptop, and standard desktop untouched */
        @media (min-width: 1900px) and (min-height: 900px) {
            html {
                font-size: clamp(17.5px, min(0.92vw, 1.68dvh), 36px);
            }
        }
        @media (orientation: portrait) and (min-height: 1500px) {
            html {
                font-size: clamp(21px, 1.45dvh, 34px);
            }
        }
    </style>
    @stack('styles')
</head>
<body>
    @yield('content')

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jquery-validation@1.21.0/dist/jquery.validate.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
