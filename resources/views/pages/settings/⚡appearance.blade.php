<?php

use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Configurações de aparência')] class extends Component
{
    //
}; ?>

<section class="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-6">
    <div class="mx-auto w-full max-w-2xl">
        @include('partials.settings-heading')
    </div>

    <x-pages::settings.layout :heading="__('Appearance')" :subheading="__('Update the appearance settings for your account')">
        <div
            x-data="{
                preferencia: window.Tema ? window.Tema.preferencia() : 'system',
                selecionar(valor) {
                    this.preferencia = valor;
                    if (window.Tema) {
                        window.Tema.definir(valor);
                    }
                }
            }"
            x-on:tema-alterado.window="preferencia = $event.detail.preferencia"
            role="radiogroup"
            aria-label="{{ __('Appearance') }}"
            class="grid grid-cols-3 gap-2 rounded-box border border-base-300 bg-base-200 p-1.5"
        >
            <button
                type="button"
                role="radio"
                :aria-checked="(preferencia === 'light').toString()"
                @click="selecionar('light')"
                class="flex min-h-12 flex-col items-center justify-center gap-1 rounded-lg px-2 py-2 text-xs font-medium transition sm:flex-row sm:gap-2 sm:text-sm"
                :class="preferencia === 'light' ? 'bg-base-100 text-base-content shadow-sm font-semibold' : 'text-base-content/70 hover:text-base-content'"
            >
                <x-heroicon-o-sun class="size-5" aria-hidden="true" />
                <span>{{ __('Light') }}</span>
            </button>

            <button
                type="button"
                role="radio"
                :aria-checked="(preferencia === 'dark').toString()"
                @click="selecionar('dark')"
                class="flex min-h-12 flex-col items-center justify-center gap-1 rounded-lg px-2 py-2 text-xs font-medium transition sm:flex-row sm:gap-2 sm:text-sm"
                :class="preferencia === 'dark' ? 'bg-base-100 text-base-content shadow-sm font-semibold' : 'text-base-content/70 hover:text-base-content'"
            >
                <x-heroicon-o-moon class="size-5" aria-hidden="true" />
                <span>{{ __('Dark') }}</span>
            </button>

            <button
                type="button"
                role="radio"
                :aria-checked="(preferencia === 'system').toString()"
                @click="selecionar('system')"
                class="flex min-h-12 flex-col items-center justify-center gap-1 rounded-lg px-2 py-2 text-xs font-medium transition sm:flex-row sm:gap-2 sm:text-sm"
                :class="preferencia === 'system' ? 'bg-base-100 text-base-content shadow-sm font-semibold' : 'text-base-content/70 hover:text-base-content'"
            >
                <x-heroicon-o-computer-desktop class="size-5" aria-hidden="true" />
                <span>{{ __('System') }}</span>
            </button>
        </div>
    </x-pages::settings.layout>
</section>
