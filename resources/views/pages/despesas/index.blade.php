<?php

use App\Models\Despesa;
use App\Models\Transacao;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

new #[Title('Despesas')] class extends Component
{
    use WithFileUploads;
    use WithPagination;

    public $selectedTransacaoId = null;

    public string $selectedAssociacaoId = '';

    public ?int $selectedYear = null;

    public ?int $selectedMonth = null;

    public $file1;

    public $file2;

    public $file3;

    public $filePagamento;

    public function mount(): void
    {
        if (! auth()->user()->isAdmin()) {
            $this->selectedAssociacaoId = (string) (auth()->user()->membro?->idt_associacao ?? '');
        }
    }

    public function updatedSelectedAssociacaoId(): void
    {
        $this->resetPage();
    }

    public function updatedSelectedYear(): void
    {
        $this->resetPage();
    }

    public function updatedSelectedMonth(): void
    {
        $this->resetPage();
    }

    public function with(): array
    {
        $user = auth()->user();
        $isAdmin = $user->isAdmin();

        if (! $isAdmin) {
            $this->selectedAssociacaoId = (string) ($user->membro?->idt_associacao ?? '');
        }

        $yearsQuery = Transacao::where('tip_transacao', 'DEBIT')->where('ind_computa_despesa', true);
        if ($this->selectedAssociacaoId) {
            $yearsQuery->whereHas('ofx', function ($sub) {
                $sub->where('idt_associacao', $this->selectedAssociacaoId);
            });
        }
        $availableYears = $yearsQuery->selectRaw('YEAR(dat_transacao) as year')
            ->distinct()
            ->whereNotNull('dat_transacao')
            ->pluck('year')
            ->map(fn ($y) => (int) $y)
            ->sortDesc()
            ->values();

        if ($availableYears->isEmpty()) {
            $availableYears = collect([(int) date('Y')]);
        }

        if ($this->selectedYear && ! $availableYears->contains($this->selectedYear)) {
            $this->selectedYear = null;
        }

        $availableMonths = collect();
        if ($this->selectedYear) {
            $monthsQuery = Transacao::where('tip_transacao', 'DEBIT')->where('ind_computa_despesa', true)->whereYear('dat_transacao', $this->selectedYear);
            if ($this->selectedAssociacaoId) {
                $monthsQuery->whereHas('ofx', function ($sub) {
                    $sub->where('idt_associacao', $this->selectedAssociacaoId);
                });
            }
            $availableMonths = $monthsQuery->selectRaw('MONTH(dat_transacao) as month')
                ->distinct()
                ->whereNotNull('dat_transacao')
                ->pluck('month')
                ->map(fn ($m) => (int) $m)
                ->sort()
                ->values();

            if ($this->selectedMonth && ! $availableMonths->contains($this->selectedMonth)) {
                $this->selectedMonth = null;
            }
        } else {
            $this->selectedMonth = null;
        }

        $transacoes = Transacao::with('despesa')
            ->where('tip_transacao', 'DEBIT')
            ->where('ind_computa_despesa', true)
            ->when($this->selectedAssociacaoId, function ($q) {
                $q->whereHas('ofx', function ($sub) {
                    $sub->where('idt_associacao', $this->selectedAssociacaoId);
                });
            })
            ->when($this->selectedYear, function ($q) {
                $q->whereYear('dat_transacao', $this->selectedYear);
            })
            ->when($this->selectedMonth, function ($q) {
                $q->whereMonth('dat_transacao', $this->selectedMonth);
            })
            ->orderByDesc('dat_transacao')
            ->paginate(20);

        $nomesMeses = [
            1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
            5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
            9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
        ];

        return [
            'transacoes' => $transacoes,
            'availableYears' => $availableYears,
            'availableMonths' => $availableMonths,
            'nomesMeses' => $nomesMeses,
            'isAdmin' => $isAdmin,
        ];
    }

    public function openModal($transacaoId): void
    {
        $this->resetFiles();
        $this->selectedTransacaoId = $transacaoId;
        $this->dispatch('open-modal', name: 'upload-despesas');
    }

    public function closeModal(): void
    {
        $this->dispatch('close-modal', name: 'upload-despesas');
        $this->resetFiles();
        $this->selectedTransacaoId = null;
    }

    private function resetFiles(): void
    {
        $this->file1 = null;
        $this->file2 = null;
        $this->file3 = null;
        $this->filePagamento = null;
    }

    public function salvar(): void
    {
        $transacao = Transacao::findOrFail($this->selectedTransacaoId);
        $existing = Despesa::where('idt_transacao', $transacao->idt_transacao)->first();

        $this->validate([
            'file1' => ($existing ? 'nullable' : 'required').'|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'file2' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'file3' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'filePagamento' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'selectedTransacaoId' => 'required|exists:transacoes,idt_transacao',
        ], [
            'file1.required' => 'O primeiro arquivo de despesa é obrigatório.',
            'file1.mimes' => 'O arquivo deve ser PDF, JPG ou PNG.',
            'file1.max' => 'O arquivo deve ter no máximo 5MB.',
        ]);

        $path1 = $this->file1 ? $this->file1->store('public/despesas') : $existing?->arq_despesa_1;
        $path2 = $this->file2 ? $this->file2->store('public/despesas') : $existing?->arq_despesa_2;
        $path3 = $this->file3 ? $this->file3->store('public/despesas') : $existing?->arq_despesa_3;
        $pathPagamento = $this->filePagamento ? $this->filePagamento->store('public/despesas') : $existing?->arq_pagamento;

        Despesa::updateOrCreate(
            ['idt_transacao' => $transacao->idt_transacao],
            [
                'arq_despesa_1' => $path1,
                'arq_despesa_2' => $path2,
                'arq_despesa_3' => $path3,
                'arq_pagamento' => $pathPagamento,
            ]
        );

        $this->closeModal();
        $this->dispatch('toast', variant: 'success', message: 'Anexos de despesas salvos com sucesso!');
    }
}; ?>

