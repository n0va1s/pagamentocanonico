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
        <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            {{-- Mobile --}}
            <div class="flex flex-col gap-2 sm:hidden">
                <div class="flex items-center gap-2">
                    @if ($paginator->onFirstPage())
                        <span aria-disabled="true" class="btn btn-outline btn-disabled min-h-12 flex-1">
                            <x-heroicon-o-chevron-left class="size-4" aria-hidden="true" />
                            {!! __('pagination.previous') !!}
                        </span>
                    @else
                        <button
                            type="button"
                            wire:click="previousPage('{{ $paginator->getPageName() }}')"
                            x-on:click="{{ $scrollIntoViewJsSnippet }}"
                            wire:loading.attr="disabled"
                            dusk="previousPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}.before"
                            class="btn btn-outline min-h-12 flex-1"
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
                            dusk="nextPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}.before"
                            class="btn btn-outline min-h-12 flex-1"
                        >
                            {!! __('pagination.next') !!}
                            <x-heroicon-o-chevron-right class="size-4" aria-hidden="true" />
                        </button>
                    @else
                        <span aria-disabled="true" class="btn btn-outline btn-disabled min-h-12 flex-1">
                            {!! __('pagination.next') !!}
                            <x-heroicon-o-chevron-right class="size-4" aria-hidden="true" />
                        </span>
                    @endif
                </div>

                <p class="text-center text-xs tabular-nums text-base-content/70">
                    Página <strong class="text-base-content">{{ $paginator->currentPage() }}</strong>
                    de <strong class="text-base-content">{{ $paginator->lastPage() }}</strong>
                </p>
            </div>

            {{-- Desktop --}}
            <div class="hidden w-full items-center justify-between gap-4 sm:flex">
                <p class="text-sm text-base-content/70">
                    <span>{!! __('Showing') !!}</span>
                    <span class="font-semibold tabular-nums text-base-content">{{ $paginator->firstItem() }}</span>
                    <span>{!! __('to') !!}</span>
                    <span class="font-semibold tabular-nums text-base-content">{{ $paginator->lastItem() }}</span>
                    <span>{!! __('of') !!}</span>
                    <span class="font-semibold tabular-nums text-base-content">{{ $paginator->total() }}</span>
                    <span>{!! __('results') !!}</span>
                </p>

                <div class="join">
                    @if ($paginator->onFirstPage())
                        <span aria-disabled="true" aria-label="{{ __('pagination.previous') }}" class="btn btn-sm btn-disabled join-item min-h-11 min-w-11">
                            <x-heroicon-o-chevron-left class="size-4" aria-hidden="true" />
                        </span>
                    @else
                        <button
                            type="button"
                            wire:click="previousPage('{{ $paginator->getPageName() }}')"
                            x-on:click="{{ $scrollIntoViewJsSnippet }}"
                            wire:loading.attr="disabled"
                            dusk="previousPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}.after"
                            aria-label="{{ __('pagination.previous') }}"
                            class="btn btn-sm btn-outline join-item min-h-11 min-w-11 border-base-300"
                        >
                            <x-heroicon-o-chevron-left class="size-4" aria-hidden="true" />
                        </button>
                    @endif

                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span aria-disabled="true" class="btn btn-sm btn-disabled join-item min-h-11 border-base-300">{{ $element }}</span>
                        @endif

                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <span
                                        wire:key="paginator-{{ $paginator->getPageName() }}-page{{ $page }}"
                                        aria-current="page"
                                        class="btn btn-sm btn-primary join-item min-h-11 min-w-11 tabular-nums"
                                    >
                                        {{ $page }}
                                    </span>
                                @else
                                    <button
                                        type="button"
                                        wire:key="paginator-{{ $paginator->getPageName() }}-page{{ $page }}"
                                        wire:click="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')"
                                        x-on:click="{{ $scrollIntoViewJsSnippet }}"
                                        wire:loading.attr="disabled"
                                        aria-label="{{ __('Go to page :page', ['page' => $page]) }}"
                                        class="btn btn-sm btn-outline join-item min-h-11 min-w-11 border-base-300 tabular-nums"
                                    >
                                        {{ $page }}
                                    </button>
                                @endif
                            @endforeach
                        @endif
                    @endforeach

                    @if ($paginator->hasMorePages())
                        <button
                            type="button"
                            wire:click="nextPage('{{ $paginator->getPageName() }}')"
                            x-on:click="{{ $scrollIntoViewJsSnippet }}"
                            wire:loading.attr="disabled"
                            dusk="nextPage{{ $paginator->getPageName() == 'page' ? '' : '.' . $paginator->getPageName() }}.after"
                            aria-label="{{ __('pagination.next') }}"
                            class="btn btn-sm btn-outline join-item min-h-11 min-w-11 border-base-300"
                        >
                            <x-heroicon-o-chevron-right class="size-4" aria-hidden="true" />
                        </button>
                    @else
                        <span aria-disabled="true" aria-label="{{ __('pagination.next') }}" class="btn btn-sm btn-disabled join-item min-h-11 min-w-11">
                            <x-heroicon-o-chevron-right class="size-4" aria-hidden="true" />
                        </span>
                    @endif
                </div>
            </div>
        </nav>
    @endif
</div>
