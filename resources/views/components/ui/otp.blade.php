@props([
    'length' => 6,
    'name' => null,
    'label' => null,
    'error' => null,
    'id' => null,
    'srOnlyLabel' => true,
])

@php
    $wireModel = $attributes->wire('model')->value();
    $errorKey = $error ?? $name ?? $wireModel;
    $hasError = $errorKey && isset($errors) && $errors->has($errorKey);
    $groupId = $id ?? ($name ? 'otp-'.$name : ($wireModel ? 'otp-'.str_replace('.', '-', $wireModel) : 'otp-'.uniqid()));
    $errorId = $hasError ? $groupId.'-error' : null;
    $len = max(1, (int) $length);
@endphp

<fieldset class="fieldset w-full">
    @if($label)
        <legend class="fieldset-legend {{ $srOnlyLabel ? 'sr-only' : 'text-sm font-medium text-base-content' }}">
            {{ $label }}
        </legend>
    @endif

    <div
        x-data="{
            length: {{ $len }},
            code: '',
            digits: Array.from({ length: {{ $len }} }, () => ''),
            init() {
                this.syncFromCode(this.code);
                this.$watch('code', (val) => {
                    const normalized = String(val ?? '').replace(/\D/g, '').slice(0, this.length);
                    if (normalized !== this.digits.join('')) {
                        this.syncFromCode(normalized);
                    }
                });
            },
            syncFromCode(val) {
                const chars = String(val ?? '').replace(/\D/g, '').slice(0, this.length).split('');
                this.digits = Array.from({ length: this.length }, (_, i) => chars[i] ?? '');
                this.$nextTick(() => {
                    this.digits.forEach((d, i) => {
                        const el = this.$refs['d' + i];
                        if (el && el.value !== d) el.value = d;
                    });
                });
            },
            updateCode() {
                this.code = this.digits.join('');
            },
            handleInput(index, event) {
                const raw = event.target.value.replace(/\D/g, '');
                if (!raw) {
                    this.digits[index] = '';
                    event.target.value = '';
                    this.updateCode();
                    return;
                }
                const chars = raw.split('');
                for (let i = 0; i < chars.length && index + i < this.length; i++) {
                    this.digits[index + i] = chars[i];
                    const el = this.$refs['d' + (index + i)];
                    if (el) el.value = chars[i];
                }
                this.updateCode();
                const next = Math.min(this.length - 1, index + chars.length);
                this.$refs['d' + next]?.focus();
            },
            handleKeydown(index, event) {
                if (event.key === 'Backspace' && !this.digits[index] && index > 0) {
                    event.preventDefault();
                    this.digits[index - 1] = '';
                    const prev = this.$refs['d' + (index - 1)];
                    if (prev) {
                        prev.value = '';
                        prev.focus();
                    }
                    this.updateCode();
                } else if (event.key === 'ArrowLeft' && index > 0) {
                    event.preventDefault();
                    this.$refs['d' + (index - 1)]?.focus();
                } else if (event.key === 'ArrowRight' && index < this.length - 1) {
                    event.preventDefault();
                    this.$refs['d' + (index + 1)]?.focus();
                }
            },
            handlePaste(event) {
                event.preventDefault();
                const pasted = (event.clipboardData || window.clipboardData)
                    ?.getData('text')
                    ?.replace(/\D/g, '')
                    ?.slice(0, this.length) || '';
                if (!pasted) return;
                this.syncFromCode(pasted);
                this.updateCode();
                const focusIndex = Math.min(this.length - 1, pasted.length - 1);
                this.$nextTick(() => this.$refs['d' + focusIndex]?.focus());
            }
        }"
        x-modelable="code"
        role="group"
        aria-label="{{ $label ?? 'Código de verificação' }}"
        @if($errorId) aria-describedby="{{ $errorId }}" @endif
        {{ $attributes->merge(['class' => 'flex items-center justify-center gap-2']) }}
    >
        @if($name)
            <input type="hidden" name="{{ $name }}" :value="code" />
        @endif

        @for($i = 0; $i < $len; $i++)
            <input
                type="text"
                inputmode="numeric"
                pattern="[0-9]*"
                maxlength="{{ $i === 0 ? $len : 1 }}"
                x-ref="d{{ $i }}"
                :value="digits[{{ $i }}]"
                @input="handleInput({{ $i }}, $event)"
                @keydown="handleKeydown({{ $i }}, $event)"
                @paste="handlePaste($event)"
                @focus="$event.target.select()"
                @if($i === 0) autocomplete="one-time-code" @else autocomplete="off" @endif
                aria-label="Dígito {{ $i + 1 }} de {{ $len }}"
                @if($hasError) aria-invalid="true" @endif
                class="input input-bordered min-h-12 w-11 px-0 text-center font-mono text-lg font-bold sm:w-12 {{ $hasError ? 'input-error' : '' }}"
            />
        @endfor
    </div>

    @if($hasError)
        <p id="{{ $errorId }}" role="alert" class="label justify-center text-xs text-error whitespace-normal">
            {{ $errors->first($errorKey) }}
        </p>
    @endif
</fieldset>
