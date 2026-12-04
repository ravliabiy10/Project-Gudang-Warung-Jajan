<x-layouts.app>
    <div class="flex min-h-full flex-col gap-6 p-4 md:p-6">

        {{-- Header --}}
        <div>
            <h1 class="text-2xl font-bold text-white">Audit Log</h1>
            <p class="mt-1 text-sm text-neutral-400">
                Jejak perubahan produk, transaksi stok, dan transfer gudang.
            </p>
        </div>

        {{-- Filter --}}
        <form method="GET"
              action="{{ route('audit-logs.index') }}"
              class="grid gap-3 rounded-xl border border-neutral-700 bg-neutral-900 p-4 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
            <div class="lg:col-span-2">
                <label class="mb-2 block text-sm text-neutral-300">Cari</label>
                <input type="text"
                       name="cari"
                       value="{{ $cari }}"
                       placeholder="Deskripsi, ID, atau nama user..."
                       class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white placeholder-neutral-500">
            </div>

            <div>
                <label class="mb-2 block text-sm text-neutral-300">Entitas</label>
                <select name="entitas" class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                    <option value="">Semua entitas</option>
                    @foreach ($entitasOptions as $opsi)
                        <option value="{{ $opsi }}" @selected($entitas === $opsi)>{{ $opsi }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-2 block text-sm text-neutral-300">Aksi</label>
                <select name="aksi" class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                    <option value="">Semua aksi</option>
                    @foreach ($aksiOptions as $opsi)
                        <option value="{{ $opsi }}" @selected($aksi === $opsi)>{{ ucfirst($opsi) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-2 block text-sm text-neutral-300">Pengguna</label>
                <select name="user_id" class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                    <option value="">Semua pengguna</option>
                    @foreach ($users as $opsi)
                        <option value="{{ $opsi->id }}" @selected($userId == $opsi->id)>{{ $opsi->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-2 block text-sm text-neutral-300">Dari – Sampai</label>
                <div class="flex gap-2">
                    <input type="date" name="dari" value="{{ $dari }}" class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                    <input type="date" name="sampai" value="{{ $sampai }}" class="w-full rounded-lg border border-neutral-700 bg-neutral-800 p-3 text-white">
                </div>
            </div>

            <div class="flex gap-2 sm:col-span-2 lg:col-span-6">
                <button type="submit"
                        class="rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700">
                    Terapkan Filter
                </button>

                @if ($cari !== '' || $entitas || $aksi || $userId || $dari || $sampai)
                    <a href="{{ route('audit-logs.index') }}"
                       class="rounded-lg border border-neutral-600 px-5 py-3 text-sm font-semibold text-neutral-300 transition hover:bg-neutral-800">
                        Reset
                    </a>
                @endif
            </div>
        </form>

        {{-- Daftar log --}}
        <div class="overflow-hidden rounded-xl border border-neutral-700 bg-neutral-900">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-neutral-300">
                    <thead class="bg-neutral-800 text-xs uppercase text-neutral-400">
                        <tr>
                            <th class="p-3">Waktu</th>
                            <th class="p-3">Pengguna</th>
                            <th class="p-3">Aksi</th>
                            <th class="p-3">Entitas</th>
                            <th class="p-3">Deskripsi</th>
                            <th class="p-3">Perubahan</th>
                            <th class="p-3">IP</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-neutral-800">
                        @forelse ($logs as $log)
                            <tr class="align-top transition hover:bg-neutral-800/50">
                                <td class="whitespace-nowrap p-3 text-xs">
                                    {{ $log->created_at->format('d-m-Y H:i') }}
                                </td>
                                <td class="whitespace-nowrap p-3">{{ $log->user->name ?? 'Sistem' }}</td>
                                <td class="p-3">
                                    <span @class([
                                        'rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-green-500/10 text-green-400' => $log->aksi === 'dibuat',
                                        'bg-blue-500/10 text-blue-400' => $log->aksi === 'diperbarui',
                                        'bg-red-500/10 text-red-400' => $log->aksi === 'dihapus',
                                        'bg-neutral-700 text-neutral-300' => ! in_array($log->aksi, ['dibuat', 'diperbarui', 'dihapus'], true),
                                    ])>
                                        {{ ucfirst($log->aksi) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap p-3">
                                    {{ $log->entitas }}
                                    @if ($log->entitas_id)
                                        <span class="text-neutral-500">#{{ $log->entitas_id }}</span>
                                    @endif
                                </td>
                                <td class="p-3">{{ $log->deskripsi ?? '-' }}</td>
                                <td class="p-3">
                                    @if ($log->data_lama || $log->data_baru)
                                        <details class="cursor-pointer text-xs text-blue-400">
                                            <summary>Lihat detail</summary>

                                            @if ($log->data_lama)
                                                <p class="mt-2 font-semibold text-neutral-400">Sebelum:</p>
                                                <pre class="mt-1 max-h-48 overflow-auto rounded bg-neutral-950 p-2 text-[10px] text-neutral-300">{{ json_encode($log->data_lama, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                            @endif

                                            @if ($log->data_baru)
                                                <p class="mt-2 font-semibold text-neutral-400">Sesudah:</p>
                                                <pre class="mt-1 max-h-48 overflow-auto rounded bg-neutral-950 p-2 text-[10px] text-neutral-300">{{ json_encode($log->data_baru, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                            @endif
                                        </details>
                                    @else
                                        <span class="text-neutral-600">-</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap p-3 text-xs text-neutral-500">{{ $log->ip ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-12 text-center text-neutral-500">
                                    Belum ada aktivitas yang cocok dengan filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-paginator :paginator="$logs" />
        </div>

    </div>
</x-layouts.app>
