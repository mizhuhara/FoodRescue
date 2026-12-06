<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'FoodRescue — Selamatkan Makanan Sisa Menjelang Tutup')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FAF9F6] text-stone-900 antialiased flex flex-col">
    {{-- Top Navigation --}}
    <header class="sticky top-0 z-40 border-b border-stone-200 bg-white/95 backdrop-blur-sm">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0 focus:outline-none">
                <img src="{{ asset('images/logo.png') }}" alt="FoodRescue" class="h-9 w-9 rounded-lg object-cover shadow-xs">
                <div class="leading-tight">
                    <span class="block text-base font-extrabold tracking-tight text-stone-900">FoodRescue</span>
                    <span class="block text-[11px] font-medium text-stone-500">Hemat & Anti-Waste</span>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-stone-600">
                <a href="{{ route('home') }}" class="hover:text-emerald-900 transition-colors {{ request()->routeIs('home') ? 'text-emerald-900 font-semibold' : '' }}">
                    Jelajah Menu
                </a>
                <a href="{{ route('home') }}#cara-kerja" class="hover:text-emerald-900 transition-colors">
                    Cara Kerja
                </a>
                <a href="{{ route('impact.index') }}" class="hover:text-emerald-900 transition-colors {{ request()->routeIs('impact.*') ? 'text-emerald-900 font-semibold' : '' }}">
                    Dampak
                </a>
                @auth
                    @if (auth()->user()->role === \App\Enums\UserRole::Admin)
                        <a href="{{ route('admin.dashboard') }}" class="hover:text-emerald-900 transition-colors {{ request()->routeIs('admin.*') ? 'text-emerald-900 font-semibold' : '' }}">
                            Panel Admin
                        </a>
                    @elseif (auth()->user()->role === \App\Enums\UserRole::Partner)
                        <a href="{{ route('partner.dashboard') }}" class="hover:text-emerald-900 transition-colors {{ request()->routeIs('partner.*') ? 'text-emerald-900 font-semibold' : '' }}">
                            Dashboard Restoran
                        </a>
                    @else
                        @php $cartCount = array_sum(session('foodrescue_cart', [])); @endphp
                        <a href="{{ route('cart.index') }}" class="inline-flex items-center gap-1 hover:text-emerald-900 transition-colors {{ request()->routeIs('cart.*') ? 'text-emerald-900 font-semibold' : '' }}">
                            <span>Keranjang</span>
                            @if ($cartCount > 0)
                                <span class="rounded-full bg-emerald-900 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $cartCount }}</span>
                            @endif
                        </a>
                        <a href="{{ route('favorites.index') }}" class="hover:text-emerald-900 transition-colors {{ request()->routeIs('favorites.*') ? 'text-emerald-900 font-semibold' : '' }}">
                            Favorit
                        </a>
                        <a href="{{ route('orders.index') }}" class="hover:text-emerald-900 transition-colors {{ request()->routeIs('orders.*') ? 'text-emerald-900 font-semibold' : '' }}">
                            Pesanan Saya
                        </a>
                    @endif
                @else
                    <a href="{{ route('register', ['role' => 'PARTNER']) }}" class="hover:text-emerald-900 transition-colors">
                        Gabung Restoran
                    </a>
                @endauth
            </nav>

            <div class="flex items-center gap-2.5">
                @auth
                    <div class="hidden sm:flex items-center gap-2 rounded-lg border border-stone-200 bg-stone-50 px-3 py-1.5 text-xs">
                        <span class="font-semibold text-stone-800">{{ auth()->user()->name }}</span>
                        <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-emerald-900">
                            {{ auth()->user()->role->value }}
                        </span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="hidden md:block">
                        @csrf
                        <button type="submit" class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm font-medium text-stone-700 hover:bg-stone-100 focus:outline-none focus:ring-2 focus:ring-emerald-900/20 transition-colors cursor-pointer">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="hidden sm:inline-flex rounded-lg px-3.5 py-2 text-sm font-semibold text-stone-700 hover:bg-stone-100 transition-colors">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}" class="rounded-lg bg-emerald-900 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-900/30 transition-colors">
                        Daftar
                    </a>
                @endauth

                <button
                    type="button"
                    id="mobile-nav-toggle"
                    aria-label="Buka menu navigasi"
                    aria-expanded="false"
                    class="inline-flex md:hidden h-9 w-9 items-center justify-center rounded-lg border border-stone-200 bg-white text-stone-700 hover:bg-stone-100 cursor-pointer"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Mobile Navigation Drawer --}}
        <div id="mobile-nav-menu" class="hidden border-t border-stone-200 bg-white px-4 py-3 md:hidden">
            <div class="flex flex-col gap-1 text-sm font-medium text-stone-700">
                <a href="{{ route('home') }}" class="rounded-lg px-3 py-2 hover:bg-stone-100 {{ request()->routeIs('home') ? 'bg-emerald-50 font-semibold text-emerald-900' : '' }}">
                    Jelajah Menu
                </a>
                <a href="{{ route('home') }}#cara-kerja" class="rounded-lg px-3 py-2 hover:bg-stone-100">
                    Cara Kerja
                </a>
                <a href="{{ route('impact.index') }}" class="rounded-lg px-3 py-2 hover:bg-stone-100 {{ request()->routeIs('impact.*') ? 'bg-emerald-50 font-semibold text-emerald-900' : '' }}">
                    Dampak
                </a>
                @auth
                    @if (auth()->user()->role === \App\Enums\UserRole::Admin)
                        <a href="{{ route('admin.dashboard') }}" class="rounded-lg px-3 py-2 hover:bg-stone-100 {{ request()->routeIs('admin.*') ? 'bg-emerald-50 font-semibold text-emerald-900' : '' }}">
                            Panel Admin
                        </a>
                    @elseif (auth()->user()->role === \App\Enums\UserRole::Partner)
                        <a href="{{ route('partner.dashboard') }}" class="rounded-lg px-3 py-2 hover:bg-stone-100 {{ request()->routeIs('partner.*') ? 'bg-emerald-50 font-semibold text-emerald-900' : '' }}">
                            Dashboard Restoran
                        </a>
                    @else
                        <a href="{{ route('cart.index') }}" class="rounded-lg px-3 py-2 hover:bg-stone-100 {{ request()->routeIs('cart.*') ? 'bg-emerald-50 font-semibold text-emerald-900' : '' }}">
                            Keranjang ({{ array_sum(session('foodrescue_cart', [])) }})
                        </a>
                        <a href="{{ route('favorites.index') }}" class="rounded-lg px-3 py-2 hover:bg-stone-100 {{ request()->routeIs('favorites.*') ? 'bg-emerald-50 font-semibold text-emerald-900' : '' }}">
                            Favorit
                        </a>
                        <a href="{{ route('orders.index') }}" class="rounded-lg px-3 py-2 hover:bg-stone-100 {{ request()->routeIs('orders.*') ? 'bg-emerald-50 font-semibold text-emerald-900' : '' }}">
                            Pesanan Saya
                        </a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="mt-2 border-t border-stone-100 pt-2">
                        @csrf
                        <button type="submit" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-left text-sm font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">
                            Keluar ({{ auth()->user()->name }})
                        </button>
                    </form>
                @else
                    <a href="{{ route('register', ['role' => 'PARTNER']) }}" class="rounded-lg px-3 py-2 hover:bg-stone-100">
                        Gabung Restoran
                    </a>
                    <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 font-semibold text-emerald-900 hover:bg-emerald-50">
                        Masuk
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Flash Messages --}}
    @if (session('success') || session('error'))
        <div class="mx-auto mt-4 w-full max-w-6xl px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if (session('error'))
                <div class="flex items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">
                    <span>{{ session('error') }}</span>
                </div>
            @endif
        </div>
    @endif

    <main class="grow">
        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="mt-16 border-t border-stone-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-col gap-4 px-4 py-8 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <div class="text-sm text-stone-600">
                <span class="font-bold text-stone-900">FoodRescue</span> — Menghubungkan restoran yang memiliki makanan sisa layak konsumsi dengan pembeli menjelang jam tutup.
            </div>
            <div class="flex items-center gap-5 text-xs font-medium text-stone-500">
                <a href="{{ route('home') }}" class="hover:text-stone-900">Katalog</a>
                <a href="{{ route('register', ['role' => 'PARTNER']) }}" class="hover:text-stone-900">Daftar Mitra Restoran</a>
                <a href="{{ route('login') }}" class="hover:text-stone-900">Masuk</a>
            </div>
        </div>
    </footer>

    <script>
        (function () {
            const toggle = document.getElementById('mobile-nav-toggle');
            const menu = document.getElementById('mobile-nav-menu');
            if (toggle && menu) {
                toggle.addEventListener('click', () => {
                    const isHidden = menu.classList.toggle('hidden');
                    toggle.setAttribute('aria-expanded', String(!isHidden));
                });
            }

            function updateCountdowns() {
                const now = new Date();
                document.querySelectorAll('[data-pickup-end]').forEach((el) => {
                    const timeStr = el.getAttribute('data-pickup-end');
                    if (!timeStr) return;
                    const [h, m] = timeStr.split(':').map(Number);
                    const target = new Date(now.getFullYear(), now.getMonth(), now.getDate(), h, m, 0);
                    const diffMin = Math.floor((target - now) / 60000);
                    if (diffMin > 0 && diffMin <= 360) {
                        const hrs = Math.floor(diffMin / 60);
                        const mins = diffMin % 60;
                        el.textContent = hrs > 0
                            ? `Tutup dalam ${hrs}j ${mins}m`
                            : `Tutup dalam ${mins} menit`;
                    }
                });
            }

            updateCountdowns();
            setInterval(updateCountdowns, 30000);
        })();
    </script>
</body>
</html>
