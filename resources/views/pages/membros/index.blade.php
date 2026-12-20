<?php

use App\Enums\Perfil;
use App\Models\Membro;
use App\Models\Ofx;
use App\Models\Resumo;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Title('Membros')] class extends Component
{
    use WithPagination;

    public string $busca = '';

    public string $tip_associado = '';

    public string $selectedAssociacaoId = '';

    public ?string $fotoModalUrl = null;

    public ?string $fotoModalNome = null;

    public ?string $fotoModalMapa = null;

    public function updatedBusca(): void
    {
        $this->resetPage();
    }

    public function updatedTipAssociado(): void
    {
        $this->resetPage();
    }

    public function updatedSelectedAssociacaoId(): void
    {
        $this->resetPage();
    }

    public function excluir(int $id): void
    {
        $membro = Membro::findOrFail($id);
        $membro->delete();

        $this->dispatch('toast', variant: 'success', message: __('messages.alerts.success.deleted'));
    }

    public function abrirFotoPortao(int $id): void
    {
        $membro = Membro::findOrFail($id);
        $this->fotoModalUrl = $membro->urlFotoPortao();
        $this->fotoModalNome = $membro->nom_membro;
        $this->fotoModalMapa = $membro->urlMapa();
        $this->dispatch('open-modal', name: 'foto-portao-modal');
    }

    public function with(): array
    {
        $latestOfx = Ofx::latest()->first();

        $membros = Membro::query()
            ->when($this->busca, fn ($q) => $q->where(fn ($sub) => $sub->where('nom_membro', 'like', "%{$this->busca}%")
                ->orWhere('eml_membro', 'like', "%{$this->busca}%"))
            )
            ->when($this->tip_associado, fn ($q) => $q->where('tip_associado', $this->tip_associado))
            ->when(auth()->user()->isAdmin() && $this->selectedAssociacaoId, fn ($q) => $q->where('idt_associacao', $this->selectedAssociacaoId))
            ->with('associacao')
            ->orderBy('nom_membro')
            ->paginate(15);

        $membros->getCollection()->transform(function ($m) use ($latestOfx) {
            $m->overdue = false;
            if ($latestOfx) {
                $m->overdue = Resumo::where('idt_ofx', $latestOfx->idt_ofx)
                    ->where('idt_membro', $m->idt_membro)
                    ->where('ind_pago', false)
                    ->exists();
            }

            return $m;
        });

        return [
            'membros' => $membros,
            'tiposAssociado' => Perfil::cases(),
            'associacoes' => auth()->user()->isAdmin() ? \App\Models\Associacao::orderBy('nom_associacao')->get() : collect(),
        ];
    }
}; ?>

<div
    class="mx-auto w-full max-w-7xl space-y-5 p-4 sm:space-y-6 sm:p-6"
    x-data="{ showFilters: false }"
    x-on:open-wa-link.window="window.open($event.detail.url, '_blank')"
