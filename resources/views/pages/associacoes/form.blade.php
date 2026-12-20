<?php

use App\Models\Associacao;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;

new class extends Component
{
    public ?Associacao $associacao = null;

    public string $novaAssociacaoNome = '';

    public string $novaAssociacaoTelefone = '';

    public string $novaAssociacaoPix = '';

    public ?string $novaAssociacaoTaxa = null;

    public ?string $novaAssociacaoAnual = null;

    public ?string $novaAssociacaoInicioCobranca = '2025-01-01';

    public function mount(?Associacao $associacao = null): void
    {
        $this->associacao = $associacao;

        if ($associacao?->exists) {
            $this->novaAssociacaoNome = $associacao->nom_associacao;
            $this->novaAssociacaoTelefone = $associacao->tel_contato ?? '';
            $this->novaAssociacaoPix = $associacao->chave_pix ?? '';
            $this->novaAssociacaoInicioCobranca = $associacao->dat_inicio_cobranca?->format('Y-m-d') ?? '2025-01-01';
            $taxaVigente = $associacao->getTaxaVigenteEm();
            $this->novaAssociacaoTaxa = $taxaVigente?->val_taxa;
            $this->novaAssociacaoAnual = $taxaVigente?->val_anual;
        }
    }

    public function salvar(): void
    {
        $id = $this->associacao?->idt_associacao;

        $this->validate([
            'novaAssociacaoNome' => [
                'required', 'string', 'min:3', 'max:100',
                Rule::unique('associacoes', 'nom_associacao')->ignore($id, 'idt_associacao'),
            ],
            'novaAssociacaoTelefone' => ['nullable', 'string', 'max:20'],
            'novaAssociacaoPix' => ['nullable', 'string', 'max:100'],
            'novaAssociacaoTaxa' => ['nullable', 'numeric', 'min:0'],
            'novaAssociacaoAnual' => ['nullable', 'numeric', 'min:0'],
            'novaAssociacaoInicioCobranca' => ['nullable', 'date'],
        ], [
            'novaAssociacaoNome.required' => 'O nome da associação é obrigatório.',
            'novaAssociacaoNome.unique' => 'Esta associação já está cadastrada.',
        ]);

        $dados = [
            'nom_associacao' => $this->novaAssociacaoNome,
            'tel_contato' => $this->novaAssociacaoTelefone,
            'chave_pix' => $this->novaAssociacaoPix,
            'dat_inicio_cobranca' => $this->novaAssociacaoInicioCobranca ?: null,
        ];

        $isNew = ! $this->associacao?->exists;

        if ($this->associacao?->exists) {
            $this->associacao->update($dados);
            $associacao = $this->associacao;
        } else {
            $associacao = Associacao::create($dados);
        }

        $taxaVigente = $associacao->getTaxaVigenteEm();
        $novaTaxa = $this->novaAssociacaoTaxa ?: null;
        $novaAnual = $this->novaAssociacaoAnual ?: null;

        if (! $taxaVigente || $taxaVigente->val_taxa != $novaTaxa || $taxaVigente->val_anual != $novaAnual) {
            if ($taxaVigente) {
                $taxaVigente->update(['dat_fim' => now()->subDay()]);
            }
            $associacao->taxas()->create([
                'val_taxa' => $novaTaxa,
                'val_anual' => $novaAnual,
                'dat_inicio' => now(),
            ]);
        }

        $this->dispatch('toast', variant: 'success', message: __('messages.alerts.success.saved'));

        if ($isNew) {
            $this->redirectRoute('associacoes.index', navigate: true);
        }
    }
}; ?>

<form wire:submit="salvar" class="space-y-5">
    <div class="card border border-base-300 bg-base-100">
        <div class="card-body p-4 sm:p-6">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="md:col-span-2">
                    <x-ui.input
                        id="novaAssociacaoNome"
                        label="Nome da Associação"
                        wire:model="novaAssociacaoNome"
                        placeholder="Ex: Associação Canônica..."
                        required
                    />
                </div>

                <x-ui.input
                    id="novaAssociacaoTelefone"
                    label="Telefone de Contato"
                    wire:model="novaAssociacaoTelefone"
                    placeholder="Ex: (11) 99999-9999"
                />

                <x-ui.input
                    id="novaAssociacaoPix"
                    label="Chave PIX"
                    wire:model="novaAssociacaoPix"
                    placeholder="Ex: email@dominio.com"
                />

                <x-ui.input
                    id="novaAssociacaoTaxa"
                    label="Valor da Mensalidade (R$)"
                    wire:model="novaAssociacaoTaxa"
                    type="number"
                    step="0.01"
                    placeholder="Ex: 50.00"
                />

                <x-ui.input
                    id="novaAssociacaoAnual"
                    label="Valor da Anuidade (R$)"
                    wire:model="novaAssociacaoAnual"
                    type="number"
                    step="0.01"
                    placeholder="Ex: 500.00"
                />

                <div class="md:col-span-2">
                    <x-ui.input
                        id="novaAssociacaoInicioCobranca"
                        label="Início das Cobranças no Sistema (Marco Inicial)"
                        wire:model="novaAssociacaoInicioCobranca"
                        type="date"
                        hint="Data a partir da qual o sistema começa a exigir mensalidades dos associados (membros antigos não terão cobranças retroativas anteriores a esta data)."
                    />
                </div>
            </div>
        </div>
    </div>

    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-end">
        <a href="{{ route('associacoes.index') }}" wire:navigate class="btn btn-ghost min-h-12">
            Cancelar
        </a>
        <button type="submit" wire:loading.attr="disabled" class="btn btn-primary min-h-12">
            Salvar
        </button>
    </div>
</form>
