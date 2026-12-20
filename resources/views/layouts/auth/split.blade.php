@props(['title' => null])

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
            class="relative grid min-h-dvh lg:grid-cols-2"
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
            <aside class="relative hidden h-full flex-col border-e border-base-300 bg-neutral p-10 text-neutral-content lg:flex">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-lg font-bold tracking-tight" wire:navigate>
                    <x-app-logo-icon class="size-8 shrink-0" aria-hidden="true" />
                    <span>Pagamento Canônico</span>
                </a>

                @php
                    [$message, $author] = str(Illuminate\Foundation\Inspiring::quotes()->random())->explode('-');
                @endphp

                <div class="mt-auto">
                    <blockquote class="space-y-2">
                        <p class="font-display text-xl leading-snug">&ldquo;{{ trim($message) }}&rdquo;</p>
                        <footer class="text-sm opacity-80">{{ trim($author) }}</footer>
                    </blockquote>
                </div>
            </aside>

            <div class="flex min-h-dvh flex-col">
                <header class="navbar min-h-14 border-b border-base-300 bg-base-100/95 px-3 backdrop-blur-md pt-safe lg:border-b-0 lg:bg-transparent lg:px-6">
                    <div class="flex min-w-0 flex-1 items-center lg:invisible">
                        <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-2.5 rounded-lg py-1" wire:navigate>
                            <x-app-logo-icon class="size-7 shrink-0" aria-hidden="true" />
                            <span class="truncate text-base font-bold tracking-tight">Pagamento Canônico</span>
                        </a>
                    </div>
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
                </header>

                <main id="main-content" tabindex="-1" class="flex flex-1 items-center justify-center p-4 pb-safe sm:p-8 focus:outline-none">
                    <div class="w-full max-w-sm">
                        <div class="card border border-base-300 bg-base-100 shadow-sm">
                            <div class="card-body gap-6 p-5 sm:p-8">
                                {{ $slot }}
                            </div>
                        </div>
                    </div>
                </main>
            </div>
        </div>

        @persist('ui-toast')
            <x-ui.toast />
        @endpersist
    </body>
</html>
