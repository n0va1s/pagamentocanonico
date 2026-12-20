<?php

use App\Exceptions\AutorizacaoAuditoriaException;
use App\Models\Associacao;
use App\Services\AuditoriaService;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Title('Auditoria de Duplicidades')] class extends Component
{
    public ?int $associacaoId = null;

    public bool $semVinculo = false;

    public function mount(): void
    {
        $user = auth()->user();

        if ($user->isAdmin()) {
            $idUrl = request()->query('associacao');
            if ($idUrl !== null && Associacao::whereKey((int) $idUrl)->exists()) {
                $this->associacaoId = (int) $idUrl;
            } else {
                $this->associacaoId = null;
            }
        } else {
            $this->associacaoId = $user->getMembroAssociacaoId();
            if ($this->associacaoId === null) {
                $this->semVinculo = true;
            }
        }
    }

    public function updatedAssociacaoId(): void
    {
        // Admin trocou de associacao no seletor; nada alem de re-render.
    }

    public function corrigirTransacoes(string $chaveGrupo): void
    {
        $this->corrigir('transacao', $chaveGrupo);
    }

    public function corrigirResumos(string $chaveGrupo): void
    {
        $this->corrigir('resumo', $chaveGrupo);
    }

    private function corrigir(string $tipo, string $chaveGrupo): void
    {
        $associacaoId = $this->resolverAssociacaoId();
        if ($associacaoId === null) {
            $this->dispatch('toast', variant: 'error', message: 'Operação não permitida para a associação informada.');

            return;
        }

        $servico = app(AuditoriaService::class);

        try {
            if ($tipo === 'transacao') {
                $servico->corrigirTransacoesDuplicadas($associacaoId, $chaveGrupo, (int) auth()->id());
            } else {
                $servico->corrigirResumosDuplicados($associacaoId, $chaveGrupo, (int) auth()->id());
            }

            $this->dispatch('close-modal', name: '');
            $this->dispatch('toast', variant: 'success', message: 'Duplicidade corrigida com sucesso.');
            $this->dispatch('auditoria-atualizada');
        } catch (AutorizacaoAuditoriaException $e) {
            $this->dispatch('toast', variant: 'error', message: $e->getMessage());
        } catch (Throwable $e) {
            Log::error('Falha ao corrigir duplicidade: '.$e->getMessage());
            $this->dispatch('toast', variant: 'error', message: 'A correção não foi aplicada. Os dados foram mantidos no estado original.');
        }
    }

    private function resolverAssociacaoId(): ?int
    {
        $user = auth()->user();
        if (! $user->isAdmin()) {
            return $user->getMembroAssociacaoId();
        }

        return $this->associacaoId ? (int) $this->associacaoId : null;
    }

    public function with(): array
    {
        $associacaoId = $this->resolverAssociacaoId();

        $vazio = [
            'relatorio' => [
                'ofx_reimportados' => collect(),
                'transacoes_duplicadas' => collect(),
                'resumos_duplicados' => collect(),
                'total_excedente' => 0.0,
            ],
            'temAssociacao' => $associacaoId !== null,
            'associacoes' => auth()->user()->isAdmin()
                ? Associacao::orderBy('nom_associacao')->get()
                : collect(),
        ];

        if ($associacaoId === null) {
            return $vazio;
        }

        $relatorio = app(AuditoriaService::class)->detectar($associacaoId);

        return array_merge($vazio, [
            'relatorio' => $relatorio,
            'temAssociacao' => true,
        ]);
    }
}; ?>

