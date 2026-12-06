@extends('layouts.app')

@section('title', $partner->business_name . ' — Mitra FoodRescue Bali')

@section('content')
    @php
        $logoUrl = $partner->logo && (str_starts_with($partner->logo, 'http://') || str_starts_with($partner->logo, 'https://'))
            ? $partner->logo
            : ($partner->logo ? Storage::url($partner->logo) : null);
    @endphp

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-stone-600 hover:text-emerald-900">
            &larr; Kembali ke Katalog
        </a>

        {{-- Restaurant Promotional Header --}}
        <div class="mt-5 overflow-hidden rounded-3xl border border-stone-200 bg-white">
            <div class="grid lg:grid-cols-12">
                <div class="p-6 sm:p-8 lg:col-span-7">
                    <div class="flex items-start gap-4">
                        @if ($logoUrl)
                            <img src="{{ $logoUrl }}" alt="{{ $partner->business_name }}" class="h-20 w-20 shrink-0 rounded-2xl border border-stone-200 object-cover">
                        @else
                            <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl bg-emerald-900 text-2xl font-extrabold text-white">
                                {{ strtoupper(substr($partner->business_name, 0, 2)) }}
                            </div>
                        @endif
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-900">
                                    Mitra Terverifikasi
                                </span>
                                @if ($avgRating)
                                    <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold text-amber-900">
                                        ★ {{ number_format($avgRating, 1) }} ({{ $reviews->count() }} ulasan)
                                    </span>
                                @endif
                            </div>
                            <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-stone-900 sm:text-3xl">
                                {{ $partner->business_name }}
                            </h1>
                        </div>
                    </div>

                    @if ($partner->description)
                        <p class="mt-4 text-sm leading-relaxed text-stone-600">{{ $partner->description }}</p>
                    @endif

                    <div class="mt-5 grid gap-3 sm:grid-cols-2 text-xs">
                        @if ($partner->address)
                            <div class="rounded-xl border border-stone-200 bg-[#FAF9F6] p-3">
                                <span class="block font-bold text-stone-500">Alamat</span>
                                <span class="mt-0.5 block font-semibold text-stone-900">{{ $partner->address }}</span>
                            </div>
                        @endif
                        <div class="rounded-xl border border-stone-200 bg-[#FAF9F6] p-3">
                            <span class="block font-bold text-stone-500">Jam Operasional & Kontak</span>
                            <span class="mt-0.5 block font-semibold text-stone-900">
                                {{ $partner->opening_time && $partner->closing_time ? substr((string) $partner->opening_time, 0, 5) . ' – ' . substr((string) $partner->closing_time, 0, 5) : 'Setiap Hari' }}
                                @if ($partner->phone)
                                    &middot; {{ $partner->phone }}
                                @endif
                            </span>
                        </div>
                    </div>

                    @if ($partner->maps_url)
                        <div class="mt-5">
                            <a
                                href="{{ $partner->maps_url }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-900 px-4 py-2.5 text-xs font-bold text-white hover:bg-emerald-800 transition-colors"
                            >
                                📍 Buka Lokasi di Google Maps &rarr;
                            </a>
                        </div>
                    @endif
                </div>

                <div class="border-t border-stone-200 bg-stone-100 lg:col-span-5 lg:border-l lg:border-t-0">
                    @if ($partner->latitude && $partner->longitude)
                        <div id="partner-mini-map" class="h-64 w-full lg:h-full" style="min-height: 260px; z-index: 1;"></div>
                    @elseif ($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $partner->business_name }}" class="h-full w-full object-cover">
                    @endif
                </div>
            </div>
        </div>

        {{-- Active Surplus Menus --}}
        <section class="mt-10">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-extrabold text-stone-900">Menu Hemat Menjelang Tutup ({{ $foods->count() }})</h2>
                    <p class="text-xs text-stone-500">Pesan paket surplus hari ini dan ambil langsung sebelum restoran tutup.</p>
                </div>
            </div>

            @if ($foods->isEmpty())
                <div class="mt-5 rounded-2xl border border-stone-200 bg-white p-10 text-center text-sm text-stone-500">
                    Saat ini belum ada stok makanan sisa yang tersedia dari {{ $partner->business_name }}.
                </div>
            @else
                <div class="mt-5 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($foods as $food)
                        <x-food-card :food="$food" />
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Reviews --}}
        @if ($reviews->isNotEmpty())
            <section class="mt-10">
                <h2 class="text-xl font-extrabold text-stone-900">Ulasan Pembeli</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach ($reviews as $review)
                        <div class="rounded-2xl border border-stone-200 bg-white p-4">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-bold text-stone-900">{{ $review->user?->name ?? 'Pembeli' }}</span>
                                <span class="font-bold text-amber-700">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                            </div>
                            @if ($review->food)
                                <p class="mt-0.5 text-[11px] font-semibold text-emerald-900">{{ $review->food->name }}</p>
                            @endif
                            @if ($review->comment)
                                <p class="mt-1.5 text-xs leading-relaxed text-stone-600">{{ $review->comment }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    @if ($partner->latitude && $partner->longitude)
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
        <script>
            (function () {
                const lat = @json((float) $partner->latitude);
                const lng = @json((float) $partner->longitude);
                const map = L.map('partner-mini-map').setView([lat, lng], 15);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap'
                }).addTo(map);
                L.circleMarker([lat, lng], {
                    radius: 9,
                    color: '#ffffff',
                    fillColor: '#14532d',
                    fillOpacity: 1,
                    weight: 2
                }).addTo(map).bindPopup(@json($partner->business_name)).openPopup();
            })();
        </script>
    @endif
@endsection
