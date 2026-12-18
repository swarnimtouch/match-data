@php
    $siteSettings = \App\Models\SiteSetting::current();
    $projectTitle = $siteSettings->project_title ?: config('app.name', 'Pharma Match Game');
    $faviconUrl = $siteSettings->favicon_path
        ? asset($siteSettings->favicon_path)
        : asset('favicon.ico');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $projectTitle }}</title>
        <link rel="icon" href="{{ $faviconUrl }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=fredoka:400,500,600,700|plus-jakarta-sans:400,500,600,700,800|space-grotesk:400,500,600,700&display=swap" rel="stylesheet" />

        <script>
            window.PHARMA_GAME_CONFIG = {
                submitUrl: @json(route('game.submit')),
                registerUrl: @json(route('doctors.create')),
                brandsBaseUrl: @json(asset('images/brands')),
                pairs: @json($matchPairs ?? []),
            };
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>
            [x-cloak] {
                display: none !important;
            }
        </style>
    </head>
    <body class="relative h-dvh w-full overflow-hidden bg-[#f4f9fc] text-slate-900 antialiased selection:bg-[#a3238e]/20 selection:text-[#5c1150]">
        <div
            x-data="pharmaMatchGame"
            x-cloak
            :class="pointerDrag.active ? 'cursor-pharma-grabbing select-none' : ''"
            @resize.window.debounce.50ms="updateConnectors()"
            @pointermove.window="onPointerMove($event)"
            @pointerup.window="onPointerUp($event)"
            @pointercancel.window="onPointerCancel($event)"
            class="led-board-shell relative mx-auto flex h-dvh w-full max-w-7xl flex-col justify-between gap-1.5 px-2.5 py-1.5 sm:gap-3 sm:px-6 sm:py-3.5 lg:gap-3.5 lg:px-8 lg:py-4 2xl:max-w-[97.5rem] 2xl:gap-4 2xl:px-10 2xl:py-6"
        >
            <!-- Background Image + Animated Kites & Clouds -->
            <div
                class="bg-pharma-backdrop pointer-events-none fixed inset-0 -z-10 overflow-hidden bg-cover bg-center bg-no-repeat select-none"
                :class="started ? 'is-gameplay-backdrop' : ''"
                style="background-image: url('{{ asset('images/bg.png') }}');"
                aria-hidden="true"
            >
                @include('partials.festive-backdrop')
            </div>
            <!-- Top Header (shown after Start Game) -->
            <header x-show="started" x-transition.opacity.duration.200ms class="flex shrink-0 items-center justify-between gap-2 sm:gap-3">
                <div class="flex min-w-0 items-center">
                    <h1 class="sr-only">Pharma Match Game</h1>
                    <!-- Company Logos (Zypcare & Svizera) -->
                    <img
                        src="{{ asset('images/logos.png') }}"
                        alt="Zypcare Lifesciences Private Limited and Svizera Health Care"
                        draggable="false"
                        class="h-11 w-auto max-w-[64vw] shrink-0 object-contain sm:h-16 sm:max-w-none lg:h-18 2xl:h-22"
                    />
                </div>

                <!-- Header Game Controls: Doctor Chip, Fullscreen, Sound, Restart -->
                <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                    @isset($doctor)
                        <div class="font-display hidden items-center gap-1.5 rounded-full border-2 border-b-3 border-[#02437a]/15 border-b-[#02437a]/30 bg-white/95 px-3 py-1.5 text-xs text-[#02437a] shadow-sm sm:inline-flex sm:text-sm">
                            <span class="h-2 w-2 rounded-full bg-[#18a896]"></span>
                            <span class="max-w-[11.25rem] truncate">Dr. {{ $doctor->doctor_name }}</span>
                        </div>
                    @endisset
                    <!-- Fullscreen Toggle -->
                    <button
                        x-show="canFullscreen"
                        type="button"
                        @click="toggleFullscreen()"
                        :aria-pressed="isFullscreen"
                        :aria-label="isFullscreen ? 'Exit fullscreen' : 'Enter fullscreen'"
                        :title="isFullscreen ? 'Exit Fullscreen' : 'Fullscreen'"
                        class="inline-flex min-h-[36px] min-w-[36px] items-center justify-center rounded-xl border-2 border-b-4 border-white/90 border-b-slate-300 bg-white/95 p-1.5 text-slate-600 shadow-sm transition hover:-translate-y-0.5 hover:border-[#02437a]/40 hover:border-b-[#02437a]/60 hover:text-[#02437a] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#02437a] active:translate-y-0.5 active:border-b-2 sm:min-h-[42px] sm:min-w-[42px] 2xl:min-h-[3rem] 2xl:min-w-[3rem]"
                    >
                        <svg x-show="!isFullscreen" class="h-4 w-4 sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5" />
                        </svg>
                        <svg x-show="isFullscreen" class="h-4 w-4 sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5" />
                        </svg>
                    </button>

                    <!-- Sound Toggle -->
                    <button
                        type="button"
                        @click="toggleSound()"
                        :aria-pressed="soundEnabled"
                        :aria-label="soundEnabled ? 'Mute sound effects' : 'Enable sound effects'"
                        :title="soundEnabled ? 'Sound On' : 'Sound Muted'"
                        class="inline-flex min-h-[36px] min-w-[36px] items-center justify-center rounded-xl border-2 border-b-4 border-white/90 border-b-slate-300 bg-white/95 p-1.5 text-slate-600 shadow-sm transition hover:-translate-y-0.5 hover:border-[#02437a]/40 hover:border-b-[#02437a]/60 hover:text-[#02437a] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#02437a] active:translate-y-0.5 active:border-b-2 sm:min-h-[42px] sm:min-w-[42px] 2xl:min-h-[3rem] 2xl:min-w-[3rem]"
                    >
                        <svg x-show="soundEnabled" class="h-4 w-4 text-[#02437a] sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5 6 9H2v6h4l5 4V5Zm4.5 3.5a5 5 0 0 1 0 7m2.8-9.8a9 9 0 0 1 0 12.6" />
                        </svg>
                        <svg x-show="!soundEnabled" class="h-4 w-4 text-slate-400 sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5 6 9H2v6h4l5 4V5Zm11 4-6 6m0-6 6 6" />
                        </svg>
                    </button>

                    <!-- Restart -->
                    <button
                        x-show="started"
                        type="button"
                        @click="resetGame(true)"
                        class="font-display inline-flex min-h-[36px] shrink-0 items-center justify-center gap-1.5 rounded-xl border-2 border-b-4 border-[#a3238e]/30 border-b-[#a3238e]/45 bg-white/95 px-3 py-1 text-xs font-normal text-[#a3238e] shadow-sm backdrop-blur-sm transition hover:-translate-y-0.5 hover:border-[#a3238e]/60 hover:border-b-[#a3238e] hover:bg-[#a3238e]/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#a3238e] active:translate-y-0.5 active:border-b-2 sm:min-h-[42px] sm:px-4 sm:text-sm 2xl:min-h-[3.125rem] 2xl:px-6 2xl:text-lg"
                    >
                        <svg class="h-3.5 w-3.5 sm:h-4 sm:w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12a9 9 0 1 0 3-6.7L3 8m0-5v5h5" />
                        </svg>
                        <span class="hidden sm:inline">Restart</span>
                    </button>
                </div>
            </header>

            <!-- 3-Card Tactile Arcade HUD Strip -->
            <section x-show="started" x-transition.opacity.duration.200ms aria-label="Game statistics" class="grid shrink-0 grid-cols-2 gap-1.5 sm:gap-2.5 lg:grid-cols-3 lg:gap-3">
                <!-- Score Card -->
                <div class="relative flex items-center gap-1.5 rounded-xl border border-b-3 border-white/95 border-b-[#a3238e]/25 bg-white/92 px-2 py-1 shadow-sm backdrop-blur-md sm:gap-2.5 sm:rounded-2xl sm:border-2 sm:border-b-4 sm:px-3.5 sm:py-2 2xl:gap-3 2xl:px-4 2xl:py-2.5">
                    <span class="hidden h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#a3238e]/8 ring-1 ring-[#a3238e]/20 sm:flex sm:h-9 sm:w-9 2xl:h-11 2xl:w-11" aria-hidden="true">
                        <svg class="h-6 w-6 sm:h-7 sm:w-7 2xl:h-8 2xl:w-8" viewBox="0 0 32 32" fill="none">
                            <defs>
                                <linearGradient id="hudStarGrad" x1="6" y1="4" x2="26" y2="28" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#c94bb4" />
                                    <stop offset="1" stop-color="#a3238e" />
                                </linearGradient>
                            </defs>
                            <path d="M16 3.5l3.7 7.5 8.3 1.2-6 5.8 1.4 8.2L16 22.3l-7.4 3.9 1.4-8.2-6-5.8 8.3-1.2L16 3.5Z" fill="url(#hudStarGrad)" stroke="#781668" stroke-width="1.3" stroke-linejoin="round" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-normal tracking-wider text-slate-400 uppercase sm:text-[11px] 2xl:text-sm">Score</p>
                        <div class="flex items-center gap-1.5">
                            <span class="font-mono tabular-nums text-sm font-normal leading-tight text-slate-900 sm:text-lg lg:text-xl xl:text-2xl 2xl:text-3xl" x-text="score"></span>
                            <span
                                x-show="streak > 1"
                                x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 scale-75"
                                x-transition:enter-end="opacity-100 scale-100"
                                class="font-display animate-combo-pulse inline-flex items-center gap-0.5 rounded-full bg-gradient-to-r from-[#a3238e] to-[#02437a] px-1.5 py-0.5 text-[9px] font-normal text-white shadow-xs sm:px-2 sm:text-[11px]"
                            >
                                <svg class="h-2.5 w-2.5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M13 2L4 14h7l-1 8 9-12h-7l1-8Z" />
                                </svg>
                                <span x-text="`${streak}x`"></span>
                            </span>
                        </div>
                    </div>

                    <!-- Floating Score Delta -->
                    <span
                        x-show="scoreDelta !== null"
                        class="font-mono pointer-events-none absolute -top-2.5 right-2 z-20 rounded-full px-2.5 py-0.5 text-xs font-normal shadow-lg animate-score-pop"
                        :class="scoreDeltaPositive ? 'bg-[#18a896] text-white ring-2 ring-white' : 'bg-red-600 text-white ring-2 ring-white'"
                        x-text="scoreDelta"
                    ></span>
                </div>

                <!-- Time Card -->
                <div class="flex items-center gap-1.5 rounded-xl border border-b-3 border-white/95 border-b-[#02437a]/25 bg-white/92 px-2 py-1 shadow-sm backdrop-blur-md sm:gap-2.5 sm:rounded-2xl sm:border-2 sm:border-b-4 sm:px-3.5 sm:py-2 2xl:gap-3 2xl:px-4 2xl:py-2.5">
                    <span class="hidden h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#02437a]/8 ring-1 ring-[#02437a]/20 sm:flex sm:h-9 sm:w-9 2xl:h-11 2xl:w-11" aria-hidden="true">
                        <svg class="h-6 w-6 sm:h-7 sm:w-7 2xl:h-8 2xl:w-8" viewBox="0 0 32 32" fill="none">
                            <circle cx="16" cy="16" r="11" fill="#eef5fb" stroke="#02437a" stroke-width="2.4" />
                            <path d="M16 9.5V16l4.2 2.5" stroke="#18a896" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[10px] font-normal tracking-wider text-slate-400 uppercase sm:text-[11px] 2xl:text-sm">Time</p>
                        <p class="font-mono tabular-nums text-sm font-normal leading-tight text-slate-900 sm:text-lg lg:text-xl xl:text-2xl 2xl:text-3xl" x-text="formattedTime"></p>
                    </div>
                </div>

                <!-- Live Status / Tip Banner -->
                <div
                    role="status"
                    aria-live="polite"
                    class="col-span-2 flex items-center gap-2 rounded-xl border border-b-3 px-2.5 py-1 shadow-sm backdrop-blur-md transition-colors duration-150 sm:rounded-2xl sm:border-2 sm:border-b-4 sm:px-3.5 sm:py-2 lg:col-span-1 2xl:gap-3 2xl:px-4 2xl:py-2.5"
                    :class="{
                        'border-white/95 border-b-slate-200 bg-white/92 text-slate-600': feedback.type === 'neutral',
                        'border-[#02437a]/25 border-b-[#02437a]/45 bg-[#eef5fb] text-[#02437a]': feedback.type === 'info',
                        'border-[#18a896]/35 border-b-[#18a896]/60 bg-[#eefaf8] text-[#0e7568]': feedback.type === 'success',
                        'border-red-300 border-b-red-500 bg-red-50 text-red-700': feedback.type === 'error',
                    }"
                >
                    <span
                        class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg sm:h-8 sm:w-8 sm:rounded-xl"
                        :class="{
                            'bg-[#02437a]/10 text-[#02437a]': feedback.type === 'neutral',
                            'bg-[#02437a]/12 text-[#02437a]': feedback.type === 'info',
                            'bg-[#18a896]/15 text-[#18a896]': feedback.type === 'success',
                            'bg-red-100 text-red-600': feedback.type === 'error',
                        }"
                        aria-hidden="true"
                    >
                        <svg x-show="feedback.type === 'neutral'" class="h-4 w-4 sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none">
                            <path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.8 10.6c.7.6 1.3 1.5 1.5 2.4h4.6c.2-.9.8-1.8 1.5-2.4A6 6 0 0 0 12 3Z" fill="#18a896" fill-opacity="0.25" stroke="#02437a" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <svg x-show="feedback.type === 'info'" class="h-4 w-4 sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <svg x-show="feedback.type === 'success'" class="h-4 w-4 sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        <svg x-show="feedback.type === 'error'" class="h-4 w-4 sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </span>
                    <p class="truncate text-[11px] leading-snug font-normal sm:line-clamp-2 sm:whitespace-normal sm:text-sm 2xl:text-base" x-text="feedback.message"></p>
                </div>
            </section>

            <!-- Start Screen (Arcade Title Card) -->
            <section
                x-show="!started"
                x-transition:enter="transition ease-out duration-250"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                aria-label="Start game"
                class="flex min-h-0 flex-1 items-center justify-center p-2"
            >
                <div class="relative w-full max-w-lg overflow-hidden rounded-[2rem] border border-white/95 bg-white/95 p-5 text-center shadow-2xl shadow-[#02437a]/10 backdrop-blur-lg sm:p-8 2xl:max-w-xl 2xl:p-10">
                    <!-- 4 Corner Border Accents -->
                    <span class="pointer-events-none absolute top-0 left-0 h-10 w-10 rounded-tl-[2rem] border-t-[3.5px] border-l-[3.5px] border-[#02437a] sm:h-12 sm:w-12" aria-hidden="true"></span>
                    <span class="pointer-events-none absolute top-0 right-0 h-10 w-10 rounded-tr-[2rem] border-t-[3.5px] border-r-[3.5px] border-[#18a896] sm:h-12 sm:w-12" aria-hidden="true"></span>
                    <span class="pointer-events-none absolute bottom-0 left-0 h-10 w-10 rounded-bl-[2rem] border-b-[3.5px] border-l-[3.5px] border-[#a3238e] sm:h-12 sm:w-12" aria-hidden="true"></span>
                    <span class="pointer-events-none absolute right-0 bottom-0 h-10 w-10 rounded-br-[2rem] border-r-[3.5px] border-b-[3.5px] border-[#02437a] sm:h-12 sm:w-12" aria-hidden="true"></span>
                        <!-- Company Logos Banner (Zypcare & Svizera, borderless & larger) -->
                        <div class="mx-auto mb-4 flex items-center justify-center sm:mb-5">
                            <img
                                src="{{ asset('images/logos.png') }}"
                                alt="Zypcare Lifesciences Private Limited and Svizera Health Care"
                                draggable="false"
                                class="h-18 w-auto max-w-full object-contain sm:h-24 2xl:h-28"
                            />
                        </div>

                        <span class="font-display inline-flex items-center gap-1.5 rounded-full border border-[#a3238e]/25 bg-[#a3238e]/5 px-3 py-1 text-[11px] font-medium tracking-wide text-[#a3238e] uppercase shadow-2xs sm:text-xs">
                            <span class="h-2 w-2 rounded-full bg-[#18a896]"></span>
                            Interactive Clinical Arcade
                        </span>

                        <h2 class="font-display mt-2.5 text-2xl font-medium tracking-tight text-slate-900 sm:mt-3 sm:text-3xl 2xl:text-4xl">
                            Pharma Match
                            <span class="bg-gradient-to-r from-[#a3238e] via-[#02437a] to-[#18a896] bg-clip-text text-transparent">Challenge</span>
                        </h2>
                        <p class="mx-auto mt-2 max-w-md text-xs leading-relaxed font-normal text-slate-600 sm:text-sm 2xl:text-lg">
                            Pair all <span x-text="totalPairs"></span> pharmaceutical brands with their signature clinical USPs. Build streak combos for maximum score and Rank S!
                        </p>

                        <!-- Gamified Feature Chips (2 on first row, 3rd on next row on mobile; 1 row on sm+) -->
                        <div class="mt-3.5 flex flex-wrap items-center justify-center gap-1.5 text-[10.5px] font-medium sm:mt-4 sm:flex-nowrap sm:gap-2 sm:text-xs 2xl:text-sm">
                            <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-xl border border-[#a3238e]/25 bg-[#a3238e]/5 px-2.5 py-1 text-[#a3238e] shadow-2xs sm:gap-1.5 sm:px-3 sm:py-1.5">
                                <svg class="h-3 w-3 shrink-0 sm:h-3.5 sm:w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <rect x="3" y="3" width="7" height="7" rx="1.5" />
                                    <rect x="14" y="3" width="7" height="7" rx="1.5" />
                                    <rect x="3" y="14" width="7" height="7" rx="1.5" />
                                    <rect x="14" y="14" width="7" height="7" rx="1.5" />
                                </svg>
                                <span><span x-text="totalPairs"></span> Clinical Pairs</span>
                            </span>
                            <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-xl border border-[#18a896]/30 bg-[#18a896]/8 px-2.5 py-1 text-[#0e7568] shadow-2xs sm:gap-1.5 sm:px-3 sm:py-1.5">
                                <svg class="h-3 w-3 shrink-0 sm:h-3.5 sm:w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0-4-4m4 4-4 4m0 6H4m0 0 4 4m-4-4 4-4" />
                                </svg>
                                Drag and Drop or tap
                            </span>
                            <span class="basis-full sm:hidden" aria-hidden="true"></span>
                            <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-xl border border-[#a3238e]/25 bg-[#a3238e]/5 px-2.5 py-1 text-[#a3238e] shadow-2xs sm:gap-1.5 sm:px-3 sm:py-1.5">
                                <svg class="h-3 w-3 shrink-0 fill-[#a3238e] text-[#a3238e] sm:h-3.5 sm:w-3.5" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M13 2L4 14h7l-1 8 9-12h-7l1-8Z" />
                                </svg>
                                Streak Multipliers
                            </span>
                        </div>

                        <!-- Action Buttons (Single Row) -->
                        <div class="mt-4 grid grid-cols-2 items-center gap-2 sm:mt-6 sm:flex sm:flex-row sm:justify-center sm:gap-3">
                            <button
                                type="button"
                                @click="startGame()"
                                class="btn-arcade-shine font-display relative inline-flex min-h-[46px] w-full items-center justify-center gap-1.5 overflow-hidden whitespace-nowrap rounded-2xl border-b-[5px] border-[#781668] bg-gradient-to-r from-[#a3238e] via-[#b834a2] to-[#c94bb4] px-3 py-2.5 text-xs font-medium tracking-wide text-white shadow-xl shadow-[#a3238e]/25 transition hover:-translate-y-0.5 hover:brightness-105 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#a3238e] focus-visible:ring-offset-2 active:translate-y-1 active:border-b-2 sm:min-h-[52px] sm:w-auto sm:gap-2 sm:px-8 sm:text-base 2xl:min-h-[3.625rem] 2xl:px-10 2xl:text-lg"
                            >
                                <svg class="h-4 w-4 shrink-0 fill-current sm:h-5 sm:w-5" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M8 5.14v14l11-7-11-7Z" />
                                </svg>
                                Start Challenge
                            </button>

                            <button
                                type="button"
                                @click="openHowToPlay()"
                                class="font-display inline-flex min-h-[46px] w-full items-center justify-center gap-1.5 whitespace-nowrap rounded-2xl border-2 border-b-[5px] border-[#a3238e]/30 border-b-[#a3238e]/45 bg-white px-3 py-2.5 text-xs font-medium text-[#a3238e] shadow-md shadow-[#a3238e]/5 transition hover:-translate-y-0.5 hover:border-[#a3238e]/50 hover:bg-[#a3238e]/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#a3238e] focus-visible:ring-offset-2 active:translate-y-1 active:border-b-2 sm:min-h-[52px] sm:w-auto sm:gap-2 sm:px-7 sm:text-base 2xl:min-h-[3.625rem] 2xl:px-9 2xl:text-lg"
                            >
                                <svg class="h-4 w-4 shrink-0 text-[#a3238e] sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9.5" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.8 9.2a2.4 2.4 0 0 1 4.6.8c0 1.6-2.4 2-2.4 3.4m0 3.1h.01" />
                                </svg>
                                How to Play
                            </button>
                        </div>
                    </div>
            </section>

            <!-- Main Two-Column Game Board -->
            <main
                x-show="started"
                x-transition:enter="transition ease-out duration-250"
                x-transition:enter-start="opacity-0 translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-ref="board"
                class="relative grid min-h-0 flex-1 grid-cols-1 grid-rows-[0.92fr_1.08fr] gap-2 sm:gap-3.5 lg:grid-cols-[36%_48.5%] lg:grid-rows-1 lg:justify-between lg:gap-0 xl:grid-cols-[34%_48.5%]"
            >
                <!-- Desktop / iPad Pro SVG Connection Lines + Live Magnetic Drag Beam (hidden on mobile) -->
                <svg
                    class="pointer-events-none absolute inset-0 z-10 hidden h-full w-full overflow-visible lg:block"
                    aria-hidden="true"
                >
                    <!-- Matched Permanent Energy Connectors (up to 6 pairs) -->
                    @for ($i = 0; $i < 6; $i++)
                        <g x-show="Boolean(connectors[{{ $i }}])">
                            <path
                                :d="connectors[{{ $i }}]?.d || ''"
                                fill="none"
                                :stroke="connectors[{{ $i }}]?.stroke || '#2563eb'"
                                stroke-linecap="round"
                                stroke-opacity="0.18"
                                class="led-connector-glow"
                            />
                            <path
                                :d="connectors[{{ $i }}]?.d || ''"
                                fill="none"
                                :stroke="connectors[{{ $i }}]?.stroke || '#2563eb'"
                                stroke-linecap="round"
                                stroke-opacity="0.92"
                                class="led-connector-main"
                            />
                            <circle :cx="connectors[{{ $i }}]?.x1 || 0" :cy="connectors[{{ $i }}]?.y1 || 0" r="5" fill="#FFFFFF" :stroke="connectors[{{ $i }}]?.stroke || '#2563eb'" class="led-connector-dot" />
                            <circle :cx="connectors[{{ $i }}]?.x2 || 0" :cy="connectors[{{ $i }}]?.y2 || 0" r="5" fill="#FFFFFF" :stroke="connectors[{{ $i }}]?.stroke || '#2563eb'" class="led-connector-dot" />
                        </g>
                    @endfor

                    <!-- Live Animated Drag Beam -->
                    <g x-show="Boolean(liveDragLine)">
                        <path
                            :d="liveDragLine?.d || ''"
                            fill="none"
                            :stroke="liveDragLine?.stroke || '#0284c7'"
                            stroke-linecap="round"
                            stroke-opacity="0.2"
                            class="led-connector-drag-glow"
                        />
                        <path
                            :d="liveDragLine?.d || ''"
                            fill="none"
                            :stroke="liveDragLine?.stroke || '#0284c7'"
                            stroke-linecap="round"
                            stroke-dasharray="8 6"
                            class="drag-beam-flow led-connector-drag-main"
                        />
                        <circle :cx="liveDragLine?.x1 || 0" :cy="liveDragLine?.y1 || 0" r="5" :fill="liveDragLine?.stroke || '#0284c7'" class="led-connector-dot" />
                        <circle :cx="liveDragLine?.x2 || 0" :cy="liveDragLine?.y2 || 0" r="6" fill="#FFFFFF" :stroke="liveDragLine?.stroke || '#0284c7'" class="led-connector-dot" />
                    </g>
                </svg>

                <!-- Left Panel: Pharmaceutical Products (Svizzera Magenta-Pink Header) -->
                <section
                    aria-labelledby="products-heading"
                    class="flex min-h-0 flex-col overflow-hidden rounded-2xl border-2 border-b-4 border-white/95 border-b-[#a3238e]/25 bg-white/86 shadow-xl shadow-[#a3238e]/8 backdrop-blur-md sm:rounded-3xl lg:rounded-l-[2.5rem] lg:rounded-r-none"
                >
                    <!-- Mirrored Navy-Plum Arcade Panel Header (Meets Right Panel Seamlessly) -->
                    <div class="relative flex shrink-0 select-none items-center justify-between overflow-hidden bg-gradient-to-r from-[#02437a] via-[#a3238e] to-[#871b76] px-3.5 py-1.5 text-white sm:px-4 sm:py-2.5 lg:pl-7 lg:pr-5 2xl:pl-8 2xl:pr-6 2xl:py-3">
                        <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-white/40"></div>
                        <div class="flex items-center gap-2 2xl:gap-2.5">
                            <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-white/20 backdrop-blur-xs sm:h-7 sm:w-7">
                                <svg class="h-4 w-4 -rotate-45 drop-shadow-xs sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <rect x="7" y="2.5" width="10" height="19" rx="5" fill="white" />
                                    <path d="M7 12h10v4.5a5 5 0 0 1-10 0V12Z" fill="#FBCFE8" />
                                </svg>
                            </span>
                            <h2 id="products-heading" class="font-display text-xs font-normal tracking-wide text-white sm:text-base lg:text-lg 2xl:text-xl">
                                Pharmaceutical Products
                            </h2>
                        </div>
                        <span class="font-mono rounded-full bg-white/20 px-2.5 py-0.5 text-[11px] font-normal text-white ring-1 ring-white/30 backdrop-blur-xs sm:text-xs 2xl:px-3.5 2xl:text-sm" x-text="`${totalPairs} BRANDS`"></span>
                    </div>

                    <!-- Recessed Game Tray with Dynamic Tactile Tile Cards -->
                    <div
                        class="flex min-h-0 flex-1 flex-col gap-1 bg-gradient-to-br from-[#02437a]/[0.05] via-[#a3238e]/[0.04] to-white/40 p-1 sm:gap-2 sm:p-2.5 lg:grid lg:pr-0 2xl:gap-2.5 2xl:py-3 2xl:pl-3 2xl:pr-0"
                        :class="{
                            'lg:grid-rows-3': totalPairs === 3,
                            'lg:grid-rows-4': totalPairs === 4,
                            'lg:grid-rows-5': totalPairs === 5,
                            'lg:grid-rows-6': totalPairs === 6,
                        }"
                    >
                        <template x-for="item in products" :key="item.id">
                            <button
                                type="button"
                                :data-product-id="item.id"
                                data-drop-type="product"
                                :data-drop-id="item.id"
                                :disabled="isMatched(item.id)"
                                :aria-pressed="selectedProductId === item.id"
                                :aria-label="`Product: ${item.product}${isMatched(item.id) ? ' (Matched)' : ''}`"
                                @pointerdown="onPointerDown('product', item, $event)"
                                @click="selectProduct(item.id)"
                                class="capsule-3d group relative flex min-h-0 flex-1 w-full touch-none select-none items-center justify-between gap-2 overflow-hidden rounded-l-full rounded-r-none border pl-3.5 pr-2.5 py-0.5 text-left transition-all duration-150 focus-visible:z-10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#a3238e] sm:border-2 sm:pl-5 sm:pr-4 sm:py-1.5 2xl:pl-6 2xl:pr-5 2xl:py-2"
                                :class="[
                                    isMatched(item.id)
                                        ? `card-matched-shine cursor-default ${getPairCardClass(item.id)}`
                                        : isWrongProduct(item.id)
                                            ? 'animate-card-shake border-red-500 bg-red-50 text-red-900'
                                            : isDraggingCard('product', item.id)
                                                ? 'opacity-40 scale-[0.98] border-[#a3238e]/45 bg-[#a3238e]/8'
                                                : selectedProductId === item.id
                                                    ? 'border-[#a3238e] bg-[#a3238e]/8 ring-2 ring-[#a3238e]/35 -translate-y-0.5'
                                                    : isDropTarget('product', item.id)
                                                        ? 'border-[#a3238e] bg-[#a3238e]/10 ring-2 ring-[#a3238e]/40 scale-[1.015]'
                                                        : 'cursor-pharma-grab border-slate-200/95 bg-white hover:-translate-y-0.5 hover:border-[#a3238e]/50',
                                    justMatchedId === item.id ? 'animate-match-pop' : ''
                                ]"
                            >
                                <div class="flex min-w-0 flex-1 items-center gap-2 sm:gap-3">
                                    <!-- 6-dot Drag Grip -->
                                    <svg class="h-3 w-2 shrink-0 text-slate-300 transition-colors group-hover:text-[#a3238e]/60 sm:h-4 sm:w-3" viewBox="0 0 12 18" fill="currentColor" aria-hidden="true">
                                        <circle cx="3" cy="3.5" r="1.3" />
                                        <circle cx="9" cy="3.5" r="1.3" />
                                        <circle cx="3" cy="9" r="1.3" />
                                        <circle cx="9" cy="9" r="1.3" />
                                        <circle cx="3" cy="14.5" r="1.3" />
                                        <circle cx="9" cy="14.5" r="1.3" />
                                    </svg>

                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center">
                                            <img
                                                :src="getBrandLogoUrl(item)"
                                                :alt="item.product"
                                                draggable="false"
                                                class="pointer-events-none h-5.5 w-auto max-w-[180px] select-none object-contain object-left sm:h-7 sm:max-w-[225px] lg:h-7.5 lg:max-w-[240px] xl:h-8.5 xl:max-w-[265px] 2xl:h-9.5 2xl:max-w-[18.5rem]"
                                            />
                                        </div>
                                    </div>
                                </div>

                                <!-- Right Connector Node / Pair Medal Badge -->
                                <div class="flex shrink-0 items-center">
                                    <template x-if="isMatched(item.id)">
                                        <span
                                            class="font-display inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-normal shadow-xs sm:px-2.5 sm:text-[11px]"
                                            :class="getPairBadgeClass(item.id)"
                                        >
                                            <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                            <span x-text="`#${getPairIndex(item.id) + 1}`"></span>
                                        </span>
                                    </template>
                                    <template x-if="!isMatched(item.id)">
                                        <span
                                            class="h-3.5 w-3.5 rounded-full border-2 transition-all sm:h-4 sm:w-4"
                                            :class="selectedProductId === item.id
                                                ? 'border-[#a3238e] bg-[#a3238e] ring-4 ring-[#a3238e]/35 scale-110'
                                                : 'border-slate-300 bg-white group-hover:border-[#a3238e] group-hover:bg-[#a3238e]/10'"
                                            aria-hidden="true"
                                        ></span>
                                    </template>
                                </div>
                            </button>
                        </template>
                    </div>
                </section>

                <!-- Right Panel: Key USPs & Clinical Benefits -->
                <section
                    aria-labelledby="usps-heading"
                    class="flex min-h-0 flex-col overflow-hidden rounded-2xl border-2 border-b-4 border-white/95 border-b-[#a3238e]/25 bg-white/86 shadow-xl shadow-[#a3238e]/8 backdrop-blur-md sm:rounded-3xl lg:rounded-r-[2.5rem] lg:rounded-l-none"
                >
                    <!-- Matching Plum-Navy Arcade Panel Header (Minor Gradient Variation) -->
                    <div class="relative flex shrink-0 select-none items-center justify-between overflow-hidden bg-gradient-to-r from-[#871b76] via-[#a3238e] to-[#02437a] px-3.5 py-1.5 text-white sm:px-4 sm:py-2.5 lg:pl-5 lg:pr-7 2xl:pl-6 2xl:pr-8 2xl:py-3">
                        <div class="pointer-events-none absolute inset-x-0 top-0 h-px bg-white/40"></div>
                        <div class="flex items-center gap-2 2xl:gap-2.5">
                            <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-white/20 backdrop-blur-xs sm:h-7 sm:w-7">
                                <svg class="h-4 w-4 drop-shadow-xs sm:h-5 sm:w-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <path d="M12 2.5l2.8 5.7 6.3.9-4.5 4.4 1.1 6.2L12 16.8l-5.7 2.9 1.1-6.2-4.5-4.4 6.3-.9L12 2.5Z" fill="#FFFFFF" stroke="#FFFFFF" stroke-width="1.2" stroke-linejoin="round" />
                                </svg>
                            </span>
                            <h2 id="usps-heading" class="font-display text-xs font-normal tracking-wide text-white sm:text-base lg:text-lg 2xl:text-xl">
                                Key USPs &amp; Clinical Benefits
                            </h2>
                        </div>
                        <span class="font-mono rounded-full bg-white/20 px-2.5 py-0.5 text-[11px] font-normal text-white ring-1 ring-white/30 backdrop-blur-xs sm:text-xs 2xl:px-3.5 2xl:text-sm" x-text="`${totalPairs} USPS`"></span>
                    </div>

                    <!-- Recessed Game Tray with Dynamic Tactile Tile Cards -->
                    <div
                        class="flex min-h-0 flex-1 flex-col gap-1 bg-gradient-to-bl from-[#02437a]/[0.05] via-[#a3238e]/[0.04] to-white/40 p-1 sm:gap-2 sm:p-2.5 lg:grid lg:pl-0 2xl:gap-2.5 2xl:py-3 2xl:pr-3 2xl:pl-0"
                        :class="{
                            'lg:grid-rows-3': totalPairs === 3,
                            'lg:grid-rows-4': totalPairs === 4,
                            'lg:grid-rows-5': totalPairs === 5,
                            'lg:grid-rows-6': totalPairs === 6,
                        }"
                    >
                        <template x-for="item in usps" :key="item.id">
                            <button
                                type="button"
                                :data-usp-id="item.id"
                                data-drop-type="usp"
                                :data-drop-id="item.id"
                                :disabled="isMatched(item.id)"
                                :aria-pressed="selectedUspId === item.id"
                                :aria-label="`USP: ${item.usp}${isMatched(item.id) ? ' (Matched)' : ''}`"
                                @click="selectUsp(item.id)"
                                class="capsule-3d group relative flex min-h-0 flex-1 w-full touch-none select-none items-center justify-between gap-2 overflow-hidden rounded-r-full rounded-l-none border pl-2.5 pr-4 py-1 text-left transition-all duration-150 focus-visible:z-10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#18a896] sm:border-2 sm:pl-4 sm:pr-6 sm:py-1.5 2xl:pl-5 2xl:pr-7 2xl:py-2"
                                :class="[
                                    isMatched(item.id)
                                        ? `card-matched-shine cursor-default ${getPairCardClass(item.id)}`
                                        : isWrongUsp(item.id)
                                            ? 'animate-card-shake border-red-500 bg-red-50 text-red-900'
                                            : isDropTarget('usp', item.id)
                                                ? 'border-[#02437a] bg-[#eef5fb] ring-2 ring-[#18a896]/45 scale-[1.015]'
                                                : selectedProductId !== null
                                                    ? 'cursor-pointer border-slate-200/95 bg-white hover:-translate-y-0.5 hover:border-[#18a896]/55'
                                                    : 'cursor-default border-slate-200/95 bg-white',
                                    justMatchedId === item.id ? 'animate-match-pop' : ''
                                ]"
                            >
                                <div class="flex min-w-0 items-center gap-2 sm:gap-3">
                                    <span
                                        class="h-3.5 w-3.5 shrink-0 rounded-full border-2 transition-all sm:h-4 sm:w-4"
                                        :class="isMatched(item.id)
                                            ? getPairDotClass(item.id)
                                            : selectedUspId === item.id
                                                ? 'border-[#18a896] bg-[#18a896] ring-4 ring-[#18a896]/30 scale-110'
                                                : 'border-slate-300 bg-white group-hover:border-[#18a896] group-hover:bg-[#18a896]/10'"
                                        aria-hidden="true"
                                    ></span>
                                    <p class="line-clamp-2 text-[11px] leading-tight font-medium text-slate-800 sm:text-[15px] sm:leading-snug lg:text-[16.5px] xl:text-[18px] 2xl:text-xl min-[1800px]:text-[1.375rem]" x-text="item.usp"></p>
                                </div>

                                <template x-if="isMatched(item.id)">
                                    <div class="flex shrink-0 items-center gap-1.5">
                                        <span
                                            class="font-display hidden max-w-[115px] truncate rounded-full bg-white/85 px-2 py-0.5 text-[11px] font-normal text-slate-700 ring-1 ring-slate-200/80 sm:inline-flex lg:hidden"
                                            x-text="getMatchedProductName(item.id)"
                                        ></span>
                                        <span
                                            class="font-display inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-normal shadow-xs sm:px-2.5 sm:text-[11px]"
                                            :class="getPairBadgeClass(item.id)"
                                        >
                                            <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                            <span x-text="`#${getPairIndex(item.id) + 1}`"></span>
                                        </span>
                                    </div>
                                </template>
                            </button>
                        </template>
                    </div>
                </section>
            </main>

            <!-- Floating Tactile Drag Ghost Preview -->
            <div
                x-show="pointerDrag.active"
                aria-hidden="true"
                class="capsule-3d pointer-events-none fixed left-0 top-0 z-50 max-w-[17rem] overflow-hidden border-2 border-b-[5px] py-2 shadow-2xl backdrop-blur-md will-change-transform sm:max-w-xs"
                :class="pointerDrag.type === 'product'
                    ? 'rounded-l-full rounded-r-none pl-4 pr-5 border-[#a3238e] border-b-[#781668] bg-white/95 text-slate-900 shadow-[#a3238e]/25'
                    : 'rounded-r-full rounded-l-none pl-4 pr-5 border-[#18a896] border-b-[#0e7568] bg-gradient-to-b from-white to-[#eefaf8] text-slate-900 shadow-[#18a896]/25'"
                :style="`transform: translate3d(${pointerDrag.x}px, ${pointerDrag.y}px, 0) translate(-50%, -120%) rotate(1.5deg);`"
            >
                <div class="flex items-center gap-2.5">
                    <template x-if="pointerDrag.type === 'product'">
                        <div class="min-w-0">
                            <img
                                :src="pointerDrag.logoUrl"
                                :alt="pointerDrag.label"
                                draggable="false"
                                class="h-6.5 w-auto max-w-[11.5rem] object-contain object-left sm:h-7.5 sm:max-w-[14rem]"
                            />
                        </div>
                    </template>
                    <template x-if="pointerDrag.type === 'usp'">
                        <div class="flex items-center gap-2">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-[#18a896]/10 text-[#18a896] ring-1 ring-[#18a896]/25">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 2.5l2.8 5.7 6.3.9-4.5 4.4 1.1 6.2L12 16.8l-5.7 2.9 1.1-6.2-4.5-4.4 6.3-.9L12 2.5Z" />
                                </svg>
                            </span>
                            <span class="font-display line-clamp-2 text-xs font-normal sm:text-sm" x-text="pointerDrag.label"></span>
                        </div>
                    </template>
                </div>
            </div>

            <!-- How to Play Animated Demo Modal (auto-plays & auto-closes) -->
            <div
                x-show="showHowToPlay"
                x-transition.opacity.duration.200ms
                role="dialog"
                aria-modal="true"
                aria-labelledby="howtoplay-title"
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-xs"
            >
                <div
                    x-show="showHowToPlay"
                    x-transition:enter="transition ease-out duration-250"
                    x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    class="relative flex max-h-[92dvh] w-full max-w-3xl flex-col overflow-hidden rounded-[2rem] border-2 border-white/90 bg-white shadow-2xl 2xl:max-w-4xl"
                >
                    <!-- Header -->
                    <div class="flex items-center justify-between bg-gradient-to-r from-[#a3238e]/95 via-[#02437a]/90 to-[#18a896] px-6 py-4 text-white sm:px-8 sm:py-5">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/20 backdrop-blur-xs">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9.5" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.8 9.2a2.4 2.4 0 0 1 4.6.8c0 1.6-2.4 2-2.4 3.4m0 3.1h.01" />
                                </svg>
                            </span>
                            <div>
                                <h2 id="howtoplay-title" class="font-display text-xl font-normal sm:text-2xl">How to Play</h2>
                                <p class="text-xs text-white/85 sm:text-sm">Watch the quick auto-demo (closes automatically)</p>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="closeHowToPlay()"
                            aria-label="Close how to play"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-white/20 text-white transition hover:bg-white/30 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Animated Interactive 4-Pair Demo Stage -->
                    <div class="min-h-0 flex-1 overflow-y-auto p-4 sm:p-7">
                        <div x-ref="demoStage" class="relative overflow-hidden rounded-2xl border-2 border-[#a3238e]/20 bg-gradient-to-br from-[#f8eff7]/80 via-white to-[#eefaf8]/80 px-3 pb-4 pt-9 sm:px-6 sm:pb-6 sm:pt-11">
                            <!-- Center SVG Diagonal Connector (Row 1 Left Edge -> Row 3 Right Edge) -->
                            <svg class="pointer-events-none absolute inset-0 z-10 h-full w-full overflow-visible" aria-hidden="true">
                                <g x-show="demoPhase === 'dragging' && demoDragLine.d">
                                    <path
                                        :d="demoDragLine.d"
                                        fill="none"
                                        stroke="#a3238e"
                                        stroke-width="6"
                                        stroke-linecap="round"
                                        stroke-opacity="0.18"
                                    />
                                    <path
                                        :d="demoDragLine.d"
                                        fill="none"
                                        stroke="#a3238e"
                                        stroke-width="3.5"
                                        stroke-linecap="round"
                                        stroke-dasharray="8 6"
                                        class="drag-beam-flow"
                                    />
                                    <circle :cx="demoDragLine.x1" :cy="demoDragLine.y1" r="4.5" fill="#a3238e" />
                                    <circle :cx="demoDragLine.x2" :cy="demoDragLine.y2" r="5" fill="#FFFFFF" stroke="#a3238e" stroke-width="2.5" />
                                </g>
                                <g x-show="demoPhase === 'matched' && demoLine.d">
                                    <path
                                        :d="demoLine.d"
                                        fill="none"
                                        stroke="#a3238e"
                                        stroke-width="7"
                                        stroke-linecap="round"
                                        stroke-opacity="0.18"
                                    />
                                    <path
                                        :d="demoLine.d"
                                        fill="none"
                                        stroke="#a3238e"
                                        stroke-width="4"
                                        stroke-linecap="round"
                                        class="connector-draw"
                                    />
                                    <circle :cx="demoLine.x1" :cy="demoLine.y1" r="4.5" fill="#FFFFFF" stroke="#a3238e" stroke-width="2.5" />
                                    <circle :cx="demoLine.x2" :cy="demoLine.y2" r="4.5" fill="#FFFFFF" stroke="#a3238e" stroke-width="2.5" />
                                </g>
                            </svg>

                            <div class="relative grid grid-cols-2 items-stretch gap-3 sm:gap-10">
                                <!-- Left Column: 4 Sample Products -->
                                <div class="flex flex-col gap-2.5 sm:gap-3">
                                    <!-- Row 1: Doxinate 24 (Active Demo Item) -->
                                    <div
                                        x-ref="demoSource"
                                        class="capsule-3d relative flex min-h-[48px] items-center justify-between gap-2 overflow-hidden rounded-l-full rounded-r-none border-2 border-b-4 py-2 pl-3 pr-2.5 transition-all duration-300 sm:h-15 sm:pl-5 sm:pr-4"
                                        :class="{
                                            'border-slate-200 border-b-slate-300 bg-gradient-to-b from-white to-slate-100': demoPhase === 'idle',
                                            'border-[#a3238e] border-b-[#781668] bg-gradient-to-b from-[#f8eff7] to-[#a3238e]/15 ring-2 ring-[#a3238e]/40 -translate-y-0.5': demoPhase === 'grabbing',
                                            'opacity-40 scale-[0.97] border-[#a3238e]/40 border-b-[#a3238e]/60 bg-[#f8eff7]': demoPhase === 'dragging',
                                            'card-matched-shine animate-match-pop border-[#02437a]/60 border-b-[#02437a] bg-gradient-to-r from-[#eef5fb] via-[#eefaf8] to-white': demoPhase === 'matched',
                                        }"
                                    >
                                        <div class="min-w-0 flex-1">
                                            <img src="{{ asset('images/brands/doxinate-24.png') }}" alt="Doxinate 24" draggable="false" class="h-5 w-auto max-w-[8.5rem] object-contain object-left sm:h-6 sm:max-w-[10.5rem]" />
                                        </div>
                                        <span
                                            x-show="demoPhase !== 'matched'"
                                            class="h-3 w-3 shrink-0 rounded-full border-2 sm:h-3.5 sm:w-3.5"
                                            :class="demoPhase === 'grabbing' ? 'border-[#a3238e] bg-[#a3238e]' : 'border-slate-300 bg-white'"
                                        ></span>
                                        <span
                                            x-show="demoPhase === 'matched'"
                                            class="font-display inline-flex shrink-0 items-center gap-1 rounded-full bg-[#a3238e] px-2 py-0.5 text-[10px] font-normal text-white sm:text-xs"
                                        >
                                            ✓ #1
                                        </span>
                                    </div>

                                    <!-- Row 2: Elferri XT -->
                                    <div class="capsule-3d flex min-h-[48px] items-center justify-between gap-2 rounded-l-full rounded-r-none border-2 border-b-4 border-slate-200 border-b-slate-300 bg-gradient-to-b from-white to-slate-100 py-2 pl-3 pr-2.5 sm:h-15 sm:pl-5 sm:pr-4">
                                        <div class="min-w-0 flex-1">
                                            <img src="{{ asset('images/brands/elferri-xt.png') }}" alt="Elferri XT" draggable="false" class="h-5 w-auto max-w-[8.5rem] object-contain object-left sm:h-6 sm:max-w-[10.5rem]" />
                                        </div>
                                        <span class="h-3 w-3 shrink-0 rounded-full border-2 border-slate-300 bg-white sm:h-3.5 sm:w-3.5"></span>
                                    </div>

                                    <!-- Row 3: Lactoflow -->
                                    <div class="capsule-3d flex min-h-[48px] items-center justify-between gap-2 rounded-l-full rounded-r-none border-2 border-b-4 border-slate-200 border-b-slate-300 bg-gradient-to-b from-white to-slate-100 py-2 pl-3 pr-2.5 sm:h-15 sm:pl-5 sm:pr-4">
                                        <div class="min-w-0 flex-1">
                                            <img src="{{ asset('images/brands/lactoflow.png') }}" alt="Lactoflow" draggable="false" class="h-5 w-auto max-w-[8.5rem] object-contain object-left sm:h-6 sm:max-w-[10.5rem]" />
                                        </div>
                                        <span class="h-3 w-3 shrink-0 rounded-full border-2 border-slate-300 bg-white sm:h-3.5 sm:w-3.5"></span>
                                    </div>

                                    <!-- Row 4: Femarelle -->
                                    <div class="capsule-3d flex min-h-[48px] items-center justify-between gap-2 rounded-l-full rounded-r-none border-2 border-b-4 border-slate-200 border-b-slate-300 bg-gradient-to-b from-white to-slate-100 py-2 pl-3 pr-2.5 sm:h-15 sm:pl-5 sm:pr-4">
                                        <div class="min-w-0 flex-1">
                                            <img src="{{ asset('images/brands/femarelle.png') }}" alt="Femarelle" draggable="false" class="h-5 w-auto max-w-[8.5rem] object-contain object-left sm:h-6 sm:max-w-[10.5rem]" />
                                        </div>
                                        <span class="h-3 w-3 shrink-0 rounded-full border-2 border-slate-300 bg-white sm:h-3.5 sm:w-3.5"></span>
                                    </div>
                                </div>

                                <!-- Right Column: 4 Sample USPs (Shuffled) -->
                                <div class="flex flex-col gap-2.5 sm:gap-3">
                                    <!-- Row 1 -->
                                    <div class="capsule-3d flex min-h-[48px] items-center gap-2 rounded-r-full rounded-l-none border-2 border-b-4 border-slate-200 border-b-slate-300 bg-gradient-to-b from-white to-slate-100 py-2 pl-3 pr-3.5 sm:h-15 sm:pl-4 sm:pr-5">
                                        <span class="h-3 w-3 shrink-0 rounded-full border-2 border-slate-300 bg-white sm:h-3.5 sm:w-3.5"></span>
                                        <span class="line-clamp-2 text-[11px] leading-snug font-normal text-slate-800 sm:text-[13px] md:text-sm">Armed with liposomal technology</span>
                                    </div>

                                    <!-- Row 2 -->
                                    <div class="capsule-3d flex min-h-[48px] items-center gap-2 rounded-r-full rounded-l-none border-2 border-b-4 border-slate-200 border-b-slate-300 bg-gradient-to-b from-white to-slate-100 py-2 pl-3 pr-3.5 sm:h-15 sm:pl-4 sm:pr-5">
                                        <span class="h-3 w-3 shrink-0 rounded-full border-2 border-slate-300 bg-white sm:h-3.5 sm:w-3.5"></span>
                                        <span class="line-clamp-2 text-[11px] leading-snug font-normal text-slate-800 sm:text-[13px] md:text-sm">The only PhytoSERM brand with DT56a</span>
                                    </div>

                                    <!-- Row 3: Matching USP Target -->
                                    <div
                                        x-ref="demoTarget"
                                        class="capsule-3d relative flex min-h-[48px] items-center justify-between gap-1.5 rounded-r-full rounded-l-none border-2 border-b-4 py-2 pl-3 pr-3.5 transition-all duration-300 sm:h-15 sm:pl-4 sm:pr-5"
                                        :class="{
                                            'border-slate-200 border-b-slate-300 bg-gradient-to-b from-white to-slate-100': demoPhase === 'idle' || demoPhase === 'grabbing',
                                            'border-[#18a896] border-b-[#0e7568] bg-gradient-to-b from-[#eefaf8] to-[#18a896]/20 ring-2 ring-[#18a896]/45 scale-[1.03]': demoPhase === 'dragging',
                                            'card-matched-shine animate-match-pop border-[#02437a]/60 border-b-[#02437a] bg-gradient-to-r from-[#eef5fb] via-[#eefaf8] to-white': demoPhase === 'matched',
                                        }"
                                    >
                                        <div class="flex min-w-0 items-center gap-2">
                                            <span
                                                class="h-3 w-3 shrink-0 rounded-full border-2 sm:h-3.5 sm:w-3.5"
                                                :class="demoPhase === 'matched' ? 'border-[#02437a] bg-[#02437a]' : 'border-slate-300 bg-white'"
                                            ></span>
                                            <span class="line-clamp-2 text-[11px] leading-snug font-normal text-slate-800 sm:text-[13px] md:text-sm">
                                                Instant release &amp; action in NVP
                                            </span>
                                        </div>
                                        <span
                                            x-show="demoPhase === 'matched'"
                                            class="font-display inline-flex shrink-0 items-center gap-1 rounded-full bg-[#a3238e] px-2 py-0.5 text-[10px] font-normal text-white sm:text-xs"
                                        >
                                            ✓ #1
                                        </span>
                                    </div>

                                    <!-- Row 4 -->
                                    <div class="capsule-3d flex min-h-[48px] items-center gap-2 rounded-r-full rounded-l-none border-2 border-b-4 border-slate-200 border-b-slate-300 bg-gradient-to-b from-white to-slate-100 py-2 pl-3 pr-3.5 sm:h-15 sm:pl-4 sm:pr-5">
                                        <span class="h-3 w-3 shrink-0 rounded-full border-2 border-slate-300 bg-white sm:h-3.5 sm:w-3.5"></span>
                                        <span class="line-clamp-2 text-[11px] leading-snug font-normal text-slate-800 sm:text-[13px] md:text-sm">Instant milk sufficiency</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Animated Floating Capsule + Hand Cursor Gliding Diagonally (Row 1 Left Edge -> Row 3 Right Edge) -->
                            <div
                                class="pointer-events-none absolute z-20 transition-opacity duration-200"
                                :style="`left: ${demoCursor.x}px; top: ${demoCursor.y}px;`"
                                :class="{
                                    'opacity-0 -translate-y-1/2 scale-90': demoPhase === 'idle',
                                    'opacity-100 -translate-y-1/2 scale-100': demoPhase === 'grabbing',
                                    'opacity-100 -translate-y-1/2 scale-105': demoPhase === 'dragging',
                                    'opacity-0 -translate-y-1/2 scale-95': demoPhase === 'matched',
                                }"
                            >
                                <div class="capsule-3d -translate-x-1/2 -translate-y-3 rotate-2 rounded-l-full rounded-r-none border-2 border-b-4 border-[#a3238e] border-b-[#781668] bg-white px-3.5 py-1.5 shadow-xl shadow-[#a3238e]/25">
                                    <img src="{{ asset('images/brands/doxinate-24.png') }}" alt="Doxinate 24" draggable="false" class="h-4 w-auto max-w-[7.5rem] object-contain sm:h-5" />
                                </div>
                                <div class="-mt-1 flex justify-center">
                                    <svg class="h-7 w-7 text-slate-800 drop-shadow-md" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                        <path d="M9 11.5V4.5a1.5 1.5 0 0 1 3 0v5h1.2a1.5 1.5 0 0 1 1.5 1.5v.5h1.1a1.5 1.5 0 0 1 1.5 1.5v.7h.7a1.5 1.5 0 0 1 1.5 1.5v2.3a5.5 5.5 0 0 1-5.5 5.5H12a5.5 5.5 0 0 1-5.2-3.7l-1.6-4.4a1.4 1.4 0 0 1 2.5-1.2L9 15.5v-4Z" />
                                    </svg>
                                </div>
                            </div>

                            <!-- +100 Match Burst -->
                            <div
                                x-show="demoPhase === 'matched'"
                                x-transition:enter="transition ease-out duration-250"
                                x-transition:enter-start="opacity-0 scale-75 translate-y-2"
                                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                class="pointer-events-none absolute left-1/2 top-2 z-30 -translate-x-1/2"
                            >
                                <span class="font-mono rounded-full bg-[#18a896] px-3.5 py-1 text-xs font-normal text-white shadow-lg ring-2 ring-white sm:text-sm">
                                    +100 pts Matched!
                                </span>
                            </div>
                        </div>

                        <!-- Step Labels -->
                        <div class="mt-4 grid grid-cols-3 gap-2.5 text-center text-xs font-normal sm:text-sm">
                            <div
                                class="rounded-xl px-2 py-2.5 transition-colors"
                                :class="demoPhase === 'grabbing' ? 'bg-[#f8eff7] text-[#a3238e] ring-1 ring-[#a3238e]/25' : 'bg-slate-50 text-slate-500'"
                            >
                                1. Grab or Tap Product
                            </div>
                            <div
                                class="rounded-xl px-2 py-2.5 transition-colors"
                                :class="demoPhase === 'dragging' ? 'bg-[#eef5fb] text-[#02437a] ring-1 ring-[#02437a]/25' : 'bg-slate-50 text-slate-500'"
                            >
                                2. Drag to Matching USP
                            </div>
                            <div
                                class="rounded-xl px-2 py-2.5 transition-colors"
                                :class="demoPhase === 'matched' ? 'bg-[#eefaf8] text-[#0e7568] ring-1 ring-[#18a896]/30' : 'bg-slate-50 text-slate-500'"
                            >
                                3. Joint &amp; Score Points!
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Completion Modal with Rank Shield & Vector Confetti -->
            <div
                x-show="showCompletionModal"
                x-transition.opacity.duration.200ms
                role="dialog"
                aria-modal="true"
                aria-labelledby="completion-title"
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-xs"
            >
                <div
                    x-show="showCompletionModal"
                    x-transition:enter="transition ease-out duration-250"
                    x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    class="flex max-h-[92dvh] w-full max-w-2xl flex-col overflow-hidden rounded-[2rem] border-2 border-white/90 bg-white shadow-2xl 2xl:max-w-3xl"
                >
                    <div class="relative shrink-0 overflow-hidden bg-gradient-to-r from-[#a3238e]/95 via-[#02437a]/90 to-[#18a896] px-6 py-5 text-white sm:px-8 sm:py-6">
                        <!-- Celebratory Vector Confetti -->
                        <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
                            <span class="animate-confetti absolute left-[8%] top-0 h-2.5 w-2.5 rounded-sm bg-white/90" style="animation-delay: 0s;"></span>
                            <span class="animate-confetti absolute left-[22%] top-0 h-2 w-2 rounded-full bg-[#a3238e]/60" style="animation-delay: 0.3s;"></span>
                            <span class="animate-confetti absolute left-[38%] top-0 h-2.5 w-1.5 rounded-full bg-white/90" style="animation-delay: 0.55s;"></span>
                            <span class="animate-confetti absolute left-[54%] top-0 h-2.5 w-2.5 rounded-sm bg-[#18a896]/80" style="animation-delay: 0.75s;"></span>
                            <span class="animate-confetti absolute left-[72%] top-0 h-2 w-2 rounded-full bg-[#02437a]/70" style="animation-delay: 0.18s;"></span>
                            <span class="animate-confetti absolute left-[88%] top-0 h-2.5 w-2.5 rounded-sm bg-white/80" style="animation-delay: 0.45s;"></span>
                        </div>

                        <div class="relative">
                            <p class="font-mono text-xs font-normal tracking-widest text-white/80 uppercase">Challenge Cleared</p>
                            <h2 id="completion-title" class="font-display mt-0.5 text-2xl font-normal sm:text-3xl" x-text="rankInfo.title"></h2>
                            <p class="mt-1 text-xs text-white/90 sm:text-base">
                                All <span x-text="totalPairs"></span> pharmaceutical pairs matched!
                            </p>
                        </div>
                    </div>

                    <div class="flex min-h-0 flex-1 flex-col p-5 sm:p-7">
                        <div class="grid shrink-0 grid-cols-2 gap-2 text-center sm:gap-3.5">
                            <div class="rounded-2xl border-2 border-b-4 border-[#02437a]/15 border-b-[#02437a]/30 bg-[#eef5fb] p-2.5 sm:p-3.5">
                                <p class="text-[10px] font-normal tracking-wider text-slate-500 uppercase sm:text-xs">Score</p>
                                <p class="font-mono tabular-nums mt-1 text-lg font-normal text-[#02437a] sm:text-2xl" x-text="score"></p>
                            </div>
                            <div class="rounded-2xl border-2 border-b-4 border-[#18a896]/20 border-b-[#18a896]/35 bg-[#eefaf8] p-2.5 sm:p-3.5">
                                <p class="text-[10px] font-normal tracking-wider text-slate-500 uppercase sm:text-xs">Time</p>
                                <p class="font-mono tabular-nums mt-1 text-lg font-normal text-[#18a896] sm:text-2xl" x-text="formattedTime"></p>
                            </div>
                        </div>

                        <div class="mt-5 min-h-0 flex-1 space-y-2.5 overflow-y-auto pr-1">
                            <template x-for="pair in pairs" :key="pair.id">
                                <div class="flex flex-col gap-1 rounded-xl border border-[#18a896]/25 bg-[#eefaf8]/70 px-4 py-2.5 text-sm sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                                    <div class="min-w-0 sm:max-w-[46%]">
                                        <img
                                            :src="getBrandLogoUrl(pair)"
                                            :alt="pair.product"
                                            draggable="false"
                                            class="h-5.5 w-auto max-w-[10.5rem] object-contain object-left sm:h-6"
                                        />
                                    </div>
                                    <span class="text-xs font-medium text-slate-700 sm:text-right sm:text-sm" x-text="pair.usp"></span>
                                </div>
                            </template>
                        </div>

                        <div class="mt-6 flex shrink-0 flex-col-reverse gap-2.5 sm:flex-row sm:items-center sm:justify-end">
                            <a
                                href="{{ route('doctors.create') }}"
                                class="font-display inline-flex min-h-[3.125rem] w-full items-center justify-center gap-2 rounded-2xl border-2 border-b-4 border-[#02437a]/25 border-b-[#02437a]/40 bg-white px-6 py-3 text-sm font-normal text-[#02437a] shadow-sm transition hover:-translate-y-0.5 hover:bg-[#eef5fb] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#02437a] active:translate-y-0.5 active:border-b-2 sm:w-auto sm:text-base"
                            >
                                Back to Home
                            </a>
                            <button
                                type="button"
                                @click="resetGame(true)"
                                class="btn-arcade-shine font-display relative inline-flex min-h-[3.125rem] w-full items-center justify-center gap-2 overflow-hidden rounded-2xl border-b-4 border-[#781668] bg-gradient-to-r from-[#a3238e] via-[#b834a2] to-[#c94bb4] px-9 py-3 text-sm font-normal tracking-wide text-white shadow-lg shadow-[#a3238e]/25 transition hover:-translate-y-0.5 hover:brightness-105 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#a3238e] focus-visible:ring-offset-2 active:translate-y-0.5 active:border-b-2 sm:w-auto sm:text-base"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12a9 9 0 1 0 3-6.7L3 8m0-5v5h5" />
                                </svg>
                                Play Again
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </body>
</html>