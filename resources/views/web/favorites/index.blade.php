@extends('layouts.app')

@section('title', 'Menu Favorit — FoodRescue')

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-stone-900">Menu Favorit Saya</h1>
                <p class="mt-1 text-sm text-stone-500">Pantau menu restoran favorit Anda agar tidak ketinggalan promo menjelang tutup.</p>
            </div>
            <a href="{{ route('home') }}" class="rounded-xl border border-stone-300 bg-white px-4 py-2 text-xs font-bold text-stone-700 hover:bg-stone-50">
                Jelajah Menu Lain
            </a>
        </div>

        @if ($foods->isEmpty())
            <div class="mt-8 rounded-2xl border border-stone-200 bg-white px-6 py-14 text-center">
                <p class="text-base font-bold text-stone-900">Belum ada menu favorit</p>
                <p class="mt-1 text-sm text-stone-500">Klik tombol "Simpan Favorit" pada halaman detail makanan untuk menyimpannya di sini.</p>
                <a href="{{ route('home') }}" class="mt-4 inline-flex rounded-xl bg-emerald-900 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-800">
                    Jelajah Katalog
                </a>
            </div>
        @else
            <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($foods as $food)
                    <x-food-card :food="$food" />
                @endforeach
            </div>

            @if ($foods->hasPages())
                <div class="mt-8">
                    {{ $foods->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
