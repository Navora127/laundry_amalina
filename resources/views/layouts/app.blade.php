<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0284c7">
    <meta name="description" content="Laundry Amalina — laundry cepat, rapi, dan mudah dipantau.">
    @if (file_exists(public_path('build/manifest.webmanifest')))
        <link rel="manifest" href="/build/manifest.webmanifest">
    @endif
    <link rel="icon" href="/icons/favicon-32x32.png" type="image/png">
    <title>@yield('title', config('app.name', 'Laundry Amalina'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body
    class="min-h-screen bg-[#f5f8fd] text-slate-900"
    x-data="{ sidebarCompact: false, toggleSidebar() { this.sidebarCompact = !this.sidebarCompact; localStorage.setItem('laundryku-sidebar', this.sidebarCompact ? 'compact' : 'wide'); } }"
    x-init="sidebarCompact = localStorage.getItem('laundryku-sidebar') === 'compact'"
>
    <div
        x-data="{ updateAvailable: false }"
        @pwa:update-ready.window="updateAvailable = true"
        class="fixed inset-x-0 bottom-4 z-50 px-4"
        x-cloak
        x-show="updateAvailable"
    >
        <div class="mx-auto flex max-w-lg items-center justify-between gap-4 rounded-2xl bg-brand-600 px-4 py-3 text-sm text-white shadow-xl">
            <span>Versi baru Laundry Amalina sudah tersedia.</span>
            <button
                type="button"
                class="shrink-0 rounded-lg bg-white px-3 py-1.5 font-semibold text-brand-600 hover:bg-brand-50"
                @click="window.LaundryKu.updateServiceWorker(true)"
            >
                Perbarui
            </button>
        </div>
    </div>

    <aside
        x-bind:class="sidebarCompact ? 'w-20' : 'w-72'"
        class="fixed inset-y-0 left-0 z-50 hidden flex-col border-r border-brand-100 bg-white text-brand-700 transition-[width] duration-300 lg:flex"
    >
        <a href="{{ route('home') }}" x-bind:class="sidebarCompact ? 'justify-center px-2' : 'px-7'" class="flex h-20 items-center gap-3 border-b border-brand-100">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-600 text-sm font-black tracking-tighter text-white shadow-lg shadow-brand-200">LA</span>
            <span x-show="!sidebarCompact" x-cloak class="text-lg font-bold tracking-tight text-brand-800">Laundry <span class="text-brand-500">Amalina</span></span>
        </a>

        <nav class="flex-1 space-y-1 overflow-y-auto px-4 py-6" aria-label="Navigasi utama">
            @auth
                @if (auth()->user()->isStaff())
                    <p x-show="!sidebarCompact" x-cloak class="px-3 pb-2 text-[10px] font-bold uppercase tracking-[0.22em] text-brand-400">Operasional</p>
                    <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex items-center gap-3 rounded-xl py-3 text-sm font-semibold transition" x-bind:class="sidebarCompact ? 'justify-center px-2' : 'px-3'">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-toolbar-icon name="dashboard" /></span>
                        <span x-show="!sidebarCompact" x-cloak>Dashboard</span>
                    </a>
                    <a href="{{ route('admin.cashier.index') }}" class="{{ request()->routeIs('admin.cashier.*') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex items-center gap-3 rounded-xl py-3 text-sm font-semibold transition" x-bind:class="sidebarCompact ? 'justify-center px-2' : 'px-3'">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-toolbar-icon name="cashier" /></span>
                        <span x-show="!sidebarCompact" x-cloak>Kasir</span>
                    </a>
                    <a href="{{ route('admin.orders.index') }}" class="{{ request()->routeIs('admin.orders.*') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex items-center gap-3 rounded-xl py-3 text-sm font-semibold transition" x-bind:class="sidebarCompact ? 'justify-center px-2' : 'px-3'">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-toolbar-icon name="orders" /></span>
                        <span x-show="!sidebarCompact" x-cloak>Pesanan</span>
                    </a>
                    <a href="{{ route('admin.catalog.services') }}" class="{{ request()->routeIs('admin.catalog.*') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex items-center gap-3 rounded-xl py-3 text-sm font-semibold transition" x-bind:class="sidebarCompact ? 'justify-center px-2' : 'px-3'">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-toolbar-icon name="catalog" /></span>
                        <span x-show="!sidebarCompact" x-cloak>Katalog</span>
                    </a>
                    <a href="{{ route('admin.reports.index') }}" class="{{ request()->routeIs('admin.reports.*') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex items-center gap-3 rounded-xl py-3 text-sm font-semibold transition" x-bind:class="sidebarCompact ? 'justify-center px-2' : 'px-3'">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-toolbar-icon name="reports" /></span>
                        <span x-show="!sidebarCompact" x-cloak>Laporan</span>
                    </a>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.staff.index') }}" class="{{ request()->routeIs('admin.staff.*') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex items-center gap-3 rounded-xl py-3 text-sm font-semibold transition" x-bind:class="sidebarCompact ? 'justify-center px-2' : 'px-3'">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-toolbar-icon name="staff" /></span>
                            <span x-show="!sidebarCompact" x-cloak>Staff</span>
                        </a>
                    @endif
                @else
                    <p x-show="!sidebarCompact" x-cloak class="px-3 pb-2 text-[10px] font-bold uppercase tracking-[0.22em] text-brand-400">Pelanggan</p>
                    <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex items-center gap-3 rounded-xl py-3 text-sm font-semibold transition" x-bind:class="sidebarCompact ? 'justify-center px-2' : 'px-3'">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-toolbar-icon name="dashboard" /></span>
                        <span x-show="!sidebarCompact" x-cloak>Dashboard</span>
                    </a>
                    <a href="{{ route('customer.orders.index') }}" class="{{ request()->routeIs('customer.orders.*') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex items-center gap-3 rounded-xl py-3 text-sm font-semibold transition" x-bind:class="sidebarCompact ? 'justify-center px-2' : 'px-3'">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-toolbar-icon name="orders" /></span>
                        <span x-show="!sidebarCompact" x-cloak>Pesanan saya</span>
                    </a>
                    <a href="{{ route('customer.addresses.index') }}" class="{{ request()->routeIs('customer.addresses.*') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex items-center gap-3 rounded-xl py-3 text-sm font-semibold transition" x-bind:class="sidebarCompact ? 'justify-center px-2' : 'px-3'">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-toolbar-icon name="address" /></span>
                        <span x-show="!sidebarCompact" x-cloak>Alamat</span>
                    </a>
                    <a href="{{ route('catalog.index') }}" class="{{ request()->routeIs('catalog.*') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex items-center gap-3 rounded-xl py-3 text-sm font-semibold transition" x-bind:class="sidebarCompact ? 'justify-center px-2' : 'px-3'">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-toolbar-icon name="catalog" /></span>
                        <span x-show="!sidebarCompact" x-cloak>Katalog</span>
                    </a>
                @endif
            @else
                <p x-show="!sidebarCompact" x-cloak class="px-3 pb-2 text-[10px] font-bold uppercase tracking-[0.22em] text-brand-400">Menu</p>
                <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex items-center gap-3 rounded-xl py-3 text-sm font-semibold transition" x-bind:class="sidebarCompact ? 'justify-center px-2' : 'px-3'">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-toolbar-icon name="home" /></span>
                    <span x-show="!sidebarCompact" x-cloak>Beranda</span>
                </a>
                <a href="{{ route('catalog.index') }}" class="{{ request()->routeIs('catalog.*') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex items-center gap-3 rounded-xl py-3 text-sm font-semibold transition" x-bind:class="sidebarCompact ? 'justify-center px-2' : 'px-3'">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600"><x-toolbar-icon name="catalog" /></span>
                    <span x-show="!sidebarCompact" x-cloak>Katalog</span>
                </a>
            @endauth
        </nav>

        <div class="border-t border-brand-100 p-4">
            <a href="{{ route('settings') }}" x-bind:class="sidebarCompact ? 'justify-center px-2' : 'px-3'" class="flex items-center gap-3 rounded-xl py-3 text-sm font-semibold text-brand-700 transition hover:bg-brand-50 hover:text-brand-800">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-100 text-brand-600"><x-toolbar-icon name="settings" /></span>
                <span x-show="!sidebarCompact" x-cloak class="min-w-0">
                    <span class="block truncate">{{ auth()->check() ? auth()->user()->name : 'Pengaturan' }}</span>
                    <span class="block text-xs font-normal text-brand-400">{{ auth()->check() ? 'Akun & keamanan' : 'Masuk untuk mulai' }}</span>
                </span>
            </a>
        </div>
    </aside>

    <header x-bind:class="sidebarCompact ? 'lg:ml-20' : 'lg:ml-72'" class="sticky top-0 z-40 border-b border-brand-100 bg-white transition-[margin] duration-300">
        <div class="flex h-16 items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 font-bold tracking-tight text-brand-600 lg:hidden">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-600 text-sm font-black text-white">LA</span>
                <span>Laundry <span class="text-brand-600">Amalina</span></span>
            </a>
            <div class="hidden items-center gap-3 text-sm text-slate-500 lg:flex">
                <button type="button" @click="toggleSidebar()" class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700" :aria-label="sidebarCompact ? 'Perbesar toolbar' : 'Perkecil toolbar'" :title="sidebarCompact ? 'Perbesar toolbar' : 'Perkecil toolbar'">
                    <span x-bind:class="sidebarCompact ? 'rotate-180' : ''" class="transition-transform duration-300"><x-toolbar-icon name="collapse" /></span>
                </button>
                <span class="font-semibold text-slate-900">Laundry Amalina</span>
                <span class="mx-2 text-slate-300">/</span>
                Portal aplikasi
            </div>

            <div class="flex items-center gap-2">
                @auth
                    <a href="{{ route('settings') }}" class="hidden rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 sm:inline">{{ auth()->user()->name }}</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn-secondary !px-3 !py-2" type="submit">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn-secondary !px-3 !py-2">Masuk</a>
                    <a href="{{ route('register') }}" class="btn-primary hidden !px-3 !py-2 sm:inline-flex">Daftar</a>
                @endauth
            </div>
        </div>
    </header>

    <main x-bind:class="sidebarCompact ? 'lg:ml-20' : 'lg:ml-72'" class="pb-24 transition-[margin] duration-300 lg:pb-0">
        @include('components.flash')
        @yield('content')
    </main>

    <footer x-bind:class="sidebarCompact ? 'lg:ml-20' : 'lg:ml-72'" class="mt-16 border-t border-brand-100 bg-white text-brand-700 transition-[margin] duration-300">
        <div class="container-app flex flex-col gap-2 py-8 text-sm sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} Laundry Amalina w/Navora. Seluruh hak cipta dilindungi.</p>
        </div>
    </footer>

    <nav class="fixed inset-x-0 bottom-0 z-50 border-t border-brand-100 bg-white px-2 pb-[max(.5rem,env(safe-area-inset-bottom))] pt-2 shadow-[0_-8px_30px_-20px_rgba(14,165,233,.35)] lg:hidden" aria-label="Toolbar navigasi">
        <div class="mx-auto grid max-w-lg {{ auth()->check() ? 'grid-cols-5' : 'grid-cols-4' }} gap-1">
            @auth
                @if (auth()->user()->isStaff())
                    <a href="{{ route('admin.dashboard') }}" aria-current="{{ request()->routeIs('admin.dashboard') ? 'page' : 'false' }}" class="{{ request()->routeIs('admin.dashboard') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-[11px] font-semibold transition active:scale-95">
                        <x-toolbar-icon name="dashboard" />Dashboard
                    </a>
                    <a href="{{ route('admin.cashier.index') }}" aria-current="{{ request()->routeIs('admin.cashier.*') ? 'page' : 'false' }}" class="{{ request()->routeIs('admin.cashier.*') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-[11px] font-semibold transition active:scale-95">
                        <x-toolbar-icon name="cashier" />Kasir
                    </a>
                    <a href="{{ route('admin.orders.index') }}" aria-current="{{ request()->routeIs('admin.orders.*') ? 'page' : 'false' }}" class="{{ request()->routeIs('admin.orders.*') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-[11px] font-semibold transition active:scale-95">
                        <x-toolbar-icon name="orders" />Pesanan
                    </a>
                    <a href="{{ route('admin.catalog.services') }}" aria-current="{{ request()->routeIs('admin.catalog.*') ? 'page' : 'false' }}" class="{{ request()->routeIs('admin.catalog.*') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-[11px] font-semibold transition active:scale-95">
                        <x-toolbar-icon name="catalog" />Katalog
                    </a>
                    <a href="{{ route('admin.reports.index') }}" aria-current="{{ request()->routeIs('admin.reports.*') ? 'page' : 'false' }}" class="{{ request()->routeIs('admin.reports.*') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-[11px] font-semibold transition active:scale-95">
                        <x-toolbar-icon name="reports" />Laporan
                    </a>
                @else
                    <a href="{{ route('dashboard') }}" aria-current="{{ request()->routeIs('dashboard') ? 'page' : 'false' }}" class="{{ request()->routeIs('dashboard') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-[11px] font-semibold transition active:scale-95">
                        <x-toolbar-icon name="dashboard" />Dashboard
                    </a>
                    <a href="{{ route('customer.orders.index') }}" aria-current="{{ request()->routeIs('customer.orders.*') ? 'page' : 'false' }}" class="{{ request()->routeIs('customer.orders.*') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-[11px] font-semibold transition active:scale-95">
                        <x-toolbar-icon name="orders" />Pesanan
                    </a>
                    <a href="{{ route('customer.addresses.index') }}" aria-current="{{ request()->routeIs('customer.addresses.*') ? 'page' : 'false' }}" class="{{ request()->routeIs('customer.addresses.*') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-[11px] font-semibold transition active:scale-95">
                        <x-toolbar-icon name="address" />Alamat
                    </a>
                    <a href="{{ route('catalog.index') }}" aria-current="{{ request()->routeIs('catalog.*') ? 'page' : 'false' }}" class="{{ request()->routeIs('catalog.*') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-[11px] font-semibold transition active:scale-95">
                        <x-toolbar-icon name="catalog" />Katalog
                    </a>
                    <a href="{{ route('settings') }}" aria-current="{{ request()->routeIs('settings') ? 'page' : 'false' }}" class="{{ request()->routeIs('settings') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-[11px] font-semibold transition active:scale-95">
                        <x-toolbar-icon name="settings" />Akun
                    </a>
                @endif
            @else
                <a href="{{ route('home') }}" aria-current="{{ request()->routeIs('home') ? 'page' : 'false' }}" class="{{ request()->routeIs('home') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-[11px] font-semibold transition active:scale-95">
                    <x-toolbar-icon name="home" />Beranda
                </a>
                <a href="{{ route('catalog.index') }}" aria-current="{{ request()->routeIs('catalog.*') ? 'page' : 'false' }}" class="{{ request()->routeIs('catalog.*') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-[11px] font-semibold transition active:scale-95">
                    <x-toolbar-icon name="catalog" />Katalog
                </a>
                <a href="{{ route('login') }}" aria-current="{{ request()->routeIs('login') ? 'page' : 'false' }}" class="{{ request()->routeIs('login') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-[11px] font-semibold transition active:scale-95">
                    <x-toolbar-icon name="login" />Masuk
                </a>
                <a href="{{ route('register') }}" aria-current="{{ request()->routeIs('register') ? 'page' : 'false' }}" class="{{ request()->routeIs('register') ? 'bg-brand-600 text-white shadow-md shadow-brand-200' : 'text-brand-700 hover:bg-brand-50 hover:text-brand-800' }} flex min-h-14 flex-col items-center justify-center gap-1 rounded-xl text-[11px] font-semibold transition active:scale-95">
                    <x-toolbar-icon name="register" />Daftar
                </a>
            @endauth
        </div>
    </nav>
</body>
</html>
