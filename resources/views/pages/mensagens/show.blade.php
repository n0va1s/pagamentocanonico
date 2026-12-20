<?php

use App\Models\Mensagem;
use App\Models\MensagemEnvio;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Title('Detalhes do Envio')] class extends Component
{
    use WithPagination;

    public Mensagem $mensagem;

    public string $filter = 'all'; // all, pending, sent

    public string $search = '';

    public function mount(Mensagem $mensagem): void
    {
        $this->mensagem = $mensagem->load(['associacao', 'usuario']);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function marcarComoEnviado(int $envioId): void
    {
        $envio = MensagemEnvio::findOrFail($envioId);
        $envio->update([
            'ind_enviado' => true,
            'dat_envio' => now(),
        ]);

        $this->dispatch('toast', variant: 'success', message: "Status de {$envio->nom_destinatario} atualizado!");
    }

    public function resetarEnvio(int $envioId): void
    {
        $envio = MensagemEnvio::findOrFail($envioId);
        $envio->update([
            'ind_enviado' => false,
            'dat_envio' => null,
        ]);

        $this->dispatch('toast', variant: 'success', message: "Envio de {$envio->nom_destinatario} resetado.");
    }

    public function dispararProximoPendente(): void
    {
        $proximo = $this->mensagem->envios()
            ->where('ind_enviado', false)
            ->first();

        if (! $proximo) {
            $this->dispatch('toast', variant: 'success', message: 'Todos os contatos desta campanha já foram enviados.');

            return;
        }

        $url = $this->gerarUrlWhatsapp($proximo);

        $proximo->update([
            'ind_enviado' => true,
            'dat_envio' => now(),
        ]);

        $this->dispatch('abrir-whatsapp', url: $url);
        $this->dispatch('toast', variant: 'success', message: "Abrindo chat de {$proximo->nom_destinatario}...");
    }

    public function gerarUrlWhatsapp(MensagemEnvio $envio): string
    {
        $data = [
            'nome' => $envio->nom_destinatario,
            'apelido' => $envio->nom_destinatario,
            'associacao' => $this->mensagem->associacao->nom_associacao,
            'participante' => $envio->nom_destinatario,
            'responsavel_nome' => '',
        ];

        $textoFormatado = Mensagem::formatar($this->mensagem->txt_mensagem, $data);

        $phone = \App\Services\PhoneService::clean($envio->tel_destinatario);
        if ($phone && ! str_starts_with($phone, '55')) {
            $phone = '55'.$phone;
        }

        return "https://wa.me/{$phone}?text=".rawurlencode($textoFormatado);
    }

    public function with(): array
    {
        $envios = $this->mensagem->envios()
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('nom_destinatario', 'like', '%'.$this->search.'%')
                        ->orWhere('tel_destinatario', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->filter === 'pending', function ($query) {
                $query->where('ind_enviado', false);
            })
            ->when($this->filter === 'sent', function ($query) {
                $query->where('ind_enviado', true);
            })
            ->orderBy('nom_destinatario', 'asc')
            ->paginate(15);

        $totais = $this->mensagem->envios()
            ->selectRaw('count(*) as total, sum(case when ind_enviado = 1 then 1 else 0 end) as enviados')
            ->first();

        return [
            'envios' => $envios,
            'sucesso_count' => $totais->enviados ?? 0,
            'total_count' => $totais->total ?? 0,
        ];
    }
}; ?>

<div
    class="mx-auto w-full max-w-7xl space-y-5 p-4 sm:space-y-6 sm:p-6"
    x-data="{
        init() {
            $wire.on('abrir-whatsapp', (event) => {
                window.open(event.url, '_blank');
            });
        }
    }"
