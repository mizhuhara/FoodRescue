@extends('layouts.app')

@section('title', 'Panel Super Admin — FoodRescue')

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-emerald-900">Super Admin Platform</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-stone-900">Panel Kontrol FoodRescue</h1>
            <p class="mt-0.5 text-sm text-stone-500">Moderasi restoran mitra, kelola kategori makanan, pantau seluruh transaksi, dan daftar pengguna.</p>
        </div>

        {{-- Summary Stats --}}
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div class="rounded-2xl border border-amber-200 bg-amber-50/70 p-4">
                <span class="text-xs font-semibold text-amber-900">Restoran Pending</span>
                <p class="mt-1.5 text-2xl font-extrabold text-amber-950">{{ $stats['pending_partners'] }}</p>
            </div>
            <div class="rounded-2xl border border-stone-200 bg-white p-4">
                <span class="text-xs font-semibold text-stone-500">Restoran Aktif</span>
                <p class="mt-1.5 text-2xl font-extrabold text-emerald-900">{{ $stats['approved_partners'] }}</p>
            </div>
            <div class="rounded-2xl border border-stone-200 bg-white p-4">
                <span class="text-xs font-semibold text-stone-500">Total Menu Sisa</span>
                <p class="mt-1.5 text-2xl font-extrabold text-stone-900">{{ $stats['total_foods'] }}</p>
            </div>
            <div class="rounded-2xl border border-stone-200 bg-white p-4">
                <span class="text-xs font-semibold text-stone-500">Pesanan Selesai</span>
                <p class="mt-1.5 text-2xl font-extrabold text-stone-900">{{ $stats['completed_orders'] }}</p>
            </div>
            <div class="rounded-2xl border border-stone-200 bg-white p-4">
                <span class="text-xs font-semibold text-stone-500">Total Pengguna</span>
                <p class="mt-1.5 text-2xl font-extrabold text-stone-900">{{ $stats['total_users'] }}</p>
            </div>
        </div>

        {{-- Main Navigation Tabs --}}
        <div class="mt-8 flex flex-wrap gap-2 border-b border-stone-200 pb-3">
            @foreach (['partners' => 'Restoran Mitra', 'orders' => 'Semua Pesanan', 'categories' => 'Kategori Makanan', 'users' => 'Pengguna'] as $key => $label)
                <a
                    href="{{ route('admin.dashboard', ['tab' => $key]) }}"
                    class="rounded-xl px-4 py-2 text-xs font-bold transition-colors {{ $tab === $key ? 'bg-emerald-900 text-white' : 'bg-white border border-stone-200 text-stone-700 hover:bg-stone-50' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        {{-- TAB 1: PARTNERS --}}
        @if ($tab === 'partners')
            <div class="mt-5 flex flex-wrap items-center gap-2">
                @foreach (['ALL' => 'Semua', 'PENDING' => 'Menunggu', 'APPROVED' => 'Disetujui', 'REJECTED' => 'Ditolak', 'SUSPENDED' => 'Disuspend'] as $key => $label)
                    <a
                        href="{{ route('admin.dashboard', array_filter(['tab' => 'partners', 'status' => $key === 'ALL' ? null : $key])) }}"
                        class="rounded-full border px-3.5 py-1.5 text-xs font-semibold transition-colors {{ $statusFilter === $key ? 'border-stone-900 bg-stone-900 text-white' : 'border-stone-200 bg-white text-stone-700 hover:border-stone-300' }}"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="mt-4 overflow-hidden rounded-2xl border border-stone-200 bg-white">
                @if ($partners->isEmpty())
                    <div class="px-6 py-14 text-center text-sm text-stone-500">Tidak ada restoran pada filter ini.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-stone-200 bg-[#FAF9F6] text-xs font-bold uppercase tracking-wider text-stone-500">
                                <tr>
                                    <th class="px-5 py-3.5">Restoran</th>
                                    <th class="px-5 py-3.5">Pemilik</th>
                                    <th class="px-5 py-3.5">Menu / Order</th>
                                    <th class="px-5 py-3.5">Status</th>
                                    <th class="px-5 py-3.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                @foreach ($partners as $partner)
                                    @php
                                        $badge = match ($partner->status) {
                                            \App\Enums\PartnerStatus::Pending => 'bg-amber-100 text-amber-900',
                                            \App\Enums\PartnerStatus::Approved => 'bg-emerald-100 text-emerald-900',
                                            \App\Enums\PartnerStatus::Rejected => 'bg-rose-100 text-rose-900',
                                            \App\Enums\PartnerStatus::Suspended => 'bg-stone-200 text-stone-800',
                                        };
                                    @endphp
                                    <tr class="hover:bg-stone-50/70">
                                        <td class="px-5 py-4">
                                            <p class="font-bold text-stone-900">{{ $partner->business_name }}</p>
                                            <p class="mt-0.5 text-xs text-stone-500">{{ $partner->address ?: 'Alamat belum diisi' }}</p>
                                        </td>
                                        <td class="px-5 py-4">
                                            <p class="font-medium text-stone-800">{{ $partner->user?->name ?? '-' }}</p>
                                            <p class="text-xs text-stone-500">{{ $partner->user?->email ?? '-' }}</p>
                                        </td>
                                        <td class="px-5 py-4 text-xs font-medium text-stone-600">
                                            {{ $partner->foods_count }} menu &middot; {{ $partner->orders_count }} order
                                        </td>
                                        <td class="px-5 py-4">
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $badge }}">
                                                {{ $partner->status->value }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-4">
                                            <div class="flex items-center justify-end gap-2">
                                                @if ($partner->status === \App\Enums\PartnerStatus::Pending)
                                                    <form method="POST" action="{{ route('admin.partners.approve', $partner) }}">
                                                        @csrf @method('PATCH')
                                                        <button type="submit" class="rounded-lg bg-emerald-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800 cursor-pointer">Setujui</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('admin.partners.reject', $partner) }}">
                                                        @csrf @method('PATCH')
                                                        <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-800 hover:bg-rose-100 cursor-pointer">Tolak</button>
                                                    </form>
                                                @elseif ($partner->status === \App\Enums\PartnerStatus::Approved)
                                                    <a href="{{ route('partners.show', $partner) }}" target="_blank" class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100">Profil</a>
                                                    <form method="POST" action="{{ route('admin.partners.suspend', $partner) }}">
                                                        @csrf @method('PATCH')
                                                        <button type="submit" class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-xs font-semibold text-stone-700 hover:bg-stone-100 cursor-pointer">Suspend</button>
                                                    </form>
                                                @else
                                                    <form method="POST" action="{{ route('admin.partners.approve', $partner) }}">
                                                        @csrf @method('PATCH')
                                                        <button type="submit" class="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100 cursor-pointer">Aktifkan Lagi</button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($partners->hasPages())
                        <div class="border-t border-stone-200 px-5 py-4">{{ $partners->links() }}</div>
                    @endif
                @endif
            </div>

        {{-- TAB 2: ALL ORDERS --}}
        @elseif ($tab === 'orders')
            <div class="mt-5 overflow-hidden rounded-2xl border border-stone-200 bg-white">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-stone-200 bg-[#FAF9F6] text-xs font-bold uppercase tracking-wider text-stone-500">
                            <tr>
                                <th class="px-5 py-3.5">Order</th>
                                <th class="px-5 py-3.5">Pembeli</th>
                                <th class="px-5 py-3.5">Restoran</th>
                                <th class="px-5 py-3.5">Total</th>
                                <th class="px-5 py-3.5">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @forelse ($orders as $order)
                                <tr class="hover:bg-stone-50/70">
                                    <td class="px-5 py-3.5 font-mono text-xs font-bold text-stone-800">{{ $order->order_number }}</td>
                                    <td class="px-5 py-3.5 text-xs font-medium text-stone-800">{{ $order->user?->name ?? '-' }}</td>
                                    <td class="px-5 py-3.5 text-xs font-semibold text-emerald-900">{{ $order->partner?->business_name ?? '-' }}</td>
                                    <td class="px-5 py-3.5 text-xs font-bold text-stone-900">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                                    <td class="px-5 py-3.5">
                                        <span class="rounded-full bg-stone-100 px-2.5 py-0.5 text-[11px] font-bold text-stone-700">
                                            {{ str_replace('_', ' ', $order->status->value) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-stone-500">Belum ada transaksi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if (method_exists($orders, 'hasPages') && $orders->hasPages())
                    <div class="border-t border-stone-200 px-5 py-4">{{ $orders->links() }}</div>
                @endif
            </div>

        {{-- TAB 3: CATEGORIES --}}
        @elseif ($tab === 'categories')
            <div class="mt-5 grid gap-6 lg:grid-cols-12">
                <div class="lg:col-span-4">
                    <form method="POST" action="{{ route('admin.categories.store') }}" class="rounded-2xl border border-stone-200 bg-white p-5 space-y-3">
                        @csrf
                        <h2 class="text-base font-bold text-stone-900">Tambah Kategori Baru</h2>
                        <div>
                            <label for="cat_name" class="block text-xs font-semibold text-stone-700">Nama Kategori</label>
                            <input id="cat_name" type="text" name="name" required placeholder="mis. Minuman & Kopi" class="mt-1 w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm focus:border-emerald-900 focus:outline-none">
                            @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="w-full rounded-xl bg-emerald-900 px-4 py-2.5 text-xs font-bold text-white hover:bg-emerald-800 cursor-pointer">
                            Tambah Kategori
                        </button>
                    </form>
                </div>
                <div class="lg:col-span-8 overflow-hidden rounded-2xl border border-stone-200 bg-white">
                    <div class="divide-y divide-stone-100">
                        @foreach ($categories as $cat)
                            <div class="flex items-center justify-between px-5 py-3.5">
                                <div>
                                    <p class="text-sm font-bold text-stone-900">{{ $cat->name }}</p>
                                    <p class="text-xs text-stone-500">Slug: {{ $cat->slug }} &middot; {{ $cat->foods_count }} menu</p>
                                </div>
                                <form method="POST" action="{{ route('admin.categories.destroy', $cat) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

        {{-- TAB 4: USERS --}}
        @elseif ($tab === 'users')
            <div class="mt-5 overflow-hidden rounded-2xl border border-stone-200 bg-white">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-stone-200 bg-[#FAF9F6] text-xs font-bold uppercase tracking-wider text-stone-500">
                            <tr>
                                <th class="px-5 py-3.5">Nama</th>
                                <th class="px-5 py-3.5">Email</th>
                                <th class="px-5 py-3.5">Peran</th>
                                <th class="px-5 py-3.5">Order</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($users as $u)
                                <tr class="hover:bg-stone-50/70">
                                    <td class="px-5 py-3.5 font-bold text-stone-900">{{ $u->name }}</td>
                                    <td class="px-5 py-3.5 text-xs text-stone-600">{{ $u->email }}</td>
                                    <td class="px-5 py-3.5">
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-900">
                                            {{ $u->role->value }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs font-semibold text-stone-700">{{ $u->orders_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if (method_exists($users, 'hasPages') && $users->hasPages())
                    <div class="border-t border-stone-200 px-5 py-4">{{ $users->links() }}</div>
                @endif
            </div>
        @endif
    </div>
@endsection