<div class="mx-auto w-full max-w-7xl space-y-5 p-4 sm:space-y-6 sm:p-6" wire:poll.visible.60s>
    <x-ui.page-header
        eyebrow="Financeiro"
        title="Auditoria de Duplicidades"
        subtitle="Detecte e corrija transações, resumos e importações duplicadas que afetam os totais do dashboard."
        icon="shield-exclamation"
    />

    @if($semVinculo)
        <div role="alert" class="alert alert-warning items-start">
            <x-heroicon-o-exclamation-triangle class="size-5 shrink-0 mt-0.5" aria-hidden="true" />
            <span>Seu usuário não está vinculado a uma associação. Procure um administrador.</span>
        </div>
    @else
        @if(auth()->user()->isAdmin())
            <div class="card border border-base-300 bg-base-100">
                <div class="card-body p-4 sm:p-5">
                    <div class="sm:max-w-sm">
                        <x-select-associacao id="associacaoId" label="Associação" wire:model.live="associacaoId" :show-all-option="false" />
                    </div>
                </div>
            </div>
        @endif

        <div wire:loading wire:target="associacaoId, corrigirTransacoes, corrigirResumos" class="flex items-center gap-2 text-sm text-base-content/70">
            <span class="loading loading-spinner loading-sm" aria-hidden="true"></span>
            <span>Carregando auditoria...</span>
        </div>

        <div wire:loading.remove wire:target="associacaoId, corrigirTransacoes, corrigirResumos" class="space-y-5">
            @if(! $temAssociacao)
                <div role="status" class="alert alert-info items-start">
                    <x-heroicon-o-information-circle class="size-5 shrink-0 mt-0.5" aria-hidden="true" />
                    <span>Selecione uma associação para visualizar a auditoria.</span>
                </div>
            @else
                <div class="card border border-base-300 bg-base-100">
                    <div class="card-body p-4 sm:p-6">
                        <p class="text-xs font-bold uppercase tracking-wider text-base-content/60">Valor total excedente estimado</p>
                        <p class="mt-1 text-2xl font-extrabold tabular-nums text-warning sm:text-3xl">
                            R$ {{ number_format($relatorio['total_excedente'], 2, ',', '.') }}
                        </p>
                    </div>
                </div>

                @php
                    $temDuplicidade = $relatorio['transacoes_duplicadas']->isNotEmpty()
                        || $relatorio['resumos_duplicados']->isNotEmpty()
                        || $relatorio['ofx_reimportados']->isNotEmpty();
                @endphp

                @if(! $temDuplicidade)
                    <div role="status" class="alert alert-success items-start">
                        <x-heroicon-o-check-circle class="size-5 shrink-0 mt-0.5" aria-hidden="true" />
                        <div>
                            <p class="font-bold">Nenhuma duplicidade encontrada.</p>
                            <p class="text-sm opacity-90">O valor total excedente estimado é R$ 0,00.</p>
                        </div>
                    </div>
                @else
                    {{-- OFX reimportados --}}
                    @if($relatorio['ofx_reimportados']->isNotEmpty())
                        <section class="card overflow-hidden border border-base-300 bg-base-100">
                            <div class="border-b border-base-300 px-4 py-3.5 sm:px-6">
                                <h2 class="text-base font-bold text-base-content">Importações sinalizadas</h2>
                                <p class="text-xs text-base-content/70">Alertas informativos (não entram no total excedente).</p>
                            </div>

                            <ul class="divide-y divide-base-300 md:hidden">
                                @foreach($relatorio['ofx_reimportados'] as $i => $grupo)
                                    <li wire:key="ofx-mob-{{ $i }}" class="space-y-2 p-4">
                                        <p class="text-sm font-semibold text-base-content">{{ $grupo->motivo }}</p>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach($grupo->registros as $reg)
                                                <span class="badge badge-ghost badge-sm break-all">#{{ $reg->idt_ofx }} ({{ $reg->des_arquivo }})</span>
                                            @endforeach
                                        </div>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="hidden overflow-x-auto md:block">
                                <table class="table">
                                    <thead>
                                        <tr class="text-xs uppercase tracking-wider text-base-content/60">
                                            <th>Motivo</th>
                                            <th>Registros OFX</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($relatorio['ofx_reimportados'] as $i => $grupo)
                                            <tr wire:key="ofx-desk-{{ $i }}">
                                                <td class="font-medium text-base-content">{{ $grupo->motivo }}</td>
                                                <td>
                                                    <div class="flex flex-wrap gap-1.5">
                                                        @foreach($grupo->registros as $reg)
                                                            <span class="badge badge-ghost badge-sm">#{{ $reg->idt_ofx }} ({{ $reg->des_arquivo }})</span>
                                                        @endforeach
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    @endif

                    {{-- Transações duplicadas --}}
                    @if($relatorio['transacoes_duplicadas']->isNotEmpty())
                        <section class="card overflow-hidden border border-base-300 bg-base-100">
                            <div class="border-b border-base-300 px-4 py-3.5 sm:px-6">
                                <h2 class="text-base font-bold text-base-content">Transações duplicadas</h2>
                            </div>

                            <ul class="divide-y divide-base-300 md:hidden">
                                @foreach($relatorio['transacoes_duplicadas'] as $i => $grupo)
                                    <li wire:key="tx-mob-{{ $i }}" class="space-y-3 p-4">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <p class="break-all font-mono text-xs font-bold text-base-content">{{ $grupo->num_transacao }}</p>
                                                <p class="mt-0.5 text-xs text-base-content/70">Conta {{ $grupo->cod_banco }}/{{ $grupo->num_conta }} • {{ $grupo->excedentes }} repetição(ões)</p>
                                            </div>
                                            <span class="shrink-0 text-sm font-bold tabular-nums text-warning">
                                                R$ {{ number_format($grupo->valor_excedente, 2, ',', '.') }}
                                            </span>
                                        </div>
                                        <button
                                            type="button"
                                            x-data
                                            @click="$dispatch('open-modal', { name: 'confirmar-tx-{{ $i }}' })"
                                            class="btn btn-error btn-sm min-h-11 w-full"
                                        >
                                            Corrigir
                                        </button>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="hidden overflow-x-auto md:block">
                                <table class="table">
                                    <thead>
                                        <tr class="text-xs uppercase tracking-wider text-base-content/60">
                                            <th>FITID</th>
                                            <th>Conta</th>
                                            <th>Repetições</th>
                                            <th>Valor excedente</th>
                                            <th class="text-right">Ação</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($relatorio['transacoes_duplicadas'] as $i => $grupo)
                                            <tr wire:key="tx-desk-{{ $i }}">
                                                <td class="font-mono text-xs text-base-content">{{ $grupo->num_transacao }}</td>
                                                <td>{{ $grupo->cod_banco }}/{{ $grupo->num_conta }}</td>
                                                <td class="tabular-nums">{{ $grupo->excedentes }}</td>
                                                <td class="font-semibold tabular-nums text-warning">R$ {{ number_format($grupo->valor_excedente, 2, ',', '.') }}</td>
                                                <td class="text-right">
                                                    <button
                                                        type="button"
                                                        x-data
                                                        @click="$dispatch('open-modal', { name: 'confirmar-tx-{{ $i }}' })"
                                                        class="btn btn-error btn-sm min-h-10"
                                                    >
                                                        Corrigir
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </section>

                        @foreach($relatorio['transacoes_duplicadas'] as $i => $grupo)
                            <x-ui.sheet
                                name="confirmar-tx-{{ $i }}"
                                title="Confirmar correção"
                                max-width="md"
                            >
                                <p class="text-sm text-base-content/80">
                                    Serão removidas {{ $grupo->excedentes }} transação(ões) duplicada(s), mantendo a original. Esta ação não pode ser desfeita.
                                </p>
                                <x-slot:footer>
                                    <button
                                        type="button"
                                        @click="$dispatch('close-modal', { name: 'confirmar-tx-{{ $i }}' })"
                                        class="btn btn-ghost min-h-12"
                                    >
                                        Cancelar
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="corrigirTransacoes('{{ $grupo->chave_grupo }}')"
                                        class="btn btn-error min-h-12"
                                    >
                                        Confirmar
                                    </button>
                                </x-slot:footer>
                            </x-ui.sheet>
                        @endforeach
                    @endif

                    {{-- Resumos duplicados --}}
                    @if($relatorio['resumos_duplicados']->isNotEmpty())
                        <section class="card overflow-hidden border border-base-300 bg-base-100">
                            <div class="border-b border-base-300 px-4 py-3.5 sm:px-6">
                                <h2 class="text-base font-bold text-base-content">Resumos duplicados</h2>
                            </div>

                            <ul class="divide-y divide-base-300 md:hidden">
                                @foreach($relatorio['resumos_duplicados'] as $i => $grupo)
                                    <li wire:key="rs-mob-{{ $i }}" class="space-y-3 p-4">
                                        <div class="flex items-start justify-between gap-3">
                                            <div>
                                                <p class="font-semibold text-base-content">OFX #{{ $grupo->idt_ofx }} • {{ str_pad($grupo->num_mes, 2, '0', STR_PAD_LEFT) }}/{{ $grupo->num_ano }}</p>
                                                <p class="mt-0.5 text-xs text-base-content/70">{{ $grupo->excedentes }} repetição(ões)</p>
                                            </div>
                                            <span class="shrink-0 text-sm font-bold tabular-nums text-warning">
                                                R$ {{ number_format($grupo->valor_excedente, 2, ',', '.') }}
                                            </span>
                                        </div>
                                        <button
                                            type="button"
                                            x-data
                                            @click="$dispatch('open-modal', { name: 'confirmar-rs-{{ $i }}' })"
                                            class="btn btn-error btn-sm min-h-11 w-full"
                                        >
                                            Corrigir
                                        </button>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="hidden overflow-x-auto md:block">
                                <table class="table">
                                    <thead>
                                        <tr class="text-xs uppercase tracking-wider text-base-content/60">
                                            <th>OFX</th>
                                            <th>Período</th>
                                            <th>Repetições</th>
                                            <th>Valor excedente</th>
                                            <th class="text-right">Ação</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($relatorio['resumos_duplicados'] as $i => $grupo)
                                            <tr wire:key="rs-desk-{{ $i }}">
                                                <td class="tabular-nums">#{{ $grupo->idt_ofx }}</td>
                                                <td class="tabular-nums">{{ str_pad($grupo->num_mes, 2, '0', STR_PAD_LEFT) }}/{{ $grupo->num_ano }}</td>
                                                <td class="tabular-nums">{{ $grupo->excedentes }}</td>
                                                <td class="font-semibold tabular-nums text-warning">R$ {{ number_format($grupo->valor_excedente, 2, ',', '.') }}</td>
                                                <td class="text-right">
                                                    <button
                                                        type="button"
                                                        x-data
                                                        @click="$dispatch('open-modal', { name: 'confirmar-rs-{{ $i }}' })"
                                                        class="btn btn-error btn-sm min-h-10"
                                                    >
                                                        Corrigir
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </section>

                        @foreach($relatorio['resumos_duplicados'] as $i => $grupo)
                            <x-ui.sheet
                                name="confirmar-rs-{{ $i }}"
                                title="Confirmar correção"
                                max-width="md"
                            >
                                <p class="text-sm text-base-content/80">
                                    Serão removidos {{ $grupo->excedentes }} resumo(s) duplicado(s), mantendo o original. Esta ação não pode ser desfeita.
                                </p>
                                <x-slot:footer>
                                    <button
                                        type="button"
                                        @click="$dispatch('close-modal', { name: 'confirmar-rs-{{ $i }}' })"
                                        class="btn btn-ghost min-h-12"
                                    >
                                        Cancelar
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="corrigirResumos('{{ $grupo->chave_grupo }}')"
                                        class="btn btn-error min-h-12"
                                    >
                                        Confirmar
                                    </button>
                                </x-slot:footer>
                            </x-ui.sheet>
                        @endforeach
                    @endif
                @endif
            @endif
        </div>
    @endif
</div>
