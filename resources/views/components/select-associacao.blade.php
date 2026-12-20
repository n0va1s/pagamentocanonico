@props([
    'showAllOption' => false,
    'allOptionLabel' => 'Todas as Associações',
    'placeholder' => 'Selecione a Associação...',
    'associacoes' => null,
])

@php
    $items = $associacoes ?? \App\Models\Associacao::orderBy('nom_associacao')->get();
    $wireModel = $attributes->wire('model')->value();
    $fieldName = $attributes->get('name');
    $selectedValue = (! $wireModel && $fieldName) ? old($fieldName) : null;
@endphp

<x-ui.select {{ $attributes }}>
    @if($showAllOption)
        <option value="">{{ $allOptionLabel }}</option>
    @elseif($placeholder)
        <option value="">{{ $placeholder }}</option>
    @endif

    @foreach($items as $assoc)
        <option
            value="{{ $assoc->idt_associacao }}"
            @if(! $wireModel && $fieldName && (string) $selectedValue === (string) $assoc->idt_associacao) selected @endif
        >
            {{ $assoc->nom_associacao }}
        </option>
    @endforeach
</x-ui.select>
