<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-base-200 text-base-content antialiased">
        {{-- Skip link para acessibilidade WCAG 2.2 AA --}}
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[60] focus:rounded-lg focus:bg-primary focus:px-4 focus:py-3 focus:text-sm focus:font-semibold focus:text-primary-content focus:shadow-lg"
        >
            {{ __('Pular para o conteúdo principal') }}
        </a>

        @php
            $user = auth()->user();
            $isHome = request()->routeIs('home');
            $isDashboard = request()->routeIs('dashboard');
            $isAprovacoes = request()->routeIs('aprovacoes');
            $isUpload = request()->routeIs('upload');
            $isDespesas = request()->routeIs('despesas');
            $isAuditoria = request()->routeIs('auditoria');
            $isMembros = request()->routeIs('membros.*');
            $isMensagens = request()->routeIs('mensagens.*');
            $isAssociacoes = request()->routeIs('associacoes.*');
            $isProfile = request()->routeIs('profile.edit');
            $isSecurity = request()->routeIs('security.edit');
            $isAppearance = request()->routeIs('appearance.edit');
        @endphp

        <div
            class="drawer lg:drawer-open"
            x-data="{
                drawerOpen: false,
                tema: document.documentElement.getAttribute('data-theme') || 'light',
                init() {
                    this.tema = document.documentElement.getAttribute('data-theme') || 'light';
                },
                alternarTema() {
                    if (window.Tema) {
                        window.Tema.alternar();
                        this.tema = window.Tema.efetivo();
                    }
                }
            }"
            x-on:tema-alterado.window="tema = $event.detail.tema"
            x-on:livewire:navigated.window="drawerOpen = false; tema = document.documentElement.getAttribute('data-theme') || 'light'"
        >
            <input
                id="app-drawer"
                type="checkbox"
                class="drawer-toggle"
                x-model="drawerOpen"
                aria-label="Alternar menu de navegação"
            />

            <div class="drawer-content flex min-h-screen min-w-0 flex-col">
                {{-- Top App Bar Mobile (sem hambúrguer) --}}
                <header class="navbar sticky top-0 z-30 min-h-14 border-b border-base-300 bg-base-100/95 px-3 backdrop-blur-md pt-safe lg:hidden">
                    <div class="flex min-w-0 flex-1 items-center gap-2.5">
                        <a
                            href="{{ route('dashboard') }}"
                            wire:navigate
                            class="flex min-w-0 items-center gap-2.5 rounded-lg py-1 pr-2 text-base-content focus-visible:outline-none"
                        >
                            <x-app-logo-icon class="size-7 shrink-0" aria-hidden="true" />
                            <span class="truncate text-base font-bold tracking-tight">Pagamento Canônico</span>
                        </a>
                    </div>

                    <div class="flex shrink-0 items-center gap-0.5">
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

                        <div class="dropdown dropdown-end">
                            <div
                                tabindex="0"
                                role="button"
                                aria-label="Menu do usuário"
                                aria-haspopup="menu"
                                class="flex min-h-12 min-w-12 cursor-pointer items-center justify-center rounded-full hover:bg-base-200 focus-visible:outline-none"
                            >
                                <span class="flex size-9 items-center justify-center rounded-full bg-primary text-xs font-bold text-primary-content">
                                    {{ $user->initials() }}
                                </span>
                            </div>

                            <ul
                                tabindex="0"
                                role="menu"
                                class="menu dropdown-content z-40 mt-2 w-64 rounded-box border border-base-300 bg-base-100 p-2 shadow-lg"
                            >
                                <li class="menu-title px-3 py-2">
                                    <div class="flex flex-col gap-0.5 text-base-content">
                                        <span class="truncate text-sm font-semibold">{{ $user->name }}</span>
                                        <span class="truncate text-xs font-normal text-base-content/70">{{ $user->email }}</span>
                                    </div>
                                </li>
                                <li class="my-1 border-t border-base-300" role="separator"></li>
                                <li role="none">
                                    <a href="{{ route('profile.edit') }}" wire:navigate role="menuitem" class="min-h-11">
                                        <x-heroicon-o-user-circle class="size-5" aria-hidden="true" />
                                        {{ __('Perfil') }}
                                    </a>
                                </li>
                                <li role="none">
                                    <a href="{{ route('security.edit') }}" wire:navigate role="menuitem" class="min-h-11">
                                        <x-heroicon-o-shield-check class="size-5" aria-hidden="true" />
                                        {{ __('Segurança') }}
                                    </a>
                                </li>
                                <li role="none">
                                    <a href="{{ route('appearance.edit') }}" wire:navigate role="menuitem" class="min-h-11">
                                        <x-heroicon-o-swatch class="size-5" aria-hidden="true" />
                                        {{ __('Aparência') }}
                                    </a>
                                </li>
                                <li class="my-1 border-t border-base-300" role="separator"></li>
                                <li role="none">
                                    <form method="POST" action="{{ route('logout') }}" class="w-full p-0">
                                        @csrf
                                        <button
                                            type="submit"
                                            role="menuitem"
                                            data-test="logout-button"
                                            class="flex min-h-11 w-full items-center gap-2 rounded-lg px-3 py-2 text-left text-error hover:bg-error/10"
                                        >
                                            <x-heroicon-o-arrow-right-start-on-rectangle class="size-5" aria-hidden="true" />
                                            {{ __('Sair') }}
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </div>
                </header>

                <main id="main-content" tabindex="-1" class="min-w-0 flex-1 pb-24 focus:outline-none lg:pb-10">
                    {{ $slot }}
                </main>

                {{-- Dock inferior fixo (Mobile) --}}
                <nav
                    aria-label="{{ __('Navegação principal') }}"
                    class="dock dock-md z-40 border-t border-base-300 bg-base-100/95 backdrop-blur-md pb-safe lg:hidden"
                >
                    <a
                        href="{{ route('dashboard') }}"
                        wire:navigate
                        class="min-h-12 {{ $isDashboard ? 'dock-active text-primary' : 'text-base-content/70' }}"
                        @if($isDashboard) aria-current="page" @endif
                    >
                        <x-heroicon-o-squares-2x2 class="size-5" aria-hidden="true" />
                        <span class="dock-label">{{ __('Painel') }}</span>
                    </a>

                    @can('diretor')
                        <a
                            href="{{ route('aprovacoes') }}"
                            wire:navigate
                            class="min-h-12 {{ $isAprovacoes ? 'dock-active text-primary' : 'text-base-content/70' }}"
                            @if($isAprovacoes) aria-current="page" @endif
                        >
                            <x-heroicon-o-check-badge class="size-5" aria-hidden="true" />
                            <span class="dock-label">{{ __('Aprovações') }}</span>
                        </a>

                        <a
                            href="{{ route('despesas') }}"
                            wire:navigate
                            class="min-h-12 {{ $isDespesas ? 'dock-active text-primary' : 'text-base-content/70' }}"
                            @if($isDespesas) aria-current="page" @endif
                        >
                            <x-heroicon-o-document-duplicate class="size-5" aria-hidden="true" />
                            <span class="dock-label">{{ __('Despesas') }}</span>
                        </a>

                        <a
                            href="{{ route('membros.index') }}"
                            wire:navigate
                            class="min-h-12 {{ $isMembros ? 'dock-active text-primary' : 'text-base-content/70' }}"
                            @if($isMembros) aria-current="page" @endif
                        >
                            <x-heroicon-o-users class="size-5" aria-hidden="true" />
                            <span class="dock-label">{{ __('Membros') }}</span>
                        </a>
                    @else
                        <a
                            href="{{ route('profile.edit') }}"
                            wire:navigate
                            class="min-h-12 {{ $isProfile ? 'dock-active text-primary' : 'text-base-content/70' }}"
                            @if($isProfile) aria-current="page" @endif
                        >
                            <x-heroicon-o-user-circle class="size-5" aria-hidden="true" />
                            <span class="dock-label">{{ __('Perfil') }}</span>
                        </a>

                        <a
                            href="{{ route('appearance.edit') }}"
                            wire:navigate
                            class="min-h-12 {{ $isAppearance ? 'dock-active text-primary' : 'text-base-content/70' }}"
                            @if($isAppearance) aria-current="page" @endif
                        >
                            <x-heroicon-o-swatch class="size-5" aria-hidden="true" />
                            <span class="dock-label">{{ __('Aparência') }}</span>
                        </a>
                    @endcan

                    <button
                        type="button"
                        @click="drawerOpen = true"
                        aria-controls="app-drawer"
                        :aria-expanded="drawerOpen.toString()"
                        class="min-h-12 text-base-content/70"
                    >
                        <x-heroicon-o-bars-3 class="size-5" aria-hidden="true" />
                        <span class="dock-label">{{ __('Mais') }}</span>
                    </button>
                </nav>
            </div>

            {{-- Sidebar (Desktop >= lg) / Drawer completo (Mobile) --}}
            <div class="drawer-side z-50">
                <label for="app-drawer" aria-label="Fechar menu" class="drawer-overlay"></label>

                <aside class="flex min-h-full w-72 flex-col border-e border-base-300 bg-base-100 text-base-content">
                    <div class="flex min-h-16 items-center justify-between gap-2 border-b border-base-300 px-4 pt-safe">
                        <a href="{{ route('dashboard') }}" wire:navigate class="flex min-w-0 items-center gap-2.5 rounded-lg py-1">
                            <x-app-logo-icon class="size-8 shrink-0" aria-hidden="true" />
                            <span class="truncate text-base font-bold tracking-tight">Pagamento Canônico</span>
                        </a>

                        <button
                            type="button"
                            @click="alternarTema()"
                            class="btn btn-ghost btn-square hidden min-h-10 min-w-10 rounded-full lg:inline-flex"
                            :aria-label="tema === 'dark' ? 'Ativar tema claro' : 'Ativar tema escuro'"
                        >
                            <span x-show="tema === 'dark'" x-cloak>
                                <x-heroicon-o-sun class="size-5" aria-hidden="true" />
                            </span>
                            <span x-show="tema !== 'dark'">
                                <x-heroicon-o-moon class="size-5" aria-hidden="true" />
                            </span>
                        </button>

                        <button
                            type="button"
                            @click="drawerOpen = false"
                            class="btn btn-ghost btn-square min-h-11 min-w-11 rounded-full lg:hidden"
                            aria-label="Fechar menu"
                        >
                            <x-heroicon-o-x-mark class="size-5" aria-hidden="true" />
                        </button>
                    </div>

                    <nav aria-label="{{ __('Menu completo') }}" class="flex-1 overflow-y-auto px-3 py-4">
                        <ul class="menu w-full gap-1 p-0">
                            <li class="menu-title text-xs font-bold uppercase tracking-wider text-base-content/60">
                                {{ __('Painel') }}
                            </li>
                            <li>
                                <a
                                    href="{{ route('home') }}"
                                    wire:navigate
                                    class="min-h-11 {{ $isHome ? 'menu-active' : '' }}"
                                    @if($isHome) aria-current="page" @endif
                                >
                                    <x-heroicon-o-home class="size-5" aria-hidden="true" />
                                    {{ __('Início') }}
                                </a>
                            </li>
                            <li>
                                <a
                                    href="{{ route('dashboard') }}"
                                    wire:navigate
                                    class="min-h-11 {{ $isDashboard ? 'menu-active' : '' }}"
                                    @if($isDashboard) aria-current="page" @endif
                                >
                                    <x-heroicon-o-squares-2x2 class="size-5" aria-hidden="true" />
                                    {{ __('Dashboard') }}
                                </a>
                            </li>

                            @can('diretor')
                                <li>
                                    <a
                                        href="{{ route('aprovacoes') }}"
                                        wire:navigate
                                        class="min-h-11 {{ $isAprovacoes ? 'menu-active' : '' }}"
                                        @if($isAprovacoes) aria-current="page" @endif
                                    >
                                        <x-heroicon-o-check-badge class="size-5" aria-hidden="true" />
                                        {{ __('Aprovações') }}
                                    </a>
                                </li>

                                <li class="menu-title mt-4 text-xs font-bold uppercase tracking-wider text-base-content/60">
                                    {{ __('Financeiro') }}
                                </li>
                                <li>
                                    <a
                                        href="{{ route('upload') }}"
                                        wire:navigate
                                        class="min-h-11 {{ $isUpload ? 'menu-active' : '' }}"
                                        @if($isUpload) aria-current="page" @endif
                                    >
                                        <x-heroicon-o-arrow-up-tray class="size-5" aria-hidden="true" />
                                        {{ __('Importar OFX') }}
                                    </a>
                                </li>
                                <li>
                                    <a
                                        href="{{ route('despesas') }}"
                                        wire:navigate
                                        class="min-h-11 {{ $isDespesas ? 'menu-active' : '' }}"
                                        @if($isDespesas) aria-current="page" @endif
                                    >
                                        <x-heroicon-o-document-duplicate class="size-5" aria-hidden="true" />
                                        {{ __('Despesas') }}
                                    </a>
                                </li>
                                <li>
                                    <a
                                        href="{{ route('auditoria') }}"
                                        wire:navigate
                                        class="min-h-11 {{ $isAuditoria ? 'menu-active' : '' }}"
                                        @if($isAuditoria) aria-current="page" @endif
                                    >
                                        <x-heroicon-o-shield-exclamation class="size-5" aria-hidden="true" />
                                        {{ __('Auditoria') }}
                                    </a>
                                </li>

                                <li class="menu-title mt-4 text-xs font-bold uppercase tracking-wider text-base-content/60">
                                    {{ __('Cadastros') }}
                                </li>
                                <li>
                                    <a
                                        href="{{ route('membros.index') }}"
                                        wire:navigate
                                        class="min-h-11 {{ $isMembros ? 'menu-active' : '' }}"
                                        @if($isMembros) aria-current="page" @endif
                                    >
                                        <x-heroicon-o-users class="size-5" aria-hidden="true" />
                                        {{ __('Membros') }}
                                    </a>
                                </li>
                                <li>
                                    <a
                                        href="{{ route('mensagens.index') }}"
                                        wire:navigate
                                        class="min-h-11 {{ $isMensagens ? 'menu-active' : '' }}"
                                        @if($isMensagens) aria-current="page" @endif
                                    >
                                        <x-heroicon-o-bell class="size-5" aria-hidden="true" />
                                        {{ __('Mensagens') }}
                                    </a>
                                </li>
                                @can('admin')
                                    <li>
                                        <a
                                            href="{{ route('associacoes.index') }}"
                                            wire:navigate
                                            class="min-h-11 {{ $isAssociacoes ? 'menu-active' : '' }}"
                                            @if($isAssociacoes) aria-current="page" @endif
                                        >
                                            <x-heroicon-o-building-office-2 class="size-5" aria-hidden="true" />
                                            {{ __('Associações') }}
                                        </a>
                                    </li>
                                @endcan
                            @endcan

                            <li class="menu-title mt-4 text-xs font-bold uppercase tracking-wider text-base-content/60">
                                {{ __('Conta') }}
                            </li>
                            <li>
                                <a
                                    href="{{ route('profile.edit') }}"
                                    wire:navigate
                                    class="min-h-11 {{ $isProfile ? 'menu-active' : '' }}"
                                    @if($isProfile) aria-current="page" @endif
                                >
                                    <x-heroicon-o-user-circle class="size-5" aria-hidden="true" />
                                    {{ __('Perfil') }}
                                </a>
                            </li>
                            <li>
                                <a
                                    href="{{ route('security.edit') }}"
                                    wire:navigate
                                    class="min-h-11 {{ $isSecurity ? 'menu-active' : '' }}"
                                    @if($isSecurity) aria-current="page" @endif
                                >
                                    <x-heroicon-o-shield-check class="size-5" aria-hidden="true" />
                                    {{ __('Segurança') }}
                                </a>
                            </li>
                            <li>
                                <a
                                    href="{{ route('appearance.edit') }}"
                                    wire:navigate
                                    class="min-h-11 {{ $isAppearance ? 'menu-active' : '' }}"
                                    @if($isAppearance) aria-current="page" @endif
                                >
                                    <x-heroicon-o-swatch class="size-5" aria-hidden="true" />
                                    {{ __('Aparência') }}
                                </a>
                            </li>
                        </ul>
                    </nav>

                    <div class="border-t border-base-300 p-3 pb-safe">
                        <div class="flex items-center gap-3 px-2 py-2">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary text-xs font-bold text-primary-content">
                                {{ $user->initials() }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-base-content">{{ $user->name }}</p>
                                <p class="truncate text-xs text-base-content/70">{{ $user->email }}</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('logout') }}" class="mt-1">
                            @csrf
                            <button
                                type="submit"
                                data-test="logout-button"
                                class="btn btn-ghost min-h-11 w-full justify-start gap-2 text-error hover:bg-error/10"
                            >
                                <x-heroicon-o-arrow-right-start-on-rectangle class="size-5" aria-hidden="true" />
                                {{ __('Sair') }}
                            </button>
                        </form>
                    </div>
                </aside>
            </div>
        </div>

        @persist('ui-toast')
            <x-ui.toast />
        @endpersist
    </body>
</html>