<div class="mx-auto w-full max-w-7xl space-y-5 p-4 sm:space-y-6 sm:p-6" x-data="{ showFilters: false }">
    <x-ui.page-header
        eyebrow="Financeiro"
        title="Despesas"
        subtitle="Gerencie e anexe os comprovantes e notas fiscais que justificam as transações de débito."
        icon="document-duplicate"
    >
        <x-slot:actions>
            <button
                type="button"
                @click="showFilters = !showFilters"
                :aria-expanded="showFilters.toString()"
                aria-controls="despesas-filtros"
                class="btn btn-outline min-h-12"
                :class="showFilters ? 'btn-active' : ''"
            >
                <x-heroicon-o-funnel class="size-5" aria-hidden="true" />
                <span x-text="showFilters ? 'Ocultar filtros' : 'Filtros'">Filtros</span>
            </button>
        </x-slot:actions>
    </x-ui.page-header>

    <section
        id="despesas-filtros"
        x-show="showFilters"
        x-cloak
        x-transition
        aria-label="Filtros de despesas"
        class="card border border-base-300 bg-base-100"
    >
        <div class="card-body p-4 sm:p-5">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <x-select-associacao
                    label="Associação"
                    wire:model.live="selectedAssociacaoId"
                    :show-all-option="$isAdmin"
                    :disabled="! $isAdmin"
                />

                <x-ui.select label="Ano" wire:model.live="selectedYear">
                    <option value="">Todos os Anos</option>
                    @foreach($availableYears as $y)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endforeach
                </x-ui.select>

                <x-ui.select label="Mês" wire:model.live="selectedMonth" :disabled="! $selectedYear">
                    <option value="">Todos os Meses</option>
                    @foreach($availableMonths as $m)
                        <option value="{{ $m }}">{{ $nomesMeses[$m] ?? $m }}</option>
                    @endforeach
                </x-ui.select>
            </div>
        </div>
    </section>

    <section class="card overflow-hidden border border-base-300 bg-base-100">
        {{-- Mobile: lista em cards --}}
        <div class="divide-y divide-base-300 md:hidden">
            @forelse($transacoes as $t)
                <article wire:key="t-mob-{{ $t->idt_transacao }}" class="space-y-3 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold tabular-nums text-base-content/60">{{ $t->dat_transacao->format('d/m/Y') }}</p>
                            <p class="font-semibold text-base-content break-words">{{ $t->nom_pessoa ?? 'N/A' }}</p>
                            <p class="mt-0.5 text-xs text-base-content/70 break-words">{{ $t->des_transacao }}</p>
                        </div>
                        <span class="shrink-0 font-bold tabular-nums text-error">
                            R$ {{ number_format(abs($t->val_transacao), 2, ',', '.') }}
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        @if($t->despesa)
                            <span class="badge badge-success badge-soft badge-sm gap-1 font-semibold">
                                <x-heroicon-o-check-circle class="size-3.5" aria-hidden="true" /> Anexados
                            </span>
                            @if($t->despesa->arq_despesa_1) <a href="{{ Storage::url($t->despesa->arq_despesa_1) }}" target="_blank" rel="noopener noreferrer" class="badge badge-outline badge-info badge-sm">D1</a> @endif
                            @if($t->despesa->arq_despesa_2) <a href="{{ Storage::url($t->despesa->arq_despesa_2) }}" target="_blank" rel="noopener noreferrer" class="badge badge-outline badge-info badge-sm">D2</a> @endif
                            @if($t->despesa->arq_despesa_3) <a href="{{ Storage::url($t->despesa->arq_despesa_3) }}" target="_blank" rel="noopener noreferrer" class="badge badge-outline badge-info badge-sm">D3</a> @endif
                            @if($t->despesa->arq_pagamento) <a href="{{ Storage::url($t->despesa->arq_pagamento) }}" target="_blank" rel="noopener noreferrer" class="badge badge-outline badge-success badge-sm" title="Comprovante de Pagamento">PAG</a> @endif
                        @elseif(trim((string) $t->nom_pessoa) === 'Pix - Enviado')
                            <span class="badge badge-error badge-soft badge-sm font-semibold">Documento obrigatório</span>
                        @else
                            <span class="badge badge-ghost badge-sm">Pendente</span>
                        @endif
                    </div>

                    <button
                        type="button"
                        wire:click="openModal({{ $t->idt_transacao }})"
                        class="btn btn-outline btn-sm min-h-11 w-full"
                    >
                        <x-heroicon-o-paper-clip class="size-4" aria-hidden="true" />
                        {{ $t->despesa ? 'Atualizar Anexos' : 'Anexar Documentos' }}
                    </button>
                </article>
            @empty
                <div class="px-4 py-12 text-center text-base-content/60">
                    Nenhuma transação de débito encontrada.
                </div>
            @endforelse
        </div>

        {{-- Desktop: tabela --}}
        <div class="hidden overflow-x-auto md:block">
            <table class="table">
                <thead>
                    <tr class="text-xs uppercase tracking-wider text-base-content/60">
                        <th>Data</th>
                        <th>Valor</th>
                        <th>Descrição / Pagador</th>
                        <th>Anexos</th>
                        <th class="text-right">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transacoes as $t)
                        <tr wire:key="t-desk-{{ $t->idt_transacao }}" class="hover:bg-base-200/50">
                            <td class="whitespace-nowrap tabular-nums">{{ $t->dat_transacao->format('d/m/Y') }}</td>
                            <td class="whitespace-nowrap font-semibold tabular-nums text-error">
                                R$ {{ number_format(abs($t->val_transacao), 2, ',', '.') }}
                            </td>
                            <td>
                                <span class="block max-w-xs truncate font-medium text-base-content" title="{{ $t->nom_pessoa }}">{{ $t->nom_pessoa ?? 'N/A' }}</span>
                                <span class="block max-w-xs truncate text-xs text-base-content/70" title="{{ $t->des_transacao }}">{{ $t->des_transacao }}</span>
                            </td>
                            <td>
                                @if($t->despesa)
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="badge badge-success badge-soft badge-sm gap-1 font-semibold">
                                            <x-heroicon-o-check-circle class="size-3.5" aria-hidden="true" /> Anexados
                                        </span>
                                        @if($t->despesa->arq_despesa_1) <a href="{{ Storage::url($t->despesa->arq_despesa_1) }}" target="_blank" rel="noopener noreferrer" class="link link-info text-xs font-medium">D1</a> @endif
                                        @if($t->despesa->arq_despesa_2) <a href="{{ Storage::url($t->despesa->arq_despesa_2) }}" target="_blank" rel="noopener noreferrer" class="link link-info text-xs font-medium">D2</a> @endif
                                        @if($t->despesa->arq_despesa_3) <a href="{{ Storage::url($t->despesa->arq_despesa_3) }}" target="_blank" rel="noopener noreferrer" class="link link-info text-xs font-medium">D3</a> @endif
                                        @if($t->despesa->arq_pagamento) <a href="{{ Storage::url($t->despesa->arq_pagamento) }}" target="_blank" rel="noopener noreferrer" class="link link-success text-xs font-semibold" title="Comprovante de Pagamento">PAG</a> @endif
                                    </div>
                                @elseif(trim((string) $t->nom_pessoa) === 'Pix - Enviado')
                                    <span class="badge badge-error badge-soft badge-sm font-semibold">Documento obrigatório</span>
                                @else
                                    <span class="badge badge-ghost badge-sm">Pendente</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <button
                                    type="button"
                                    wire:click="openModal({{ $t->idt_transacao }})"
                                    class="btn btn-outline btn-sm min-h-10"
                                >
                                    {{ $t->despesa ? 'Atualizar Anexos' : 'Anexar Documentos' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-base-content/60">
                                Nenhuma transação de débito encontrada.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transacoes->hasPages())
            <div class="border-t border-base-300 bg-base-200/40 px-4 py-3 sm:px-6">
                {{ $transacoes->links() }}
            </div>
        @endif
    </section>

    <x-ui.sheet
        name="upload-despesas"
        title="Anexar Documentos da Despesa"
        subtitle="Envie até 3 comprovantes/notas de despesa e o comprovante de pagamento (PDF ou Imagem) para esta transação."
        max-width="lg"
    >
        <form wire:submit="salvar" class="space-y-3">
            <x-ui.input type="file" label="Despesa 1 (Obrigatório para novo anexo)" wire:model="file1" accept=".pdf,.png,.jpg,.jpeg" />
            <x-ui.input type="file" label="Despesa 2 (Opcional)" wire:model="file2" accept=".pdf,.png,.jpg,.jpeg" />
            <x-ui.input type="file" label="Despesa 3 (Opcional)" wire:model="file3" accept=".pdf,.png,.jpg,.jpeg" />
            <x-ui.input type="file" label="Comprovante de Pagamento (Opcional)" wire:model="filePagamento" accept=".pdf,.png,.jpg,.jpeg" />

            <div class="flex flex-wrap items-center justify-end gap-2 pt-3">
                <button wire:click="closeModal" type="button" class="btn btn-ghost min-h-12">
                    Cancelar
                </button>
                <button type="submit" wire:loading.attr="disabled" class="btn btn-primary min-h-12">
                    Salvar Anexos
                </button>
            </div>
        </form>
    </x-ui.sheet>
</div>
