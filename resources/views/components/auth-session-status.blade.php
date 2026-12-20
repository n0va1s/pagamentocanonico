@props([
    'status',
])

@if ($status)
    <div role="status" {{ $attributes->merge(['class' => 'alert alert-success text-sm']) }}>
        <x-heroicon-o-check-circle class="size-5 shrink-0" aria-hidden="true" />
        <span>{{ $status }}</span>
    </div>
@endif
