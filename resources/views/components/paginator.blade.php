@props(['paginator'])

@if ($paginator->hasPages())
    <nav class="flex flex-col items-center justify-between gap-3 border-t border-neutral-700 px-5 py-4 sm:flex-row">
        <p class="text-xs text-neutral-400">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
        </p>

        <div class="flex flex-wrap items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="rounded-lg border border-neutral-700 px-3 py-1.5 text-xs text-neutral-600">‹</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}"
                   class="rounded-lg border border-neutral-700 px-3 py-1.5 text-xs text-neutral-300 transition hover:bg-neutral-800">‹</a>
            @endif

            @foreach ($paginator->linkCollection()->slice(1, -1) as $link)
                @if ($link['url'] === null)
                    <span class="px-2 text-xs text-neutral-500">{{ $link['label'] }}</span>
                @elseif ($link['active'])
                    <span class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white">{{ $link['label'] }}</span>
                @else
                    <a href="{{ $link['url'] }}"
                       class="rounded-lg border border-neutral-700 px-3 py-1.5 text-xs text-neutral-300 transition hover:bg-neutral-800">{{ $link['label'] }}</a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}"
                   class="rounded-lg border border-neutral-700 px-3 py-1.5 text-xs text-neutral-300 transition hover:bg-neutral-800">›</a>
            @else
                <span class="rounded-lg border border-neutral-700 px-3 py-1.5 text-xs text-neutral-600">›</span>
            @endif
        </div>
    </nav>
@endif
