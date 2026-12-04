<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    @include('partials.head')
</head>

<body class="min-h-screen bg-[#0b1120] text-white antialiased">

    <main class="flex min-h-screen items-center justify-center px-4 py-8">

        <div class="w-full max-w-md">

            <div class="mb-7 text-center">
                <div class="mx-auto mb-3 flex h-16 w-16 items-center justify-center rounded-2xl bg-blue-600 text-3xl shadow-lg">
                    📦
                </div>

                <h1 class="text-3xl font-bold text-white">
                    Gudang Warung Jajan
                </h1>

                <p class="mt-2 text-sm text-gray-400">
                    Sistem Manajemen Stok Gudang
                </p>
            </div>

            <div class="rounded-2xl border border-gray-700 bg-[#151f32] p-7 shadow-2xl">

                {{ $slot }}

            </div>

            <p class="mt-6 text-center text-xs text-gray-500">
                © {{ date('Y') }} Gudang Warung Jajan. All rights reserved.
            </p>

        </div>

    </main>

    @fluxScripts
</body>
</html>
