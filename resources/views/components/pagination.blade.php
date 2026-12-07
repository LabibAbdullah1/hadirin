@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-xs font-medium text-[#525252] tabular-nums">
            Menampilkan
            <span class="font-bold text-[#3c3c3c]">{{ $paginator->firstItem() ?? 0 }}</span>
            –
            <span class="font-bold text-[#3c3c3c]">{{ $paginator->lastItem() ?? 0 }}</span>
            dari
            <span class="font-bold text-[#3c3c3c]">{{ $paginator->total() }}</span>
            data
        </p>

        <div class="flex flex-wrap items-center gap-2">
            @if ($paginator->onFirstPage())
                <span class="inline-flex min-h-[44px] items-center rounded-[10px] border-2 border-[#e5e5e5] bg-[#f7f7f7] px-3 text-xs font-semibold text-[#777777] cursor-not-allowed">
                    Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                   class="inline-flex min-h-[44px] items-center rounded-[10px] border-2 border-[#e5e5e5] border-b-[3px] bg-white px-3 text-xs font-semibold text-[#3c3c3c] transition-colors hover:bg-[#f7f7f7] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1cb0f6]">
                    Sebelumnya
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="inline-flex min-h-[44px] min-w-[36px] items-center justify-center px-2 text-xs font-semibold text-[#777777]">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page"
                                  class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[10px] border-b-[3px] border-[#46a302] bg-[#58cc02] px-3 text-xs font-bold text-[#1f3b00] tabular-nums">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}"
                               class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[10px] border-2 border-[#e5e5e5] border-b-[3px] bg-white px-3 text-xs font-semibold text-[#3c3c3c] tabular-nums transition-colors hover:border-[#1cb0f6] hover:text-[#0369a1] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1cb0f6]">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                   class="inline-flex min-h-[44px] items-center rounded-[10px] border-2 border-[#e5e5e5] border-b-[3px] bg-white px-3 text-xs font-semibold text-[#3c3c3c] transition-colors hover:bg-[#f7f7f7] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1cb0f6]">
                    Berikutnya
                </a>
            @else
                <span class="inline-flex min-h-[44px] items-center rounded-[10px] border-2 border-[#e5e5e5] bg-[#f7f7f7] px-3 text-xs font-semibold text-[#777777] cursor-not-allowed">
                    Berikutnya
                </span>
            @endif
        </div>
    </nav>
@endif
