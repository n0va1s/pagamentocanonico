@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'type' => 'text',
    'value' => null,
    'hint' => null,
    'icon' => null,
    'viewable' => false,
    'required' => false,
    'error' => null,
])

@php
    $wireModel = $attributes->wire('model')->value();
    $errorKey = $error ?? $name ?? $wireModel;
    $hasError = $errorKey && isset($errors) && $errors->has($errorKey);

    $baseId = $id ?? ($name ? 'input-'.$name : ($wireModel ? 'input-'.str_replace('.', '-', $wireModel) : 'input-'.uniqid()));
    $inputId = $baseId;
    $hintId = $hint ? $inputId.'-hint' : null;
    $errorId = $hasError ? $inputId.'-error' : null;
    $describedBy = collect([$hintId, $errorId])->filter()->implode(' ');

    $isPasswordToggle = $viewable && $type === 'password';
    $isFile = $type === 'file';
    $useOldValue = ! $wireModel && $name && ! in_array($type, ['password', 'file'], true);

    $baseControlClass = $isFile
        ? 'file-input file-input-bordered w-full min-h-12 text-base sm:text-sm'
        : 'input input-bordered w-full min-h-12 text-base sm:text-sm';

    if ($hasError) {
        $baseControlClass .= $isFile ? ' file-input-error' : ' input-error';
    }

    if ($icon && ! $isFile) {
        $baseControlClass .= ' pl-10';
    }

    if ($isPasswordToggle) {
        $baseControlClass .= ' pr-12';
    }

    $extraClass = $attributes->get('class', '');
    $wrapperAttributes = $attributes->except('class');
@endphp

<fieldset class="fieldset w-full">
    @if($label)
        <label for="{{ $inputId }}" class="fieldset-legend text-sm font-medium text-base-content">
            <span>
                {{ $label }}
                @if($required)
                    <span class="text-error" aria-hidden="true">*</span>
                @endif
            </span>
        </label>
    @endif

    @if($isPasswordToggle)
        <div x-data="{ show: false }" class="relative w-full">
            @if($icon)
                <span class="pointer-events-none absolute inset-y-0 left-3 z-10 flex items-center text-base-content/50" aria-hidden="true">
                    <x-dynamic-component :component="'heroicon-o-'.$icon" class="size-5" aria-hidden="true" />
                </span>
            @endif

            <input
                id="{{ $inputId }}"
                @if($name) name="{{ $name }}" @endif
                :type="show ? 'text' : 'password'"
                type="password"
                @if($required) required @endif
                @if($hasError) aria-invalid="true" @endif
                @if($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                {{ $wrapperAttributes->merge(['class' => trim($baseControlClass.' '.$extraClass)]) }}
            />

            <button
                type="button"
                @click="show = !show"
                class="btn btn-ghost btn-sm btn-circle absolute inset-y-1 right-1 z-10 min-h-10 min-w-10 text-base-content/70 hover:text-base-content"
                :aria-label="show ? 'Ocultar senha' : 'Mostrar senha'"
                :aria-pressed="show.toString()"
            >
                <span x-show="!show">
                    <x-heroicon-o-eye class="size-5" aria-hidden="true" />
                </span>
                <span x-show="show" x-cloak>
                    <x-heroicon-o-eye-slash class="size-5" aria-hidden="true" />
                </span>
            </button>
        </div>
    @elseif($icon && ! $isFile)
        <div class="relative w-full">
            <span class="pointer-events-none absolute inset-y-0 left-3 z-10 flex items-center text-base-content/50" aria-hidden="true">
                <x-dynamic-component :component="'heroicon-o-'.$icon" class="size-5" aria-hidden="true" />
            </span>

            <input
                id="{{ $inputId }}"
                @if($name) name="{{ $name }}" @endif
                type="{{ $type }}"
                @if($useOldValue) value="{{ old($name, $value) }}" @elseif(! is_null($value) && ! $wireModel) value="{{ $value }}" @endif
                @if($required) required @endif
                @if($hasError) aria-invalid="true" @endif
                @if($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                {{ $wrapperAttributes->merge(['class' => trim($baseControlClass.' '.$extraClass)]) }}
            />
        </div>
    @else
        <input
            id="{{ $inputId }}"
            @if($name) name="{{ $name }}" @endif
            type="{{ $type }}"
            @if($useOldValue) value="{{ old($name, $value) }}" @elseif(! is_null($value) && ! $wireModel && ! $isFile) value="{{ $value }}" @endif
            @if($required) required @endif
            @if($hasError) aria-invalid="true" @endif
            @if($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            {{ $wrapperAttributes->merge(['class' => trim($baseControlClass.' '.$extraClass)]) }}
        />
    @endif

    @if($hint)
        <p id="{{ $hintId }}" class="label text-xs text-base-content/70 whitespace-normal">{{ $hint }}</p>
    @endif

    @if($hasError)
        <p id="{{ $errorId }}" role="alert" class="label text-xs text-error whitespace-normal">{{ $errors->first($errorKey) }}</p>
    @endif
</fieldset>
