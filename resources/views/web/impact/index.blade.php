@extends('layouts.app')

@section('title', 'Dampak Anti-Food Waste — FoodRescue')

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
        {{-- Hero Banner --}}
        <div class="overflow-hidden rounded-3xl bg-emerald-950 p-8 text-white sm:p-10">
            <span class="inline-flex rounded-full bg-emerald-800/80 px-3 py-1 text-xs font-bold text-emerald-100">
                Gerakan Anti-Food Waste Bali
            </span>
            <h1 class="mt-3 text-3xl font-extrabold tracking-tight sm:text-4xl">
                Dampak Nyata dari Setiap Porsi yang Diselamatkan
            </h1>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-emerald-100/85">
                Setiap 1 porsi makanan sisa yang diselamatkan mencegah sekitar 2,5 kg emisi CO₂e dan menghemat 1.000 liter jejak air dari proses produksi pangan.
            </p>

            <div class="mt-7 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-2xl border border-white/15 bg-white/5 p-5">
                    <span class="text-xs font-semibold text-emerald-200">Total Porsi Selamat</span>
                    <p class="mt-1 text-3xl font-extrabold">{{ number_format($community['portions'], 0, ',', '.') }}</p>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/5 p-5">
                    <span class="text-xs font-semibold text-emerald-200">Emisi CO₂ Dicegah</span>
                    <p class="mt-1 text-3xl font-extrabold">{{ number_format($community['co2_kg'], 1, ',', '.') }} kg</p>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/5 p-5">
                    <span class="text-xs font-semibold text-emerald-200">Jejak Air Dihemat</span>
                    <p class="mt-1 text-3xl font-extrabold">{{ number_format($community['water_liters'], 0, ',', '.') }} L</p>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/5 p-5">
                    <span class="text-xs font-semibold text-amber-300">Total Uang Dihemat</span>
                    <p class="mt-1 text-2xl font-extrabold text-amber-300">Rp {{ number_format($community['money_saved'], 0, ',', '.') }}</p>
                </div>
            </div>
        </div>

        {{-- Personal Impact Section --}}
        <div class="mt-10">
            @if ($personal)
                <div class="rounded-3xl border border-stone-200 bg-white p-6 sm:p-8">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-emerald-900">Kontribusi Pribadi Anda</p>
                            <h2 class="mt-1 text-2xl font-extrabold text-stone-900">{{ $personal['level'] }}</h2>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-emerald-100 px-4 py-1.5 text-xs font-extrabold text-emerald-900">
                                {{ $personal['portions'] }} / {{ $personal['next_target'] }} porsi menuju level berikutnya
                            </span>
                            <button
                                type="button"
                                id="btn-share-impact"
                                data-text="🌿 Saya sudah menyelamatkan {{ $personal['portions'] }} porsi makanan di FoodRescue Bali (level {{ $personal['level'] }}), hemat Rp {{ number_format($personal['money_saved'], 0, ',', '.') }}, dan mencegah {{ number_format($personal['co2_kg'], 1, ',', '.') }} kg emisi CO₂! Ikutan hemat & anti-food waste di: {{ route('home') }}"
                                class="rounded-full bg-emerald-900 px-4 py-1.5 text-xs font-bold text-white hover:bg-emerald-800 cursor-pointer"
                            >
                                📤 Bagikan Dampak
                            </button>
                        </div>
                    </div>

                    <div class="mt-4 h-3 w-full overflow-hidden rounded-full bg-stone-100">
                        <div class="h-full rounded-full bg-emerald-800 transition-all" style="width: {{ $personal['progress_pct'] }}%;"></div>
                    </div>

                    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="rounded-2xl border border-stone-200 bg-[#FAF9F6] p-5">
                            <span class="text-xs font-semibold text-stone-500">Uang Anda Hemat</span>
                            <p class="mt-1.5 text-2xl font-extrabold text-emerald-900">Rp {{ number_format($personal['money_saved'], 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-2xl border border-stone-200 bg-[#FAF9F6] p-5">
                            <span class="text-xs font-semibold text-stone-500">Porsi Diselamatkan</span>
                            <p class="mt-1.5 text-2xl font-extrabold text-stone-900">{{ $personal['portions'] }} porsi</p>
                        </div>
                        <div class="rounded-2xl border border-stone-200 bg-[#FAF9F6] p-5">
                            <span class="text-xs font-semibold text-stone-500">CO₂ Dicegah</span>
                            <p class="mt-1.5 text-2xl font-extrabold text-stone-900">{{ number_format($personal['co2_kg'], 1, ',', '.') }} kg</p>
                        </div>
                        <div class="rounded-2xl border border-stone-200 bg-[#FAF9F6] p-5">
                            <span class="text-xs font-semibold text-stone-500">Air Dihemat</span>
                            <p class="mt-1.5 text-2xl font-extrabold text-stone-900">{{ number_format($personal['water_liters'], 0, ',', '.') }} L</p>
                        </div>
                    </div>
                </div>
            @else
                <div class="rounded-3xl border border-stone-200 bg-white p-8 text-center">
                    <h2 class="text-xl font-extrabold text-stone-900">Lihat Dampak Pribadi Anda</h2>
                    <p class="mt-1.5 text-sm text-stone-500">Masuk ke akun FoodRescue untuk melacak total uang yang Anda hemat, level penyelamat, dan CO₂ yang berhasil dicegah.</p>
                    <a href="{{ route('login') }}" class="mt-5 inline-flex rounded-xl bg-emerald-900 px-6 py-3 text-sm font-bold text-white hover:bg-emerald-800">
                        Masuk Sekarang
                    </a>
                </div>
            @endif
        </div>
    </div>

    <script>
        (function () {
            const btn = document.getElementById('btn-share-impact');
            btn?.addEventListener('click', async () => {
                const text = btn.dataset.text || '';
                if (navigator.share) {
                    try { await navigator.share({ title: 'Dampak FoodRescue Bali', text }); return; } catch (_) {}
                }
                if (navigator.clipboard && text) {
                    await navigator.clipboard.writeText(text);
                    btn.textContent = '✓ Teks Disalin!';
                    setTimeout(() => { btn.textContent = '📤 Bagikan Dampak'; }, 2500);
                }
            });
        })();
    </script>
@endsection
