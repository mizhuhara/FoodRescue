@extends('layouts.app')

@section('title', $food->name . ' — FoodRescue')

@section('content')
    @php
        $pickupStart = substr((string) $food->pickup_start, 0, 5);
        $pickupEnd = substr((string) $food->pickup_end, 0, 5);
        $deadlinePassed = now()->format('H:i:s') >= (string) $food->pickup_end;
        $savings = max(0, $food->original_price - $food->rescue_price);
    @endphp

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-stone-600 hover:text-emerald-900">
            &larr; Kembali ke katalog
        </a>

        <div class="mt-6 grid gap-8 lg:grid-cols-12">
            {{-- Left: Image & Description --}}
            <div class="lg:col-span-7 space-y-6">
                <div class="overflow-hidden rounded-2xl border border-stone-200 bg-white">
                    <div class="relative aspect-[16/10] w-full bg-stone-100">
                        @if ($food->image_url)
                            <img src="{{ $food->image_url }}" alt="{{ $food->name }}" class="h-full w-full object-cover">
                        @else
                            <div class="flex h-full w-full flex-col items-center justify-center bg-gradient-to-br from-emerald-100 to-amber-50 p-8 text-center">
                                <span class="rounded-full bg-white px-3 py-1 text-xs font-bold uppercase tracking-wide text-emerald-900">
                                    {{ $food->category?->name ?? 'Menu Sisa' }}
                                </span>
                                <h2 class="mt-3 text-2xl font-extrabold text-stone-900">{{ $food->name }}</h2>
                            </div>
                        @endif

                        <span class="absolute left-4 top-4 rounded-lg bg-rose-600 px-3 py-1 text-xs font-bold text-white">
                            Diskon {{ $food->discount_percent }}%
                        </span>
                    </div>

                    <div class="p-6">
                        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                            <span class="rounded-md bg-stone-100 px-2.5 py-1 text-stone-700">{{ $food->category?->name }}</span>
                            <span class="rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1 text-amber-900">
                                Pickup {{ $pickupStart }} – {{ $pickupEnd }}
                            </span>
                            <span class="rounded-md bg-emerald-50 px-2.5 py-1 text-emerald-900">
                                Sisa {{ $food->stock }} porsi
                            </span>
                        </div>

                        <div class="mt-4 flex flex-wrap items-start justify-between gap-3">
                            <h1 class="text-2xl font-extrabold tracking-tight text-stone-900 sm:text-3xl">
                                {{ $food->name }}
                            </h1>
                            @auth
                                <form method="POST" action="{{ route('favorites.toggle', $food) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs font-bold transition-colors cursor-pointer {{ $isFavorited ? 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100' : 'border-stone-200 bg-white text-stone-700 hover:bg-stone-50' }}">
                                        <span>{{ $isFavorited ? '♥ Tersimpan' : '♡ Simpan Favorit' }}</span>
                                    </button>
                                </form>
                            @endauth
                        </div>

                        @if ($food->reviews_avg_rating)
                            <p class="mt-1.5 text-xs font-bold text-amber-800">
                                ★ {{ number_format((float) $food->reviews_avg_rating, 1) }} / 5.0
                                <span class="font-medium text-stone-500">({{ $food->reviews_count }} ulasan pembeli)</span>
                            </p>
                        @endif

                        <p class="mt-3 text-sm leading-relaxed text-stone-600">
                            {{ $food->description ?: 'Makanan sisa harian berkualitas dari restoran mitra, siap diambil sebelum jam tutup.' }}
                        </p>
                    </div>
                </div>

                {{-- Restaurant Info --}}
                <div class="rounded-2xl border border-stone-200 bg-white p-6">
                    <p class="text-xs font-bold uppercase tracking-wider text-stone-500">Lokasi Pengambilan (Restoran)</p>
                    <h2 class="mt-2 text-lg font-bold text-stone-900">
                        <a href="{{ route('partners.show', $food->partner) }}" class="hover:text-emerald-900 hover:underline">
                            {{ $food->partner?->business_name }}
                        </a>
                    </h2>
                    @if ($food->partner?->description)
                        <p class="mt-1 text-sm text-stone-600">{{ $food->partner->description }}</p>
                    @endif
                    <div class="mt-4 flex flex-wrap gap-4 text-xs text-stone-600">
                        @if ($food->partner?->address)
                            <span>Alamat: <strong class="text-stone-900">{{ $food->partner->address }}</strong></span>
                        @endif
                        @if ($food->partner?->phone)
                            <span>Telepon: <strong class="text-stone-900">{{ $food->partner->phone }}</strong></span>
                        @endif
                        @if ($food->partner?->opening_time && $food->partner?->closing_time)
                            <span>Jam Buka: <strong class="text-stone-900">{{ substr((string) $food->partner->opening_time, 0, 5) }} – {{ substr((string) $food->partner->closing_time, 0, 5) }}</strong></span>
                        @endif
                    </div>
                    @if ($food->partner?->latitude && $food->partner?->longitude)
                        <div class="mt-4 overflow-hidden rounded-xl border border-stone-200 bg-stone-100">
                            <iframe
                                title="Peta Lokasi {{ $food->partner->business_name }}"
                                src="https://maps.google.com/maps?q={{ $food->partner->latitude }},{{ $food->partner->longitude }}&z=16&output=embed"
                                class="h-52 w-full border-0"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                                allowfullscreen
                            ></iframe>
                        </div>
                    @endif
                    @if ($food->partner?->maps_url)
                        <div class="mt-3">
                            <a
                                href="{{ $food->partner->maps_url }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-bold text-emerald-900 hover:bg-emerald-100 transition-colors"
                            >
                                📍 Buka Lokasi di Google Maps &rarr;
                            </a>
                        </div>
                    @endif
                </div>

                {{-- Customer Reviews --}}
                <div class="rounded-2xl border border-stone-200 bg-white p-6">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-stone-500">Ulasan Pembeli</p>
                        @if ($food->reviews_avg_rating)
                            <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-bold text-amber-900">
                                ★ {{ number_format((float) $food->reviews_avg_rating, 1) }} ({{ $food->reviews_count }})
                            </span>
                        @endif
                    </div>

                    @if ($food->reviews->isEmpty())
                        <p class="mt-3 text-sm text-stone-500">Belum ada ulasan untuk paket ini. Jadilah yang pertama setelah mengambil pesanan!</p>
                    @else
                        <div class="mt-4 space-y-3">
                            @foreach ($food->reviews as $review)
                                <div class="rounded-xl border border-stone-100 bg-[#FAF9F6] p-3.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-bold text-stone-900">{{ $review->user?->name ?? 'Pembeli' }}</span>
                                        <span class="text-xs font-bold text-amber-700">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                                    </div>
                                    @if ($review->comment)
                                        <p class="mt-1 text-xs leading-relaxed text-stone-600">{{ $review->comment }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- Right: Order Box --}}
            <div class="lg:col-span-5">
                <div class="sticky top-24 rounded-2xl border border-stone-200 bg-white p-6">
                    <p class="text-xs font-bold uppercase tracking-wider text-stone-500">Harga Penyelamatan</p>

                    <div class="mt-2 flex items-baseline gap-3">
                        <span class="text-3xl font-extrabold tracking-tight text-stone-900">
                            Rp {{ number_format($food->rescue_price, 0, ',', '.') }}
                        </span>
                        <span class="text-sm text-stone-400 line-through">
                            Rp {{ number_format($food->original_price, 0, ',', '.') }}
                        </span>
                    </div>

                    <p class="mt-1 text-xs font-semibold text-emerald-800">
                        Anda hemat Rp {{ number_format($savings, 0, ',', '.') }} per porsi
                    </p>

                    <div class="mt-5 rounded-xl border border-stone-200 bg-[#FAF9F6] p-4 text-xs space-y-2">
                        <div class="flex justify-between">
                            <span class="text-stone-500">Jendela Pickup</span>
                            <span class="font-bold text-stone-900">{{ $pickupStart }} – {{ $pickupEnd }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-stone-500">Stok Tersisa</span>
                            <span class="font-bold text-stone-900">{{ $food->stock }} porsi</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-stone-500">Pembayaran</span>
                            <span class="font-bold text-stone-900">Bayar saat ambil di toko</span>
                        </div>
                    </div>

                    @if ($deadlinePassed)
                        <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900">
                            Jendela pickup hari ini ({{ $pickupStart }} – {{ $pickupEnd }}) sudah berakhir. Menu tidak dapat dipesan di luar jam pickup.
                        </div>
                    @elseif ($food->stock <= 0)
                        <div class="mt-5 rounded-xl border border-stone-200 bg-stone-100 p-4 text-xs font-semibold text-stone-600">
                            Stok untuk menu ini sudah habis.
                        </div>
                    @else
                        @auth
                            @if (auth()->user()->role === \App\Enums\UserRole::Customer)
                                <form method="POST" action="{{ route('orders.store', $food) }}" class="mt-6 space-y-4">
                                    @csrf
                                    <div>
                                        <label for="quantity" class="block text-xs font-semibold text-stone-700">Jumlah Porsi</label>
                                        <div class="mt-1.5 flex items-center gap-2">
                                            <button type="button" id="qty-minus" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-stone-300 bg-white text-base font-bold text-stone-700 hover:bg-stone-100 cursor-pointer">−</button>
                                            <input
                                                id="quantity"
                                                type="number"
                                                name="quantity"
                                                min="1"
                                                max="{{ min($food->stock, 20) }}"
                                                value="{{ old('quantity', 1) }}"
                                                data-unit-price="{{ $food->rescue_price }}"
                                                data-unit-savings="{{ $savings }}"
                                                class="w-full rounded-xl border border-stone-300 px-3.5 py-2 text-center text-sm font-bold text-stone-900 focus:border-emerald-900 focus:outline-none focus:ring-2 focus:ring-emerald-900/15"
                                            >
                                            <button type="button" id="qty-plus" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-stone-300 bg-white text-base font-bold text-stone-700 hover:bg-stone-100 cursor-pointer">+</button>
                                        </div>
                                        @error('quantity')
                                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs">
                                        <div class="flex items-center justify-between">
                                            <span class="font-medium text-emerald-900">Estimasi Total</span>
                                            <span id="live-order-total" class="text-base font-extrabold text-emerald-950">Rp {{ number_format($food->rescue_price, 0, ',', '.') }}</span>
                                        </div>
                                        <p id="live-order-savings" class="mt-0.5 text-right text-[11px] font-semibold text-emerald-800">
                                            Total hemat Rp {{ number_format($savings, 0, ',', '.') }}
                                        </p>
                                    </div>

                                    <div class="grid gap-2.5 sm:grid-cols-2">
                                        <button type="submit" formaction="{{ route('cart.add', $food) }}" class="w-full rounded-xl border border-emerald-900 bg-white px-4 py-3 text-sm font-bold text-emerald-900 hover:bg-emerald-50 transition-colors cursor-pointer">
                                            + Keranjang
                                        </button>
                                        <button type="submit" class="w-full rounded-xl bg-emerald-900 px-4 py-3 text-sm font-bold text-white hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-900/30 transition-colors cursor-pointer">
                                            Pesan Langsung
                                        </button>
                                    </div>
                                </form>

                                <script>
                                    (function () {
                                        const input = document.getElementById('quantity');
                                        const minus = document.getElementById('qty-minus');
                                        const plus = document.getElementById('qty-plus');
                                        const totalEl = document.getElementById('live-order-total');
                                        const savingsEl = document.getElementById('live-order-savings');
                                        if (!input) return;

                                        const unitPrice = Number(input.dataset.unitPrice || 0);
                                        const unitSavings = Number(input.dataset.unitSavings || 0);
                                        const max = Number(input.max || 20);
                                        const fmt = (n) => 'Rp ' + n.toLocaleString('id-ID');

                                        function sync() {
                                            const qty = Math.max(1, Math.min(max, Number(input.value) || 1));
                                            input.value = qty;
                                            if (totalEl) totalEl.textContent = fmt(qty * unitPrice);
                                            if (savingsEl) savingsEl.textContent = 'Total hemat ' + fmt(qty * unitSavings);
                                        }

                                        minus?.addEventListener('click', () => { input.value = (Number(input.value) || 1) - 1; sync(); });
                                        plus?.addEventListener('click', () => { input.value = (Number(input.value) || 1) + 1; sync(); });
                                        input.addEventListener('input', sync);
                                        sync();
                                    })();
                                </script>
                            @else
                                <div class="mt-5 rounded-xl border border-stone-200 bg-stone-50 p-4 text-xs text-stone-600">
                                    Anda masuk sebagai <strong>{{ auth()->user()->role->value }}</strong>. Gunakan akun pembeli (Customer) untuk memesan makanan.
                                </div>
                            @endif
                        @else
                            <div class="mt-6 space-y-2.5">
                                <a href="{{ route('login') }}" class="flex w-full items-center justify-center rounded-xl bg-emerald-900 px-4 py-3 text-sm font-bold text-white hover:bg-emerald-800 transition-colors">
                                    Masuk untuk Memesan
                                </a>
                                <p class="text-center text-xs text-stone-500">
                                    Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-emerald-900 underline">Daftar gratis</a>
                                </p>
                            </div>
                        @endauth
                    @endif
                </div>
            </div>
        </div>

        {{-- Other Foods from Same Restaurant --}}
        @if ($otherFoods->isNotEmpty())
            <section class="mt-12 border-t border-stone-200 pt-10">
                <h2 class="text-xl font-extrabold text-stone-900">Menu lain dari {{ $food->partner?->business_name }}</h2>
                <div class="mt-5 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($otherFoods as $other)
                        <x-food-card :food="$other" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
