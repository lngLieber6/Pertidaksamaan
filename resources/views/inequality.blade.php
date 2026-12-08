<!DOCTYPE html>
<html lang="id" class="dark h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pertidaksamaan &amp; Harga Mutlak · Math Studio HUD</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo.jpg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative min-h-full overflow-x-hidden lg:h-screen lg:overflow-hidden">
    <!-- Atmospheric Ambient Blurred Orbs & Particle Field -->
    <div aria-hidden="true" class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
        <div class="animate-orb-slow absolute -top-36 left-1/4 h-[460px] w-[520px] rounded-full bg-blue-600/20 blur-[130px] dark:bg-blue-600/25"></div>
        <div class="animate-orb-reverse absolute top-1/3 -right-24 h-[400px] w-[400px] rounded-full bg-cyan-500/15 blur-[130px] dark:bg-cyan-500/18"></div>
        <div class="animate-orb-slow absolute -bottom-32 -left-24 h-[380px] w-[420px] rounded-full bg-rose-500/12 blur-[130px] dark:bg-rose-500/15"></div>
        <canvas id="ambient-particles" class="absolute inset-0 h-full w-full"></canvas>
    </div>

    <!-- Outer Frosted Glass HUD Shell -->
    <div class="mx-auto flex min-h-screen w-full max-w-[1440px] flex-col p-2 sm:p-4 lg:h-screen lg:min-h-0 lg:p-5">
        <div class="hud-shell flex flex-1 flex-col overflow-hidden rounded-2xl sm:rounded-3xl lg:h-full lg:flex-row">
            <!-- Left Vertical HUD Sidebar (Pinned on Desktop) -->
            <aside class="flex shrink-0 flex-col justify-between border-b border-slate-200/60 bg-white/30 px-4 py-3 backdrop-blur-xl lg:h-full lg:w-64 lg:overflow-y-auto lg:border-b-0 lg:border-r lg:px-5 lg:py-5 dark:border-white/[0.07] dark:bg-slate-950/35">
                <div>
                    <!-- Top Brand & Theme Toggle -->
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="relative h-10 w-10 shrink-0 overflow-hidden rounded-xl border border-cyan-400/40 bg-[#060b19] shadow-[0_0_20px_rgba(56,189,248,0.28)]">
                                <img src="{{ asset('images/logo.jpg') }}" alt="Logo Pertidaksamaan & Harga Mutlak" class="h-full w-full object-cover">
                                <span class="absolute right-1 top-1 flex h-2 w-2">
                                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                                    <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-400"></span>
                                </span>
                            </div>
                            <div class="min-w-0">
                                <div class="math-font text-[10px] font-bold uppercase tracking-widest text-cyan-600 dark:text-cyan-400">
                                    MATH STUDIO HUD
                                </div>
                                <h1 class="truncate text-sm font-extrabold tracking-tight text-slate-900 dark:text-white">
                                    Pertidaksamaan
                                </h1>
                                @auth
                                    <p class="truncate text-[10px] font-semibold text-slate-500 lg:hidden dark:text-slate-400">
                                        {{ auth()->user()->name }}
                                    </p>
                                @endauth
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-1.5">
                            @guest
                                <a href="{{ route('login') }}" class="rounded-lg border border-cyan-400/35 bg-cyan-500/15 px-2.5 py-1.5 text-[11px] font-bold text-cyan-700 lg:hidden dark:text-cyan-300">
                                    Masuk
                                </a>
                            @endguest
                            <button id="theme-toggle" type="button" aria-label="Ubah tema gelap/terang" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-300/60 bg-white/50 text-slate-700 backdrop-blur-md transition hover:border-cyan-400/50 dark:border-white/10 dark:bg-white/[0.05] dark:text-slate-200 dark:hover:bg-white/10">
                                <svg data-icon-sun class="hidden h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                                <svg data-icon-moon class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- HUD Navigation -->
                    <nav class="no-scrollbar mt-3 flex gap-1.5 overflow-x-auto lg:mt-6 lg:flex-col lg:gap-1" aria-label="Navigasi utama">
                        <button type="button" data-tab-target="calculator" class="group relative flex shrink-0 items-center gap-3 rounded-xl bg-cyan-500/10 px-3.5 py-2.5 text-left text-xs font-bold uppercase tracking-wider text-cyan-600 transition dark:bg-white/[0.06] dark:text-white">
                            <span data-nav-bar class="hidden h-4 w-0.5 rounded-full bg-cyan-400 shadow-[0_0_10px_#38bdf8] transition-all lg:block"></span>
                            <span class="math-font">01 // Kalkulator</span>
                        </button>
                        <button type="button" data-tab-target="history" class="group relative flex shrink-0 items-center justify-between gap-2 rounded-xl px-3.5 py-2.5 text-left text-xs font-bold uppercase tracking-wider text-slate-500 transition hover:bg-slate-200/40 dark:text-slate-400 dark:hover:bg-white/[0.04]">
                            <span class="flex items-center gap-3">
                                <span data-nav-bar class="hidden h-4 w-0.5 scale-y-0 rounded-full bg-cyan-400 opacity-0 shadow-[0_0_10px_#38bdf8] transition-all lg:block"></span>
                                <span class="math-font">02 // Histori</span>
                            </span>
                            <span id="nav-history-badge" class="math-font rounded-full bg-cyan-500/15 px-2 py-0.5 text-[10px] font-bold text-cyan-700 dark:text-cyan-300">
                                {{ count($initialHistories) }}
                            </span>
                        </button>
                    </nav>

                    <!-- Desktop Mini Telemetry Gauge -->
                    <div class="glass-sub mt-5 hidden p-3.5 lg:block">
                        <div class="flex items-center justify-between text-[10px] font-bold uppercase tracking-widest text-slate-500 dark:text-slate-400">
                            <span>Database</span>
                            <span id="sidebar-active-mode" class="text-cyan-600 dark:text-cyan-400">HARGA MUTLAK</span>
                        </div>
                        <div id="sidebar-telemetry-gauge" class="mx-auto my-1.5 h-28 w-28"></div>
                        <div class="text-center text-[10px] text-slate-500 dark:text-slate-400">
                            Linear &amp; Harga Mutlak
                        </div>
                    </div>
                </div>

                <!-- Bottom-Left Authenticated Account / Login-Register Panel -->
                <div class="mt-3 hidden border-t border-slate-200/60 pt-3.5 lg:block dark:border-white/[0.07]">
                    @auth
                        @php($currentUser = auth()->user())
                        <div class="flex items-center gap-3">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-cyan-400/40 bg-gradient-to-br from-cyan-500/25 to-violet-500/25 text-xs font-extrabold text-cyan-700 dark:text-cyan-200">
                                {{ $currentUser->initials() }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-xs font-bold tracking-wide text-slate-800 dark:text-slate-100">
                                    {{ $currentUser->name }}
                                </div>
                                <div class="truncate text-[10px] text-slate-500 dark:text-slate-400">
                                    {{ $currentUser->email }}
                                </div>
                            </div>
                        </div>
                        <div class="mt-2.5 flex items-center justify-between gap-2">
                            @if ($currentUser->hasVerifiedEmail())
                                <span class="status-tag">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                                    Terverifikasi
                                </span>
                            @else
                                <a href="{{ route('verification.notice') }}" class="status-tag transition hover:border-amber-400/40">
                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span>
                                    Verifikasi Email →
                                </a>
                            @endif

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="rounded-lg border border-rose-400/30 bg-rose-500/10 px-2.5 py-1 text-[10px] font-bold text-rose-600 transition hover:bg-rose-500 hover:text-white dark:text-rose-300">
                                    Keluar
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="space-y-2">
                            <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                                Masuk untuk menyimpan histori perhitungan pribadi
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <a href="{{ route('login') }}" class="flex items-center justify-center rounded-xl border border-cyan-400/40 bg-cyan-500/15 px-3 py-2 text-xs font-bold text-cyan-700 transition hover:bg-cyan-500 hover:text-white dark:text-cyan-300 dark:hover:text-slate-950">
                                    Masuk
                                </a>
                                <a href="{{ route('register') }}" class="flex items-center justify-center rounded-xl border border-indigo-400/40 bg-indigo-500/15 px-3 py-2 text-xs font-bold text-indigo-700 transition hover:bg-indigo-500 hover:text-white dark:text-indigo-300">
                                    Daftar
                                </a>
                            </div>
                        </div>
                    @endauth
                </div>
            </aside>

            <!-- Scrollable Main Content Workspace -->
            <main class="flex-1 overflow-y-auto p-4 sm:p-5 lg:h-full lg:p-6">
                @if (session('status'))
                    <div class="mb-4 rounded-xl border border-emerald-400/35 bg-emerald-500/15 px-4 py-2.5 text-xs font-semibold text-emerald-800 backdrop-blur-md dark:text-emerald-200">
                        {{ session('status') }}
                    </div>
                @endif

                @auth
                    @if (! auth()->user()->hasVerifiedEmail())
                        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-400/40 bg-amber-500/15 px-4 py-2.5 text-xs font-semibold text-amber-800 backdrop-blur-md dark:text-amber-200">
                            <span>Email <strong>{{ auth()->user()->email }}</strong> belum diverifikasi. Verifikasi email untuk menyimpan histori pribadi.</span>
                            <a href="{{ route('verification.notice') }}" class="rounded-lg border border-amber-400/40 bg-amber-500/20 px-3 py-1 font-bold hover:bg-amber-500/30">
                                Verifikasi Sekarang →
                            </a>
                        </div>
                    @endif
                @endauth

                <!-- TAB 1: KALKULATOR & VISUALISASI -->
                <section data-tab-panel="calculator" class="grid grid-cols-1 gap-5 xl:grid-cols-12 xl:items-start">
                    <!-- Left Control Panel -->
                    <div class="space-y-4 xl:col-span-5">
                        <div class="glass-card p-4 sm:p-5">
                            <!-- Glowing Live Preview Card with Auto-Detected Type Tag -->
                            <div class="relative mb-4 overflow-hidden rounded-2xl border border-cyan-400/30 bg-gradient-to-br from-cyan-500/15 via-indigo-600/20 to-violet-600/20 p-3.5 text-center shadow-[inset_0_1px_0_rgba(255,255,255,0.15)]">
                                <div class="flex items-center justify-center gap-2 text-[10px] font-semibold uppercase tracking-[0.16em]">
                                    <span class="text-slate-600 dark:text-slate-400">Ekspresi Aktif</span>
                                    <span class="h-2.5 w-px bg-slate-400/40 dark:bg-white/15"></span>
                                    <span id="auto-detected-badge" class="math-font text-cyan-700 dark:text-cyan-300">
                                        Otomatis · Harga Mutlak
                                    </span>
                                </div>
                                <div id="live-expression-preview" class="math-font hud-glow-text mt-1 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl dark:text-white">
                                    {{ $initialResult['input']['expression'] }}
                                </div>
                            </div>

                            <!-- Quick Text Parser + Collapsible Math Keyboard -->
                            <form id="expr-form" class="mb-4">
                                <div class="mb-1 flex items-center justify-between gap-2">
                                    <label for="expr-input" class="text-xs font-semibold text-slate-600 dark:text-slate-300">
                                        Input Ekspresi Matematika
                                    </label>
                                    <button id="math-keypad-toggle" type="button" aria-expanded="false" aria-controls="math-keypad-panel" class="inline-flex items-center gap-1.5 rounded-lg border border-cyan-400/30 bg-cyan-500/10 px-2.5 py-1 text-[11px] font-bold text-cyan-700 transition hover:bg-cyan-500/20 dark:text-cyan-300">
                                        <span class="math-font">|x| x² √</span>
                                        <span>Keyboard Notasi</span>
                                        <svg id="math-keypad-chevron" class="h-3.5 w-3.5 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </button>
                                </div>
                                <div class="flex gap-2">
                                    <input
                                        id="expr-input"
                                        type="text"
                                        placeholder="Contoh: ||x| + 2x| <= 1 atau x^2 - 4 < 0"
                                        class="input-field math-font flex-1 py-2"
                                    >
                                    <button type="submit" class="shrink-0 rounded-xl border border-cyan-400/40 bg-cyan-600 px-3.5 py-2 text-xs font-bold text-white shadow-[0_0_18px_rgba(56,189,248,0.25)] transition hover:bg-cyan-500 dark:bg-cyan-500/25 dark:text-cyan-200 dark:hover:bg-cyan-500 dark:hover:text-slate-950">
                                        Terapkan
                                    </button>
                                </div>
                                <div id="fraction-builder" class="glass-sub mt-2 hidden items-end gap-2 p-2.5">
                                    <div class="min-w-0 flex-1">
                                        <label for="fraction-numerator" class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pembilang</label>
                                        <input id="fraction-numerator" type="text" placeholder="x - 1" class="input-field math-font w-full py-1.5 text-sm">
                                    </div>
                                    <div class="flex h-12 shrink-0 items-center px-0.5 text-lg font-bold text-cyan-600 dark:text-cyan-300">/</div>
                                    <div class="min-w-0 flex-1">
                                        <label for="fraction-denominator" class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Penyebut</label>
                                        <input id="fraction-denominator" type="text" placeholder="x - 4" class="input-field math-font w-full py-1.5 text-sm">
                                    </div>
                                    <button id="fraction-insert" type="button" class="shrink-0 rounded-lg border border-cyan-400/40 bg-cyan-500/15 px-3 py-2 text-xs font-bold text-cyan-700 hover:bg-cyan-500 hover:text-white dark:text-cyan-300">Masukkan</button>
                                    <button id="fraction-cancel" type="button" aria-label="Tutup pembuat pecahan" class="shrink-0 rounded-lg border border-slate-300/60 px-2 py-2 text-xs font-bold text-slate-500 hover:bg-slate-200/60 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/10">×</button>
                                </div>
                                <p id="expr-error" class="mt-1 hidden text-xs font-medium text-rose-500 dark:text-rose-400"></p>

                                <!-- Collapsible Math Notation Keypad -->
                                <div id="math-keypad-panel" class="glass-sub mt-2.5 hidden overflow-hidden p-3">
                                    <div class="mb-2 flex items-center justify-between text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                        <span>Notasi Mutlak, Pangkat, Pecahan &amp; Akar</span>
                                        <div class="flex gap-1.5">
                                            <button type="button" id="keypad-backspace" class="rounded-md border border-slate-300/60 bg-white/60 px-2 py-0.5 text-[11px] font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.06] dark:text-slate-200">⌫</button>
                                            <button type="button" id="keypad-clear" class="rounded-md border border-rose-400/30 bg-rose-500/10 px-2 py-0.5 text-[11px] font-bold text-rose-600 hover:bg-rose-500 hover:text-white dark:text-rose-300">Clear</button>
                                        </div>
                                    </div>

                                    <!-- Row 1: Math structures -->
                                    <div class="grid grid-cols-4 gap-1.5 sm:grid-cols-8">
                                        <button type="button" data-insert-wrap="|" data-wrap-end="|" title="Kurung Harga Mutlak" class="math-font rounded-lg border border-cyan-400/35 bg-cyan-500/15 py-1.5 text-xs font-bold text-cyan-700 hover:bg-cyan-500 hover:text-white dark:text-cyan-300">|□|</button>
                                        <button type="button" data-insert="|" title="Garis Mutlak Tunggal" class="math-font rounded-lg border border-slate-300/60 bg-white/50 py-1.5 text-xs font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.05] dark:text-slate-200">|</button>
                                        <button type="button" data-insert="x" class="math-font rounded-lg border border-slate-300/60 bg-white/50 py-1.5 text-xs font-bold text-indigo-600 hover:bg-white dark:border-white/10 dark:bg-white/[0.05] dark:text-indigo-300">x</button>
                                        <button type="button" data-insert="^2" title="Kuadrat" class="math-font rounded-lg border border-slate-300/60 bg-white/50 py-1.5 text-xs font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.05] dark:text-slate-200">x²</button>
                                        <button type="button" data-insert="^" title="Pangkat" class="math-font rounded-lg border border-slate-300/60 bg-white/50 py-1.5 text-xs font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.05] dark:text-slate-200">^</button>
                                        <button type="button" id="fraction-toggle" aria-expanded="false" title="Buat pecahan visual" class="math-font rounded-lg border border-cyan-400/35 bg-cyan-500/15 py-1.5 text-xs font-bold text-cyan-700 hover:bg-cyan-500 hover:text-white dark:text-cyan-300">a/b</button>
                                        <button type="button" data-insert-wrap="sqrt(" data-wrap-end=")" title="Akar Kuadrat" class="math-font rounded-lg border border-slate-300/60 bg-white/50 py-1.5 text-xs font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.05] dark:text-slate-200">√(□)</button>
                                        <button type="button" data-insert-wrap="(" data-wrap-end=")" title="Kurung" class="math-font rounded-lg border border-slate-300/60 bg-white/50 py-1.5 text-xs font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.05] dark:text-slate-200">( )</button>
                                    </div>

                                    <!-- Row 2: Operators & Inequality Signs -->
                                    <div class="mt-1.5 grid grid-cols-4 gap-1.5 sm:grid-cols-8">
                                        <button type="button" data-insert=" + " class="math-font rounded-lg border border-slate-300/60 bg-white/50 py-1.5 text-xs font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.05] dark:text-slate-200">+</button>
                                        <button type="button" data-insert=" - " class="math-font rounded-lg border border-slate-300/60 bg-white/50 py-1.5 text-xs font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.05] dark:text-slate-200">−</button>
                                        <button type="button" data-insert="*" class="math-font rounded-lg border border-slate-300/60 bg-white/50 py-1.5 text-xs font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.05] dark:text-slate-200">×</button>
                                        <button type="button" data-insert="/" class="math-font rounded-lg border border-slate-300/60 bg-white/50 py-1.5 text-xs font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.05] dark:text-slate-200">/</button>
                                        <button type="button" data-insert=" < " class="math-font rounded-lg border border-amber-400/35 bg-amber-500/10 py-1.5 text-xs font-bold text-amber-700 hover:bg-amber-500 hover:text-white dark:text-amber-300">&lt;</button>
                                        <button type="button" data-insert=" <= " class="math-font rounded-lg border border-amber-400/35 bg-amber-500/10 py-1.5 text-xs font-bold text-amber-700 hover:bg-amber-500 hover:text-white dark:text-amber-300">≤</button>
                                        <button type="button" data-insert=" > " class="math-font rounded-lg border border-amber-400/35 bg-amber-500/10 py-1.5 text-xs font-bold text-amber-700 hover:bg-amber-500 hover:text-white dark:text-amber-300">&gt;</button>
                                        <button type="button" data-insert=" >= " class="math-font rounded-lg border border-amber-400/35 bg-amber-500/10 py-1.5 text-xs font-bold text-amber-700 hover:bg-amber-500 hover:text-white dark:text-amber-300">≥</button>
                                    </div>

                                    <!-- Row 3: Digits -->
                                    <div class="mt-1.5 grid grid-cols-6 gap-1.5 sm:grid-cols-11">
                                        <button type="button" data-insert="0" class="math-font rounded-lg border border-slate-300/60 bg-white/50 py-1 text-xs font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.04] dark:text-slate-200">0</button>
                                        <button type="button" data-insert="1" class="math-font rounded-lg border border-slate-300/60 bg-white/50 py-1 text-xs font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.04] dark:text-slate-200">1</button>
                                        <button type="button" data-insert="2" class="math-font rounded-lg border border-slate-300/60 bg-white/50 py-1 text-xs font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.04] dark:text-slate-200">2</button>
                                        <button type="button" data-insert="3" class="math-font rounded-lg border border-slate-300/60 bg-white/50 py-1 text-xs font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.04] dark:text-slate-200">3</button>
                                        <button type="button" data-insert="4" class="math-font rounded-lg border border-slate-300/60 bg-white/50 py-1 text-xs font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.04] dark:text-slate-200">4</button>
                                        <button type="button" data-insert="5" class="math-font rounded-lg border border-slate-300/60 bg-white/50 py-1 text-xs font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.04] dark:text-slate-200">5</button>
                                        <button type="button" data-insert="6" class="math-font rounded-lg border border-slate-300/60 bg-white/50 py-1 text-xs font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.04] dark:text-slate-200">6</button>
                                        <button type="button" data-insert="7" class="math-font rounded-lg border border-slate-300/60 bg-white/50 py-1 text-xs font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.04] dark:text-slate-200">7</button>
                                        <button type="button" data-insert="8" class="math-font rounded-lg border border-slate-300/60 bg-white/50 py-1 text-xs font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.04] dark:text-slate-200">8</button>
                                        <button type="button" data-insert="9" class="math-font rounded-lg border border-slate-300/60 bg-white/50 py-1 text-xs font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.04] dark:text-slate-200">9</button>
                                        <button type="button" data-insert="." class="math-font rounded-lg border border-slate-300/60 bg-white/50 py-1 text-xs font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.04] dark:text-slate-200">.</button>
                                    </div>

                                    <!-- Quick Example Patterns -->
                                    <div class="mt-2.5 flex flex-wrap items-center gap-1.5 border-t border-slate-200/60 pt-2 dark:border-white/[0.06]">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Contoh:</span>
                                        <button type="button" data-quick-expr="||x| + 2x| <= 1" class="math-font rounded-md border border-cyan-400/30 bg-cyan-500/10 px-2 py-0.5 text-[11px] font-semibold text-cyan-700 hover:bg-cyan-500 hover:text-white dark:text-cyan-300">||x| + 2x| ≤ 1</button>
                                        <button type="button" data-quick-expr="|x^2 - 5| <= 4" class="math-font rounded-md border border-slate-300/60 bg-white/50 px-2 py-0.5 text-[11px] font-semibold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.05] dark:text-slate-200">|x² - 5| ≤ 4</button>
                                        <button type="button" data-quick-expr="(x + 1)/(x - 2) >= 0" class="math-font rounded-md border border-slate-300/60 bg-white/50 px-2 py-0.5 text-[11px] font-semibold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.05] dark:text-slate-200">(x+1)/(x-2) ≥ 0</button>
                                        <button type="button" data-quick-expr="|x - 1| + |x + 2| < 5" class="math-font rounded-md border border-slate-300/60 bg-white/50 px-2 py-0.5 text-[11px] font-semibold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.05] dark:text-slate-200">|x-1|+|x+2| &lt; 5</button>
                                    </div>
                                </div>
                            </form>

                            <!-- Structured Parameter Inputs -->
                            <div id="structured-controls" class="space-y-3 transition-opacity">
                                <p id="structured-controls-hint" class="hidden text-[11px] font-medium text-amber-600 dark:text-amber-300">
                                    Kontrol parameter hanya tersedia untuk pertidaksamaan linear terstruktur.
                                </p>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label for="input-a" class="mb-1 flex items-center justify-between text-xs font-semibold text-slate-700 dark:text-slate-300">
                                            <span>Koefisien <span class="math-font text-cyan-600 dark:text-cyan-400">a</span></span>
                                            <span class="text-[11px] text-slate-400">suku x</span>
                                        </label>
                                        <div class="flex items-center gap-1">
                                            <button type="button" data-step-target="input-a" data-step-delta="-1" class="flex h-9 w-8 shrink-0 items-center justify-center rounded-xl border border-slate-300/60 bg-white/50 text-sm font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-slate-900/60 dark:text-slate-200 dark:hover:bg-white/10">−</button>
                                            <input id="input-a" type="number" step="any" value="{{ $initialResult['input']['a'] }}" class="input-field math-font py-2 text-center">
                                            <button type="button" data-step-target="input-a" data-step-delta="1" class="flex h-9 w-8 shrink-0 items-center justify-center rounded-xl border border-slate-300/60 bg-white/50 text-sm font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-slate-900/60 dark:text-slate-200 dark:hover:bg-white/10">+</button>
                                        </div>
                                    </div>

                                    <div>
                                        <label for="input-b" class="mb-1 flex items-center justify-between text-xs font-semibold text-slate-700 dark:text-slate-300">
                                            <span>Konstanta <span class="math-font text-cyan-600 dark:text-cyan-400">b</span></span>
                                            <span class="text-[11px] text-slate-400">ruas kiri</span>
                                        </label>
                                        <div class="flex items-center gap-1">
                                            <button type="button" data-step-target="input-b" data-step-delta="-1" class="flex h-9 w-8 shrink-0 items-center justify-center rounded-xl border border-slate-300/60 bg-white/50 text-sm font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-slate-900/60 dark:text-slate-200 dark:hover:bg-white/10">−</button>
                                            <input id="input-b" type="number" step="any" value="{{ $initialResult['input']['b'] }}" class="input-field math-font py-2 text-center">
                                            <button type="button" data-step-target="input-b" data-step-delta="1" class="flex h-9 w-8 shrink-0 items-center justify-center rounded-xl border border-slate-300/60 bg-white/50 text-sm font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-slate-900/60 dark:text-slate-200 dark:hover:bg-white/10">+</button>
                                        </div>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                                            Tanda
                                        </label>
                                        <div class="grid grid-cols-4 gap-1.5">
                                            <button type="button" data-op-btn="<" class="math-font rounded-xl border py-2 text-sm font-bold transition">&lt;</button>
                                            <button type="button" data-op-btn="<=" class="math-font rounded-xl border py-2 text-sm font-bold transition">≤</button>
                                            <button type="button" data-op-btn=">" class="math-font rounded-xl border py-2 text-sm font-bold transition">&gt;</button>
                                            <button type="button" data-op-btn=">=" class="math-font rounded-xl border py-2 text-sm font-bold transition">≥</button>
                                        </div>
                                    </div>

                                    <div>
                                        <label for="input-c" class="mb-1 flex items-center justify-between text-xs font-semibold text-slate-700 dark:text-slate-300">
                                            <span>Ruas Kanan <span class="math-font text-rose-500 dark:text-rose-400">c</span></span>
                                        </label>
                                        <div class="flex items-center gap-1">
                                            <button type="button" data-step-target="input-c" data-step-delta="-1" class="flex h-9 w-8 shrink-0 items-center justify-center rounded-xl border border-slate-300/60 bg-white/50 text-sm font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-slate-900/60 dark:text-slate-200 dark:hover:bg-white/10">−</button>
                                            <input id="input-c" type="number" step="any" value="{{ $initialResult['input']['c'] }}" class="input-field math-font py-2 text-center">
                                            <button type="button" data-step-target="input-c" data-step-delta="1" class="flex h-9 w-8 shrink-0 items-center justify-center rounded-xl border border-slate-300/60 bg-white/50 text-sm font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-slate-900/60 dark:text-slate-200 dark:hover:bg-white/10">+</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Save to History Action -->
                            <div class="mt-4">
                                <button id="save-history-btn" type="button" class="flex w-full items-center justify-center gap-2 rounded-xl border border-cyan-400/35 bg-cyan-500/15 px-3 py-2.5 text-xs font-bold text-cyan-700 transition hover:bg-cyan-500 hover:text-white dark:text-cyan-300 dark:hover:bg-cyan-500 dark:hover:text-slate-950">
                                    + Simpan Perhitungan ke Histori
                                </button>
                                <p id="history-save-hint" class="mt-1.5 hidden text-center text-[11px] font-medium text-amber-600 dark:text-amber-300"></p>
                            </div>
                        </div>

                        <!-- Interactive Point Tester -->
                        <div class="glass-card p-4">
                            <div class="mb-2 flex items-center justify-between">
                                <h3 class="text-[11px] font-bold uppercase tracking-widest text-slate-500 dark:text-slate-400">
                                    Uji Titik x (Substitusi)
                                </h3>
                                <button id="test-x-clear" type="button" class="text-xs font-semibold text-slate-400 hover:text-cyan-400">
                                    Reset
                                </button>
                            </div>
                            <input id="test-x-input" type="number" step="any" placeholder="Masukkan nilai x (misal: 2.5 atau -4)" class="input-field math-font py-2">
                            <div id="test-x-result" class="mt-2.5 hidden"></div>
                        </div>

                        <!-- Quick History Preview -->
                        <div class="glass-card p-4">
                            <div class="mb-2.5 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <h3 class="text-[11px] font-bold uppercase tracking-widest text-slate-500 dark:text-slate-400">
                                        Histori Terbaru
                                    </h3>
                                    <span id="history-count-badge" class="math-font status-tag text-[10px]">
                                        {{ count($initialHistories) }}
                                    </span>
                                </div>
                                <button id="goto-history-btn" type="button" class="text-[11px] font-semibold text-cyan-600 hover:text-cyan-400 dark:text-cyan-400">
                                    Buka Semua →
                                </button>
                            </div>
                            <div id="history-list" class="max-h-48 space-y-2 overflow-y-auto pr-1"></div>
                        </div>
                    </div>

                    <!-- Right Panel: 3 Forms of Result + Steps -->
                    <div class="space-y-4 xl:col-span-7">
                        <!-- 1. Himpunan Penyelesaian (HP) -->
                        <div class="glass-card p-4 sm:p-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <span class="math-font text-[11px] font-bold text-cyan-600 dark:text-cyan-400">01</span>
                                        <span class="h-3 w-px bg-slate-300 dark:bg-white/15"></span>
                                        <h2 class="text-xs font-bold uppercase tracking-[0.12em] text-slate-700 dark:text-slate-200">
                                            Himpunan Penyelesaian
                                        </h2>
                                        <span id="hp-special-badge" class="hidden"></span>
                                    </div>

                                    <div class="flex flex-wrap items-baseline gap-x-4 gap-y-1">
                                        <div id="hp-interval" class="math-font hud-glow-text text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl dark:text-white">
                                            {{ $initialResult['solution']['intervalNotation'] }}
                                        </div>
                                        <div id="hp-set" class="math-font text-sm font-medium text-slate-500 dark:text-slate-400">
                                            {{ $initialResult['solution']['setNotation'] }}
                                        </div>
                                    </div>
                                </div>

                                <button id="copy-hp-btn" type="button" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300/60 bg-white/50 px-3 py-1.5 text-xs font-semibold text-slate-700 backdrop-blur-md transition hover:border-cyan-400/50 dark:border-white/10 dark:bg-white/[0.05] dark:text-slate-200 dark:hover:bg-white/10">
                                    Salin HP
                                </button>
                            </div>
                            <p id="hp-summary" class="mt-2 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                                {{ $initialResult['solution']['summary'] }}
                            </p>
                        </div>

                        <!-- 2. Garis Bilangan -->
                        <div class="glass-card p-4 sm:p-5">
                            <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="math-font text-[11px] font-bold text-cyan-600 dark:text-cyan-400">02</span>
                                    <span class="h-3 w-px bg-slate-300 dark:bg-white/15"></span>
                                    <h2 class="text-xs font-bold uppercase tracking-[0.12em] text-slate-900 dark:text-white">
                                        Garis Bilangan
                                    </h2>
                                </div>
                                <div class="flex flex-wrap items-center gap-3 text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="inline-block h-2.5 w-2.5 rounded-full bg-indigo-600 dark:bg-cyan-400"></span>
                                        Penuh (≤, ≥)
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="inline-block h-2.5 w-2.5 rounded-full border-2 border-indigo-600 bg-white dark:border-cyan-400 dark:bg-slate-950"></span>
                                        Kosong (&lt;, &gt;)
                                    </span>
                                    <span class="inline-flex items-center gap-1.5">
                                        <span class="inline-block h-2.5 w-5 rounded bg-cyan-400/30"></span>
                                        Daerah HP
                                    </span>
                                </div>
                            </div>

                            <div id="number-line-container" class="glass-sub w-full px-2 py-2"></div>
                        </div>

                        <!-- 3. Grafik Kartesius -->
                        <div class="glass-card p-4 sm:p-5">
                            <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="math-font text-[11px] font-bold text-cyan-600 dark:text-cyan-400">03</span>
                                    <span class="h-3 w-px bg-slate-300 dark:bg-white/15"></span>
                                    <h2 class="text-xs font-bold uppercase tracking-[0.12em] text-slate-900 dark:text-white">
                                        Grafik Kartesius (<span class="math-font">y</span> &amp; <span class="math-font">y = c</span>)
                                    </h2>
                                </div>

                                <div class="flex items-center gap-1.5">
                                    <button id="graph-zoom-in" type="button" title="Perbesar" class="rounded-lg border border-slate-300/60 bg-white/50 px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.05] dark:text-slate-200 dark:hover:bg-white/10">+</button>
                                    <button id="graph-zoom-out" type="button" title="Perkecil" class="rounded-lg border border-slate-300/60 bg-white/50 px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-white dark:border-white/10 dark:bg-white/[0.05] dark:text-slate-200 dark:hover:bg-white/10">−</button>
                                    <button id="graph-zoom-reset" type="button" class="rounded-lg border border-slate-300/60 bg-white/50 px-2.5 py-1 text-xs font-semibold text-slate-600 hover:bg-white dark:border-white/10 dark:bg-white/[0.05] dark:text-slate-300 dark:hover:bg-white/10">Reset</button>
                                </div>
                            </div>

                            <div class="glass-sub overflow-hidden">
                                <canvas id="inequality-graph" class="block h-[270px] w-full cursor-crosshair sm:h-[310px]"></canvas>
                            </div>

                            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400">
                                <div id="graph-hover-readout">
                                    Arahkan kursor atau sentuh grafik untuk inspeksi nilai (x, y)
                                </div>
                                <div class="flex flex-wrap items-center gap-3 text-[11px]">
                                    <span class="inline-flex items-center gap-1.5"><span class="h-0.5 w-4 bg-indigo-600 dark:bg-cyan-400"></span> Fungsi y</span>
                                    <span class="inline-flex items-center gap-1.5"><span class="h-0.5 w-4 border-t-2 border-dashed border-orange-600 dark:border-rose-400"></span> Garis y = c</span>
                                    <span class="inline-flex items-center gap-1.5"><span class="h-1.5 w-4 rounded bg-emerald-500"></span> Sumbu-x HP</span>
                                </div>
                            </div>
                        </div>

                        <!-- 4. Langkah Penyelesaian -->
                        <div class="glass-card p-4 sm:p-5">
                            <h2 class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white">
                                Langkah Penyelesaian
                            </h2>

                            <div id="absolute-cases-section" class="mb-4 hidden"></div>
                            <div id="steps-container"></div>
                        </div>
                    </div>
                </section>

                <!-- TAB 2: HISTORI DATABASE -->
                <section data-tab-panel="history" class="hidden space-y-5">
                    <div class="glass-card p-5 sm:p-6">
                        <div class="flex flex-col items-start justify-between gap-4 md:flex-row md:items-center">
                            <div class="flex items-center gap-4">
                                <div id="history-telemetry-gauge" class="h-24 w-24 shrink-0"></div>
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h2 class="text-base font-extrabold text-slate-900 sm:text-lg dark:text-white">
                                            Histori Perhitungan Pribadi
                                        </h2>
                                        <span id="history-summary-badge" class="math-font status-tag">
                                            0 Data
                                        </span>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-600 sm:text-sm dark:text-slate-300">
                                        Riwayat perhitungan tersimpan pada akun terverifikasi Anda dan dapat dimuat kembali ke grafik kapan saja.
                                    </p>
                                </div>
                            </div>

                            @if (auth()->check() && auth()->user()->hasVerifiedEmail())
                                <div class="flex flex-wrap items-center gap-2">
                                    <button id="refresh-history-btn" type="button" class="rounded-xl border border-cyan-400/40 bg-cyan-600 px-3.5 py-2 text-xs font-bold text-white transition hover:bg-cyan-500 dark:bg-cyan-500/25 dark:text-cyan-200 dark:hover:bg-cyan-500 dark:hover:text-slate-950">
                                        Segarkan
                                    </button>
                                    <button id="clear-history-btn" type="button" class="rounded-xl border border-rose-400/35 bg-rose-500/15 px-3.5 py-2 text-xs font-bold text-rose-600 transition hover:bg-rose-500 hover:text-white dark:text-rose-300">
                                        Kosongkan Histori
                                    </button>
                                </div>
                            @endif
                        </div>

                        <div class="glass-sub mt-5 overflow-x-auto">
                            <table class="min-w-full border-collapse text-left text-sm">
                                <thead class="border-b border-slate-200/70 text-xs font-bold uppercase tracking-wider text-slate-500 dark:border-white/[0.08] dark:text-slate-400">
                                    <tr>
                                        <th class="px-4 py-3">Waktu</th>
                                        <th class="px-4 py-3">Jenis</th>
                                        <th class="px-4 py-3">Pertidaksamaan</th>
                                        <th class="px-4 py-3">Himpunan Penyelesaian (HP)</th>
                                        <th class="px-4 py-3">Notasi Himpunan</th>
                                        <th class="px-4 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="history-tbody"></tbody>
                            </table>
                        </div>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <script>
        window.APP_CONFIG = {
            solveUrl: @json(route('api.solve')),
            parseUrl: @json(route('api.parse')),
            historiesUrl: @json(route('api.histories.index')),
            storeHistoryUrl: @json(route('api.histories.store')),
            clearHistoriesUrl: @json(route('api.histories.clear')),
            destroyHistoryBaseUrl: @json(url('/api/histories')),
            csrfToken: @json(csrf_token()),
            auth: {
                loggedIn: @json(auth()->check()),
                verified: @json(auth()->user()?->hasVerifiedEmail() ?? false),
                loginUrl: @json(route('login')),
                registerUrl: @json(route('register')),
                verifyUrl: @json(route('verification.notice')),
            },
        };
        window.__INITIAL_DATA__ = @json($initialResult);
        window.__INITIAL_HISTORIES__ = @json($initialHistories);
    </script>
</body>
</html>
