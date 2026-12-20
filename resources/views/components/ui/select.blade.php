@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'value' => null,
    'placeholder' => null,
    'options' => null,
    'hint' => null,
    'required' => false,
    'error' => null,
])

@php
    $wireModel = $attributes->wire('model')->value();
    $errorKey = $error ?? $name ?? $wireModel;
    $hasError = $errorKey && isset($errors) && $errors->has($errorKey);

    $selectId = $id ?? ($name ? 'select-'.$name : ($wireModel ? 'select-'.str_replace('.', '-', $wireModel) : 'select-'.uniqid()));
    $hintId = $hint ? $selectId.'-hint' : null;
    $errorId = $hasError ? $selectId.'-error' : null;
    $describedBy = collect([$hintId, $errorId])->filter()->implode(' ');

    $selectedValue = ! $wireModel && $name ? old($name, $value) : $value;

    $selectClass = 'select select-bordered w-full min-h-12 text-base sm:text-sm';
    if ($hasError) {
        $selectClass .= ' select-error';
    }
@endphp

<fieldset class="fieldset w-full">
    @if($label)
        <label for="{{ $selectId }}" class="fieldset-legend text-sm font-medium text-base-content">
            <span>
                {{ $label }}
                @if($required)
                    <span class="text-error" aria-hidden="true">*</span>
                @endif
            </span>
        </label>
    @endif

    <select
        id="{{ $selectId }}"
        @if($name) name="{{ $name }}" @endif
        @if($required) required @endif
        @if($hasError) aria-invalid="true" @endif
        @if($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge(['class' => $selectClass]) }}
    >
        @if(! is_null($placeholder))
            <option value="">{{ $placeholder }}</option>
        @endif

        @if(is_array($options) || $options instanceof \Illuminate\Support\Collection)
            @foreach($options as $optionValue => $optionLabel)
                <option
                    value="{{ $optionValue }}"
                    @if(! $wireModel && (string) $selectedValue === (string) $optionValue) selected @endif
                >
                    {{ $optionLabel }}
                </option>
            @endforeach
        @else
            {{ $slot }}
        @endif
    </select>

    @if($hint)
        <p id="{{ $hintId }}" class="label text-xs text-base-content/70 whitespace-normal">{{ $hint }}</p>
    @endif

    @if($hasError)
        <p id="{{ $errorId }}" role="alert" class="label text-xs text-error whitespace-normal">{{ $errors->first($errorKey) }}</p>
    @endif
</fieldset>
