<x-layouts.app>
    <div class="flex min-h-full flex-col gap-6 p-4 md:p-6">

        {{-- Header --}}
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-bold text-white">Notifikasi</h1>
                <p class="mt-1 text-sm text-neutral-400">
                    Peringatan stok menipis dan informasi penting lainnya.
                </p>
            </div>

            @if ($unread > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf

                    <button type="submit"
                            class="rounded-lg border border-blue-500/30 bg-blue-500/10 px-4 py-2.5 text-sm font-semibold text-blue-300 transition hover:bg-blue-500/20">
                        Tandai Semua Dibaca ({{ $unread }})
                    </button>
                </form>
            @endif
        </div>

        @if (session('success'))
            <div class="rounded-lg border border-green-500/30 bg-green-500/10 p-4 text-sm text-green-400">
                ✓ {{ session('success') }}
            </div>
        @endif

        {{-- Daftar notifikasi --}}
        <div class="overflow-hidden rounded-xl border border-neutral-700 bg-neutral-900">
            <div class="border-b border-neutral-700 p-5">
                <h2 class="font-semibold text-white">Kotak Masuk</h2>
                <p class="mt-1 text-xs text-neutral-400">
                    {{ $unread }} notifikasi belum dibaca.
                </p>
            </div>

            <div class="divide-y divide-neutral-800">
                @forelse ($notifications as $notifikasi)
                    @php
                        $data = is_array($notifikasi->data) ? $notifikasi->data : [];
                    @endphp

                    <div @class([
                        'flex flex-col gap-3 p-5 transition sm:flex-row sm:items-start sm:justify-between',
                        'bg-blue-500/5' => $notifikasi->read_at === null,
                    ])>
                        <div class="flex flex-1 items-start gap-3">
                            <span @class([
                                'mt-1 h-2.5 w-2.5 shrink-0 rounded-full',
                                'bg-blue-400' => $notifikasi->read_at === null,
                                'bg-neutral-600' => $notifikasi->read_at !== null,
                            ])></span>

                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="font-semibold text-white">
                                        {{ $data['nama'] ?? 'Notifikasi sistem' }}
                                    </p>

                                    @if ($notifikasi->read_at === null)
                                        <span class="rounded-full bg-blue-500/10 px-2.5 py-0.5 text-[10px] font-semibold uppercase text-blue-300">
                                            Baru
                                        </span>
                                    @endif
                                </div>

                                <p class="mt-1 text-sm text-neutral-300">
                                    {{ $data['pesan'] ?? 'Ada pembaruan pada sistem gudang.' }}
                                </p>

                                @if (! empty($data['sku']))
                                    <p class="mt-1 text-xs text-neutral-500">
                                        SKU: {{ $data['sku'] }}
                                        @if (! empty($data['stok_sebelum']))
                                            · Stok sebelumnya: {{ $data['stok_sebelum'] }}
                                        @endif
                                    </p>
                                @endif

                                <p class="mt-2 text-xs text-neutral-600">
                                    {{ $notifikasi->created_at->format('d-m-Y H:i') }} WIB
                                    @if ($notifikasi->read_at)
                                        · Dibaca {{ $notifikasi->read_at->format('d-m-Y H:i') }}
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="flex shrink-0 flex-wrap gap-2 pl-5 sm:pl-0">
                            @if (! empty($data['url']))
                                <a href="{{ $data['url'] }}"
                                   wire:navigate
                                   class="rounded-lg border border-neutral-600 px-3 py-2 text-xs font-semibold text-neutral-300 transition hover:bg-neutral-800">
                                    Lihat Produk
                                </a>
                            @endif

                            @if ($notifikasi->read_at === null)
                                <form method="POST" action="{{ route('notifications.read', $notifikasi->id) }}">
                                    @csrf

                                    <button type="submit"
                                            class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-blue-700">
                                        Tandai Dibaca
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-12 text-center">
                        <div class="text-4xl">🔔</div>
                        <p class="mt-3 font-medium text-neutral-300">Belum ada notifikasi</p>
                        <p class="mt-1 text-xs text-neutral-500">
                            Notifikasi stok menipis akan muncul di sini.
                        </p>
                    </div>
                @endforelse
            </div>

            <x-paginator :paginator="$notifications" />
        </div>

    </div>
</x-layouts.app>
