<?php

use App\Models\Associacao;
use App\Models\Membro;
use App\Services\OfxParserService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new #[Title('Importar Extrato OFX')] class extends Component
{
    use WithFileUploads;

    public $ofx_files = [];

    public $idt_associacao = null;

    public $transacoes = [];

    public $vinculos = []; // key: index, value: idt_membro

    public $processado = false;

    public $tempPaths = [];

    public $originalNames = [];

    public function mount(): void
    {
        if (! auth()->user()->isAdmin()) {
            $this->idt_associacao = auth()->user()->membro?->idt_associacao;
        } else {
            $associacoes = Associacao::orderBy('nom_associacao')->get();
            if ($associacoes->count() === 1) {
                $this->idt_associacao = $associacoes->first()->idt_associacao;
            }
        }
    }

    public function updatedIdtAssociacao(): void
    {
        $this->processado = false;
        $this->transacoes = [];
        $this->vinculos = [];
    }

    public function updatedOfxFiles(): void
    {
        $this->processado = false;
    }

    public function processar(): void
    {
        $this->validate([
            'idt_associacao' => 'required|exists:associacoes,idt_associacao',
            'ofx_files' => 'required|array|min:1',
            'ofx_files.*' => 'file|max:5120', // 5MB
        ], [
            'idt_associacao.required' => 'A associação é obrigatória.',
            'idt_associacao.exists' => 'A associação selecionada é inválida.',
            'ofx_files.required' => 'Selecione pelo menos um arquivo OFX.',
            'ofx_files.array' => 'O formato de arquivos é inválido.',
            'ofx_files.min' => 'Selecione pelo menos um arquivo OFX.',
            'ofx_files.*.file' => 'O arquivo enviado é inválido.',
            'ofx_files.*.max' => 'Cada arquivo OFX deve ter no máximo 5MB.',
        ]);

        $this->transacoes = [];
        $this->vinculos = [];
        $this->tempPaths = [];
        $this->originalNames = [];

        $parser = app(OfxParserService::class);
        $globalIndex = 0;

        foreach ($this->ofx_files as $file) {
            $path = $file->store('temp/ofx', 'local');
            $tempPath = Storage::disk('local')->path($path);
            $originalName = $file->getClientOriginalName();

            $this->tempPaths[] = $tempPath;
            $this->originalNames[] = $originalName;

            $conteudo = file_get_contents($tempPath);

            if (! str_contains($conteudo, 'ENCODING:UTF-8') && ! mb_check_encoding($conteudo, 'UTF-8')) {
                $conteudo = mb_convert_encoding($conteudo, 'UTF-8', 'ISO-8859-1');
            }
            $conteudo = str_replace(["\r\n", "\r"], "\n", $conteudo);

            $blocos = $this->extrairBlocosTransacao($conteudo);

            foreach ($blocos as $bloco) {
                $valor = (float) str_replace(',', '.', $bloco['TRNAMT'] ?? '0');
                if (($bloco['TRNTYPE'] ?? '') !== 'CREDIT' || $valor <= 0) {
                    continue;
                }

                $fitid = trim($bloco['FITID'] ?? '');
                $name = trim($bloco['NAME'] ?? '');

                if ($fitid === '' ||
                    str_contains(strtolower($name), 'saldo anterior') ||
                    str_contains(strtolower($name), 'saldo do dia') ||
                    str_contains(strtolower($name), 'saldo anterior/atual')) {
                    continue;
                }

                $datTransacao = $this->converterDataOfx($bloco['DTPOSTED'] ?? null);
                $memo = $bloco['MEMO'] ?? '';

                $cpf = $parser->extrairCpfDoMemo($memo);
                $nomePagador = $this->limparDescricao($memo);

                $membro = null;
                if ($cpf) {
                    $membro = Membro::withoutGlobalScopes()
                        ->where('idt_associacao', $this->idt_associacao)
                        ->where(function ($query) use ($cpf) {
                            $query->whereRaw("REPLACE(REPLACE(num_cpf_membro, '.', ''), '-', '') = ?", [$cpf]);
                            if (strlen($cpf) === 14 && str_starts_with($cpf, '000')) {
                                $query->orWhereRaw("REPLACE(REPLACE(num_cpf_membro, '.', ''), '-', '') = ?", [substr($cpf, 3)]);
                            }
                        })->first();
                }

                $this->transacoes[] = [
                    'index' => $globalIndex,
                    'date' => $datTransacao,
                    'valor' => $valor,
                    'cpf' => $cpf,
                    'nome_pagador' => $nomePagador,
                    'membro_id' => $membro?->idt_membro ?? null,
                    'membro_nome' => $membro?->nom_membro ?? null,
                    'fitid' => $fitid,
                    'trntype' => $bloco['TRNTYPE'] ?? null,
                    'checknum' => $bloco['CHECKNUM'] ?? null,
                    'name_tag' => $bloco['NAME'] ?? null,
                    'memo' => $memo,
                ];

                $this->vinculos[$globalIndex] = $membro?->idt_membro ?? '';
                $globalIndex++;
            }
        }

        $this->processado = true;
    }

    public function importar()
    {
        $this->validate([
            'idt_associacao' => 'required|exists:associacoes,idt_associacao',
        ], [
            'idt_associacao.required' => 'A associação é obrigatória.',
            'idt_associacao.exists' => 'A associação selecionada é inválida.',
        ]);

        if (! $this->processado || empty($this->tempPaths)) {
            $this->dispatch('toast', variant: 'error', message: 'Nenhum arquivo processado ou arquivo expirado.');

            return;
        }

        try {
            DB::transaction(function () {
                foreach ($this->transacoes as $t) {
                    $idx = $t['index'];
                    $selectedMembroId = $this->vinculos[$idx] ?? null;
                    $extractedCpf = $t['cpf'];

                    if ($selectedMembroId && $extractedCpf) {
                        $membro = Membro::withoutGlobalScopes()->find($selectedMembroId);
                        if ($membro) {
                            $membro->update(['num_cpf_membro' => \App\Services\CpfService::format($extractedCpf)]);
                        }
                    }
                }
            });
        } catch (\Throwable $e) {
            Log::error('Falha ao vincular membros no upload OFX: '.$e->getMessage());
        }

        $parser = app(OfxParserService::class);
        $resultados = [];
        $lastOfxId = null;

        foreach ($this->tempPaths as $idx => $tempPath) {
            $nome = $this->originalNames[$idx];
            try {
                $ofx = $parser->processar($tempPath, $nome, $this->idt_associacao);
                $resultado = ['nome' => $nome] + ($ofx->resultadoImportacao ?? ['status' => 'criado', 'novas' => 0, 'jaExistentes' => 0, 'fitidInvalidos' => 0]);
                $resultados[] = $resultado;
                $lastOfxId = $ofx->idt_ofx;
            } catch (\Throwable $e) {
                Log::error("Falha ao importar {$nome}: ".$e->getMessage());
                $resultados[] = ['nome' => $nome, 'status' => 'erro', 'novas' => 0, 'jaExistentes' => 0, 'fitidInvalidos' => 0];
            } finally {
                if (File::exists($tempPath)) {
                    File::delete($tempPath);
                }
            }
        }

        foreach ($resultados as $r) {
            $nome = $r['nome'];
            $novas = $r['novas'] ?? 0;
            $fitidInvalidos = $r['fitidInvalidos'] ?? 0;

            switch ($r['status']) {
                case 'criado':
                    $this->dispatch('toast', variant: 'success', message: "{$nome}: importado — {$novas} transações adicionadas.");
                    break;
                case 'reconciliado':
                    if ($novas > 0) {
                        $this->dispatch('toast', variant: 'success', message: "{$nome}: {$novas} novo(s) pagamento(s) adicionado(s).");
                    } else {
                        $this->dispatch('toast', variant: 'warning', message: "{$nome}: nenhum pagamento novo. Dados já estavam atualizados.");
                    }
                    break;
                case 'ja_atualizado':
                    $this->dispatch('toast', variant: 'warning', message: "{$nome}: arquivo já importado anteriormente. Nada a atualizar.");
                    break;
                case 'erro':
                    $this->dispatch('toast', variant: 'error', message: "{$nome}: falha ao importar. Os demais arquivos foram processados.");
                    break;
            }

            if ($fitidInvalidos > 0) {
                $this->dispatch('toast', variant: 'warning', message: "{$nome}: {$fitidInvalidos} lançamento(s) ignorado(s) por ausência de identificador (FITID).");
            }
        }

        if ($lastOfxId) {
            return $this->redirectRoute('dashboard', ['ofx' => $lastOfxId], navigate: true);
        }
    }

    private function extrairBlocosTransacao(string $conteudo): array
    {
        $blocos = [];
        $campos = ['TRNTYPE', 'DTPOSTED', 'TRNAMT', 'FITID', 'CHECKNUM', 'NAME', 'MEMO'];

        if (preg_match_all('/<STMTTRN>(.*?)<\/STMTTRN>/s', $conteudo, $matches)) {
            foreach ($matches[1] as $bloco) {
                $transacao = [];
                foreach ($campos as $campo) {
                    if (preg_match("/<{$campo}>([^<\n]+)/i", $bloco, $tagMatches)) {
                        $transacao[$campo] = trim($tagMatches[1]);
                    } else {
                        $transacao[$campo] = null;
                    }
                }
                $blocos[] = $transacao;
            }
        }

        return $blocos;
    }

    private function converterDataOfx(?string $data): ?string
    {
        if (empty($data)) {
            return null;
        }
        $data = preg_replace('/\[.*?\]/', '', $data);
        $dataLimpa = substr($data, 0, 8);
        if (strlen($dataLimpa) === 8 && ctype_digit($dataLimpa)) {
            $ano = substr($dataLimpa, 0, 4);
            $mes = substr($dataLimpa, 4, 2);
            $dia = substr($dataLimpa, 6, 2);
            if (checkdate((int) $mes, (int) $dia, (int) $ano)) {
                return "{$ano}-{$mes}-{$dia}";
            }
        }

        return null;
    }

    private function limparDescricao(?string $descricao): ?string
    {
        if (empty($descricao)) {
            return null;
        }
        $descricao = preg_replace('/\s+/', ' ', trim($descricao));
        $descricao = preg_replace('/^\d{2}\/\d{2}(?:\s+\d{2}:\d{2})?\s+/', '', $descricao);
        $descricao = preg_replace('/^(?:\d|[\.\-\/]){11,18}\s+/', '', $descricao);
        $descricao = preg_replace('/\bAG\s*\d+\s*CC\s*[\d\-]+\b/i', '', $descricao);
        $descricao = preg_replace('/\bPIX\s*-\s*ENVIADO\b/i', '', $descricao);
        $descricao = preg_replace('/\bPIX\s*RECEBIDO\b/i', '', $descricao);
        $descricao = preg_replace('/\bTED\s*-\s*\d+\b/i', '', $descricao);
        $descricao = preg_replace('/\bDOC\s*-\s*\d+\b/i', '', $descricao);

        return trim($descricao) ?: 'Não identificado';
    }

    public function with(): array
    {
        return [
            'associacoes' => Associacao::orderBy('nom_associacao')->get(),
            'membros' => $this->idt_associacao
                ? Membro::withoutGlobalScopes()->where('idt_associacao', $this->idt_associacao)->orderBy('nom_membro')->get()
                : collect(),
        ];
    }
}; ?>

