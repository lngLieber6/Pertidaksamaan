@extends('layouts.auth-hud')

@section('title', 'Masuk')

@section('content')
    <div class="mb-5">
        <h1 class="text-xl font-extrabold tracking-tight text-slate-900 dark:text-white">
            Masuk ke Akun Anda
        </h1>
        <p class="mt-1 text-xs leading-relaxed text-slate-600 dark:text-slate-400">
            Masuk dengan email terverifikasi untuk menyimpan dan mengelola histori perhitungan pertidaksamaan Anda.
        </p>
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-rose-400/35 bg-rose-500/15 px-3.5 py-2.5 text-xs font-medium text-rose-700 backdrop-blur-md dark:text-rose-200">
            <ul class="space-y-1">
                @foreach ($errors->all() as $error)
                    <li>• {{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                Alamat Email
            </label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                autofocus
                autocomplete="email"
                placeholder="nama@email.com"
                class="input-field"
            >
        </div>

        <div>
            <label for="password" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                Kata Sandi
            </label>
            <input
                id="password"
                name="password"
                type="password"
                required
                autocomplete="current-password"
                placeholder="••••••••"
                class="input-field"
            >
        </div>

        <div class="flex items-center justify-between text-xs">
            <label class="inline-flex cursor-pointer items-center gap-2 text-slate-600 dark:text-slate-300">
                <input type="checkbox" name="remember" class="h-4 w-4 rounded border-slate-400/50 bg-transparent text-cyan-500 focus:ring-cyan-500/30">
                <span>Ingat saya</span>
            </label>
        </div>

        <button type="submit" class="flex w-full items-center justify-center rounded-xl border border-cyan-400/40 bg-gradient-to-r from-cyan-600 to-indigo-600 px-4 py-2.5 text-sm font-bold text-white shadow-[0_0_24px_rgba(56,189,248,0.28)] transition hover:from-cyan-500 hover:to-indigo-500">
            Masuk
        </button>
    </form>

    <div class="mt-6 border-t border-slate-200/60 pt-4 text-center text-xs text-slate-600 dark:border-white/[0.08] dark:text-slate-400">
        Belum memiliki akun?
        <a href="{{ route('register') }}" class="font-bold text-cyan-600 hover:underline dark:text-cyan-400">
            Daftar Sekarang
        </a>
    </div>
@endsection
