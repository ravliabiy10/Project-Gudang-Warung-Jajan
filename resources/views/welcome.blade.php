<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    @php($title = 'Gudang Warung Jajan - Manajemen Stok Gudang')
    @include('partials.head')
</head>

<body class="min-h-screen bg-[#0b1120] text-white antialiased">

    {{-- Navbar --}}
    <header class="border-b border-white/10 bg-[#0b1120]/90">
        <nav class="mx-auto flex max-w-7xl items-center justify-between px-6 py-5">

            <a href="{{ route('home') }}"
               class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-600 text-2xl">
                    📦
                </span>

                <span class="text-xl font-bold tracking-wide">
                    Gudang Warung Jajan
                </span>
            </a>

            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ route('dashboard') }}"
                       class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700">
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="rounded-lg px-4 py-2.5 text-sm font-medium text-neutral-300 transition hover:text-white">
                        Login
                    </a>

                    @if (Route::has('register'))
                        <a href="{{ route('register') }}"
                           class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700">
                            Register
                        </a>
                    @endif
                @endauth
            </div>

        </nav>
    </header>


    {{-- Hero Section --}}
    <main>

        <section class="relative overflow-hidden">
            <div class="absolute -left-40 top-10 h-96 w-96 rounded-full bg-blue-600/10 blur-3xl"></div>
            <div class="absolute -right-40 top-20 h-96 w-96 rounded-full bg-indigo-600/10 blur-3xl"></div>

            <div class="relative mx-auto grid max-w-7xl items-center gap-14 px-6 py-24 md:grid-cols-2 md:py-32">

                {{-- Hero Text --}}
                <div>
                    <span class="inline-flex items-center rounded-full border border-blue-500/30 bg-blue-500/10 px-4 py-2 text-sm font-medium text-blue-400">
                        📦 Sistem Manajemen Gudang
                    </span>

                    <h1 class="mt-7 text-4xl font-extrabold leading-tight tracking-tight md:text-6xl">
                        Kelola Stok Gudang
                        <span class="text-blue-500">
                            Lebih Mudah.
                        </span>
                    </h1>

                    <p class="mt-6 max-w-xl text-base leading-8 text-neutral-400 md:text-lg">
                        Gudang Warung Jajan membantu mengelola data produk,
                        memantau jumlah stok, dan melihat ringkasan
                        data gudang dalam satu aplikasi.
                    </p>

                    <div class="mt-9 flex flex-wrap gap-4">
                        @auth
                            <a href="{{ route('dashboard') }}"
                               class="rounded-xl bg-blue-600 px-7 py-3.5 font-semibold text-white shadow-lg shadow-blue-600/20 transition hover:bg-blue-700">
                                Buka Dashboard →
                            </a>
                        @else
                            <a href="{{ route('login') }}"
                               class="rounded-xl bg-blue-600 px-7 py-3.5 font-semibold text-white shadow-lg shadow-blue-600/20 transition hover:bg-blue-700">
                                Mulai Sekarang →
                            </a>

                            <a href="{{ route('register') }}"
                               class="rounded-xl border border-neutral-700 px-7 py-3.5 font-semibold text-neutral-300 transition hover:border-blue-500 hover:text-white">
                                Buat Akun
                            </a>
                        @endauth
                    </div>
                </div>


                {{-- Hero Illustration --}}
                <div class="relative">
                    <div class="rounded-3xl border border-neutral-700 bg-[#151f32] p-7 shadow-2xl shadow-blue-950/30 md:p-10">

                        <div class="flex items-center justify-between border-b border-neutral-700 pb-5">
                            <div>
                                <p class="text-sm text-neutral-400">
                                    Gudang Warung Jajan
                                </p>
                                <h2 class="mt-1 text-xl font-bold">
                                    Ringkasan Gudang
                                </h2>
                            </div>

                            <span class="rounded-xl bg-blue-500/10 p-3 text-2xl">
                                📊
                            </span>
                        </div>

                        <div class="mt-7 grid grid-cols-2 gap-4">
                            <div class="rounded-2xl border border-neutral-700 bg-[#0b1120] p-5">
                                <span class="text-2xl">📦</span>
                                <p class="mt-4 text-sm text-neutral-400">
                                    Data Produk
                                </p>
                                <p class="mt-1 text-lg font-bold text-blue-400">
                                    Terorganisir
                                </p>
                            </div>

                            <div class="rounded-2xl border border-neutral-700 bg-[#0b1120] p-5">
                                <span class="text-2xl">📋</span>
                                <p class="mt-4 text-sm text-neutral-400">
                                    Data Stok
                                </p>
                                <p class="mt-1 text-lg font-bold text-green-400">
                                    Terpantau
                                </p>
                            </div>
                        </div>

                        <div class="mt-4 rounded-2xl border border-neutral-700 bg-[#0b1120] p-5">
                            <div class="flex items-center gap-3">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-600/20 text-xl">
                                    📈
                                </span>
                                <div>
                                    <p class="font-semibold">
                                        Dashboard Gudang
                                    </p>
                                    <p class="mt-1 text-sm text-neutral-400">
                                        Ringkasan informasi produk dan pengguna
                                    </p>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </section>


        {{-- Features Section --}}
        <section class="border-t border-white/10 bg-[#101827] px-6 py-20">

            <div class="mx-auto max-w-7xl">

                <div class="mx-auto max-w-2xl text-center">
                    <p class="font-semibold text-blue-400">
                        FITUR GUDANG WARUNG JAJAN
                    </p>

                    <h2 class="mt-3 text-3xl font-bold md:text-4xl">
                        Kelola Gudang dalam Satu Tempat
                    </h2>

                    <p class="mt-4 leading-7 text-neutral-400">
                        Fitur untuk membantu pengelolaan data produk
                        dan informasi stok gudang.
                    </p>
                </div>


                <div class="mt-14 grid gap-6 md:grid-cols-3">

                    <div class="rounded-2xl border border-neutral-700 bg-[#151f32] p-7 transition hover:border-blue-500">
                        <div class="flex h-14 w-14 items-center justify-center rounded-xl bg-blue-600/15 text-3xl">
                            📦
                        </div>

                        <h3 class="mt-6 text-xl font-bold">
                            Kelola Produk
                        </h3>

                        <p class="mt-3 leading-7 text-neutral-400">
                            Tambah, lihat, ubah, dan hapus data produk
                            dengan mudah.
                        </p>
                    </div>


                    <div class="rounded-2xl border border-neutral-700 bg-[#151f32] p-7 transition hover:border-blue-500">
                        <div class="flex h-14 w-14 items-center justify-center rounded-xl bg-green-600/15 text-3xl">
                            📊
                        </div>

                        <h3 class="mt-6 text-xl font-bold">
                            Pantau Stok
                        </h3>

                        <p class="mt-3 leading-7 text-neutral-400">
                            Lihat informasi jumlah stok setiap produk
                            yang tersimpan.
                        </p>
                    </div>


                    <div class="rounded-2xl border border-neutral-700 bg-[#151f32] p-7 transition hover:border-blue-500">
                        <div class="flex h-14 w-14 items-center justify-center rounded-xl bg-purple-600/15 text-3xl">
                            📈
                        </div>

                        <h3 class="mt-6 text-xl font-bold">
                            Dashboard
                        </h3>

                        <p class="mt-3 leading-7 text-neutral-400">
                            Lihat ringkasan jumlah pengguna dan produk
                            melalui dashboard.
                        </p>
                    </div>

                </div>
            </div>
        </section>

    </main>


    {{-- Footer --}}
    <footer class="border-t border-white/10 bg-[#0b1120] px-6 py-7">
        <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 text-center sm:flex-row sm:text-left">

            <p class="font-semibold text-neutral-300">
                📦 Gudang Warung Jajan
            </p>

            <p class="text-sm text-neutral-500">
                © {{ date('Y') }} Gudang Warung Jajan. All rights reserved.
            </p>

        </div>
    </footer>

    @fluxScripts

</body>
</html>
