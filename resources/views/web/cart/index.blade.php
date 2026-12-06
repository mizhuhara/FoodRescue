@extends('layouts.app')

@section('title', 'Keranjang Belanja — FoodRescue')

@section('content')
    <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-stone-900">Keranjang Pesanan</h1>
                <p class="mt-1 text-sm text-stone-500">Periksa kembali paket makanan sisa yang ingin Anda selamatkan sebelum checkout.</p>
            </div>
            <a href="{{ route('home') }}" class="rounded-xl border border-stone-300 bg-white px-4 py-2 text-xs font-bold text-stone-700 hover:bg-stone-50">
                Tambah Menu Lain
            </a>
        </div>

        @if ($items === [])
            <div class="mt-8 rounded-2xl border border-stone-200 bg-white px-6 py-14 text-center">
                <p class="text-base font-bold text-stone-900">Keranjang masih kosong</p>
                <p class="mt-1 text-sm text-stone-500">Pilih makanan sisa dari restoran favorit Anda dan masukkan ke keranjang.</p>
                <a href="{{ route('home') }}" class="mt-4 inline-flex rounded-xl bg-emerald-900 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-800">
                    Jelajah Katalog
                </a>
            </div>
        @else
            <div class="mt-6 grid gap-6 lg:grid-cols-12">
                {{-- Cart Items --}}
                <div class="lg:col-span-7 space-y-3">
                    @if ($partner)
                        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs">
                            <span class="font-bold text-emerald-950">{{ $partner->business_name }}</span>
                            @if ($partner->address)
                                <span class="block text-emerald-900/80">{{ $partner->address }}</span>
                            @endif
                        </div>
                    @endif

                    @foreach ($items as $entry)
                        @php $food = $entry['food']; @endphp
                        <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-stone-200 bg-white p-4">
                            <div class="flex items-center gap-3 min-w-0">
                                @if ($food->image_url)
                                    <img src="{{ $food->image_url }}" alt="{{ $food->name }}" class="h-16 w-16 shrink-0 rounded-xl object-cover border border-stone-200">
                                @else
                                    <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-xs font-bold text-emerald-900">
                                        IMG
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <a href="{{ route('foods.show', $food) }}" class="block truncate text-sm font-extrabold text-stone-900 hover:text-emerald-900">
                                        {{ $food->name }}
                                    </a>
                                    <p class="text-xs text-stone-500">
                                        Rp {{ number_format($food->rescue_price, 0, ',', '.') }} / porsi
                                        &middot; Pickup {{ substr((string) $food->pickup_start, 0, 5) }}–{{ substr((string) $food->pickup_end, 0, 5) }}
                                    </p>
                                    <p class="mt-0.5 text-xs font-bold text-emerald-800">
                                        Subtotal: Rp {{ number_format($entry['subtotal'], 0, ',', '.') }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <form method="POST" action="{{ route('cart.update', $food) }}" class="flex items-center gap-1.5">
                                    @csrf
                                    @method('PATCH')
                                    <input
                                        type="number"
                                        name="quantity"
                                        min="1"
                                        max="{{ min($food->stock, 20) }}"
                                        value="{{ $entry['quantity'] }}"
                                        class="w-16 rounded-lg border border-stone-300 px-2 py-1 text-center text-xs font-bold"
                                    >
                                    <button type="submit" class="rounded-lg border border-stone-300 bg-stone-50 px-2.5 py-1 text-xs font-semibold text-stone-700 hover:bg-stone-100 cursor-pointer">
                                        Ubah
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('cart.remove', $food) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Checkout Summary --}}
                <div class="lg:col-span-5">
                    <div class="sticky top-24 rounded-2xl border border-stone-200 bg-white p-6">
                        <h2 class="text-base font-extrabold text-stone-900">Ringkasan Pesanan</h2>
                        <div class="mt-4 space-y-2 text-xs">
                            <div class="flex justify-between text-stone-600">
                                <span>Total Item</span>
                                <span class="font-bold text-stone-900">{{ collect($items)->sum('quantity') }} porsi</span>
                            </div>
                            <div class="flex justify-between text-emerald-800">
                                <span>Total Hemat</span>
                                <span class="font-bold">-Rp {{ number_format($totalSavings, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between text-stone-600">
                                <span>Metode Pembayaran</span>
                                <span class="font-bold text-stone-900">Bayar di Restoran</span>
                            </div>
                        </div>

                        <div class="mt-4 flex items-center justify-between border-t border-stone-200 pt-4">
                            <span class="text-sm font-bold text-stone-700">Total Bayar</span>
                            <span class="text-xl font-extrabold text-stone-900">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                        </div>

                        <form method="POST" action="{{ route('cart.checkout') }}" class="mt-5">
                            @csrf
                            <button type="submit" class="w-full rounded-xl bg-emerald-900 px-5 py-3 text-sm font-extrabold text-white hover:bg-emerald-800 transition-colors cursor-pointer">
                                Konfirmasi & Buat Pesanan
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
