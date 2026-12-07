@extends('layouts.auth-hud')

@section('title', 'Verifikasi Email')

@section('content')
    <div class="glass-sub mb-5 p-5 text-center">
        <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl border border-cyan-400/40 bg-cyan-500/15 text-cyan-600 shadow-[0_0_24px_rgba(56,189,248,0.25)] dark:text-cyan-300">
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
            </svg>
        </div>

        <span class="math-font inline-flex items-center rounded-full border border-amber-400/35 bg-amber-500/15 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-amber-700 dark:text-amber-300">
            Menunggu Verifikasi
        </span>

        <h1 class="mt-2.5 text-lg font-extrabold tracking-tight text-slate-900 dark:text-white">
            Periksa Kotak Masuk Email Anda
        </h1>
        <p class="mt-1.5 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
            Halo <strong class="text-slate-900 dark:text-white">{{ $user->name }}</strong>, kami telah mengirimkan tautan verifikasi ke:
        </p>
        <div class="math-font mt-2 inline-block rounded-lg border border-cyan-400/30 bg-cyan-500/10 px-3 py-1.5 text-xs font-bold text-cyan-700 dark:text-cyan-300">
            {{ $user->email }}
        </div>
        <p class="mt-2.5 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
            Klik tombol <strong>Verifikasi Alamat Email</strong> di dalam pesan email (periksa folder <em>Spam/Promosi</em> jika belum terlihat).
        </p>
    </div>

    <div class="space-y-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="flex w-full items-center justify-center rounded-xl border border-cyan-400/40 bg-gradient-to-r from-cyan-600 to-indigo-600 px-4 py-2.5 text-xs font-bold text-white shadow-[0_0_20px_rgba(56,189,248,0.25)] transition hover:from-cyan-500 hover:to-indigo-500 sm:text-sm">
                Kirim Ulang Link Verifikasi
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex w-full items-center justify-center rounded-xl border border-slate-300/60 bg-white/40 px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-white/70 dark:border-white/10 dark:bg-white/[0.04] dark:text-slate-300 dark:hover:bg-white/10">
                Keluar / Gunakan Email Lain
            </button>
        </form>
    </div>
@endsection
