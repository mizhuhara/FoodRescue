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
                        $paymentBadge = match ($order->payment_status) {
                            \App\Enums\PaymentStatus::Paid => ['Lunas', 'bg-emerald-100 text-emerald-900'],
                            \App\Enums\PaymentStatus::Failed => ['Gagal Bayar', 'bg-rose-100 text-rose-900'],
                            \App\Enums\PaymentStatus::Refunded => ['Refund', 'bg-stone-200 text-stone-700'],
                            default => ['Belum Bayar', 'bg-amber-50 text-amber-800 border border-amber-200'],
                        };
                        $steps = ['Menunggu', 'Konfirmasi', 'Disiapkan', 'Siap Diambil'];
                    @endphp
                    <div class="rounded-2xl border border-stone-200 bg-white p-5">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 pb-4">
                            <div>
                                <span class="font-mono text-xs font-bold text-stone-500">{{ $order->order_number }}</span>
                                <h2 class="text-base font-extrabold text-stone-900">{{ $order->partner?->business_name }}</h2>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $paymentBadge[1] }}">
                                    {{ $paymentBadge[0] }}@if ($order->payment_method) · {{ strtoupper(str_replace('_', ' ', $order->payment_method)) }}@endif
                                </span>
                                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $badge }}">
                                    {{ str_replace('_', ' ', $order->status->value) }}
                                </span>
                            </div>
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

                            <div class="flex flex-wrap items-center gap-2.5">
                                @if (! $order->status->isTerminal() && $order->payment_status !== \App\Enums\PaymentStatus::Paid)
                                    <button
                                        type="button"
                                        data-midtrans-pay
                                        data-pay-url="{{ route('orders.pay', $order) }}"
                                        data-sync-url="{{ route('orders.payment-sync', $order) }}"
                                        class="rounded-xl bg-emerald-900 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-800 cursor-pointer"
                                    >
                                        Bayar via Midtrans
                                    </button>
                                    @if ($order->snap_token)
                                        <form method="POST" action="{{ route('orders.payment-sync', $order) }}">
                                            @csrf
                                            <button type="submit" class="rounded-xl border border-stone-300 bg-white px-3 py-2 text-xs font-bold text-stone-700 hover:bg-stone-50 cursor-pointer">
                                                Cek Status Bayar
                                            </button>
                                        </form>
                                    @endif
                                @endif

                                @if (! $order->status->isTerminal() && $order->pickup_code && ($order->payment_status === \App\Enums\PaymentStatus::Paid || $order->status === \App\Enums\OrderStatus::ReadyForPickup))
                                    <div class="rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-center">
                                        <span class="block text-[10px] font-bold uppercase text-emerald-800">Scan Barcode Pickup di Kasir</span>
                                        <svg data-barcode="{{ $order->pickup_code }}" class="mx-auto mt-1.5 h-12 w-48 rounded bg-white p-1.5"></svg>
                                        <strong class="mt-1 block font-mono text-sm font-extrabold tracking-widest text-emerald-950">{{ $order->pickup_code }}</strong>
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

    @if (! empty($midtransClientKey))
        <script src="{{ $midtransSnapJsUrl }}" data-client-key="{{ $midtransClientKey }}"></script>
    @endif
    <script>
        (function () {
            const C39 = {
                '0':'000110100','1':'100100001','2':'001100001','3':'101100000','4':'000110001',
                '5':'100110000','6':'001110000','7':'000100101','8':'100100100','9':'001100100',
                'A':'100001001','B':'001001001','C':'101001000','D':'000011001','E':'100011000',
                'F':'001011000','G':'000001101','H':'100001100','I':'001001100','J':'000011100',
                'K':'100000011','L':'001000011','M':'101000010','N':'000010011','O':'100010010',
                'P':'001010010','Q':'000000111','R':'100000110','S':'001000110','T':'000010110',
                'U':'110000001','V':'011000001','W':'111000000','X':'010010001','Y':'110010000',
                'Z':'011010000','-':'010000101','*':'010010100'
            };
            document.querySelectorAll('svg[data-barcode]').forEach((svg) => {
                const raw = '*' + (svg.dataset.barcode || '').toUpperCase().replace(/[^0-9A-Z\-]/g, '') + '*';
                let x = 6;
                const rects = [];
                for (const ch of raw) {
                    const p = C39[ch];
                    if (!p) continue;
                    for (let i = 0; i < p.length; i++) {
                        const w = p[i] === '1' ? 2.6 : 1;
                        if (i % 2 === 0) rects.push(`<rect x="${x}" y="0" width="${w}" height="40" fill="#111827"/>`);
                        x += w;
                    }
                    x += 1;
                }
                svg.setAttribute('viewBox', `0 0 ${x + 6} 40`);
                svg.setAttribute('preserveAspectRatio', 'none');
                svg.innerHTML = rects.join('');
            });
        })();

        document.querySelectorAll('[data-midtrans-pay]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const payUrl = btn.dataset.payUrl;
                const syncUrl = btn.dataset.syncUrl;
                const csrf = '{{ csrf_token() }}';
                const originalLabel = btn.textContent;
                btn.disabled = true;
                btn.textContent = 'Memuat Midtrans...';

                const submitSync = () => {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = syncUrl;
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = '_token';
                    input.value = csrf;
                    form.appendChild(input);
                    document.body.appendChild(form);
                    form.submit();
                };

                try {
                    const res = await fetch(payUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                    });
                    const data = await res.json();
                    if (!res.ok) {
                        alert(data.message || 'Gagal memulai pembayaran Midtrans.');
                        return;
                    }

                    if (window.snap && data.snap_token) {
                        window.snap.pay(data.snap_token, {
                            onSuccess: submitSync,
                            onPending: submitSync,
                            onError: () => alert('Pembayaran gagal. Silakan coba lagi.'),
                            onClose: () => {},
                        });
                    } else if (data.payment_url) {
                        window.location.href = data.payment_url;
                    }
                } catch (err) {
                    alert('Koneksi bermasalah saat menghubungi Midtrans.');
                } finally {
                    btn.disabled = false;
                    btn.textContent = originalLabel;
                }
            });
        });
    </script>
@endsection
