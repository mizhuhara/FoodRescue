@extends('layouts.app')

@section('title', 'Daftar — FoodRescue')

@section('content')
    @php
        $selectedRole = old('role', strtoupper((string) request('role', 'CUSTOMER')));
        if (! in_array($selectedRole, ['CUSTOMER', 'PARTNER'], true)) {
            $selectedRole = 'CUSTOMER';
        }
    @endphp

    <div class="mx-auto max-w-lg px-4 py-12 sm:px-6">
        <div class="rounded-2xl border border-stone-200 bg-white p-6 sm:p-8">
            <h1 class="text-2xl font-extrabold tracking-tight text-stone-900">Buat Akun FoodRescue</h1>
            <p class="mt-1.5 text-sm text-stone-500">Daftar sebagai pembeli makanan hemat atau mitra restoran.</p>

            <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4">
                @csrf

                {{-- Role Toggle --}}
                <div class="grid grid-cols-2 gap-3">
                    <label class="cursor-pointer">
                        <input type="radio" name="role" value="CUSTOMER" class="peer sr-only" @checked($selectedRole === 'CUSTOMER') onchange="togglePartnerFields()">
                        <div class="rounded-xl border border-stone-200 p-3.5 text-center transition-colors peer-checked:border-emerald-900 peer-checked:bg-emerald-50">
                            <span class="block text-sm font-bold text-stone-900">Pembeli</span>
                            <span class="mt-0.5 block text-[11px] text-stone-500">Cari & selamatkan makanan</span>
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="role" value="PARTNER" class="peer sr-only" @checked($selectedRole === 'PARTNER') onchange="togglePartnerFields()">
                        <div class="rounded-xl border border-stone-200 p-3.5 text-center transition-colors peer-checked:border-emerald-900 peer-checked:bg-emerald-50">
                            <span class="block text-sm font-bold text-stone-900">Mitra Restoran</span>
                            <span class="mt-0.5 block text-[11px] text-stone-500">Jual stok sisa sebelum tutup</span>
                        </div>
                    </label>
                </div>

                <div>
                    <label for="name" class="block text-xs font-semibold text-stone-700">Nama Lengkap</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-emerald-900 focus:outline-none">
                    @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="email" class="block text-xs font-semibold text-stone-700">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-emerald-900 focus:outline-none">
                        @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="phone" class="block text-xs font-semibold text-stone-700">No. Telepon</label>
                        <input id="phone" type="text" name="phone" value="{{ old('phone') }}" placeholder="08..." class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-emerald-900 focus:outline-none">
                    </div>
                </div>

                {{-- Partner-only Fields --}}
                <div id="partner-fields" class="space-y-4 rounded-xl border border-amber-200 bg-amber-50/60 p-4 {{ $selectedRole === 'PARTNER' ? '' : 'hidden' }}">
                    <p class="text-xs font-bold text-amber-900">Informasi Restoran / Toko</p>
                    <div>
                        <label for="business_name" class="block text-xs font-semibold text-stone-700">Nama Restoran / Bakery</label>
                        <input id="business_name" type="text" name="business_name" value="{{ old('business_name') }}" placeholder="mis. Warung Bu Tuti" class="mt-1.5 w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm text-stone-900 focus:border-emerald-900 focus:outline-none">
                        @error('business_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="address" class="block text-xs font-semibold text-stone-700">Alamat Pengambilan</label>
                        <input id="address" type="text" name="address" value="{{ old('address') }}" placeholder="Jl. ..." class="mt-1.5 w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm text-stone-900 focus:border-emerald-900 focus:outline-none">
                        @error('address') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="block text-xs font-semibold text-stone-700">Kata Sandi</label>
                        <input id="password" type="password" name="password" required class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-emerald-900 focus:outline-none">
                        @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-stone-700">Konfirmasi Sandi</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required class="mt-1.5 w-full rounded-xl border border-stone-300 px-3.5 py-2.5 text-sm text-stone-900 focus:border-emerald-900 focus:outline-none">
                    </div>
                </div>

                <button type="submit" class="w-full rounded-xl bg-emerald-900 px-4 py-3 text-sm font-bold text-white hover:bg-emerald-800 transition-colors cursor-pointer">
                    Daftar Sekarang
                </button>
            </form>

            <p class="mt-6 text-center text-xs text-stone-500">
                Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-emerald-900 underline">Masuk di sini</a>
            </p>
        </div>
    </div>

    <script>
        function togglePartnerFields() {
            const role = document.querySelector('input[name="role"]:checked')?.value;
            const box = document.getElementById('partner-fields');
            if (box) {
                box.classList.toggle('hidden', role !== 'PARTNER');
            }
        }
    </script>
@endsection
