@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex flex-col sm:flex-row items-center justify-between gap-3">
        <div class="flex sm:hidden items-center justify-between w-full gap-2">
            @if ($paginator->onFirstPage())
                <span class="px-3.5 py-2 text-xs font-medium rounded-xl border border-nexora-border bg-nexora-surface-alt text-nexora-muted cursor-not-allowed">
                    Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="px-3.5 py-2 text-xs font-semibold rounded-xl border border-nexora-border bg-nexora-surface text-nexora-text hover:bg-nexora-tint/60 transition-colors">
                    Sebelumnya
                </a>
            @endif

            <span class="text-xs text-nexora-muted">
                Hal. {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
            </span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="px-3.5 py-2 text-xs font-semibold rounded-xl border border-nexora-border bg-nexora-surface text-nexora-text hover:bg-nexora-tint/60 transition-colors">
                    Berikutnya
                </a>
            @else
                <span class="px-3.5 py-2 text-xs font-medium rounded-xl border border-nexora-border bg-nexora-surface-alt text-nexora-muted cursor-not-allowed">
                    Berikutnya
                </span>
            @endif
        </div>

        <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between gap-4">
            <p class="text-xs text-nexora-muted">
                Menampilkan
                @if ($paginator->firstItem())
                    <span class="font-semibold text-nexora-text">{{ $paginator->firstItem() }}</span>–<span class="font-semibold text-nexora-text">{{ $paginator->lastItem() }}</span>
                @else
                    {{ $paginator->count() }}
                @endif
                dari <span class="font-semibold text-nexora-text">{{ $paginator->total() }}</span> data
            </p>

            <div class="inline-flex items-center gap-1">
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-nexora-border bg-nexora-surface-alt text-nexora-muted/50 cursor-not-allowed">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya" class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-nexora-border bg-nexora-surface text-nexora-text hover:bg-nexora-tint/70 hover:border-nexora-primary/40 transition-colors">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m15 18-6-6 6-6"/></svg>
                    </a>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="inline-flex items-center justify-center w-8 h-8 text-xs text-nexora-muted">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="inline-flex items-center justify-center min-w-8 h-8 px-2.5 rounded-xl bg-nexora-primary text-nexora-on-primary text-xs font-semibold shadow-xs">
                                    {{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" class="inline-flex items-center justify-center min-w-8 h-8 px-2.5 rounded-xl border border-nexora-border bg-nexora-surface text-nexora-text text-xs font-medium hover:bg-nexora-tint/70 hover:border-nexora-primary/40 transition-colors">
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Berikutnya" class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-nexora-border bg-nexora-surface text-nexora-text hover:bg-nexora-tint/70 hover:border-nexora-primary/40 transition-colors">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                    </a>
                @else
                    <span aria-disabled="true" class="inline-flex items-center justify-center w-8 h-8 rounded-xl border border-nexora-border bg-nexora-surface-alt text-nexora-muted/50 cursor-not-allowed">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
                    </span>
                @endif
            </div>
        </div>
    </nav>
@endif
