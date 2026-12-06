@extends('layouts.app')

@section('title', 'Dashboard Restoran — FoodRescue')

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-900">Portal Mitra Restoran</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-stone-900">{{ $partner->business_name }}</h1>
                <p class="mt-0.5 text-sm text-stone-500">{{ $partner->address ?: 'Alamat belum dilengkapi' }}</p>
            </div>
            <span class="rounded-full border px-3.5 py-1 text-xs font-bold {{ $partner->status === \App\Enums\PartnerStatus::Approved ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-amber-200 bg-amber-50 text-amber-900' }}">
                Status Akun: {{ $partner->status->value }}
            </span>
        </div>

        {{-- Stats --}}
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-stone-200 bg-white p-5">
                <span class="text-xs font-semibold text-stone-500">Menu Sisa Aktif</span>
                <p class="mt-2 text-2xl font-extrabold text-emerald-900">{{ $stats['active_foods'] }}</p>
            </div>
            <div class="rounded-2xl border border-stone-200 bg-white p-5">
                <span class="text-xs font-semibold text-stone-500">Pesanan Berjalan</span>
                <p class="mt-2 text-2xl font-extrabold text-amber-700">{{ $stats['pending_orders'] }}</p>
            </div>
            <div class="rounded-2xl border border-stone-200 bg-white p-5">
                <span class="text-xs font-semibold text-stone-500">Total Porsi Terselamatkan</span>
                <p class="mt-2 text-2xl font-extrabold text-stone-900">{{ $stats['portions_rescued'] }}</p>
            </div>
            <div class="rounded-2xl border border-stone-200 bg-white p-5">
                <span class="text-xs font-semibold text-stone-500">Pendapatan Penyelamatan</span>
                <p class="mt-2 text-2xl font-extrabold text-stone-900">Rp {{ number_format($stats['revenue'], 0, ',', '.') }}</p>
            </div>
        </div>

        {{-- Operating Hours Strip --}}
        <form method="POST" action="{{ route('partner.hours.update') }}" class="mt-6 flex flex-wrap items-end gap-3 rounded-2xl border border-stone-200 bg-white p-4">
            @csrf
            @method('PATCH')
            <div class="mr-auto">
                <p class="text-xs font-bold uppercase tracking-wider text-stone-500">Jam Operasional Restoran</p>
                <p class="text-xs text-stone-500">Digunakan sebagai acuan batas tutup pengambilan makanan sisa.</p>
            </div>
            <div>
                <label for="opening_time" class="block text-[11px] font-semibold text-stone-600">Jam Buka</label>
                <input id="opening_time" type="time" name="opening_time" value="{{ old('opening_time', $partner->opening_time ? substr((string) $partner->opening_time, 0, 5) : '09:00') }}" required class="mt-1 rounded-lg border border-stone-300 px-2.5 py-1.5 text-xs font-semibold text-stone-800 focus:border-emerald-900 focus:outline-none">
            </div>
            <div>
                <label for="closing_time" class="block text-[11px] font-semibold text-stone-600">Jam Tutup</label>
                <input id="closing_time" type="time" name="closing_time" value="{{ old('closing_time', $partner->closing_time ? substr((string) $partner->closing_time, 0, 5) : '21:30') }}" required class="mt-1 rounded-lg border border-stone-300 px-2.5 py-1.5 text-xs font-semibold text-stone-800 focus:border-emerald-900 focus:outline-none">
            </div>
            <button type="submit" class="rounded-lg bg-stone-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-stone-800 cursor-pointer">
                Simpan Jam
            </button>
            @error('closing_time')
                <p class="w-full text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </form>

        <div class="mt-8 grid gap-8 lg:grid-cols-12">
            {{-- Left: Add Surplus Food Form --}}
            <div class="lg:col-span-5">
                <div class="rounded-2xl border border-stone-200 bg-white p-6">
                    <h2 class="text-lg font-bold text-stone-900">Tambah Menu Sisa Hari Ini</h2>
                    <p class="mt-1 text-xs text-stone-500">Pasang harga lebih rendah dari harga normal dan tentukan jam ambil sebelum tutup.</p>

                    <form method="POST" action="{{ route('partner.foods.store') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                        @csrf
                        <div>
                            <label for="name" class="block text-xs font-semibold text-stone-700">Nama Makanan</label>
                            <input id="name" type="text" name="name" value="{{ old('name') }}" required placeholder="mis. Paket Nasi Ayam Sisa Sore" class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm focus:border-emerald-900 focus:outline-none">
                            @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="image" class="block text-xs font-semibold text-stone-700">Foto Makanan (Opsional, maks. 2MB)</label>
                            <input id="image" type="file" name="image" accept="image/*" class="mt-1 block w-full rounded-xl border border-stone-300 px-3 py-1.5 text-xs text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-emerald-900 hover:file:bg-emerald-100">
                            @error('image') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="category_id" class="block text-xs font-semibold text-stone-700">Kategori</label>
                            <select id="category_id" name="category_id" required class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-sm focus:border-emerald-900 focus:outline-none">
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}" @selected(old('category_id') == $cat->id)>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="original_price" class="block text-xs font-semibold text-stone-700">Harga Normal (Rp)</label>
                                <input id="original_price" type="number" name="original_price" value="{{ old('original_price', 30000) }}" min="1000" required class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm focus:border-emerald-900 focus:outline-none">
                                @error('original_price') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="rescue_price" class="block text-xs font-semibold text-stone-700">Harga Diskon (Rp)</label>
                                <input id="rescue_price" type="number" name="rescue_price" value="{{ old('rescue_price', 12000) }}" min="500" required class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm focus:border-emerald-900 focus:outline-none">
                                @error('rescue_price') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <p id="partner-discount-preview" class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-900">
                            Diskon 60% &middot; Pembeli hemat Rp 18.000
                        </p>

                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label for="stock" class="block text-xs font-semibold text-stone-700">Stok Porsi</label>
                                <input id="stock" type="number" name="stock" value="{{ old('stock', 5) }}" min="1" required class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2 text-sm focus:border-emerald-900 focus:outline-none">
                            </div>
                            <div>
                                <label for="pickup_start" class="block text-xs font-semibold text-stone-700">Mulai Ambil</label>
                                <input id="pickup_start" type="time" name="pickup_start" value="{{ old('pickup_start', '18:00') }}" required class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2 text-sm focus:border-emerald-900 focus:outline-none">
                            </div>
                            <div>
                                <label for="pickup_end" class="block text-xs font-semibold text-stone-700">Batas Tutup</label>
                                <input id="pickup_end" type="time" name="pickup_end" value="{{ old('pickup_end', $partner->closing_time ? substr((string) $partner->closing_time, 0, 5) : '21:30') }}" required class="mt-1 w-full rounded-xl border border-stone-300 px-3 py-2 text-sm focus:border-emerald-900 focus:outline-none">
                            </div>
                        </div>
                        @error('pickup_end') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror

                        <div>
                            <label for="description" class="block text-xs font-semibold text-stone-700">Deskripsi Singkat</label>
                            <textarea id="description" name="description" rows="2" placeholder="Kondisi makanan, isi paket, dll." class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm focus:border-emerald-900 focus:outline-none">{{ old('description') }}</textarea>
                        </div>

                        <button type="submit" class="w-full rounded-xl bg-emerald-900 px-4 py-2.5 text-sm font-bold text-white hover:bg-emerald-800 transition-colors cursor-pointer">
                            Publikasikan Menu Sisa
                        </button>
                    </form>
                </div>
            </div>

            {{-- Right: Active Foods & Incoming Orders --}}
            <div class="lg:col-span-7 space-y-6">
                {{-- Incoming Orders --}}
                <div class="rounded-2xl border border-stone-200 bg-white p-6">
                    <h2 class="text-lg font-bold text-stone-900">Pesanan Masuk</h2>
                    <p class="mt-0.5 text-xs text-stone-500">Konfirmasi pesanan lalu verifikasi kode pickup saat pembeli datang.</p>

                    @if ($orders->isEmpty())
                        <p class="mt-6 text-center text-sm text-stone-500">Belum ada pesanan masuk.</p>
                    @else
                        <div class="mt-4 space-y-3">
                            @foreach ($orders as $order)
                                <div class="rounded-xl border border-stone-200 bg-[#FAF9F6] p-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <span class="font-mono text-xs font-bold text-stone-500">{{ $order->order_number }}</span>
                                            <span class="ml-2 text-sm font-bold text-stone-900">{{ $order->user?->name }}</span>
                                        </div>
                                        <span class="rounded-full bg-white border border-stone-200 px-2.5 py-0.5 text-[11px] font-bold text-stone-800">
                                            {{ str_replace('_', ' ', $order->status->value) }}
                                        </span>
                                    </div>

                                    <p class="mt-1.5 text-xs text-stone-600">
                                        @foreach ($order->items as $item)
                                            {{ $item->quantity }}x {{ $item->food?->name }}@if (! $loop->last), @endif
                                        @endforeach
                                        — <strong class="text-stone-900">Rp {{ number_format($order->total, 0, ',', '.') }}</strong>
                                    </p>

                                    <div class="mt-3 flex flex-wrap items-center gap-2">
                                        @if ($order->status === \App\Enums\OrderStatus::Pending)
                                            <form method="POST" action="{{ route('partner.orders.status', $order) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="CONFIRMED">
                                                <button type="submit" class="rounded-lg bg-emerald-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800 cursor-pointer">
                                                    Konfirmasi
                                                </button>
                                            </form>
                                        @elseif ($order->status === \App\Enums\OrderStatus::Confirmed)
                                            <form method="POST" action="{{ route('partner.orders.status', $order) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="PREPARING">
                                                <button type="submit" class="rounded-lg bg-emerald-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800 cursor-pointer">
                                                    Mulai Siapkan
                                                </button>
                                            </form>
                                        @elseif ($order->status === \App\Enums\OrderStatus::Preparing)
                                            <form method="POST" action="{{ route('partner.orders.status', $order) }}">
                                                @csrf @method('PATCH')
                                                <input type="hidden" name="status" value="READY_FOR_PICKUP">
                                                <button type="submit" class="rounded-lg bg-emerald-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800 cursor-pointer">
                                                    Tandai Siap Diambil
                                                </button>
                                            </form>
                                        @elseif ($order->status === \App\Enums\OrderStatus::ReadyForPickup)
                                            <form method="POST" action="{{ route('partner.orders.pickup', $order) }}" class="flex items-center gap-2">
                                                @csrf
                                                <input type="text" name="pickup_code" placeholder="Masukkan kode pickup" required class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 font-mono text-xs uppercase focus:border-emerald-900 focus:outline-none">
                                                <button type="submit" class="rounded-lg bg-emerald-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800 cursor-pointer">
                                                    Verifikasi Pickup
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Food List --}}
                <div class="rounded-2xl border border-stone-200 bg-white p-6">
                    <h2 class="text-lg font-bold text-stone-900">Daftar Menu Sisa Anda ({{ $foods->count() }})</h2>
                    <div class="mt-4 divide-y divide-stone-100">
                        @forelse ($foods as $food)
                            <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                                <div class="flex items-center gap-3">
                                    @if ($food->image)
                                        <img src="{{ Storage::url($food->image) }}" alt="{{ $food->name }}" class="h-11 w-11 shrink-0 rounded-lg border border-stone-200 object-cover">
                                    @else
                                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-stone-200 bg-stone-100 text-[10px] font-bold text-stone-400">
                                            IMG
                                        </div>
                                    @endif
                                    <div>
                                        <p class="text-sm font-bold text-stone-900">{{ $food->name }}</p>
                                        <p class="text-xs text-stone-500">
                                            Rp {{ number_format($food->rescue_price, 0, ',', '.') }}
                                            <span class="line-through">Rp {{ number_format($food->original_price, 0, ',', '.') }}</span>
                                            &middot; Stok {{ $food->stock }}
                                            &middot; Pickup {{ substr((string) $food->pickup_start, 0, 5) }}–{{ substr((string) $food->pickup_end, 0, 5) }}
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="rounded-md bg-stone-100 px-2 py-0.5 text-[11px] font-bold text-stone-700">{{ $food->status->value }}</span>
                                    <a href="{{ route('partner.foods.edit', $food) }}" class="rounded-lg border border-stone-300 px-2.5 py-1 text-xs font-semibold text-stone-700 hover:bg-stone-50">
                                        Edit
                                    </a>
                                    <form method="POST" action="{{ route('partner.foods.destroy', $food) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="py-6 text-center text-sm text-stone-500">Belum ada menu sisa yang dipublikasikan.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const orig = document.getElementById('original_price');
            const rescue = document.getElementById('rescue_price');
            const preview = document.getElementById('partner-discount-preview');
            if (!orig || !rescue || !preview) return;

            function syncDiscount() {
                const o = Number(orig.value) || 0;
                const r = Number(rescue.value) || 0;
                if (o <= 0 || r <= 0 || r >= o) {
                    preview.textContent = 'Harga diskon harus lebih rendah dari harga normal.';
                    preview.className = 'rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-800';
                    return;
                }
                const pct = Math.round(((o - r) / o) * 100);
                const save = (o - r).toLocaleString('id-ID');
                preview.textContent = `Diskon ${pct}% · Pembeli hemat Rp ${save}`;
                preview.className = 'rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-900';
            }

            orig.addEventListener('input', syncDiscount);
            rescue.addEventListener('input', syncDiscount);
            syncDiscount();
        })();
    </script>
@endsection
