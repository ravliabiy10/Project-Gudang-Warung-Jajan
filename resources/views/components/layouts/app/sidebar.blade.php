<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    @include('partials.head')
</head>

<body class="min-h-screen bg-[#0b1120] text-white">

    <flux:sidebar sticky stashable class="border-r border-neutral-800 bg-[#111827]">

        <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

        {{-- Logo Gudang Warung Jajan --}}
        <a href="{{ route('dashboard') }}"
           class="mb-6 flex items-center gap-3 px-2"
           wire:navigate>

            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-600 text-2xl">
                📦
            </span>

            <span>
                <span class="block text-lg font-bold text-white">
                    Gudang Warung Jajan
                </span>
                <span class="block text-xs text-neutral-400">
                    Manajemen Stok Gudang
                </span>
            </span>
        </a>

        @php
            $belumDibaca = auth()->check() ? auth()->user()->unreadNotifications()->count() : 0;
        @endphp

        {{-- Menu Navigasi --}}
        <flux:navlist variant="outline">

            <flux:navlist.group heading="MENU UTAMA" class="grid">

                <flux:navlist.item
                    icon="home"
                    :href="route('dashboard')"
                    :current="request()->routeIs('dashboard')"
                    wire:navigate>
                    Dashboard
                </flux:navlist.item>

                <flux:navlist.item
                    icon="cube"
                    :href="route('products.index')"
                    :current="request()->routeIs('products.*')"
                    wire:navigate>
                    Kelola Produk
                </flux:navlist.item>

                <flux:navlist.item
                    icon="arrow-path"
                    :href="route('stock-transactions.index')"
                    :current="request()->routeIs('stock-transactions.*')"
                    wire:navigate>
                    Transaksi Stok
                </flux:navlist.item>

                <flux:navlist.item
                    icon="chart-bar"
                    :href="route('reports.index')"
                    :current="request()->routeIs('reports.*')"
                    wire:navigate>
                    Laporan Stok
                </flux:navlist.item>

            </flux:navlist.group>

            <flux:navlist.group heading="MONITORING" class="grid">

                <flux:navlist.item
                    icon="bell"
                    :href="route('notifications.index')"
                    :current="request()->routeIs('notifications.*')"
                    wire:navigate>
                    <span class="flex items-center justify-between gap-2">
                        <span>Notifikasi</span>

                        @if ($belumDibaca > 0)
                            <span class="rounded-full bg-red-500 px-2 py-0.5 text-[10px] font-bold text-white">
                                {{ $belumDibaca }}
                            </span>
                        @endif
                    </span>
                </flux:navlist.item>

                <flux:navlist.item
                    icon="arrows-right-left"
                    :href="route('stock-transfers.index')"
                    :current="request()->routeIs('stock-transfers.*')"
                    wire:navigate>
                    Transfer Gudang
                </flux:navlist.item>

                @if (auth()->user()->hasRole(\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_MANAJER))
                    <flux:navlist.item
                        icon="clipboard-document-list"
                        :href="route('audit-logs.index')"
                        :current="request()->routeIs('audit-logs.*')"
                        wire:navigate>
                        Audit Log
                    </flux:navlist.item>
                @endif

            </flux:navlist.group>

        </flux:navlist>

        <flux:spacer />

        {{-- Informasi Pengguna --}}
        <div class="mb-3 rounded-xl border border-neutral-700 bg-neutral-800/50 p-3">
            <div class="flex items-center gap-3">

                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-600 font-bold text-white">
                    {{ auth()->user()->initials() }}
                </span>

                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-white">
                        {{ auth()->user()->name }}
                    </p>

                    <p class="truncate text-xs text-neutral-400">
                        {{ auth()->user()->email }}
                    </p>

                    <p class="mt-1 text-xs font-semibold text-blue-400">
                        {{ ucfirst(auth()->user()->role) }}
                    </p>
                </div>

            </div>
        </div>

        {{-- Menu Pengaturan dan Logout --}}
        <flux:navlist variant="outline">

            <flux:navlist.item
                icon="cog"
                href="/settings/profile"
                wire:navigate>
                Pengaturan
            </flux:navlist.item>

            <form method="POST" action="{{ route('logout') }}" class="w-full">
                @csrf

                <flux:navlist.item
                    icon="arrow-right-start-on-rectangle"
                    as="button"
                    type="submit">
                    Keluar
                </flux:navlist.item>
            </form>

        </flux:navlist>

    </flux:sidebar>

    {{-- Header Mobile --}}
    <flux:header class="border-b border-neutral-800 bg-[#111827] lg:hidden">

        <flux:sidebar.toggle icon="bars-2" inset="left" />

        <flux:spacer />

        <span class="font-bold text-white">
            Gudang Warung Jajan
        </span>

    </flux:header>

    {{ $slot }}

    @stack('scripts')

    @fluxScripts

</body>
</html>
