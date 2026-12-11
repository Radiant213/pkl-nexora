@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex items-center justify-between gap-2">
        @if ($paginator->onFirstPage())
            <span class="px-3.5 py-2 text-xs font-medium rounded-xl border border-nexora-border bg-nexora-surface-alt text-nexora-muted cursor-not-allowed">
                Sebelumnya
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="px-3.5 py-2 text-xs font-semibold rounded-xl border border-nexora-border bg-nexora-surface text-nexora-text hover:bg-nexora-tint/60 transition-colors">
                Sebelumnya
            </a>
        @endif

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="px-3.5 py-2 text-xs font-semibold rounded-xl border border-nexora-border bg-nexora-surface text-nexora-text hover:bg-nexora-tint/60 transition-colors">
                Berikutnya
            </a>
        @else
            <span class="px-3.5 py-2 text-xs font-medium rounded-xl border border-nexora-border bg-nexora-surface-alt text-nexora-muted cursor-not-allowed">
                Berikutnya
            </span>
        @endif
    </nav>
@endif
