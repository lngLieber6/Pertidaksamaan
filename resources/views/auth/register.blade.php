@extends('layouts.auth-hud')

@section('title', 'Daftar Akun')

@section('content')
    <div class="mb-5">
        <h1 class="text-xl font-extrabold tracking-tight text-slate-900 dark:text-white">
            Buat Akun Baru
        </h1>
        <p class="mt-1 text-xs leading-relaxed text-slate-600 dark:text-slate-400">
            Gunakan nama lengkap dan alamat email asli Anda. Kami akan mengirimkan tautan verifikasi langsung ke email tersebut.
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

    <form method="POST" action="{{ route('register.store') }}" class="space-y-3.5">
        @csrf

        <div>
            <label for="name" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                Nama Lengkap
            </label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name') }}"
                required
                autofocus
                autocomplete="name"
                placeholder="Masukkan nama lengkap Anda"
                class="input-field"
            >
        </div>

        <div>
            <label for="email" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                Alamat Email Asli
            </label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                required
                autocomplete="email"
                placeholder="nama@gmail.com"
                class="input-field"
            >
        </div>

        <div>
            <label for="password" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                Kata Sandi <span class="text-[11px] font-normal text-slate-400">(min. 8 karakter)</span>
            </label>
            <input
                id="password"
                name="password"
                type="password"
                required
                autocomplete="new-password"
                placeholder="••••••••"
                class="input-field"
            >
        </div>

        <div>
            <label for="password_confirmation" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                Konfirmasi Kata Sandi
            </label>
            <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                required
                autocomplete="new-password"
                placeholder="Ulangi kata sandi"
                class="input-field"
            >
        </div>

        <button type="submit" class="mt-1 flex w-full items-center justify-center rounded-xl border border-cyan-400/40 bg-gradient-to-r from-cyan-600 to-indigo-600 px-4 py-2.5 text-sm font-bold text-white shadow-[0_0_24px_rgba(56,189,248,0.28)] transition hover:from-cyan-500 hover:to-indigo-500">
            Daftar &amp; Kirim Link Verifikasi
        </button>
    </form>

    <div class="mt-6 border-t border-slate-200/60 pt-4 text-center text-xs text-slate-600 dark:border-white/[0.08] dark:text-slate-400">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-bold text-cyan-600 hover:underline dark:text-cyan-400">
            Masuk di sini
        </a>
    </div>
@endsection
