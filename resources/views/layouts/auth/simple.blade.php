@props(['title' => null, 'maxWidth' => 'sm'])

@php
    $maxWidthClass = match ($maxWidth) {
        'sm' => 'max-w-sm',
        'md' => 'max-w-md',
        'lg' => 'max-w-lg',
        'xl' => 'max-w-xl',
        '2xl' => 'max-w-2xl',
        default => 'max-w-sm',
    };
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-base-200 text-base-content antialiased">
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[60] focus:rounded-lg focus:bg-primary focus:px-4 focus:py-3 focus:text-sm focus:font-semibold focus:text-primary-content focus:shadow-lg"
        >
            {{ __('Pular para o conteúdo principal') }}
        </a>

        <div
            class="flex min-h-dvh flex-col"
            x-data="{
                tema: document.documentElement.getAttribute('data-theme') || 'light',
                alternarTema() {
                    if (window.Tema) {
                        window.Tema.alternar();
                        this.tema = window.Tema.efetivo();
                    }
                }
            }"
            x-on:tema-alterado.window="tema = $event.detail.tema"
            x-on:livewire:navigated.window="tema = document.documentElement.getAttribute('data-theme') || 'light'"
        >
            <header class="navbar sticky top-0 z-30 min-h-14 border-b border-base-300 bg-base-100/95 px-3 backdrop-blur-md pt-safe sm:px-6">
                <div class="flex min-w-0 flex-1 items-center">
                    <a
                        href="{{ route('home') }}"
                        wire:navigate
                        class="flex min-w-0 items-center gap-2.5 rounded-lg py-1 pr-2 text-base-content"
                    >
                        <x-app-logo-icon class="size-7 shrink-0" aria-hidden="true" />
                        <span class="truncate text-base font-bold tracking-tight">Pagamento Canônico</span>
                    </a>
                </div>

                <div class="flex shrink-0 items-center gap-1">
                    <button
                        type="button"
                        @click="alternarTema()"
                        class="btn btn-ghost btn-square min-h-12 min-w-12 rounded-full"
                        :aria-label="tema === 'dark' ? 'Ativar tema claro' : 'Ativar tema escuro'"
                    >
                        <span x-show="tema === 'dark'" x-cloak>
                            <x-heroicon-o-sun class="size-5" aria-hidden="true" />
                        </span>
                        <span x-show="tema !== 'dark'">
                            <x-heroicon-o-moon class="size-5" aria-hidden="true" />
                        </span>
                    </button>
                </div>
            </header>

            <main id="main-content" tabindex="-1" class="flex flex-1 flex-col items-center justify-center px-4 py-8 pb-safe sm:px-6 md:py-12 focus:outline-none">
                <div class="w-full {{ $maxWidthClass }}">
                    <div class="card border border-base-300 bg-base-100 shadow-sm">
                        <div class="card-body gap-6 p-5 sm:p-8">
                            {{ $slot }}
                        </div>
                    </div>
                </div>
            </main>
        </div>

        @persist('ui-toast')
            <x-ui.toast />
        @endpersist
    </body>
</html>
