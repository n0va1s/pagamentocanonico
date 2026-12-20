@props([
    'title',
    'description',
])

<div class="flex w-full flex-col gap-1.5 text-center">
    <h1 class="font-display text-2xl leading-tight tracking-tight text-base-content sm:text-3xl">{{ $title }}</h1>
    <p class="text-sm leading-relaxed text-base-content/70">{{ $description }}</p>
</div>
