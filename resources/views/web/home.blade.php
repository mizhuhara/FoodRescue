@extends('layouts.app')

@section('title', 'FoodRescue Bali — Nikmati Kuliner Restoran Terbaik, Hemat s/d 65% Menjelang Tutup')

@section('content')
    {{-- Editorial Hero Section --}}
    <section class="border-b border-stone-200 bg-white">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
            <div class="grid gap-10 lg:grid-cols-12 lg:items-center">
                <div class="lg:col-span-6">
                    <div class="inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3.5 py-1 text-xs font-bold text-emerald-900">
                        <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                        {{ $stats['active_partners'] }} Restoran Mitra Aktif di Bali
                    </div>

                    <h1 class="mt-4 text-3xl font-extrabold tracking-tight text-stone-900 sm:text-4xl lg:text-[44px] lg:leading-[1.12]">
                        Kuliner restoran terbaik, harga hemat menjelang tutup.
                    </h1>

                    <p class="mt-4 text-base leading-relaxed text-stone-600">
                        Cicipi hidangan berkualitas dari restoran ternama di Seminyak, Ubud, Jimbaran, hingga Nusa Dua dengan potongan harga hingga 65% sebelum jam tutup. Nikmat untuk Anda, menguntungkan bagi restoran, dan zero food waste.
                    </p>

                    {{-- Search Form --}}
                    <form method="GET" action="{{ route('home') }}" class="mt-6 flex flex-col gap-2.5 sm:flex-row">
                        <div class="relative grow">
                            <input
                                type="text"
                                name="search"
                                value="{{ $filters['search'] }}"
                                placeholder="Cari restoran atau menu (mis. Cuca, Warung Nia, Seafood)..."
                                class="w-full rounded-xl border border-stone-300 bg-white py-3 pl-4 pr-4 text-sm text-stone-900 placeholder:text-stone-400 focus:border-emerald-900 focus:outline-none focus:ring-2 focus:ring-emerald-900/15"
                            >
                        </div>
                        @if ($filters['area'])
                            <input type="hidden" name="area" value="{{ $filters['area'] }}">
                        @endif
                        @if ($filters['category'])
                            <input type="hidden" name="category" value="{{ $filters['category'] }}">
                        @endif
                        <button type="submit" class="shrink-0 rounded-xl bg-emerald-900 px-6 py-3 text-sm font-bold text-white hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-900/30 transition-colors cursor-pointer">
                            Cari Promo
                        </button>
                    </form>

                    {{-- Area Quick Filters --}}
                    <div class="mt-4 flex flex-wrap items-center gap-1.5">
                        <span class="mr-1 text-xs font-semibold text-stone-500">Area populer:</span>
                        <a
                            href="{{ route('home', array_filter(['search' => $filters['search'], 'category' => $filters['category'], 'sort' => $filters['sort']])) }}"
                            class="rounded-full px-3 py-1 text-xs font-semibold transition-colors {{ $filters['area'] === '' ? 'bg-stone-900 text-white' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }}"
                        >
                            Semua
                        </a>
                        @foreach ($areas as $areaName)
                            <a
                                href="{{ route('home', array_filter(['area' => $areaName, 'search' => $filters['search'], 'category' => $filters['category'], 'sort' => $filters['sort']])) }}"
                                class="rounded-full px-3 py-1 text-xs font-semibold transition-colors {{ $filters['area'] === $areaName ? 'bg-stone-900 text-white' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }}"
                            >
                                {{ $areaName }}
                            </a>
                        @endforeach
                    </div>

                    {{-- Trust Metrics Strip --}}
                    <div class="mt-7 grid grid-cols-3 gap-4 border-t border-stone-200 pt-5">
                        <div>
                            <span class="block text-xl font-extrabold text-emerald-900">{{ $stats['available_foods'] }}+</span>
                            <span class="text-xs font-medium text-stone-500">Paket Hemat Hari Ini</span>
                        </div>
                        <div>
                            <span class="block text-xl font-extrabold text-stone-900">{{ $stats['active_partners'] }}</span>
                            <span class="text-xs font-medium text-stone-500">Restoran Terverifikasi</span>
                        </div>
                        <div>
                            <span class="block text-xl font-extrabold text-amber-700">s/d 65%</span>
                            <span class="text-xs font-medium text-stone-500">Potongan Harga</span>
                        </div>
                    </div>
                </div>

                {{-- Right: Real Bali Restaurant Photo Showcase Bento --}}
                <div class="lg:col-span-6">
                    @if ($heroFoods->isNotEmpty())
                        <div class="grid grid-cols-2 gap-3">
                            @php $lead = $heroFoods->first(); @endphp
                            <a href="{{ route('foods.show', $lead) }}" class="group relative col-span-2 block h-56 overflow-hidden rounded-2xl border border-stone-200 bg-stone-100 sm:h-64">
                                <img src="{{ $lead->image_url }}" alt="{{ $lead->name }}" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/20 to-transparent"></div>
                                <span class="absolute left-3.5 top-3.5 rounded-lg bg-rose-600 px-2.5 py-1 text-xs font-extrabold text-white">
                                    Hemat {{ $lead->discount_percent }}%
                                </span>
                                <div class="absolute inset-x-4 bottom-4 text-white">
                                    <p class="text-xs font-semibold text-emerald-200">{{ $lead->partner?->business_name }}</p>
                                    <p class="mt-0.5 line-clamp-1 text-lg font-extrabold">{{ $lead->name }}</p>
                                    <div class="mt-1 flex items-center gap-2 text-xs">
                                        <span class="font-extrabold text-amber-300">Rp {{ number_format($lead->rescue_price, 0, ',', '.') }}</span>
                                        <span class="text-white/70 line-through">Rp {{ number_format($lead->original_price, 0, ',', '.') }}</span>
                                    </div>
                                </div>
                            </a>

                            @foreach ($heroFoods->slice(1, 2) as $subFood)
                                <a href="{{ route('foods.show', $subFood) }}" class="group relative block h-40 overflow-hidden rounded-2xl border border-stone-200 bg-stone-100">
                                    <img src="{{ $subFood->image_url }}" alt="{{ $subFood->name }}" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105">
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/20 to-transparent"></div>
                                    <span class="absolute left-2.5 top-2.5 rounded-md bg-rose-600 px-2 py-0.5 text-[10px] font-extrabold text-white">
                                        -{{ $subFood->discount_percent }}%
                                    </span>
                                    <div class="absolute inset-x-3 bottom-3 text-white">
                                        <p class="line-clamp-1 text-xs font-bold">{{ $subFood->partner?->business_name }}</p>
                                        <p class="text-xs font-extrabold text-amber-300">Rp {{ number_format($subFood->rescue_price, 0, ',', '.') }}</p>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-2xl border border-stone-200 bg-[#FAF9F6] p-8 text-center">
                            <p class="text-sm font-bold text-stone-900">Restoran Mitra FoodRescue</p>
                            <p class="mt-1 text-xs text-stone-500">Menu hemat menjelang tutup diperbarui setiap hari.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- Spotlight Restoran Mitra (Nilai Promosi untuk Restoran) --}}
    @if ($featuredPartners->isNotEmpty())
        <section class="border-b border-stone-200 bg-[#FAF9F6]">
            <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
                <div class="flex items-end justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-emerald-900">Promosi Mitra Pilihan</p>
                        <h2 class="mt-0.5 text-xl font-extrabold tracking-tight text-stone-900">Restoran Partner di Bali</h2>
                    </div>
                    @if ($filters['partner'] > 0)
                        <a href="{{ route('home') }}" class="text-xs font-bold text-emerald-900 underline underline-offset-4">
                            Tampilkan Semua Restoran
                        </a>
                    @endif
                </div>

                <div class="mt-4 flex gap-3 overflow-x-auto pb-2">
                    @foreach ($featuredPartners as $partner)
                        @php
                            $isSelected = $filters['partner'] === $partner->id;
                            $logoUrl = $partner->logo && (str_starts_with($partner->logo, 'http://') || str_starts_with($partner->logo, 'https://'))
                                ? $partner->logo
                                : ($partner->logo ? Storage::url($partner->logo) : null);
                        @endphp
                        <a
                            href="{{ route('home', ['partner' => $partner->id]) }}#katalog"
                            class="flex w-60 shrink-0 items-center gap-3 rounded-2xl border p-3 transition-all {{ $isSelected ? 'border-emerald-900 bg-emerald-50' : 'border-stone-200 bg-white hover:border-stone-300 hover:shadow-xs' }}"
                        >
                            @if ($logoUrl)
                                <img src="{{ $logoUrl }}" alt="{{ $partner->business_name }}" loading="lazy" class="h-12 w-12 shrink-0 rounded-xl object-cover border border-stone-200">
                            @else
                                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-900 text-sm font-extrabold text-white">
                                    {{ strtoupper(substr($partner->business_name, 0, 2)) }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-stone-900">{{ $partner->business_name }}</p>
                                <p class="truncate text-[11px] text-stone-500">
                                    {{ $partner->closing_time ? 'Tutup ' . substr((string) $partner->closing_time, 0, 5) : 'Mitra Terverifikasi' }}
                                    &middot; {{ $partner->foods_count }} promo
                                </p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Filter & Catalog Section --}}
    <section id="katalog" class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
            {{-- Category Pills --}}
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('home', array_filter(['search' => $filters['search'], 'area' => $filters['area'], 'sort' => $filters['sort']])) }}#katalog"
                    class="rounded-full border px-3.5 py-1.5 text-xs font-bold transition-colors {{ $filters['category'] === 0 && $filters['partner'] === 0 ? 'border-emerald-900 bg-emerald-900 text-white' : 'border-stone-200 bg-white text-stone-700 hover:border-stone-300' }}"
                >
                    Semua Kategori
                </a>
                @foreach ($categories as $category)
                    <a
                        href="{{ route('home', array_filter(['category' => $category->id, 'area' => $filters['area'], 'search' => $filters['search'], 'sort' => $filters['sort']])) }}#katalog"
                        class="rounded-full border px-3.5 py-1.5 text-xs font-bold transition-colors {{ $filters['category'] === $category->id ? 'border-emerald-900 bg-emerald-900 text-white' : 'border-stone-200 bg-white text-stone-700 hover:border-stone-300' }}"
                    >
                        {{ $category->name }}
                    </a>
                @endforeach
            </div>

            {{-- Sort Control --}}
            <form method="GET" action="{{ route('home') }}#katalog" class="flex items-center gap-2 text-xs">
                @if ($filters['search']) <input type="hidden" name="search" value="{{ $filters['search'] }}"> @endif
                @if ($filters['area']) <input type="hidden" name="area" value="{{ $filters['area'] }}"> @endif
                @if ($filters['category']) <input type="hidden" name="category" value="{{ $filters['category'] }}"> @endif
                @if ($filters['partner']) <input type="hidden" name="partner" value="{{ $filters['partner'] }}"> @endif
                <label for="sort" class="font-semibold text-stone-500">Urutkan:</label>
                <select
                    id="sort"
                    name="sort"
                    onchange="this.form.submit()"
                    class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-xs font-bold text-stone-800 focus:border-emerald-900 focus:outline-none"
                >
                    <option value="closing_soon" @selected($filters['sort'] === 'closing_soon')>Paling Cepat Tutup</option>
                    <option value="highest_discount" @selected($filters['sort'] === 'highest_discount')>Diskon Terbesar</option>
                    <option value="cheapest" @selected($filters['sort'] === 'cheapest')>Harga Termurah</option>
                </select>
            </form>
        </div>

        {{-- Food Grid --}}
        @if ($foods->isNotEmpty())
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
        @else
            <div class="mt-8 rounded-2xl border border-stone-200 bg-white px-6 py-14 text-center">
                <p class="text-base font-bold text-stone-900">Belum ada paket promo yang cocok</p>
                <p class="mt-1 text-sm text-stone-500">Coba ganti area, kategori, atau kata kunci pencarian.</p>
                <a href="{{ route('home') }}" class="mt-4 inline-flex rounded-xl border border-stone-300 bg-white px-4 py-2 text-sm font-bold text-stone-700 hover:bg-stone-50">
                    Reset Filter
                </a>
            </div>
        @endif
    </section>

    {{-- Restaurant Partner Value Proposition Banner --}}
    <section class="mx-auto max-w-6xl px-4 pb-12 sm:px-6 lg:px-8">
        <div class="overflow-hidden rounded-3xl bg-emerald-950 p-8 text-white sm:p-10">
            <div class="grid gap-8 lg:grid-cols-12 lg:items-center">
                <div class="lg:col-span-7">
                    <span class="inline-flex rounded-full bg-amber-400/20 px-3 py-1 text-xs font-bold text-amber-300">
                        Untuk Pemilik Restoran, Kafe & Bakery
                    </span>
                    <h2 class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">
                        Ubah stok sisa akhir hari jadi pemasukan & pelanggan baru.
                    </h2>
                    <p class="mt-3 text-sm leading-relaxed text-emerald-100/90">
                        Selain mengurangi kerugian makanan terbuang, restoran Anda tampil di katalog FoodRescue untuk menjangkau wisatawan dan warga lokal yang belum pernah mencoba menu Anda.
                    </p>
                    <div class="mt-6 flex flex-wrap gap-3">
                        <a href="{{ route('register', ['role' => 'PARTNER']) }}" class="rounded-xl bg-amber-400 px-5 py-3 text-sm font-extrabold text-stone-950 hover:bg-amber-300 transition-colors">
                            Daftarkan Restoran Anda
                        </a>
                        <a href="#cara-kerja" class="rounded-xl border border-white/25 px-5 py-3 text-sm font-bold text-white hover:bg-white/10 transition-colors">
                            Pelajari Cara Kerja
                        </a>
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-2 lg:col-span-5">
                    <div class="rounded-2xl border border-white/15 bg-white/5 p-4">
                        <p class="text-sm font-extrabold text-amber-300">Promosi Brand Gratis</p>
                        <p class="mt-1 text-xs text-emerald-100/80">Foto, lokasi, dan jam operasional restoran tampil di Web & Aplikasi Mobile.</p>
                    </div>
                    <div class="rounded-2xl border border-white/15 bg-white/5 p-4">
                        <p class="text-sm font-extrabold text-amber-300">Kontrol Penuh Stok</p>
                        <p class="mt-1 text-xs text-emerald-100/80">Atur jumlah porsi sisa, harga diskon, dan jendela jam ambil dalam hitungan detik.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- How It Works --}}
    <section id="cara-kerja" class="border-t border-stone-200 bg-white">
        <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="max-w-xl">
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-900">Alur Penyelamatan</p>
                <h2 class="mt-1 text-2xl font-extrabold tracking-tight text-stone-900">Cara kerja FoodRescue</h2>
            </div>

            <div class="mt-8 grid gap-6 md:grid-cols-3">
                <div class="rounded-2xl border border-stone-200 bg-[#FAF9F6] p-6">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-900 text-xs font-bold text-white">1</span>
                    <h3 class="mt-4 text-base font-bold text-stone-900">Pilih paket menjelang tutup</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-stone-600">
                        Restoran mempublikasikan surplus makanan layak konsumsi dengan potongan harga dan jam ambil sebelum tutup.
                    </p>
                </div>

                <div class="rounded-2xl border border-stone-200 bg-[#FAF9F6] p-6">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-900 text-xs font-bold text-white">2</span>
                    <h3 class="mt-4 text-base font-bold text-stone-900">Kunci porsi & dapat kode pickup</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-stone-600">
                        Pesan langsung dari Web atau Aplikasi Mobile. Begitu restoran menyiapkan paket, kode pickup otomatis muncul.
                    </p>
                </div>

                <div class="rounded-2xl border border-stone-200 bg-[#FAF9F6] p-6">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-900 text-xs font-bold text-white">3</span>
                    <h3 class="mt-4 text-base font-bold text-stone-900">Ambil langsung di restoran</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-stone-600">
                        Tunjukkan kode pickup ke kasir sesuai jam ambil, bayar harga hemat, dan nikmati hidangan berkualitas.
                    </p>
                </div>
            </div>
        </div>
    </section>
@endsection
