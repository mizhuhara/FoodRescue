@extends('layouts.app')

@section('title', 'Pesanan Saya — FoodRescue')

@section('content')
    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-stone-900">Pesanan Saya</h1>
                <p class="mt-1 text-sm text-stone-500">Pantau progres pesanan, tunjukkan kode pickup di kasir, dan beri ulasan setelah selesai.</p>
            </div>
            <a href="{{ route('home') }}" class="rounded-xl border border-stone-300 bg-white px-4 py-2 text-xs font-bold text-stone-700 hover:bg-stone-50">
                Cari Menu Lain
            </a>
        </div>

        @if ($orders->isEmpty())
            <div class="mt-8 rounded-2xl border border-stone-200 bg-white px-6 py-14 text-center">
                <p class="text-base font-bold text-stone-900">Belum ada pesanan</p>
                <p class="mt-1 text-sm text-stone-500">Jelajahi makanan sisa restoran hari ini dan mulai hemat.</p>
                <a href="{{ route('home') }}" class="mt-4 inline-flex rounded-xl bg-emerald-900 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-800">
                    Jelajah Katalog
                </a>
            </div>
        @else
            <div class="mt-6 space-y-4">
                @foreach ($orders as $order)
                    @php
                        $badge = match ($order->status) {
                            \App\Enums\OrderStatus::Pending => 'bg-amber-100 text-amber-900',
                            \App\Enums\OrderStatus::Confirmed, \App\Enums\OrderStatus::Preparing => 'bg-sky-100 text-sky-900',
                            \App\Enums\OrderStatus::ReadyForPickup => 'bg-emerald-100 text-emerald-900',
                            \App\Enums\OrderStatus::Completed => 'bg-stone-200 text-stone-800',
                            default => 'bg-rose-100 text-rose-900',
                        };
                        $stepIndex = match ($order->status) {
                            \App\Enums\OrderStatus::Pending => 0,
                            \App\Enums\OrderStatus::Confirmed => 1,
                            \App\Enums\OrderStatus::Preparing => 2,
                            \App\Enums\OrderStatus::ReadyForPickup, \App\Enums\OrderStatus::Completed => 3,
                            default => -1,
                        };
                        $steps = ['Menunggu', 'Konfirmasi', 'Disiapkan', 'Siap Diambil'];
                    @endphp
                    <div class="rounded-2xl border border-stone-200 bg-white p-5">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 pb-4">
                            <div>
                                <span class="font-mono text-xs font-bold text-stone-500">{{ $order->order_number }}</span>
                                <h2 class="text-base font-extrabold text-stone-900">{{ $order->partner?->business_name }}</h2>
                            </div>
                            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $badge }}">
                                {{ str_replace('_', ' ', $order->status->value) }}
                            </span>
                        </div>

                        @if ($stepIndex >= 0)
                            <div class="mt-4 grid grid-cols-4 gap-2">
                                @foreach ($steps as $idx => $label)
                                    <div>
                                        <div class="h-1.5 rounded-full {{ $idx <= $stepIndex ? 'bg-emerald-800' : 'bg-stone-200' }}"></div>
                                        <p class="mt-1 text-[11px] font-semibold {{ $idx <= $stepIndex ? 'text-emerald-900' : 'text-stone-400' }}">{{ $label }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="mt-4 space-y-2 text-sm">
                            @foreach ($order->items as $item)
                                <div class="flex items-center justify-between gap-4">
                                    <span class="text-stone-700">{{ $item->quantity }}x {{ $item->food?->name ?? 'Menu' }}</span>
                                    <span class="font-semibold text-stone-900">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-4 border-t border-stone-100 pt-4">
                            <div class="text-xs text-stone-500">
                                Total: <strong class="text-base font-extrabold text-stone-900">Rp {{ number_format($order->total, 0, ',', '.') }}</strong>
                                @if ($order->expires_at)
                                    <span class="ml-3">Batas ambil: <strong>{{ $order->expires_at->format('H:i') }}</strong></span>
                                @endif
                            </div>

                            <div class="flex items-center gap-3">
                                @if ($order->status === \App\Enums\OrderStatus::ReadyForPickup && $order->pickup_code)
                                    <div class="rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-2 text-xs">
                                        <span class="block text-[10px] font-bold uppercase text-emerald-800">Tunjukkan Kode Pickup ke Kasir</span>
                                        <strong class="font-mono text-base font-extrabold tracking-widest text-emerald-950">{{ $order->pickup_code }}</strong>
                                    </div>
                                @endif

                                @if ($order->status === \App\Enums\OrderStatus::Pending)
                                    <form method="POST" action="{{ route('orders.cancel', $order) }}">
                                        @csrf
                                        <button type="submit" class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-bold text-rose-800 hover:bg-rose-100 cursor-pointer">
                                            Batalkan
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        {{-- Review Form for Completed Orders --}}
                        @if ($order->status === \App\Enums\OrderStatus::Completed)
                            <div class="mt-4 rounded-xl border border-stone-200 bg-[#FAF9F6] p-4">
                                @if ($order->review)
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-bold text-stone-700">Ulasan Anda:</span>
                                        <span class="font-bold text-amber-700">{{ str_repeat('★', $order->review->rating) }}{{ str_repeat('☆', 5 - $order->review->rating) }}</span>
                                    </div>
                                    @if ($order->review->comment)
                                        <p class="mt-1 text-xs text-stone-600">{{ $order->review->comment }}</p>
                                    @endif
                                @else
                                    <form method="POST" action="{{ route('orders.review', $order) }}" class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                                        @csrf
                                        <select name="rating" required class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-xs font-bold text-stone-800 focus:border-emerald-900 focus:outline-none">
                                            <option value="5">★★★★★ (5/5 Sangat Enak)</option>
                                            <option value="4">★★★★☆ (4/5 Enak)</option>
                                            <option value="3">★★★☆☆ (3/5 Cukup)</option>
                                            <option value="2">★★☆☆☆ (2/5 Kurang)</option>
                                            <option value="1">★☆☆☆☆ (1/5 Buruk)</option>
                                        </select>
                                        <input type="text" name="comment" placeholder="Tulis ulasan singkat tentang makanan..." class="grow rounded-lg border border-stone-300 bg-white px-3 py-2 text-xs focus:border-emerald-900 focus:outline-none">
                                        <button type="submit" class="shrink-0 rounded-lg bg-emerald-900 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-800 cursor-pointer">
                                            Kirim Ulasan
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            @if ($orders->hasPages())
                <div class="mt-6">
                    {{ $orders->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
