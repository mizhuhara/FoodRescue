@extends('layouts.app')

@section('title', 'Masuk — FoodRescue')

@section('content')
    <div class="mx-auto max-w-md px-4 py-12 sm:px-6">
        <div class="rounded-2xl border border-stone-200 bg-white p-6 sm:p-8">
            <h1 class="text-2xl font-extrabold tracking-tight text-stone-900">Masuk ke FoodRescue</h1>
            <p class="mt-1.5 text-sm text-stone-500">Masuk sebagai pembeli atau pengelola restoran mitra.</p>

            <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-semibold text-stone-700">Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-emerald-900 focus:outline-none focus:ring-2 focus:ring-emerald-900/15"
                    >
                    @error('email')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-stone-700">Kata Sandi</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        required
                        class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-emerald-900 focus:outline-none focus:ring-2 focus:ring-emerald-900/15"
                    >
                </div>

                <label class="flex items-center gap-2 text-xs text-stone-600">
                    <input type="checkbox" name="remember" class="rounded border-stone-300 text-emerald-900 focus:ring-emerald-900">
                    <span>Ingat saya</span>
                </label>

                <button type="submit" class="w-full rounded-xl bg-emerald-900 px-4 py-3 text-sm font-bold text-white hover:bg-emerald-800 transition-colors cursor-pointer">
                    Masuk
                </button>
            </form>

            @if (app()->isLocal())
                <div class="mt-6 rounded-xl border border-stone-200 bg-[#FAF9F6] p-4 text-xs text-stone-600 space-y-1.5">
                    <p class="font-bold text-stone-900">Akun Demo (Local):</p>
                    <p>Pembeli: <code class="font-mono text-stone-800">customer@foodrescue.test</code> / <code class="font-mono text-stone-800">password</code></p>
                    <p>Restoran: <code class="font-mono text-stone-800">partner@foodrescue.test</code> / <code class="font-mono text-stone-800">password</code></p>
                </div>
            @endif

            <p class="mt-6 text-center text-xs text-stone-500">
                Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-emerald-900 underline">Daftar sekarang</a>
            </p>
        </div>
    </div>
@endsection