>
    <x-ui.page-header
        eyebrow="Cadastros"
        title="Membros"
        subtitle="Gerencie os membros cadastrados na associação, visualize seus status de pagamento e execute ações."
        icon="users"
    >
        <x-slot:actions>
            <button
                type="button"
                @click="showFilters = !showFilters"
                :aria-expanded="showFilters.toString()"
                aria-controls="membros-filtros"
                class="btn btn-outline min-h-12"
                :class="showFilters ? 'btn-active' : ''"
            >
                <x-heroicon-o-funnel class="size-5" aria-hidden="true" />
                <span x-text="showFilters ? 'Ocultar filtros' : 'Filtros'">Filtros</span>
            </button>
            <a href="{{ route('membros.create') }}" wire:navigate class="btn btn-primary min-h-12">
                <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                Novo membro
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <section
        id="membros-filtros"
        x-show="showFilters"
        x-cloak
        x-transition
        aria-label="Filtros de membros"
        class="card border border-base-300 bg-base-100"
    >
        <div class="card-body p-4 sm:p-5">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="{{ auth()->user()->isAdmin() ? '' : 'md:col-span-2' }}">
                    <x-ui.input
                        wire:model.live.debounce.300ms="busca"
                        placeholder="Buscar por nome ou e-mail..."
                        icon="magnifying-glass"
                        aria-label="Buscar membros"
                    />
                </div>

                @if(auth()->user()->isAdmin())
                    <x-select-associacao
                        wire:model.live="selectedAssociacaoId"
                        aria-label="Associação"
                        :show-all-option="true"
                    />
                @endif

                <x-ui.select wire:model.live="tip_associado" aria-label="Tipo de associado">
                    <option value="">Todos os tipos</option>
                    @foreach ($tiposAssociado as $tipo)
                        <option value="{{ $tipo->value }}">{{ $tipo->label() }}</option>
                    @endforeach
                </x-ui.select>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($membros as $membro)
            <article wire:key="membro-{{ $membro->idt_membro }}" class="card border border-base-300 bg-base-100">
                <div class="card-body justify-between gap-4 p-4 sm:p-5">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-info/15 text-sm font-bold text-info">
                                    {{ strtoupper(substr($membro->nom_membro, 0, 1)) }}
                                </span>
                                <div class="min-w-0">
                                    <h2 class="truncate text-base font-bold text-base-content" title="{{ $membro->nom_membro }}">
                                        {{ $membro->nom_membro }}
                                    </h2>
                                    <p class="truncate text-xs text-base-content/70" title="{{ $membro->end_logradouro }}">
                                        {{ $membro->end_logradouro ?: 'Sem endereço cadastrado' }}
                                    </p>
                                </div>
                            </div>
                            <span class="badge badge-neutral badge-outline badge-xs shrink-0 uppercase">
                                {{ $membro->tip_associado->label() }}
                            </span>
                        </div>

                        <div class="space-y-2 border-t border-base-300 pt-3 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-base-content/60">CPF</span>
                                <span class="font-medium tabular-nums text-base-content">{{ $membro->num_cpf_membro }}</span>
                            </div>

                            @if(auth()->user()->isAdmin())
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-base-content/60">Associação</span>
                                    <span class="max-w-[180px] truncate font-medium text-base-content">
                                        {{ $membro->associacao?->nom_associacao ?? 'Sem Associação' }}
                                    </span>
                                </div>
                            @endif

                            <div class="space-y-1.5 pt-1 text-base-content/80">
                                @if($membro->eml_membro)
                                    <div class="flex items-center gap-2">
                                        <x-heroicon-o-envelope class="size-4 shrink-0 text-base-content/50" aria-hidden="true" />
                                        <span class="truncate" title="{{ $membro->eml_membro }}">{{ $membro->eml_membro }}</span>
                                    </div>
                                @endif
                                @if($membro->tel_membro)
                                    <div class="flex items-center gap-2">
                                        <x-heroicon-o-phone class="size-4 shrink-0 text-base-content/50" aria-hidden="true" />
                                        <span>{{ $membro->tel_membro }}</span>
                                    </div>
                                @endif
                                @if($membro->des_telegram_chat_id)
                                    <div class="flex items-center gap-2">
                                        <x-heroicon-o-paper-airplane class="size-4 shrink-0 text-base-content/50" aria-hidden="true" />
                                        <span>{{ $membro->des_telegram_chat_id }}</span>
                                    </div>
                                @endif
                                @if($membro->urlMapa())
                                    <div class="flex items-center gap-2">
                                        <x-heroicon-o-map-pin class="size-4 shrink-0 text-info" aria-hidden="true" />
                                        <a
                                            href="{{ $membro->urlMapa() }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="link link-hover link-info font-medium"
                                        >
                                            Ver no mapa ({{ number_format((float) $membro->num_latitude, 5, '.', '') }}, {{ number_format((float) $membro->num_longitude, 5, '.', '') }})
                                        </a>
                                    </div>
                                @endif
                            </div>

                            @if($membro->urlFotoPortao())
                                <div class="pt-2">
                                    <button
                                        type="button"
                                        wire:click="abrirFotoPortao({{ $membro->idt_membro }})"
                                        class="group relative block w-full overflow-hidden rounded-lg border border-base-300"
                                        aria-label="Ampliar foto do portão de {{ $membro->nom_membro }}"
                                    >
                                        <img
                                            src="{{ $membro->urlFotoPortao() }}"
                                            alt="Foto do portão de {{ $membro->nom_membro }}"
                                            loading="lazy"
                                            class="h-32 w-full object-cover transition duration-200 group-hover:scale-105"
                                        />
                                        <span class="absolute right-2 bottom-2 inline-flex items-center gap-1 rounded bg-neutral/80 px-2 py-0.5 text-[11px] font-medium text-neutral-content">
                                            <x-heroicon-o-photo class="size-3.5" aria-hidden="true" /> Foto do portão
                                        </span>
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="flex gap-2 border-t border-base-300 pt-3">
                        <a
                            href="{{ route('membros.edit', $membro) }}"
                            wire:navigate
                            class="btn btn-primary btn-sm min-h-11 flex-1"
                        >
                            <x-heroicon-o-pencil class="size-4" aria-hidden="true" />
                            Editar
                        </a>
                        <button
                            type="button"
                            wire:click="excluir({{ $membro->idt_membro }})"
                            wire:confirm="Tem certeza que deseja remover {{ $membro->nom_membro }}?"
                            class="btn btn-ghost btn-sm min-h-11 text-error hover:bg-error/10"
                        >
                            <x-heroicon-o-trash class="size-4" aria-hidden="true" />
                            Remover
                        </button>
                    </div>
                </div>
            </article>
        @empty
            <div class="card col-span-full border border-base-300 bg-base-100">
                <div class="card-body items-center justify-center py-12 text-center text-base-content/60">
                    Nenhum membro encontrado.
                </div>
            </div>
        @endforelse
    </div>

    @if ($membros->hasPages())
        <div class="pt-2">
            {{ $membros->links() }}
        </div>
    @endif

    <x-ui.sheet
        name="foto-portao-modal"
        title="Foto do Portão"
        :subtitle="$fotoModalNome"
        max-width="2xl"
    >
        @if($fotoModalUrl)
            <img
                src="{{ $fotoModalUrl }}"
                alt="Foto do portão de {{ $fotoModalNome }}"
                class="max-h-[65dvh] w-full rounded-box border border-base-300 bg-base-200 object-contain"
            />
        @endif

        <x-slot:footer>
            @if($fotoModalMapa)
                <a
                    href="{{ $fotoModalMapa }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn btn-outline min-h-12"
                >
                    <x-heroicon-o-map-pin class="size-5" aria-hidden="true" />
                    Abrir no Google Maps
                </a>
            @endif
            @if($fotoModalUrl)
                <a
                    href="{{ $fotoModalUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn btn-primary min-h-12"
                >
                    <x-heroicon-o-arrow-top-right-on-square class="size-5" aria-hidden="true" />
                    Abrir imagem
                </a>
            @endif
        </x-slot:footer>
    </x-ui.sheet>
</div>
