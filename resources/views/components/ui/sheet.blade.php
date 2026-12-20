@props([
    'name',
    'title' => null,
    'subtitle' => null,
    'maxWidth' => 'lg',
    'dismissible' => true,
    'open' => false,
])

@php
    $widths = [
        'sm' => 'sm:max-w-sm',
        'md' => 'sm:max-w-md',
        'lg' => 'sm:max-w-lg',
        'xl' => 'sm:max-w-xl',
        '2xl' => 'sm:max-w-2xl',
    ];
    $widthClass = $widths[$maxWidth] ?? $widths['lg'];
    $headingId = 'sheet-title-'.\Illuminate\Support\Str::slug($name);
@endphp

<dialog
    x-data="{
        name: @js($name),
        init() {
            if (@js((bool) $open) && !this.$refs.dialog.open) {
                this.$nextTick(() => this.$refs.dialog.showModal());
            }
        },
        resolveName(event) {
            const detail = event.detail;
            if (typeof detail === 'string') return detail;
            if (Array.isArray(detail)) return detail[0]?.name ?? detail[0] ?? '';
            return detail?.name ?? '';
        },
        open(event) {
            if (this.resolveName(event) === this.name && !this.$refs.dialog.open) {
                this.$refs.dialog.showModal();
            }
        },
        close(event) {
            const target = this.resolveName(event);
            if (!target || target === this.name) {
                if (this.$refs.dialog.open) {
                    this.$refs.dialog.close();
                }
            }
        }
    }"
    x-ref="dialog"
    x-on:open-modal.window="open($event)"
    x-on:close-modal.window="close($event)"
    @if(! $dismissible) x-on:cancel.prevent @endif
    @if($title) aria-labelledby="{{ $headingId }}" @endif
    class="modal modal-bottom sm:modal-middle"
    {{ $attributes }}
>
    <div class="modal-box max-h-[90dvh] w-full overflow-y-auto bg-base-100 text-base-content pb-safe {{ $widthClass }}">
        <div class="mx-auto mb-3 h-1.5 w-12 rounded-full bg-base-300 sm:hidden" aria-hidden="true"></div>

        @if($title || $subtitle || $dismissible)
            <div class="mb-4 flex items-start justify-between gap-3">
                <div class="min-w-0">
                    @if($title)
                        <h2 id="{{ $headingId }}" class="text-lg font-bold leading-tight text-base-content">
                            {{ $title }}
                        </h2>
                    @endif
                    @if($subtitle)
                        <p class="mt-1 text-sm text-base-content/70">{{ $subtitle }}</p>
                    @endif
                </div>

                @if($dismissible)
                    <form method="dialog" class="shrink-0">
                        <button
                            type="submit"
                            class="btn btn-ghost btn-sm btn-circle min-h-11 min-w-11"
                            aria-label="Fechar"
                        >
                            <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
                        </button>
                    </form>
                @endif
            </div>
        @endif

        <div class="space-y-4">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="modal-action mt-6 flex flex-wrap items-center justify-end gap-2">
                {{ $footer }}
            </div>
        @endisset
    </div>

    @if($dismissible)
        <form method="dialog" class="modal-backdrop">
            <button type="submit">Fechar</button>
        </form>
    @endif
</dialog>
