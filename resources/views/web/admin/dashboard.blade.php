@extends('layouts.app')

@section('title', 'Panel Admin — FoodRescue')

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-emerald-900">Moderasi Platform</p>
            <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-stone-900">Panel Admin FoodRescue</h1>
            <p class="mt-0.5 text-sm text-stone-500">Verifikasi pendaftaran restoran baru dan pantau aktivitas penyelamatan makanan.</p>
        </div>

        {{-- Summary Stats --}}
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-amber-200 bg-amber-50/70 p-5">
                <span class="text-xs font-semibold text-amber-900">Menunggu Persetujuan</span>
                <p class="mt-2 text-2xl font-extrabold text-amber-950">{{ $stats['pending_partners'] }}</p>
            </div>
            <div class="rounded-2xl border border-stone-200 bg-white p-5">
                <span class="text-xs font-semibold text-stone-500">Restoran Aktif</span>
                <p class="mt-2 text-2xl font-extrabold text-emerald-900">{{ $stats['approved_partners'] }}</p>
            </div>
            <div class="rounded-2xl border border-stone-200 bg-white p-5">
                <span class="text-xs font-semibold text-stone-500">Total Menu Sisa</span>
                <p class="mt-2 text-2xl font-extrabold text-stone-900">{{ $stats['total_foods'] }}</p>
            </div>
            <div class="rounded-2xl border border-stone-200 bg-white p-5">
                <span class="text-xs font-semibold text-stone-500">Pesanan Selesai</span>
                <p class="mt-2 text-2xl font-extrabold text-stone-900">{{ $stats['completed_orders'] }}</p>
            </div>
        </div>

        {{-- Filter Tabs --}}
        <div class="mt-8 flex flex-wrap items-center gap-2">
            @foreach (['ALL' => 'Semua', 'PENDING' => 'Menunggu', 'APPROVED' => 'Disetujui', 'REJECTED' => 'Ditolak', 'SUSPENDED' => 'Disuspend'] as $key => $label)
                <a
                    href="{{ route('admin.dashboard', $key === 'ALL' ? [] : ['status' => $key]) }}"
                    class="rounded-full border px-3.5 py-1.5 text-xs font-semibold transition-colors {{ $statusFilter === $key ? 'border-emerald-900 bg-emerald-900 text-white' : 'border-stone-200 bg-white text-stone-700 hover:border-stone-300' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        {{-- Partners Table --}}
        <div class="mt-5 overflow-hidden rounded-2xl border border-stone-200 bg-white">
            @if ($partners->isEmpty())
                <div class="px-6 py-14 text-center">
                    <p class="text-base font-bold text-stone-900">Tidak ada restoran pada filter ini</p>
                    <p class="mt-1 text-sm text-stone-500">Semua pendaftaran mitra sudah diproses atau belum ada data.</p>
                </div>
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
                                                    <button type="submit" class="rounded-lg bg-emerald-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800 cursor-pointer">
                                                        Setujui
                                                    </button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.partners.reject', $partner) }}">
                                                    @csrf @method('PATCH')
                                                    <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-800 hover:bg-rose-100 cursor-pointer">
                                                        Tolak
                                                    </button>
                                                </form>
                                            @elseif ($partner->status === \App\Enums\PartnerStatus::Approved)
                                                <form method="POST" action="{{ route('admin.partners.suspend', $partner) }}">
                                                    @csrf @method('PATCH')
                                                    <button type="submit" class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-xs font-semibold text-stone-700 hover:bg-stone-100 cursor-pointer">
                                                        Suspend
                                                    </button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('admin.partners.approve', $partner) }}">
                                                    @csrf @method('PATCH')
                                                    <button type="submit" class="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-100 cursor-pointer">
                                                        Aktifkan Lagi
                                                    </button>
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
                    <div class="border-t border-stone-200 px-5 py-4">
                        {{ $partners->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
@endsection
