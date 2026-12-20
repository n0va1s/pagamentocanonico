@php
    $flashMap = [
        'success' => 'success',
        'error' => 'error',
        'warning' => 'warning',
        'info' => 'info',
        'status' => 'info',
    ];

    $initialToasts = [];
    foreach ($flashMap as $sessionKey => $variant) {
        if (session()->has($sessionKey)) {
            $value = session($sessionKey);
            if (is_string($value) && $value !== '') {
                $initialToasts[] = [
                    'message' => $value,
                    'heading' => null,
                    'variant' => $variant,
                    'duration' => 5000,
                ];
            }
        }
    }
@endphp

<div
    wire:ignore
    x-data="{
        items: [],
        nextId: 1,
        init() {
            const initial = @js($initialToasts);
            initial.forEach((item) => this.push(item));
        },
        normalizeVariant(variant) {
            if (variant === 'danger' || variant === 'error') return 'error';
            if (variant === 'success') return 'success';
            if (variant === 'warning') return 'warning';
            return 'info';
        },
        push(payload) {
            if (!payload) return;
            const message = payload.message ?? payload.text ?? '';
            const heading = payload.heading ?? null;
            if (!message && !heading) return;

            const id = this.nextId++;
            const variant = this.normalizeVariant(payload.variant);
            const duration = Number(payload.duration ?? 5000);

            this.items.push({ id, message, heading, variant });

            if (duration > 0) {
                window.setTimeout(() => this.remove(id), duration);
            }
        },
        remove(id) {
            this.items = this.items.filter((item) => item.id !== id);
        },
        handleToast(event) {
            const detail = Array.isArray(event.detail) ? event.detail[0] : event.detail;
            this.push({
                message: detail?.message ?? detail?.text ?? '',
                heading: detail?.heading ?? null,
                variant: detail?.variant ?? 'info',
                duration: detail?.duration ?? 5000,
            });
        },
        alertClass(variant) {
            return {
                success: 'alert-success',
                error: 'alert-error',
                warning: 'alert-warning',
                info: 'alert-info',
            }[variant] || 'alert-info';
        },
        roleFor(variant) {
            return (variant === 'error' || variant === 'warning') ? 'alert' : 'status';
        }
    }"
    x-on:toast.window="handleToast($event)"
    class="toast toast-end fixed bottom-20 right-3 z-50 flex max-w-[calc(100vw-1.5rem)] flex-col gap-2 sm:max-w-sm lg:bottom-4"
    aria-live="polite"
    aria-atomic="false"
>
    <template x-for="item in items" :key="item.id">
        <div
            class="alert shadow-lg text-sm items-start gap-3"
            :class="alertClass(item.variant)"
            :role="roleFor(item.variant)"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
        >
            <span class="shrink-0 mt-0.5" aria-hidden="true">
                <template x-if="item.variant === 'success'">
                    <x-heroicon-o-check-circle class="size-5" aria-hidden="true" />
                </template>
                <template x-if="item.variant === 'error'">
                    <x-heroicon-o-x-circle class="size-5" aria-hidden="true" />
                </template>
                <template x-if="item.variant === 'warning'">
                    <x-heroicon-o-exclamation-triangle class="size-5" aria-hidden="true" />
                </template>
                <template x-if="item.variant === 'info'">
                    <x-heroicon-o-information-circle class="size-5" aria-hidden="true" />
                </template>
            </span>

            <div class="min-w-0 flex-1">
                <p x-show="item.heading" x-text="item.heading" class="font-semibold leading-tight"></p>
                <p x-show="item.message" x-text="item.message" class="leading-snug break-words"></p>
            </div>

            <button
                type="button"
                @click="remove(item.id)"
                class="btn btn-ghost btn-xs btn-circle shrink-0"
                aria-label="Fechar notificação"
            >
                <x-heroicon-o-x-mark class="size-4" aria-hidden="true" />
            </button>
        </div>
    </template>
</div>
