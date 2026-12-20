<?php

use App\Models\Membro;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Title('Aprovações Pendentes')] class extends Component
{
    use WithPagination;

    public string $selectedAssociacaoId = '';

    public function updatedSelectedAssociacaoId(): void
    {
        $this->resetPage();
    }

    public function aprovarMembro(int $id): void
    {
        $membro = Membro::withoutGlobalScope('associacao')->findOrFail($id);

        if (! auth()->user()->isAdmin() && $membro->idt_associacao !== auth()->user()->membro?->idt_associacao) {
            $this->dispatch('toast', variant: 'error', message: 'Acesso não autorizado.');

            return;
        }

        $membro->update([
            'ind_aprovado' => true,
            'usu_autorizador' => auth()->user()->email,
        ]);

        $this->dispatch('toast', variant: 'success', message: __('messages.alerts.success.saved'));
    }

    public function with(): array
    {
        $membrosPendentes = Membro::withoutGlobalScope('associacao')
            ->where('ind_aprovado', false)
            ->when(! auth()->user()->isAdmin(), function ($q) {
                $q->where('idt_associacao', auth()->user()->membro?->idt_associacao);
            })
            ->when(auth()->user()->isAdmin() && $this->selectedAssociacaoId, function ($q) {
                $q->where('idt_associacao', $this->selectedAssociacaoId);
            })
            ->with('associacao')
            ->orderBy('nom_membro')
            ->paginate(15);

        return [
            'membrosPendentes' => $membrosPendentes,
            'associacoes' => auth()->user()->isAdmin() ? \App\Models\Associacao::orderBy('nom_associacao')->get() : collect(),
        ];
    }
}; ?>

<div class="mx-auto w-full max-w-7xl space-y-5 p-4 sm:space-y-6 sm:p-6" x-data="{ showFilters: false }">
    <x-ui.page-header
        eyebrow="Painel"
        title="Aprovações Pendentes"
        subtitle="Aprove solicitações de adesão de novos usuários à sua associação."
        icon="check-badge"
    >
        @if(auth()->user()->isAdmin())
            <x-slot:actions>
                <button
                    type="button"
                    @click="showFilters = !showFilters"
                    :aria-expanded="showFilters.toString()"
                    aria-controls="aprovacoes-filtros"
                    class="btn btn-outline min-h-12"
                    :class="showFilters ? 'btn-active' : ''"
                >
                    <x-heroicon-o-funnel class="size-5" aria-hidden="true" />
                    <span x-text="showFilters ? 'Ocultar filtros' : 'Filtros'">Filtros</span>
                </button>
            </x-slot:actions>
        @endif
    </x-ui.page-header>

    @if(auth()->user()->isAdmin())
        <section
            id="aprovacoes-filtros"
            x-show="showFilters"
            x-cloak
            x-transition
            aria-label="Filtros de aprovações"
            class="card border border-base-300 bg-base-100"
        >
            <div class="card-body p-4 sm:p-5">
                <div class="sm:max-w-xs">
                    <x-select-associacao
                        label="Associação"
                        wire:model.live="selectedAssociacaoId"
                        :show-all-option="true"
                    />
                </div>
            </div>
        </section>
    @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($membrosPendentes as $membro)
            <article
                wire:key="pendente-{{ $membro->idt_membro }}"
                class="card border border-base-300 bg-base-100"
            >
                <div class="card-body justify-between gap-4 p-4 sm:p-5">
                    <div class="space-y-3">
                        <div class="flex items-center gap-3">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-info/15 text-sm font-bold text-info">
                                {{ strtoupper(substr($membro->nom_membro, 0, 1)) }}
                            </span>
                            <div class="min-w-0">
                                <h2 class="truncate font-semibold text-base-content" title="{{ $membro->nom_membro }}">
                                    {{ $membro->nom_membro }}
                                </h2>
                                <p class="truncate text-xs text-base-content/70" title="{{ $membro->eml_membro }}">
                                    {{ $membro->eml_membro }}
                                </p>
                            </div>
                        </div>

                        <div class="space-y-2 border-t border-base-300 pt-3 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-base-content/60">Associação</span>
                                <span class="badge badge-info badge-soft badge-sm max-w-[180px] truncate uppercase">
                                    {{ $membro->associacao?->nom_associacao ?? 'Sem Associação' }}
                                </span>
                            </div>
                            <div class="flex items-start justify-between gap-2">
                                <span class="text-base-content/60">Solicitado em</span>
                                <div class="text-right">
                                    <span class="font-medium tabular-nums text-base-content">{{ $membro->created_at->format('d/m/Y H:i') }}</span>
                                    <span class="block text-[11px] text-base-content/60">{{ $membro->created_at->diffForHumans() }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button
                        type="button"
                        wire:click="aprovarMembro({{ $membro->idt_membro }})"
                        wire:loading.attr="disabled"
                        class="btn btn-primary min-h-12 w-full"
                    >
                        <x-heroicon-o-check class="size-5" aria-hidden="true" />
                        Aprovar Adesão
                    </button>
                </div>
            </article>
        @empty
            <div class="card col-span-full border border-base-300 bg-base-100">
                <div class="card-body items-center justify-center py-12 text-center text-base-content/70">
                    <x-heroicon-o-check-circle class="mb-2 size-10 text-success opacity-70" aria-hidden="true" />
                    <p class="font-medium">Nenhuma solicitação de adesão pendente no momento.</p>
                </div>
            </div>
        @endforelse
    </div>

    @if ($membrosPendentes->hasPages())
        <div class="pt-2">
            {{ $membrosPendentes->links() }}
        </div>
    @endif
</div>
