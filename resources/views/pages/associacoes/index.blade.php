<?php

use App\Models\Associacao;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Title('Cadastro de Associações')] class extends Component
{
    use WithPagination;

    public string $busca = '';

    public function mount(): void
    {
        if (! auth()->user()->isAdmin()) {
            abort(403, 'Acesso não autorizado.');
        }
    }

    public function updatedBusca(): void
    {
        $this->resetPage();
    }

    public function excluirAssociacao(int $id): void
    {
        $assoc = Associacao::findOrFail($id);
        $assoc->delete();

        $this->dispatch('toast', variant: 'success', message: __('messages.alerts.success.deleted'));
    }

    public function with(): array
    {
        $associacoes = Associacao::query()
            ->withCount('membros')
            ->when($this->busca, fn ($q) => $q->where('nom_associacao', 'like', "%{$this->busca}%"))
            ->orderBy('nom_associacao')
            ->paginate(10);

        return [
            'associacoes' => $associacoes,
        ];
    }
}; ?>

<div class="mx-auto w-full max-w-7xl space-y-5 p-4 sm:space-y-6 sm:p-6" x-data="{ showFilters: false }">
    <x-ui.page-header
        eyebrow="Cadastros"
        title="Cadastro de Associações"
        subtitle="Gerencie as associações registradas no sistema."
        icon="building-office-2"
    >
        <x-slot:actions>
            <button
                type="button"
                @click="showFilters = !showFilters"
                :aria-expanded="showFilters.toString()"
                aria-controls="associacoes-filtros"
                class="btn btn-outline min-h-12"
                :class="showFilters ? 'btn-active' : ''"
            >
                <x-heroicon-o-funnel class="size-5" aria-hidden="true" />
                <span x-text="showFilters ? 'Ocultar filtros' : 'Filtros'">Filtros</span>
            </button>
            <a href="{{ route('associacoes.create') }}" wire:navigate class="btn btn-primary min-h-12">
                <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                Nova Associação
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <section
        id="associacoes-filtros"
        x-show="showFilters"
        x-cloak
        x-transition
        aria-label="Filtros de associações"
        class="card border border-base-300 bg-base-100"
    >
        <div class="card-body p-4 sm:p-5">
            <x-ui.input
                wire:model.live.debounce.300ms="busca"
                placeholder="Buscar por nome da associação..."
                icon="magnifying-glass"
                aria-label="Buscar associações"
            />
        </div>
    </section>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($associacoes as $assoc)
            <article wire:key="assoc-{{ $assoc->idt_associacao }}" class="card border border-base-300 bg-base-100">
                <div class="card-body justify-between gap-4 p-4 sm:p-5">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h2 class="text-lg font-bold text-base-content break-words">
                                    {{ $assoc->nom_associacao }}
                                </h2>
                                <span class="badge badge-ghost badge-sm mt-1 font-semibold tabular-nums">
                                    {{ $assoc->membros_count }} {{ Str::plural('membro', $assoc->membros_count) }}
                                </span>
                            </div>

                            <div class="flex shrink-0 items-center">
                                <a
                                    href="{{ route('auditoria', ['associacao' => $assoc->idt_associacao]) }}"
                                    wire:navigate
                                    aria-label="Auditoria de duplicidades"
                                    title="Auditoria de duplicidades"
                                    class="btn btn-ghost btn-square btn-sm min-h-10 min-w-10 text-warning"
                                >
                                    <x-heroicon-o-shield-exclamation class="size-5" aria-hidden="true" />
                                </a>
                                <a
                                    href="{{ route('associacoes.regras', $assoc) }}"
                                    wire:navigate
                                    aria-label="Regras de classificação"
                                    title="Regras de classificação"
                                    class="btn btn-ghost btn-square btn-sm min-h-10 min-w-10"
                                >
                                    <x-heroicon-o-adjustments-horizontal class="size-5" aria-hidden="true" />
                                </a>
                                <a
                                    href="{{ route('associacoes.edit', $assoc) }}"
                                    wire:navigate
                                    aria-label="Editar associação"
                                    title="Editar associação"
                                    class="btn btn-ghost btn-square btn-sm min-h-10 min-w-10"
                                >
                                    <x-heroicon-o-pencil class="size-5" aria-hidden="true" />
                                </a>
                                <button
                                    type="button"
                                    wire:click="excluirAssociacao({{ $assoc->idt_associacao }})"
                                    wire:confirm="Deseja remover esta associação?"
                                    aria-label="Remover associação"
                                    title="Remover associação"
                                    class="btn btn-ghost btn-square btn-sm min-h-10 min-w-10 text-error"
                                >
                                    <x-heroicon-o-trash class="size-5" aria-hidden="true" />
                                </button>
                            </div>
                        </div>

                        <div class="space-y-2 border-t border-base-300 pt-3 text-xs text-base-content/75">
                            @if($assoc->tel_contato)
                                <div class="flex justify-between gap-2">
                                    <span class="text-base-content/60">Telefone</span>
                                    <span class="font-medium text-base-content">{{ $assoc->tel_contato }}</span>
                                </div>
                            @endif
                            @if($assoc->chave_pix)
                                <div class="flex items-center justify-between gap-2">
                                    <span class="shrink-0 text-base-content/60">Chave PIX</span>
                                    <span class="truncate font-mono text-base-content select-all">{{ $assoc->chave_pix }}</span>
                                </div>
                            @endif
                            @php $taxaVigenteAssoc = $assoc->getTaxaVigenteEm(); @endphp
                            @if($taxaVigenteAssoc?->val_taxa)
                                <div class="flex items-center justify-between text-sm">
                                    <span class="text-base-content/70">Taxa Mensal</span>
                                    <span class="font-semibold tabular-nums text-base-content">R$ {{ number_format($taxaVigenteAssoc->val_taxa, 2, ',', '.') }}</span>
                                </div>
                            @endif
                            @if($taxaVigenteAssoc?->val_anual)
                                <div class="flex items-center justify-between text-sm">
                                    <span class="text-base-content/70">Anuidade</span>
                                    <span class="font-semibold tabular-nums text-base-content">R$ {{ number_format($taxaVigenteAssoc->val_anual, 2, ',', '.') }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <div class="card col-span-full border border-base-300 bg-base-100">
                <div class="card-body items-center justify-center py-12 text-center text-base-content/60">
                    Nenhuma associação encontrada.
                </div>
            </div>
        @endforelse
    </div>

    @if ($associacoes->hasPages())
        <div class="pt-2">
            {{ $associacoes->links() }}
        </div>
    @endif
</div>
