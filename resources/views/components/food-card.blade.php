@props(['food'])

@php
    $pickupStart = substr((string) $food->pickup_start, 0, 5);
    $pickupEnd = substr((string) $food->pickup_end, 0, 5);
    $deadlinePassed = now()->format('H:i:s') >= (string) $food->pickup_end;
    $savings = max(0, $food->original_price - $food->rescue_price);
    $palette = match ($food->category?->slug) {
        'roti-kue', 'bakery' => 'from-amber-100 to-orange-50 text-amber-900',
        'manisan', 'dessert' => 'from-rose-100 to-pink-50 text-rose-900',
        'camilan', 'snack' => 'from-yellow-100 to-amber-50 text-yellow-900',
        'seafood-grill' => 'from-sky-100 to-teal-50 text-sky-900',
        'cafe-western' => 'from-stone-200 to-amber-50 text-stone-800',
        default => 'from-emerald-100 to-teal-50 text-emerald-900',
    };
@endphp

<article {{ $attributes->merge(['class' => 'group flex flex-col overflow-hidden rounded-2xl border border-stone-200/90 bg-white transition-all duration-200 hover:-translate-y-0.5 hover:border-stone-300 hover:shadow-lg']) }}>
    {{-- Media / Visual Header --}}
    <a href="{{ route('foods.show', $food) }}" class="relative block aspect-[16/10] w-full overflow-hidden bg-stone-100">
        @if ($food->image_url)
            <img
                src="{{ $food->image_url }}"
                alt="{{ $food->name }}"
                loading="lazy"
                class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
            >
            <div class="pointer-events-none absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-black/65 via-black/25 to-transparent"></div>
        @else
            <div class="flex h-full w-full flex-col items-center justify-center bg-gradient-to-br {{ $palette }} p-6 text-center">
                <span class="rounded-full bg-white/85 px-3 py-1 text-[11px] font-bold tracking-wide uppercase">
                    {{ $food->category?->name ?? 'Menu Sisa' }}
                </span>
                <p class="mt-2 line-clamp-1 text-base font-extrabold tracking-tight">
                    {{ $food->partner?->business_name }}
                </p>
            </div>
        @endif

        {{-- Top Badges --}}
        <div class="absolute inset-x-3 top-3 flex items-center justify-between gap-2">
            <span class="inline-flex items-center rounded-lg bg-rose-600 px-2.5 py-1 text-xs font-extrabold tracking-tight text-white shadow-sm">
                Hemat {{ $food->discount_percent }}%
            </span>
            <span class="inline-flex items-center rounded-lg px-2.5 py-1 text-xs font-bold text-white shadow-sm {{ $food->stock <= 5 ? 'bg-amber-600' : 'bg-stone-900/80' }}">
                Sisa {{ $food->stock }} porsi
            </span>
        </div>

        {{-- Bottom Pickup Window Bar --}}
        <div class="absolute inset-x-3 bottom-3 flex items-center justify-between gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-[11px] font-bold shadow-xs {{ $deadlinePassed ? 'border-stone-200 bg-white/95 text-stone-700' : 'border-amber-200 bg-amber-50/95 text-amber-950' }}">
                <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/>
                </svg>
                @if ($deadlinePassed)
                    Ambil {{ $pickupStart }}–{{ $pickupEnd }}
                @else
                    <span data-pickup-end="{{ $pickupEnd }}">Ambil {{ $pickupStart }}–{{ $pickupEnd }}</span>
                @endif
            </span>
            @if ($food->distance_km !== null)
                <span class="inline-flex items-center rounded-lg bg-emerald-900/90 px-2 py-1 text-[11px] font-bold text-white shadow-xs">
                    📍 {{ number_format((float) $food->distance_km, 1) }} km
                </span>
            @endif
        </div>
    </a>

    {{-- Card Body --}}
    <div class="flex grow flex-col p-4">
        <div class="flex items-center justify-between gap-2 text-xs">
            <span class="truncate font-bold text-emerald-900">{{ $food->partner?->business_name }}</span>
            <div class="flex shrink-0 items-center gap-1.5">
                @if ($food->reviews_avg_rating)
                    <span class="inline-flex items-center gap-0.5 rounded-md bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-900">
                        ★ {{ number_format((float) $food->reviews_avg_rating, 1) }}
                    </span>
                @endif
                <span class="rounded-md bg-stone-100 px-2 py-0.5 text-[10px] font-semibold text-stone-600">
                    {{ $food->category?->name }}
                </span>
            </div>
        </div>

        <h3 class="mt-1.5 line-clamp-1 text-[15px] font-extrabold leading-snug text-stone-900 group-hover:text-emerald-900 transition-colors">
            <a href="{{ route('foods.show', $food) }}">{{ $food->name }}</a>
        </h3>

        @if ($food->description)
            <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-stone-500">
                {{ $food->description }}
            </p>
        @endif

        <div class="mt-auto pt-4 flex items-end justify-between gap-3 border-t border-stone-100">
            <div>
                <div class="flex items-center gap-1.5">
                    <span class="text-xs text-stone-400 line-through">
                        Rp {{ number_format($food->original_price, 0, ',', '.') }}
                    </span>
                    @if ($savings > 0)
                        <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-800">
                            -Rp {{ number_format($savings, 0, ',', '.') }}
                        </span>
                    @endif
                </div>
                <span class="mt-0.5 block text-lg font-extrabold tracking-tight text-stone-900">
                    Rp {{ number_format($food->rescue_price, 0, ',', '.') }}
                </span>
            </div>
            <a
                href="{{ route('foods.show', $food) }}"
                class="inline-flex items-center justify-center rounded-xl bg-emerald-900 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-900/30 transition-colors"
            >
                Pesan
            </a>
        </div>
    </div>
</article>
