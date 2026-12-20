<?php

use App\Enums\EfeitoRegra;
use App\Models\Associacao;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Title('Regras de Classificação')] class extends Component
{
    public Associacao $associacao;

    public const TIPOS_MATCH = ['NOM_PESSOA', 'DES_TRANSACAO', 'CHECKNUM', 'TIPO'];

    public ?int $regraId = null;

    public string $nom_regra = '';

    public string $efeito = '';

    public bool $ind_ativo = true;

    public array $criterios = [];

    public function mount(Associacao $associacao): void
    {
        if (! auth()->user()->isAdmin()) {
            abort(403, 'Acesso não autorizado.');
        }

        $this->associacao = $associacao;
    }

    public function novaRegra(): void
    {
        $this->resetForm();
        $this->dispatch('open-modal', name: 'regra-form');
    }

    public function editarRegra(int $id): void
    {
        $regra = $this->associacao->regrasClassificacao()
            ->with('criterios')
            ->findOrFail($id);

        $this->regraId = $regra->idt_regra;
        $this->nom_regra = $regra->nom_regra;
        $this->efeito = $regra->des_efeito->value;
        $this->ind_ativo = (bool) $regra->ind_ativo;
        $this->criterios = $regra->criterios
            ->map(fn ($c) => ['tip_match' => $c->tip_match, 'val_match' => $c->val_match])
            ->values()
            ->all();

        if (empty($this->criterios)) {
            $this->adicionarCriterio();
        }

        $this->dispatch('open-modal', name: 'regra-form');
    }

    public function adicionarCriterio(): void
    {
        $this->criterios[] = ['tip_match' => 'NOM_PESSOA', 'val_match' => ''];
    }

    public function removerCriterio(int $index): void
    {
        unset($this->criterios[$index]);
        $this->criterios = array_values($this->criterios);
    }

    public function salvar(): void
    {
        $dados = $this->validate([
            'nom_regra' => ['required', 'string', 'max:100'],
            'efeito' => ['required', Rule::enum(EfeitoRegra::class)],
            'ind_ativo' => ['boolean'],
            'criterios' => ['required', 'array', 'min:1'],
            'criterios.*.tip_match' => ['required', Rule::in(self::TIPOS_MATCH)],
            'criterios.*.val_match' => ['required', 'string', 'max:255'],
        ], [
            'nom_regra.required' => 'O nome da regra é obrigatório.',
            'efeito.required' => 'O efeito é obrigatório.',
            'criterios.required' => 'Adicione ao menos um critério.',
            'criterios.min' => 'Adicione ao menos um critério.',
            'criterios.*.tip_match.required' => 'Selecione o tipo do critério.',
            'criterios.*.val_match.required' => 'Informe o valor do critério.',
        ]);

        foreach ($this->criterios as $index => $criterio) {
            if (($criterio['tip_match'] ?? null) === 'CHECKNUM'
                && preg_replace('/\D/', '', (string) ($criterio['val_match'] ?? '')) === '') {
                $this->addError(
                    "criterios.{$index}.val_match",
                    'O CHECKNUM deve conter ao menos um dígito.'
                );
            }
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $regra = $this->associacao->regrasClassificacao()->updateOrCreate(
            ['idt_regra' => $this->regraId],
            [
                'nom_regra' => $dados['nom_regra'],
                'des_efeito' => $dados['efeito'],
                'ind_ativo' => $dados['ind_ativo'],
            ],
        );

        $regra->criterios()->delete();
        $regra->criterios()->createMany($dados['criterios']);

        $this->dispatch('close-modal', name: 'regra-form');
        $this->resetForm();

        $this->dispatch('toast', variant: 'success', message: __('messages.alerts.success.saved'));
    }

    public function alternarAtivo(int $id): void
    {
        $regra = $this->associacao->regrasClassificacao()->findOrFail($id);
        $regra->update(['ind_ativo' => ! $regra->ind_ativo]);

        $this->dispatch('toast', variant: 'success', message: __('messages.alerts.success.saved'));
    }

    public function excluirRegra(int $id): void
    {
        $regra = $this->associacao->regrasClassificacao()->findOrFail($id);
        $regra->criterios()->delete();
        $regra->delete();

        $this->dispatch('toast', variant: 'success', message: __('messages.alerts.success.deleted'));
    }

    public function fecharModal(): void
    {
        $this->dispatch('close-modal', name: 'regra-form');
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->regraId = null;
        $this->nom_regra = '';
        $this->efeito = '';
        $this->ind_ativo = true;
        $this->criterios = [['tip_match' => 'NOM_PESSOA', 'val_match' => '']];
    }

    public function with(): array
    {
        return [
            'regras' => $this->associacao->regrasClassificacao()
                ->withCount('criterios')
                ->orderBy('nom_regra')
                ->get(),
            'efeitos' => EfeitoRegra::cases(),
            'tiposMatch' => self::TIPOS_MATCH,
        ];
    }
}; ?>

<div class="mx-auto w-full max-w-7xl space-y-5 p-4 sm:space-y-6 sm:p-6">
    <div class="breadcrumbs text-sm text-base-content/70">
        <ul>
            <li><a href="{{ route('associacoes.index') }}" wire:navigate>Associações</a></li>
            <li>{{ $associacao->nom_associacao }}</li>
            <li>Regras</li>
        </ul>
    </div>

    <x-ui.page-header
        eyebrow="Associações"
        title="Regras de Classificação"
        :subtitle="$associacao->nom_associacao"
        icon="adjustments-horizontal"
    >
        <x-slot:actions>
            <a href="{{ route('associacoes.index') }}" wire:navigate class="btn btn-ghost min-h-12">
                <x-heroicon-o-arrow-left class="size-5" aria-hidden="true" />
                Voltar
            </a>
            <button type="button" wire:click="novaRegra" class="btn btn-primary min-h-12">
                <x-heroicon-o-plus class="size-5" aria-hidden="true" />
                Nova Regra
            </button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($regras as $regra)
            <article wire:key="regra-{{ $regra->idt_regra }}" class="card border border-base-300 bg-base-100">
                <div class="card-body justify-between gap-4 p-4 sm:p-5">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h2 class="text-lg font-bold text-base-content break-words">
                                    {{ $regra->nom_regra }}
                                </h2>
                                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                    <span class="badge badge-info badge-soft badge-sm font-semibold">
                                        {{ $regra->des_efeito->label() }}
                                    </span>
                                    <span class="badge badge-sm font-semibold {{ $regra->ind_ativo ? 'badge-success badge-soft' : 'badge-ghost' }}">
                                        {{ $regra->ind_ativo ? 'Ativa' : 'Inativa' }}
                                    </span>
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center">
                                <button
                                    type="button"
                                    wire:click="editarRegra({{ $regra->idt_regra }})"
                                    aria-label="Editar regra"
                                    class="btn btn-ghost btn-square btn-sm min-h-10 min-w-10"
                                >
                                    <x-heroicon-o-pencil class="size-5" aria-hidden="true" />
                                </button>
                                <button
                                    type="button"
                                    wire:click="excluirRegra({{ $regra->idt_regra }})"
                                    wire:confirm="Deseja remover esta regra?"
                                    aria-label="Remover regra"
                                    class="btn btn-ghost btn-square btn-sm min-h-10 min-w-10 text-error"
                                >
                                    <x-heroicon-o-trash class="size-5" aria-hidden="true" />
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center justify-between border-t border-base-300 pt-3 text-xs">
                            <span class="text-base-content/60">Critérios</span>
                            <span class="font-semibold text-base-content">
                                {{ $regra->criterios_count }} {{ Str::plural('critério', $regra->criterios_count) }}
                            </span>
                        </div>
                    </div>

                    <div class="border-t border-base-300 pt-3">
                        <label class="flex min-h-10 cursor-pointer items-center gap-3 text-sm font-medium text-base-content">
                            <input
                                type="checkbox"
                                class="toggle toggle-primary"
                                wire:click="alternarAtivo({{ $regra->idt_regra }})"
                                @checked($regra->ind_ativo)
                            />
                            <span>Ativa</span>
                        </label>
                    </div>
                </div>
            </article>
        @empty
            <div class="card col-span-full border border-base-300 bg-base-100">
                <div class="card-body items-center justify-center py-12 text-center text-base-content/60">
                    Nenhuma regra cadastrada.
                </div>
            </div>
        @endforelse
    </div>

    <x-ui.sheet
        name="regra-form"
        :title="$regraId ? 'Editar Regra' : 'Nova Regra'"
        subtitle="Defina o nome, o efeito e os critérios de correspondência da regra."
        max-width="xl"
    >
        <form wire:submit="salvar" class="space-y-4">
            <x-ui.input
                id="nom_regra"
                label="Nome da Regra"
                wire:model="nom_regra"
                placeholder="Ex: Rende Fácil"
                required
            />

            <x-ui.select
                id="efeito"
                label="Efeito"
                wire:model="efeito"
                placeholder="Selecione o efeito..."
                required
            >
                @foreach($efeitos as $ef)
                    <option value="{{ $ef->value }}">{{ $ef->label() }}</option>
                @endforeach
            </x-ui.select>

            <label class="flex min-h-11 cursor-pointer items-center gap-3 text-sm font-medium text-base-content">
                <input type="checkbox" class="toggle toggle-primary" wire:model="ind_ativo" />
                <span>Regra ativa</span>
            </label>

            <div class="space-y-3 border-t border-base-300 pt-4">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-sm font-semibold text-base-content">Critérios</span>
                    <button
                        type="button"
                        wire:click="adicionarCriterio"
                        class="btn btn-ghost btn-sm min-h-10"
                    >
                        <x-heroicon-o-plus class="size-4" aria-hidden="true" />
                        Adicionar critério
                    </button>
                </div>

                @error('criterios')
                    <p role="alert" class="text-xs text-error">{{ $message }}</p>
                @enderror

                @foreach($criterios as $index => $criterio)
                    <div wire:key="criterio-{{ $index }}" class="grid grid-cols-1 gap-2 rounded-box border border-base-300 bg-base-200/40 p-3 sm:grid-cols-[12rem_1fr_auto] sm:items-start">
                        <x-ui.select
                            wire:model="criterios.{{ $index }}.tip_match"
                            aria-label="Tipo de correspondência"
                            :error="'criterios.'.$index.'.tip_match'"
                        >
                            @foreach($tiposMatch as $tipo)
                                <option value="{{ $tipo }}">{{ $tipo }}</option>
                            @endforeach
                        </x-ui.select>

                        <x-ui.input
                            wire:model="criterios.{{ $index }}.val_match"
                            placeholder="Valor a comparar"
                            aria-label="Valor do critério"
                            :error="'criterios.'.$index.'.val_match'"
                        />

                        <button
                            type="button"
                            wire:click="removerCriterio({{ $index }})"
                            aria-label="Remover critério"
                            class="btn btn-ghost btn-square min-h-12 min-w-12 text-error justify-self-end sm:mt-1"
                        >
                            <x-heroicon-o-trash class="size-5" aria-hidden="true" />
                        </button>
                    </div>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 pt-3">
                <button type="button" wire:click="fecharModal" class="btn btn-ghost min-h-12">
                    Cancelar
                </button>
                <button type="submit" wire:loading.attr="disabled" class="btn btn-primary min-h-12">
                    Salvar
                </button>
            </div>
        </form>
    </x-ui.sheet>
</div>
