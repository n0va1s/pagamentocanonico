@props(['title' => null, 'maxWidth' => 'md'])

<x-layouts::auth.simple :title="$title" :maxWidth="$maxWidth">
    {{ $slot }}
</x-layouts::auth.simple>
