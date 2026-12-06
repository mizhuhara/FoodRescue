@extends('layouts.app')

@section('title', 'Edit Menu — FoodRescue')

@section('content')
    <div class="mx-auto max-w-2xl px-4 py-10 sm:px-6">
        <a href="{{ route('partner.dashboard') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-stone-600 hover:text-emerald-900">
            &larr; Kembali ke Dashboard Restoran
        </a>

        <div class="mt-5 rounded-2xl border border-stone-200 bg-white p-6 sm:p-8">
            <h1 class="text-xl font-extrabold tracking-tight text-stone-900">Edit Menu Sisa</h1>
            <p class="mt-1 text-xs text-stone-500">Perbarui stok, harga diskon, foto, atau jam pickup menu Anda.</p>

            <form method="POST" action="{{ route('partner.foods.update', $food) }}" enctype="multipart/form-data" class="mt-6 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="name" class="block text-xs font-semibold text-stone-700">Nama Makanan</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $food->name) }}" required class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-emerald-900 focus:outline-none">
                    @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="category_id" class="block text-xs font-semibold text-stone-700">Kategori</label>
                        <select id="category_id" name="category_id" required class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm focus:border-emerald-900 focus:outline-none">
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" @selected(old('category_id', $food->category_id) == $cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="status" class="block text-xs font-semibold text-stone-700">Status</label>
                        <select id="status" name="status" required class="mt-1 w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm focus:border-emerald-900 focus:outline-none">
                            @foreach (['AVAILABLE' => 'Tersedia (AVAILABLE)', 'INACTIVE' => 'Nonaktif (INACTIVE)', 'SOLD_OUT' => 'Habis (SOLD OUT)'] as $val => $label)
                                <option value="{{ $val }}" @selected(old('status', $food->status->value) === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="image" class="block text-xs font-semibold text-stone-700">Ganti Foto Makanan (Opsional, maks. 2MB)</label>
                    @if ($food->image)
                        <div class="mt-2 mb-2 flex items-center gap-3">
                            <img src="{{ Storage::url($food->image) }}" alt="{{ $food->name }}" class="h-16 w-24 rounded-lg border border-stone-200 object-cover">
                            <span class="text-xs text-stone-500">Foto saat ini</span>
                        </div>
                    @endif
                    <input id="image" type="file" name="image" accept="image/*" class="mt-1 block w-full rounded-xl border border-stone-300 px-3 py-1.5 text-xs text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-emerald-900 hover:file:bg-emerald-100">
                    @error('image') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="original_price" class="block text-xs font-semibold text-stone-700">Harga Normal (Rp)</label>
                        <input id="original_price" type="number" name="original_price" value="{{ old('original_price', $food->original_price) }}" min="1000" required class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-emerald-900 focus:outline-none">
                        @error('original_price') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="rescue_price" class="block text-xs font-semibold text-stone-700">Harga Diskon (Rp)</label>
                        <input id="rescue_price" type="number" name="rescue_price" value="{{ old('rescue_price', $food->rescue_price) }}" min="500" required class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-emerald-900 focus:outline-none">
                        @error('rescue_price') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-4">
                    <div>
                        <label for="stock" class="block text-xs font-semibold text-stone-700">Stok Porsi</label>
                        <input id="stock" type="number" name="stock" value="{{ old('stock', $food->stock) }}" min="0" required class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-emerald-900 focus:outline-none">
                    </div>
                    <div>
                        <label for="pickup_start" class="block text-xs font-semibold text-stone-700">Mulai Ambil</label>
                        <input id="pickup_start" type="time" name="pickup_start" value="{{ old('pickup_start', substr((string) $food->pickup_start, 0, 5)) }}" required class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-emerald-900 focus:outline-none">
                    </div>
                    <div>
                        <label for="pickup_end" class="block text-xs font-semibold text-stone-700">Batas Tutup</label>
                        <input id="pickup_end" type="time" name="pickup_end" value="{{ old('pickup_end', substr((string) $food->pickup_end, 0, 5)) }}" required class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-emerald-900 focus:outline-none">
                    </div>
                </div>
                @error('pickup_end') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror

                <div>
                    <label for="description" class="block text-xs font-semibold text-stone-700">Deskripsi Singkat</label>
                    <textarea id="description" name="description" rows="3" class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm focus:border-emerald-900 focus:outline-none">{{ old('description', $food->description) }}</textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <a href="{{ route('partner.dashboard') }}" class="rounded-xl border border-stone-300 px-4 py-2.5 text-sm font-semibold text-stone-700 hover:bg-stone-50">
                        Batal
                    </a>
                    <button type="submit" class="rounded-xl bg-emerald-900 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-800 transition-colors cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