<div class="mx-auto w-full max-w-7xl space-y-5 p-4 sm:space-y-6 sm:p-6">
    <x-ui.page-header
        eyebrow="Financeiro"
        title="Importar Extrato OFX"
        subtitle="Selecione a associação, o arquivo e processe para validar as transações e vínculos com membros."
        icon="arrow-up-tray"
    />

    <div class="card border border-base-300 bg-base-100">
        <div class="card-body p-4 sm:p-6">
            <form wire:submit.prevent="processar" class="space-y-5">
                <div class="grid grid-cols-1 items-start gap-5 md:grid-cols-2">
                    @if(auth()->user()->isAdmin())
                        <x-select-associacao id="idt_associacao" label="Associação" wire:model.live="idt_associacao" :show-all-option="false" required />
                    @else
                        <x-select-associacao id="idt_associacao_disabled" label="Associação" wire:model="idt_associacao" :show-all-option="false" disabled :associacoes="$associacoes->where('idt_associacao', $idt_associacao)" />
                    @endif

                    <fieldset class="fieldset w-full">
                        <label for="ofx_files" class="fieldset-legend text-sm font-medium text-base-content">
                            <span>Selecione os arquivos OFX <span class="text-error" aria-hidden="true">*</span></span>
                        </label>

                        <label
                            for="ofx_files"
                            class="flex min-h-32 w-full cursor-pointer flex-col items-center justify-center rounded-box border-2 border-dashed border-base-300 bg-base-200/60 px-4 py-5 text-center transition hover:border-info hover:bg-base-200 focus-within:ring-2 focus-within:ring-info"
                        >
                            <x-heroicon-o-arrow-up-tray class="mb-2 size-8 text-info" aria-hidden="true" />
                            @if (! empty($ofx_files))
                                <p class="max-w-xs truncate text-sm font-semibold text-base-content">
                                    @if (count($ofx_files) === 1)
                                        {{ $ofx_files[0]->getClientOriginalName() }}
                                    @else
                                        {{ count($ofx_files) }} arquivos selecionados
                                    @endif
                                </p>
                            @else
                                <p class="text-sm font-medium text-base-content">
                                    Clique para escolher os arquivos
                                </p>
                                <p class="mt-1 text-xs text-base-content/60">
                                    Apenas arquivos .ofx (Máx: 5MB cada)
                                </p>
                            @endif
                            <input id="ofx_files" wire:model="ofx_files" type="file" class="sr-only" accept=".ofx" multiple required />
                        </label>

                        @error('ofx_files')
                            <p role="alert" class="label text-xs text-error whitespace-normal">{{ $message }}</p>
                        @enderror
                        @error('ofx_files.*')
                            <p role="alert" class="label text-xs text-error whitespace-normal">{{ $message }}</p>
                        @enderror
                    </fieldset>
                </div>

                <div class="flex flex-col gap-2 pt-2 sm:flex-row sm:items-center">
                    <button type="submit" wire:loading.attr="disabled" class="btn btn-primary min-h-12">
                        <span wire:loading wire:target="processar" class="loading loading-spinner loading-sm" aria-hidden="true"></span>
                        Processar Extrato
                    </button>
                    <a href="{{ route('despesas') }}" wire:navigate class="btn btn-outline min-h-12">
                        <x-heroicon-o-document-duplicate class="size-5" aria-hidden="true" />
                        Anexar Notas
                    </a>
                </div>
            </form>
        </div>
    </div>

    @if($processado)
        <section class="card overflow-hidden border border-base-300 bg-base-100">
            <div class="border-b border-base-300 px-4 py-3.5 sm:px-6">
                <h2 class="text-base font-bold text-base-content">Transações Identificadas</h2>
                <p class="mt-0.5 text-xs text-base-content/70">
                    Caso um pagador não seja identificado automaticamente pelo CPF, selecione o respectivo membro na lista.
                </p>
            </div>

            {{-- Mobile: lista em cards --}}
            <div class="divide-y divide-base-300 md:hidden">
                @forelse($transacoes as $t)
                    <article wire:key="transacao-mob-{{ $t['index'] }}" class="space-y-3 p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold tabular-nums text-base-content/60">
                                    {{ $t['date'] ? \Carbon\Carbon::parse($t['date'])->format('d/m/Y') : '-' }}
                                </p>
                                <p class="mt-0.5 font-mono text-xs text-base-content/80">
                                    {{ $t['cpf'] ? \App\Services\CpfService::format($t['cpf']) : 'CPF não extraído' }}
                                </p>
                            </div>
                            <span class="shrink-0 font-bold tabular-nums text-success">
                                R$ {{ number_format($t['valor'], 2, ',', '.') }}
                            </span>
                        </div>

                        @if($t['membro_id'])
                            <span class="badge badge-success badge-soft font-semibold">
                                {{ $t['membro_nome'] }}
                            </span>
                        @else
                            <x-ui.select
                                wire:model="vinculos.{{ $t['index'] }}"
                                placeholder="Selecione o membro da associação..."
                                aria-label="Associar transação ao membro"
                            >
                                <option value="">-- Não associado --</option>
                                @foreach($membros as $m)
                                    <option value="{{ $m->idt_membro }}">
                                        {{ $m->num_cpf_membro ?: 'Sem CPF' }} - {{ $m->nom_membro }}
                                    </option>
                                @endforeach
                            </x-ui.select>
                        @endif
                    </article>
                @empty
                    <div class="px-4 py-12 text-center text-base-content/60">
                        Nenhum recebimento ou transação de crédito encontrada no extrato.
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
                            <th>CPF da Transação</th>
                            <th>Membro Identificado / Associar a</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transacoes as $t)
                            <tr wire:key="transacao-desk-{{ $t['index'] }}">
                                <td class="whitespace-nowrap font-medium tabular-nums">
                                    {{ $t['date'] ? \Carbon\Carbon::parse($t['date'])->format('d/m/Y') : '-' }}
                                </td>
                                <td class="whitespace-nowrap font-semibold tabular-nums text-success">
                                    R$ {{ number_format($t['valor'], 2, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap font-mono text-xs">
                                    {{ $t['cpf'] ? \App\Services\CpfService::format($t['cpf']) : 'Não extraído' }}
                                </td>
                                <td>
                                    @if($t['membro_id'])
                                        <span class="badge badge-success badge-soft font-semibold">
                                            {{ $t['membro_nome'] }}
                                        </span>
                                    @else
                                        <div class="w-80">
                                            <x-ui.select
                                                wire:model="vinculos.{{ $t['index'] }}"
                                                placeholder="Selecione o membro da associação..."
                                                aria-label="Associar transação ao membro"
                                            >
                                                <option value="">-- Não associado --</option>
                                                @foreach($membros as $m)
                                                    <option value="{{ $m->idt_membro }}">
                                                        {{ $m->num_cpf_membro ?: 'Sem CPF' }} - {{ $m->nom_membro }}
                                                    </option>
                                                @endforeach
                                            </x-ui.select>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-12 text-center text-base-content/60">
                                    Nenhum recebimento ou transação de crédito encontrada no extrato.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(count($transacoes) > 0)
                <div class="flex flex-col gap-2 border-t border-base-300 bg-base-200/40 px-4 py-4 sm:flex-row sm:items-center sm:justify-end sm:px-6">
                    <a href="{{ route('dashboard') }}" wire:navigate class="btn btn-ghost min-h-12">
                        Cancelar
                    </a>
                    <button type="button" wire:click="importar" wire:loading.attr="disabled" class="btn btn-primary min-h-12">
                        <span wire:loading wire:target="importar" class="loading loading-spinner loading-sm" aria-hidden="true"></span>
                        Confirmar Importação
                    </button>
                </div>
            @endif
        </section>
    @endif
</div>
