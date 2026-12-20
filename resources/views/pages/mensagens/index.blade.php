<?php

use App\Models\Mensagem;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Title('Mensagens')] class extends Component
{
    use WithPagination;

    public string $search = '';

    public string $selectedAssociacaoId = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSelectedAssociacaoId(): void
    {
        $this->resetPage();
    }

    public function with(): array
    {
        return [
            'mensagens' => Mensagem::with(['associacao', 'usuario'])
                ->withCount([
                    'envios',
                    'envios as envios_sucesso_count' => fn ($q) => $q->where('ind_enviado', true),
                ])
                ->when(! auth()->user()->isAdmin(), function ($query) {
                    $query->where('idt_associacao', auth()->user()->membro?->idt_associacao);
                })
                ->when(auth()->user()->isAdmin() && $this->selectedAssociacaoId, function ($query) {
                    $query->where('idt_associacao', $this->selectedAssociacaoId);
                })
                ->when($this->search, function ($query) {
                    $query->where(function ($sub) {
                        $sub->where('nom_campanha', 'like', '%'.$this->search.'%')
                            ->orWhereHas('associacao', function ($q) {
                                $q->where('nom_associacao', 'like', '%'.$this->search.'%');
                            });
                    });
                })
                ->orderBy('created_at', 'desc')
                ->paginate(10),
        ];
    }
}; ?>

<div class="mx-auto w-full max-w-7xl space-y-5 p-4 sm:space-y-6 sm:p-6" x-data="{ showFilters: false }">
    <x-ui.page-header
        eyebrow="Comunicação"
        title="Mensagens"
        subtitle="Campanhas via WhatsApp Web, taxas de impacto e histórico de disparos."
        icon="chat-bubble-left-right"
    >
        <x-slot:actions>
            <button
                type="button"
                @click="showFilters = !showFilters"
                :aria-expanded="showFilters.toString()"
                aria-controls="mensagens-filtros"
                class="btn btn-outline min-h-12"
                :class="showFilters ? 'btn-active' : ''"
            >
                <x-heroicon-o-funnel class="size-5" aria-hidden="true" />
                <span x-text="showFilters ? 'Ocultar filtros' : 'Filtros'">Filtros</span>
            </button>
            <a href="{{ route('mensagens.create') }}" wire:navigate class="btn btn-primary min-h-12">
                <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                Nova Mensagem
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <section
        id="mensagens-filtros"
        x-show="showFilters"
        x-cloak
        x-transition
        aria-label="Filtros de mensagens"
        class="card border border-base-300 bg-base-100"
    >
        <div class="card-body p-4 sm:p-5">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="{{ auth()->user()->isAdmin() ? 'md:col-span-2' : 'md:col-span-3' }}">
                    <x-ui.input
                        wire:model.live.debounce.300ms="search"
                        icon="magnifying-glass"
                        placeholder="Buscar por campanha ou associação..."
                        aria-label="Buscar mensagens ou campanhas"
                    />
                </div>
                @if(auth()->user()->isAdmin())
                    <x-select-associacao
                        wire:model.live="selectedAssociacaoId"
                        aria-label="Associação"
                        :show-all-option="true"
                    />
                @endif
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($mensagens as $msg)
            @php
                $percent = $msg->envios_count > 0 ? round(($msg->envios_sucesso_count / $msg->envios_count) * 100) : 0;
            @endphp
            <article wire:key="msg-{{ $msg->idt_mensagem }}" class="card border border-base-300 bg-base-100">
                <div class="card-body justify-between gap-4 p-4 sm:p-5">
                    <div class="space-y-3">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <h2 class="truncate text-base font-bold text-base-content" title="{{ $msg->nom_campanha }}">
                                    {{ $msg->nom_campanha }}
                                </h2>
                                @if ($msg->tip_destinatario === 'A')
                                    <span class="badge badge-info badge-soft badge-sm shrink-0 font-semibold">Todos</span>
                                @elseif ($msg->tip_destinatario === 'D')
                                    <span class="badge badge-success badge-soft badge-sm shrink-0 font-semibold">Adimplentes</span>
                                @elseif ($msg->tip_destinatario === 'I')
                                    <span class="badge badge-error badge-soft badge-sm shrink-0 font-semibold">Inadimplentes</span>
                                @endif
                            </div>
                            <p class="mt-1 line-clamp-2 text-xs text-base-content/70" title="{{ $msg->txt_mensagem }}">
                                {{ $msg->txt_mensagem }}
                            </p>
                        </div>

                        <div class="space-y-2.5 border-t border-base-300 pt-3 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-base-content/60">Associação</span>
                                <span class="max-w-[180px] truncate font-medium text-base-content">
                                    {{ $msg->associacao->nom_associacao }}
                                </span>
                            </div>

                            <div class="space-y-1">
                                <div class="flex justify-between text-[11px]">
                                    <span class="text-base-content/60">Progresso</span>
                                    <span class="font-semibold tabular-nums text-base-content">
                                        {{ $msg->envios_sucesso_count }} / {{ $msg->envios_count }} ({{ $percent }}%)
                                    </span>
                                </div>
                                <progress
                                    class="progress w-full {{ $percent === 100 ? 'progress-success' : 'progress-info' }}"
                                    value="{{ $percent }}"
                                    max="100"
                                    aria-label="Progresso dos envios: {{ $percent }}%"
                                ></progress>
                            </div>

                            <div class="flex items-center justify-between gap-2">
                                <span class="text-base-content/60">Quem enviou</span>
                                <div class="flex min-w-0 items-center gap-1.5">
                                    <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-primary text-[10px] font-bold text-primary-content">
                                        {{ $msg->usuario->initials() }}
                                    </span>
                                    <span class="max-w-[130px] truncate text-base-content">{{ $msg->usuario->name }}</span>
                                </div>
                            </div>

                            <div class="flex justify-between gap-2">
                                <span class="text-base-content/60">Criada em</span>
                                <span class="font-medium tabular-nums text-base-content">{{ $msg->created_at->format('d/m/Y H:i') }}</span>
                            </div>
                        </div>
                    </div>

                    <a
                        href="{{ route('mensagens.show', ['mensagem' => $msg->idt_mensagem]) }}"
                        wire:navigate
                        class="btn btn-primary btn-sm min-h-11 w-full"
                    >
                        <x-heroicon-o-eye class="size-4" aria-hidden="true" />
                        Visualizar Detalhes
                    </a>
                </div>
            </article>
        @empty
            <div class="card col-span-full border border-base-300 bg-base-100">
                <div class="card-body items-center justify-center py-12 text-center text-base-content/60">
                    Nenhuma campanha registrada no sistema.
                </div>
            </div>
        @endforelse
    </div>

    @if ($mensagens->hasPages())
        <div class="pt-2">
            {{ $mensagens->links() }}
        </div>
    @endif
</div>
