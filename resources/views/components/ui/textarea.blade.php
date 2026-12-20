@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'value' => null,
    'rows' => 4,
    'hint' => null,
    'required' => false,
    'error' => null,
])

@php
    $wireModel = $attributes->wire('model')->value();
    $errorKey = $error ?? $name ?? $wireModel;
    $hasError = $errorKey && isset($errors) && $errors->has($errorKey);

    $textareaId = $id ?? ($name ? 'textarea-'.$name : ($wireModel ? 'textarea-'.str_replace('.', '-', $wireModel) : 'textarea-'.uniqid()));
    $hintId = $hint ? $textareaId.'-hint' : null;
    $errorId = $hasError ? $textareaId.'-error' : null;
    $describedBy = collect([$hintId, $errorId])->filter()->implode(' ');

    $textValue = ! $wireModel && $name ? old($name, $value) : ($value ?? '');

    $textareaClass = 'textarea textarea-bordered w-full min-h-24 text-base sm:text-sm';
    if ($hasError) {
        $textareaClass .= ' textarea-error';
    }
@endphp

<fieldset class="fieldset w-full">
    @if($label)
        <label for="{{ $textareaId }}" class="fieldset-legend text-sm font-medium text-base-content">
            <span>
                {{ $label }}
                @if($required)
                    <span class="text-error" aria-hidden="true">*</span>
                @endif
            </span>
        </label>
    @endif

    <textarea
        id="{{ $textareaId }}"
        @if($name) name="{{ $name }}" @endif
        rows="{{ $rows }}"
        @if($required) required @endif
        @if($hasError) aria-invalid="true" @endif
        @if($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge(['class' => $textareaClass]) }}
    >{{ $wireModel ? $slot : $textValue }}</textarea>

    @if($hint)
        <p id="{{ $hintId }}" class="label text-xs text-base-content/70 whitespace-normal">{{ $hint }}</p>
    @endif

    @if($hasError)
        <p id="{{ $errorId }}" role="alert" class="label text-xs text-error whitespace-normal">{{ $errors->first($errorKey) }}</p>
    @endif
</fieldset>