>
    <div class="breadcrumbs text-sm text-base-content/70">
        <ul>
            <li><a href="{{ route('mensagens.index') }}" wire:navigate>Mensagens</a></li>
            <li>Detalhes do Envio</li>
        </ul>
    </div>

    <x-ui.page-header
        eyebrow="Campanha"
        :title="$mensagem->nom_campanha"
        :subtitle="'Associação: '.$mensagem->associacao->nom_associacao"
        icon="chat-bubble-left-right"
    />

    @php
        $percent = $total_count > 0 ? round(($sucesso_count / $total_count) * 100) : 0;
    @endphp

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
        <div class="card border border-base-300 bg-base-100 xl:col-span-2">
            <div class="card-body gap-4 p-4 sm:p-6">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-base-content/60">Mensagem Base (Template)</p>
                    <div class="mt-2 whitespace-pre-wrap rounded-box border border-base-300 bg-base-200/60 p-3.5 text-sm leading-relaxed text-base-content">{{ $mensagem->txt_mensagem }}</div>
                </div>

                <div class="flex flex-wrap items-center gap-x-6 gap-y-2 border-t border-base-300 pt-3 text-xs text-base-content/70">
                    <div>Público-alvo: <strong class="text-base-content">{{ $mensagem->tip_destinatario === 'A' ? 'Todos os Associados' : ($mensagem->tip_destinatario === 'D' ? 'Adimplentes' : 'Inadimplentes') }}</strong></div>
                    <div>Criado por: <strong class="text-base-content">{{ $mensagem->usuario->name }}</strong></div>
                    <div>Criado em: <strong class="tabular-nums text-base-content">{{ $mensagem->created_at->format('d/m/Y H:i') }}</strong></div>
                </div>
            </div>
        </div>

        <div class="card border border-base-300 bg-base-100">
            <div class="card-body justify-between gap-5 p-4 sm:p-6">
                <div class="space-y-3">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-base-content/70">Progresso dos Disparos</h2>
                    <div class="flex items-baseline justify-between gap-2">
                        <span class="text-3xl font-extrabold tabular-nums text-base-content">
                            {{ $sucesso_count }} <span class="text-sm font-normal text-base-content/60">/ {{ $total_count }}</span>
                        </span>
                        <span class="text-sm font-bold tabular-nums text-base-content/70">{{ $percent }}%</span>
                    </div>
                    <progress
                        class="progress w-full {{ $percent === 100 ? 'progress-success' : 'progress-info' }}"
                        value="{{ $percent }}"
                        max="100"
                        aria-label="Progresso dos disparos: {{ $percent }}%"
                    ></progress>
                </div>

                @if ($sucesso_count < $total_count)
                    <button
                        type="button"
                        wire:click="dispararProximoPendente"
                        wire:loading.attr="disabled"
                        class="btn btn-primary min-h-12 w-full"
                    >
                        <x-heroicon-o-paper-airplane class="size-5" aria-hidden="true" />
                        Enviar Próximo Pendente
                    </button>
                @else
                    <div role="status" class="alert alert-success py-3 text-xs font-semibold">
                        <x-heroicon-o-check-circle class="size-5 shrink-0" aria-hidden="true" />
                        <span>Todos os envios foram finalizados!</span>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <section class="space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <h2 class="text-lg font-bold text-base-content">Destinatários</h2>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-[11rem_16rem]">
                <x-ui.select wire:model.live="filter" aria-label="Filtrar destinatários">
                    <option value="all">Todos</option>
                    <option value="pending">Pendentes</option>
                    <option value="sent">Enviados</option>
                </x-ui.select>

                <x-ui.input
                    wire:model.live.debounce.300ms="search"
                    icon="magnifying-glass"
                    placeholder="Buscar contato..."
                    aria-label="Buscar contato"
                />
            </div>
        </div>

        <div class="card overflow-hidden border border-base-300 bg-base-100">
            {{-- Mobile: lista em cards --}}
            <div class="divide-y divide-base-300 md:hidden">
                @forelse ($envios as $envio)
                    <article wire:key="envio-mob-{{ $envio->idt_mensagem_envio }}" class="space-y-3 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-base-content break-words">{{ $envio->nom_destinatario }}</p>
                                <p class="text-xs tabular-nums text-base-content/70">{{ \App\Services\PhoneService::format($envio->tel_destinatario) }}</p>
                                <p class="mt-0.5 text-[11px] tabular-nums text-base-content/60">
                                    {{ $envio->dat_envio ? 'Enviado em '.$envio->dat_envio->format('d/m/Y H:i:s') : 'Ainda não enviado' }}
                                </p>
                            </div>
                            @if ($envio->ind_enviado)
                                <span class="badge badge-success badge-soft badge-sm shrink-0 font-semibold">Enviado</span>
                            @else
                                <span class="badge badge-warning badge-soft badge-sm shrink-0 font-semibold">Pendente</span>
                            @endif
                        </div>

                        <div class="flex gap-2">
                            <a
                                href="{{ $this->gerarUrlWhatsapp($envio) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                wire:click="marcarComoEnviado({{ $envio->idt_mensagem_envio }})"
                                class="btn btn-outline btn-success btn-sm min-h-11 flex-1"
                            >
                                <x-heroicon-o-chat-bubble-left class="size-4" aria-hidden="true" />
                                Abrir WhatsApp
                            </a>

                            @if ($envio->ind_enviado)
                                <button
                                    type="button"
                                    wire:click="resetarEnvio({{ $envio->idt_mensagem_envio }})"
                                    aria-label="Resetar envio de {{ $envio->nom_destinatario }}"
                                    class="btn btn-ghost btn-square btn-sm min-h-11 min-w-11"
                                >
                                    <x-heroicon-o-arrow-path class="size-4" aria-hidden="true" />
                                </button>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="px-4 py-10 text-center text-base-content/60">
                        Nenhum destinatário encontrado.
                    </div>
                @endforelse
            </div>

            {{-- Desktop: tabela --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="table">
                    <thead>
                        <tr class="text-xs uppercase tracking-wider text-base-content/60">
                            <th>Destinatário</th>
                            <th>Telefone</th>
                            <th>Status</th>
                            <th>Último Clique</th>
                            <th class="text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($envios as $envio)
                            <tr wire:key="envio-desk-{{ $envio->idt_mensagem_envio }}" class="hover:bg-base-200/50">
                                <td class="font-medium text-base-content">{{ $envio->nom_destinatario }}</td>
                                <td class="whitespace-nowrap tabular-nums text-base-content/80">{{ \App\Services\PhoneService::format($envio->tel_destinatario) }}</td>
                                <td>
                                    @if ($envio->ind_enviado)
                                        <span class="badge badge-success badge-soft badge-sm font-semibold">Enviado</span>
                                    @else
                                        <span class="badge badge-warning badge-soft badge-sm font-semibold">Pendente</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap text-sm tabular-nums text-base-content/70">
                                    {{ $envio->dat_envio ? $envio->dat_envio->format('d/m/Y H:i:s') : '—' }}
                                </td>
                                <td>
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a
                                            href="{{ $this->gerarUrlWhatsapp($envio) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            wire:click="marcarComoEnviado({{ $envio->idt_mensagem_envio }})"
                                            aria-label="Disparar no WhatsApp para {{ $envio->nom_destinatario }}"
                                            title="Disparar no WhatsApp"
                                            class="btn btn-outline btn-success btn-square btn-sm min-h-10 min-w-10"
                                        >
                                            <x-heroicon-o-chat-bubble-left class="size-4" aria-hidden="true" />
                                        </a>

                                        @if ($envio->ind_enviado)
                                            <button
                                                type="button"
                                                wire:click="resetarEnvio({{ $envio->idt_mensagem_envio }})"
                                                aria-label="Resetar envio de {{ $envio->nom_destinatario }}"
                                                title="Resetar envio"
                                                class="btn btn-ghost btn-square btn-sm min-h-10 min-w-10"
                                            >
                                                <x-heroicon-o-arrow-path class="size-4" aria-hidden="true" />
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-base-content/60">
                                    Nenhum destinatário encontrado.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($envios->hasPages())
                <div class="border-t border-base-300 bg-base-200/40 px-4 py-3 sm:px-6">
                    {{ $envios->links(data: ['scrollTo' => false]) }}
                </div>
            @endif
        </div>
    </section>
</div>
