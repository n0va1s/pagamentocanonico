<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        @include('partials.head')
    </head>
    <body id="topo" class="min-h-screen bg-base-200 pb-24 text-base-content antialiased lg:pb-0">
        {{-- Skip link para acessibilidade WCAG 2.2 AA --}}
        <a
            href="#main-content"
            class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[60] focus:rounded-lg focus:bg-primary focus:px-4 focus:py-3 focus:text-sm focus:font-semibold focus:text-primary-content focus:shadow-lg"
        >
            {{ __('Pular para o conteúdo principal') }}
        </a>

        {{-- Top App Bar (sem hambúrguer) --}}
        <header
            class="navbar sticky top-0 z-30 min-h-16 border-b border-base-300 bg-base-100/95 backdrop-blur-md pt-safe"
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
            <div class="mx-auto flex w-full max-w-6xl items-center justify-between gap-3 px-4 sm:px-6">
                <a
                    href="{{ route('home') }}"
                    wire:navigate
                    class="flex min-w-0 items-center gap-2.5 rounded-lg py-1 text-base-content"
                >
                    <x-app-logo-icon class="size-8 shrink-0" aria-hidden="true" />
                    <span class="truncate text-base font-bold tracking-tight">Pagamento Canônico</span>
                </a>

                <nav aria-label="Navegação da página" class="hidden items-center gap-1 lg:flex">
                    <a href="#funcionalidades" class="btn btn-ghost btn-sm min-h-10 font-medium text-base-content/80 hover:text-base-content">
                        Funcionalidades
                    </a>
                    <a href="#como-funciona" class="btn btn-ghost btn-sm min-h-10 font-medium text-base-content/80 hover:text-base-content">
                        Como funciona
                    </a>
                    <a href="#contato" class="btn btn-ghost btn-sm min-h-10 font-medium text-base-content/80 hover:text-base-content">
                        Contato
                    </a>
                </nav>

                <div class="flex shrink-0 items-center gap-1.5">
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

                    @auth
                        <a href="{{ route('dashboard') }}" wire:navigate class="btn btn-primary btn-sm min-h-10 hidden sm:inline-flex">
                            @can('diretor')
                                Painel de Controle
                            @else
                                Minha Associação
                            @endcan
                        </a>
                    @else
                        <a href="{{ route('login') }}" wire:navigate class="btn btn-ghost btn-sm min-h-10 hidden sm:inline-flex">
                            Entrar
                        </a>
                        <a href="{{ route('register') }}" wire:navigate class="btn btn-primary btn-sm min-h-10 hidden sm:inline-flex">
                            Criar conta
                        </a>
                    @endauth
                </div>
            </div>
        </header>

        {{-- Toast --}}
        @persist('ui-toast')
            <x-ui.toast />
        @endpersist

        <main id="main-content" tabindex="-1" class="focus:outline-none">
            {{-- HERO --}}
            <section class="border-b border-base-300 bg-base-100">
                <div class="mx-auto grid w-full max-w-6xl grid-cols-1 items-center gap-10 px-4 py-12 sm:px-6 sm:py-16 lg:grid-cols-12 lg:gap-12 lg:py-20">
                    <div class="space-y-6 lg:col-span-6">
                        <div class="badge badge-accent badge-lg gap-2 border border-secondary/20 px-3.5 py-3 text-xs font-semibold uppercase tracking-wider text-accent-content">
                            <span class="size-2 rounded-full bg-secondary" aria-hidden="true"></span>
                            Gestão financeira para associações
                        </div>

                        <h1 class="font-display text-4xl leading-tight tracking-tight text-base-content sm:text-5xl">
                            Controle de contribuições feito com clareza
                        </h1>

                        <p class="max-w-xl text-base leading-relaxed text-base-content/75 sm:text-lg">
                            Importe extratos OFX, concilie mensalidades e notifique cada associado diretamente — tudo em um painel simples, sem planilhas soltas.
                        </p>

                        <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:flex-wrap">
                            @auth
                                <a href="{{ route('dashboard') }}" wire:navigate class="btn btn-primary min-h-12 px-6">
                                    @can('diretor')
                                        Acessar o painel
                                    @else
                                        Ver minha situação
                                    @endcan
                                    <x-heroicon-o-arrow-right class="size-5" aria-hidden="true" />
                                </a>
                            @else
                                <a href="{{ route('register') }}" wire:navigate class="btn btn-primary min-h-12 px-6">
                                    Criar minha conta
                                    <x-heroicon-o-arrow-right class="size-5" aria-hidden="true" />
                                </a>
                                <a href="#contato" class="btn btn-outline min-h-12 px-6">
                                    Falar com a administração
                                </a>
                            @endauth
                        </div>
                    </div>

                    {{-- Preview decorativo do painel --}}
                    <div class="hidden lg:col-span-6 lg:block" aria-hidden="true">
                        <div class="card overflow-hidden border border-base-300 bg-base-100 shadow-sm">
                            <div class="flex items-center justify-between border-b border-base-300 bg-base-200 px-4 py-3">
                                <div class="flex items-center gap-1.5">
                                    <span class="size-2.5 rounded-full bg-error/60"></span>
                                    <span class="size-2.5 rounded-full bg-warning/60"></span>
                                    <span class="size-2.5 rounded-full bg-success/60"></span>
                                </div>
                                <span class="text-xs font-semibold text-base-content/70">Painel — Junho 2025</span>
                            </div>

                            <div class="card-body gap-5 p-5">
                                <div class="grid grid-cols-3 gap-3">
                                    <div class="rounded-box border border-base-300 bg-base-200/60 p-3">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-base-content/60">Em dia</p>
                                        <p class="mt-1 text-2xl font-extrabold tabular-nums text-success">38</p>
                                    </div>
                                    <div class="rounded-box border border-base-300 bg-base-200/60 p-3">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-base-content/60">Pendentes</p>
                                        <p class="mt-1 text-2xl font-extrabold tabular-nums text-warning">7</p>
                                    </div>
                                    <div class="rounded-box border border-base-300 bg-base-200/60 p-3">
                                        <p class="text-[11px] font-bold uppercase tracking-wider text-base-content/60">Membros</p>
                                        <p class="mt-1 text-2xl font-extrabold tabular-nums text-base-content">45</p>
                                    </div>
                                </div>

                                <div class="overflow-hidden rounded-box border border-base-300">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr class="bg-base-200/70 text-[11px] uppercase tracking-wider text-base-content/60">
                                                <th>Associado</th>
                                                <th>Mês</th>
                                                <th class="text-right">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td class="font-medium text-base-content">Ana Cristina M.</td>
                                                <td class="tabular-nums text-base-content/70">Jun 25</td>
                                                <td class="text-right"><span class="badge badge-success badge-soft badge-sm font-semibold">Pago</span></td>
                                            </tr>
                                            <tr>
                                                <td class="font-medium text-base-content">Roberto Farias</td>
                                                <td class="tabular-nums text-base-content/70">Jun 25</td>
                                                <td class="text-right"><span class="badge badge-warning badge-soft badge-sm font-semibold">Pendente</span></td>
                                            </tr>
                                            <tr>
                                                <td class="font-medium text-base-content">Carla Mendonça</td>
                                                <td class="tabular-nums text-base-content/70">Jun 25</td>
                                                <td class="text-right"><span class="badge badge-success badge-soft badge-sm font-semibold">Pago</span></td>
                                            </tr>
                                            <tr>
                                                <td class="font-medium text-base-content">José Augusto R.</td>
                                                <td class="tabular-nums text-base-content/70">Mai 25</td>
                                                <td class="text-right"><span class="badge badge-error badge-soft badge-sm font-semibold">Em atraso</span></td>
                                            </tr>
                                            <tr>
                                                <td class="font-medium text-base-content">Márcia Lopes</td>
                                                <td class="tabular-nums text-base-content/70">Jun 25</td>
                                                <td class="text-right"><span class="badge badge-success badge-soft badge-sm font-semibold">Pago</span></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- FUNCIONALIDADES --}}
            <section id="funcionalidades" class="scroll-mt-20 py-14 sm:py-20">
                <div class="mx-auto w-full max-w-6xl space-y-10 px-4 sm:px-6">
                    <div class="max-w-2xl space-y-2.5">
                        <p class="text-xs font-bold uppercase tracking-widest text-secondary">Funcionalidades</p>
                        <h2 class="font-display text-3xl leading-tight tracking-tight text-base-content sm:text-4xl">
                            Uma plataforma, três problemas resolvidos
                        </h2>
                        <p class="text-base leading-relaxed text-base-content/70">
                            Sem configurações complexas. Do upload do extrato até a notificação do associado em poucos cliques.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
                        <article class="card border border-base-300 bg-base-100">
                            <div class="card-body gap-4 p-6">
                                <div class="flex size-12 items-center justify-center rounded-xl bg-accent text-accent-content">
                                    <x-heroicon-o-arrow-up-tray class="size-6" aria-hidden="true" />
                                </div>
                                <h3 class="card-title text-lg font-bold text-base-content">Importação de extrato OFX</h3>
                                <p class="text-sm leading-relaxed text-base-content/75">
                                    Envie o arquivo bancário e o sistema identifica automaticamente os depósitos de cada associado por correspondência de CPF e nome. Zero digitação manual.
                                </p>
                            </div>
                        </article>

                        <article class="card border border-base-300 bg-base-100">
                            <div class="card-body gap-4 p-6">
                                <div class="flex size-12 items-center justify-center rounded-xl bg-accent text-accent-content">
                                    <x-heroicon-o-users class="size-6" aria-hidden="true" />
                                </div>
                                <h3 class="card-title text-lg font-bold text-base-content">Portal do associado</h3>
                                <p class="text-sm leading-relaxed text-base-content/75">
                                    Cada membro acessa o próprio histórico de contribuições, vê pendências e atualiza seus dados cadastrais sem precisar ligar ou enviar mensagem.
                                </p>
                            </div>
                        </article>

                        <article class="card border border-base-300 bg-base-100">
                            <div class="card-body gap-4 p-6">
                                <div class="flex size-12 items-center justify-center rounded-xl bg-accent text-accent-content">
                                    <x-heroicon-o-chat-bubble-left-right class="size-6" aria-hidden="true" />
                                </div>
                                <h3 class="card-title text-lg font-bold text-base-content">Notificações diretas</h3>
                                <p class="text-sm leading-relaxed text-base-content/75">
                                    Envie lembretes de pendência para WhatsApp, e-mail ou Telegram com um clique. O associado recebe o link direto para regularizar sua situação.
                                </p>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            {{-- COMO FUNCIONA --}}
            <section id="como-funciona" class="scroll-mt-20 border-y border-base-300 bg-base-100 py-14 sm:py-20">
                <div class="mx-auto grid w-full max-w-6xl grid-cols-1 items-start gap-10 px-4 sm:px-6 lg:grid-cols-12 lg:gap-12">
                    <div class="space-y-8 lg:col-span-7">
                        <div class="space-y-2.5">
                            <p class="text-xs font-bold uppercase tracking-widest text-secondary">Como funciona</p>
                            <h2 class="font-display text-3xl leading-tight tracking-tight text-base-content sm:text-4xl">
                                Do banco ao associado em quatro passos
                            </h2>
                            <p class="text-base leading-relaxed text-base-content/70">
                                Um processo direto, pensado para quem administra uma associação sem equipe de TI.
                            </p>
                        </div>

                        <ol class="space-y-5">
                            @foreach ([
                                ['1', 'Cadastre seus membros', 'Adicione os associados com nome, contato e dados para conciliação bancária.'],
                                ['2', 'Importe o extrato OFX', 'Baixe o arquivo OFX do seu banco e faça o upload. O sistema identifica os pagamentos automaticamente.'],
                                ['3', 'Revise e confirme', 'Veja as correspondências encontradas, ajuste as que precisam de atenção e confirme a conciliação do período.'],
                                ['4', 'Notifique quem está pendente', 'Com um clique, dispare avisos personalizados para os membros em débito pelos canais que eles preferem.'],
                            ] as [$numero, $titulo, $descricao])
                                <li class="flex items-start gap-4">
                                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary text-sm font-bold text-primary-content">
                                        {{ $numero }}
                                    </span>
                                    <div class="min-w-0 pt-0.5">
                                        <h3 class="text-base font-bold text-base-content">{{ $titulo }}</h3>
                                        <p class="mt-1 text-sm leading-relaxed text-base-content/75">{{ $descricao }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </div>

                    <aside class="lg:col-span-5" aria-label="Exemplo de conciliação mensal">
                        <p class="mb-3 text-xs font-bold uppercase tracking-widest text-secondary">Conciliação do mês</p>
                        <div class="card overflow-hidden border border-base-300 bg-base-200/40">
                            <div class="border-b border-base-300 bg-base-200 px-5 py-3 text-xs font-bold uppercase tracking-wider text-base-content/70">
                                Importação — Jun / 2025
                            </div>
                            <ul class="divide-y divide-base-300 bg-base-100">
                                <li class="flex items-center justify-between gap-3 px-5 py-3.5 text-sm">
                                    <span class="font-medium text-base-content">Ana Cristina M.</span>
                                    <span class="badge badge-success badge-soft badge-sm font-semibold">Identificado</span>
                                </li>
                                <li class="flex items-center justify-between gap-3 px-5 py-3.5 text-sm">
                                    <span class="font-medium text-base-content">Carla Mendonça</span>
                                    <span class="badge badge-success badge-soft badge-sm font-semibold">Identificado</span>
                                </li>
                                <li class="flex items-center justify-between gap-3 px-5 py-3.5 text-sm">
                                    <span class="font-medium text-base-content">Roberto Farias</span>
                                    <span class="badge badge-warning badge-soft badge-sm font-semibold">Não encontrado</span>
                                </li>
                                <li class="flex items-center justify-between gap-3 px-5 py-3.5 text-sm">
                                    <span class="font-medium text-base-content">José Augusto R.</span>
                                    <span class="badge badge-error badge-soft badge-sm font-semibold">2 meses em aberto</span>
                                </li>
                                <li class="flex items-center justify-between gap-3 px-5 py-3.5 text-sm">
                                    <span class="font-medium text-base-content">Márcia Lopes</span>
                                    <span class="badge badge-success badge-soft badge-sm font-semibold">Identificado</span>
                                </li>
                            </ul>
                            <div class="space-y-2 border-t border-base-300 bg-base-200/60 px-5 py-4">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="text-base-content/70">38 de 45 identificados</span>
                                    <span class="font-bold tabular-nums text-base-content">84%</span>
                                </div>
                                <progress class="progress progress-success w-full" value="84" max="100" aria-label="84% identificados"></progress>
                            </div>
                        </div>
                    </aside>
                </div>
            </section>

            {{-- CONTATO --}}
            <section id="contato" class="scroll-mt-20 py-14 sm:py-20">
                <div class="mx-auto grid w-full max-w-6xl grid-cols-1 items-start gap-8 px-4 sm:px-6 lg:grid-cols-12 lg:gap-12">
                    <div class="space-y-3 lg:col-span-5">
                        <p class="text-xs font-bold uppercase tracking-widest text-secondary">Contato</p>
                        <h2 class="font-display text-3xl leading-tight tracking-tight text-base-content sm:text-4xl">
                            Fale com a administração
                        </h2>
                        <p class="text-base leading-relaxed text-base-content/70">
                            Não encontrou seu cadastro ou tem dúvidas sobre sua situação? Envie uma mensagem e a diretoria responderá em breve.
                        </p>
                    </div>

                    <div class="lg:col-span-7">
                        <div class="card border border-base-300 bg-base-100 shadow-xs">
                            <div class="card-body p-5 sm:p-8">
                                <livewire:welcome-contact />
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        {{-- FOOTER --}}
        <footer class="border-t border-base-300 bg-base-100">
            <div class="mx-auto flex w-full max-w-6xl flex-col items-start justify-between gap-3 px-4 py-6 text-sm sm:flex-row sm:items-center sm:px-6">
                <div class="flex items-center gap-2.5">
                    <x-app-logo-icon class="size-6 shrink-0" aria-hidden="true" />
                    <span class="font-bold tracking-tight text-base-content">Pagamento Canônico</span>
                </div>
                <span class="text-xs text-base-content/70">&copy; {{ date('Y') }} Todos os direitos reservados.</span>
                <span class="badge badge-ghost badge-sm">Laravel · Livewire · DaisyUI</span>
            </div>
        </footer>

        {{-- Dock inferior mobile (layout público sem hambúrguer) --}}
        <nav
            aria-label="Navegação rápida"
            class="dock dock-md z-40 border-t border-base-300 bg-base-100/95 backdrop-blur-md pb-safe lg:hidden"
        >
            <a href="#topo" class="min-h-12 text-base-content/75">
                <x-heroicon-o-home class="size-5" aria-hidden="true" />
                <span class="dock-label">Início</span>
            </a>
            <a href="#funcionalidades" class="min-h-12 text-base-content/75">
                <x-heroicon-o-squares-2x2 class="size-5" aria-hidden="true" />
                <span class="dock-label">Recursos</span>
            </a>
            <a href="#contato" class="min-h-12 text-base-content/75">
                <x-heroicon-o-envelope class="size-5" aria-hidden="true" />
                <span class="dock-label">Contato</span>
            </a>
            @auth
                <a href="{{ route('dashboard') }}" wire:navigate class="dock-active min-h-12 text-primary">
                    <x-heroicon-o-chart-bar class="size-5" aria-hidden="true" />
                    <span class="dock-label">Painel</span>
                </a>
            @else
                <a href="{{ route('login') }}" wire:navigate class="dock-active min-h-12 text-primary">
                    <x-heroicon-o-arrow-right-end-on-rectangle class="size-5" aria-hidden="true" />
                    <span class="dock-label">Entrar</span>
                </a>
            @endauth
        </nav>
    </body>
</html>
