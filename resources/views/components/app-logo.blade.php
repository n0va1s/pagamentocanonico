@props([
    'sidebar' => false,
])

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-base-100 border border-base-300">
        <x-app-logo-icon class="size-6" aria-hidden="true" />
    </span>
    <span class="truncate font-bold tracking-tight text-base-content {{ $sidebar ? 'text-base' : 'text-sm' }}">
        Pagamento Canônico
    </span>
</span>
