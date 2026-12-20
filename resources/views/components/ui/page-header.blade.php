@props([
    'title',
    'subtitle' => null,
    'eyebrow' => null,
    'icon' => null,
])

<header class="flex flex-col gap-4 border-b border-base-300 pb-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0 space-y-1">
        @if($eyebrow)
            <p class="text-xs font-bold uppercase tracking-widest text-secondary">{{ $eyebrow }}</p>
        @endif

        <h1 class="font-display flex items-center gap-2.5 text-2xl leading-tight tracking-tight text-base-content sm:text-3xl">
            @if($icon)
                <x-dynamic-component :component="'heroicon-o-'.$icon" class="size-6 shrink-0 text-secondary sm:size-7" aria-hidden="true" />
            @endif
            <span class="truncate">{{ $title }}</span>
        </h1>

        @if($subtitle)
            <p class="text-sm leading-relaxed text-base-content/70">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
            {{ $actions }}
        </div>
    @endisset
</header>
