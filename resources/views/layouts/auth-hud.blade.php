<!DOCTYPE html>
<html lang="id" class="dark h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Autentikasi') · Pertidaksamaan &amp; Harga Mutlak</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo.jpg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative min-h-full overflow-x-hidden">
    <!-- Atmospheric Ambient Blurred Orbs & Particle Field -->
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
        <div class="animate-orb-slow absolute -top-36 left-1/4 h-[460px] w-[520px] rounded-full bg-blue-600/20 blur-[130px] dark:bg-blue-600/25"></div>
        <div class="animate-orb-reverse absolute top-1/3 -right-24 h-[400px] w-[400px] rounded-full bg-cyan-500/15 blur-[130px] dark:bg-cyan-500/18"></div>
        <div class="animate-orb-slow absolute -bottom-32 -left-24 h-[380px] w-[420px] rounded-full bg-rose-500/12 blur-[130px] dark:bg-rose-500/15"></div>
        <canvas id="ambient-particles" class="absolute inset-0 h-full w-full"></canvas>
    </div>

    <div class="mx-auto flex min-h-screen w-full max-w-6xl flex-col justify-between p-4 sm:p-6">
        <!-- Top Bar -->
        <header class="flex items-center justify-between gap-3">
            <a href="{{ route('home') }}" class="glass-sub inline-flex items-center gap-2.5 px-3.5 py-2 text-xs font-bold text-slate-700 transition hover:border-cyan-400/50 hover:text-cyan-600 dark:text-slate-200 dark:hover:text-cyan-300">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                <span>Kembali ke Kalkulator</span>
            </a>

            <button id="theme-toggle" type="button" aria-label="Ubah tema gelap/terang" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-300/60 bg-white/50 text-slate-700 backdrop-blur-md transition hover:border-cyan-400/50 dark:border-white/10 dark:bg-white/[0.05] dark:text-slate-200 dark:hover:bg-white/10">
                <svg data-icon-sun class="hidden h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
                <svg data-icon-moon class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                </svg>
            </button>
        </header>

        <!-- Centered Frosted Glass Auth Container -->
        <main class="my-8 flex flex-1 items-center justify-center">
            <div class="hud-shell w-full max-w-md overflow-hidden rounded-3xl p-6 sm:p-8">
                <!-- App Identity Header -->
                <div class="mb-6 flex items-center gap-3.5">
                    <div class="relative h-12 w-12 shrink-0 overflow-hidden rounded-2xl border border-cyan-400/40 bg-[#060b19] shadow-[0_0_24px_rgba(56,189,248,0.28)]">
                        <img src="{{ asset('images/logo.jpg') }}" alt="Logo Pertidaksamaan & Harga Mutlak" class="h-full w-full object-cover">
                    </div>
                    <div>
                        <div class="math-font text-[10px] font-bold uppercase tracking-[0.2em] text-cyan-600 dark:text-cyan-400">
                            MATH STUDIO HUD
                        </div>
                        <div class="text-base font-extrabold tracking-tight text-slate-900 dark:text-white">
                            Pertidaksamaan &amp; Harga Mutlak
                        </div>
                    </div>
                </div>

                @if (session('status'))
                    <div class="mb-4 rounded-xl border border-emerald-400/35 bg-emerald-500/15 px-3.5 py-2.5 text-xs font-semibold text-emerald-800 backdrop-blur-md dark:text-emerald-200">
                        {{ session('status') }}
                    </div>
                @endif

                @if (session('mail_error'))
                    <div class="mb-4 rounded-xl border border-amber-400/40 bg-amber-500/15 px-3.5 py-2.5 text-xs font-semibold text-amber-800 backdrop-blur-md dark:text-amber-200">
                        {{ session('mail_error') }}
                    </div>
                @endif

                @yield('content')
            </div>
        </main>

        <footer class="text-center text-[11px] text-slate-500 dark:text-slate-400">
            Pertidaksamaan Linear &amp; Harga Mutlak · Sistem Bilangan Real
        </footer>
    </div>
</body>
</html>
