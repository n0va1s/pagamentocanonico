@php
    if (! isset($scrollTo)) {
        $scrollTo = 'body';
    }

    $scrollIntoViewJsSnippet = ($scrollTo !== false)
        ? <<<JS
            (\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView()
        JS
        : '';
@endphp

<div>
    @if ($paginator->hasPages())
        <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex items-center justify-between gap-3">
            @if ($paginator->onFirstPage())
                <span aria-disabled="true" class="btn btn-outline btn-disabled min-h-12 flex-1 sm:flex-none">
                    <x-heroicon-o-chevron-left class="size-4" aria-hidden="true" />
                    {!! __('pagination.previous') !!}
                </span>
            @else
                <button
                    type="button"
                    wire:click="previousPage('{{ $paginator->getPageName() }}')"
                    x-on:click="{{ $scrollIntoViewJsSnippet }}"
                    wire:loading.attr="disabled"
                    dusk="previousPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}"
                    class="btn btn-outline min-h-12 flex-1 sm:flex-none"
                >
                    <x-heroicon-o-chevron-left class="size-4" aria-hidden="true" />
                    {!! __('pagination.previous') !!}
                </button>
            @endif

            @if ($paginator->hasMorePages())
                <button
                    type="button"
                    wire:click="nextPage('{{ $paginator->getPageName() }}')"
                    x-on:click="{{ $scrollIntoViewJsSnippet }}"
                    wire:loading.attr="disabled"
                    dusk="nextPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}"
                    class="btn btn-outline min-h-12 flex-1 sm:flex-none"
                >
                    {!! __('pagination.next') !!}
                    <x-heroicon-o-chevron-right class="size-4" aria-hidden="true" />
                </button>
            @else
                <span aria-disabled="true" class="btn btn-outline btn-disabled min-h-12 flex-1 sm:flex-none">
                    {!! __('pagination.next') !!}
                    <x-heroicon-o-chevron-right class="size-4" aria-hidden="true" />
                </span>
            @endif
        </nav>
    @endif
</div>
