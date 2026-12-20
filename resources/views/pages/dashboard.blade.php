<?php

use App\Enums\Perfil;
use App\Models\Associacao;
use App\Models\Contato;
use App\Models\Membro;
use App\Models\MensagemEnvio;
use App\Models\Ofx;
use App\Models\Resumo;
use App\Models\Transacao;
use App\Services\PhoneService;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Title('Painel')] class extends Component
{
    use WithPagination;

    public ?int $selectedImportId = null;

    public $selectedAssociacaoId = null;

    public ?int $selectedYear = null;

    public ?int $selectedMonth = null;

    // Busca, filtros e paginação da tabela de pagadores
    public string $buscaPagador = '';

    public string $filtroSituacao = 'todos';

    public string $ordenacao = 'situacao';

    // Detalhes mensais do pagador (sheet)
    public ?array $pagadorDetalhe = null;

    // Member contact properties
    public string $contactName = '';

    public string $contactEmail = '';

    public string $contactMessage = '';

    public ?int $contactAssociacaoId = null;

    // Modal de visualização da foto do portão
    public ?string $fotoModalUrl = null;

    public ?string $fotoModalNome = null;

    public ?string $fotoModalMapa = null;

    public function mount(): void
    {
        $user = auth()->user();
        if (! $user->isAdmin() && ! $user->isDiretor()) {
            $membro = $user->membro;
            if ($membro) {
                $this->contactName = $membro->nom_membro;
                $this->contactEmail = $membro->eml_membro;
                $this->contactAssociacaoId = $membro->idt_associacao;
            } else {
                $this->contactName = $user->name;
                $this->contactEmail = $user->email;
                $this->contactAssociacaoId = $user->membro?->idt_associacao;
            }
        } else {
            $importId = request()->query('import') ?? request()->query('ofx');
            if ($importId) {
                $this->selectedImportId = (int) $importId;
            } else {
                $latest = Ofx::withoutGlobalScope('associacao')->latest()->first();
                $this->selectedImportId = $latest ? $latest->idt_ofx : null;
            }

            if (! $user->isAdmin()) {
                $this->selectedAssociacaoId = $user->membro?->idt_associacao;
            }
        }
    }

    public function updatedSelectedImportId(): void
    {
        $this->redirect(route('dashboard', ['import' => $this->selectedImportId]), navigate: true);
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

    public function updatedBuscaPagador(): void
    {
        $this->resetPage();
    }

    public function updatedFiltroSituacao(): void
    {
        $this->resetPage();
    }

    public function updatedOrdenacao(): void
    {
        $this->resetPage();
    }

    public function abrirDetalhesPagador(string $chave): void
    {
        $user = auth()->user();
        if (! $user->isAdmin() && ! $user->isDiretor()) {
            return;
        }

        $ano = (int) ($this->selectedYear ?: date('Y'));
        $associacaoFiltro = $user->isAdmin() ? $this->selectedAssociacaoId : $user->getMembroAssociacaoId();

        $nomesMeses = [
            1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
            5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
            9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
        ];

        $resumosQuery = Resumo::withoutGlobalScope('associacao')->where('num_ano', $ano);
        if ($associacaoFiltro) {
            $resumosQuery->whereHas('ofx', function ($q) use ($associacaoFiltro) {
                $q->withoutGlobalScope('associacao')->where('idt_associacao', $associacaoFiltro);
            });
        }

        $mensagensEnviadas = [];

        if ($chave === 'avulso') {
            $resumos = $resumosQuery->whereNull('idt_membro')->get();
            $nome = 'Transações Avulsas / Não Identificadas';
            $situacao = 'Não identificado';
            $membroId = null;
            $isAprovado = false;
            $isMember = false;
            $urlMapa = null;
            $urlFotoPortao = null;
        } elseif (str_starts_with($chave, 'membro-')) {
            $membroId = (int) substr($chave, 7);
            $membroQuery = Membro::withoutGlobalScope('associacao')->with('associacao')->where('idt_membro', $membroId);
            if (! $user->isAdmin()) {
                $associacaoId = $user->getMembroAssociacaoId();
                if ($associacaoId === null) {
                    return;
                }
                $membroQuery->where('idt_associacao', $associacaoId);
            }
            $membro = $membroQuery->first();

            if (! $membro && ! $user->isAdmin()) {
                return;
            }

            $resumos = $resumosQuery->where('idt_membro', $membroId)->get();
            $isAprovado = (bool) $membro?->ind_aprovado;
            $isMember = true;
            $urlMapa = $isAprovado ? $membro?->urlMapa() : null;
            $urlFotoPortao = $isAprovado ? $membro?->urlFotoPortao() : null;

            if (! $membro) {
                $nome = 'Membro Excluído (Inativo)';
                $situacao = 'Inativo';
            } elseif (! $membro->ind_aprovado) {
                $nome = $membro->nom_membro.' (Inativo)';
                $situacao = 'Inativo';
            } else {
                $nome = $membro->nom_membro;
                $situacao = $this->calcularSituacaoMembro($membro, $resumos, $ano);
            }

            if ($membro) {
                $telefoneLimpo = PhoneService::clean($membro->tel_membro);
                $mensagensEnviadas = MensagemEnvio::with('mensagem')
                    ->where('ind_enviado', true)
                    ->whereHas('mensagem', function ($q) use ($membro) {
                        $q->where('idt_associacao', $membro->idt_associacao);
                    })
                    ->where(function ($q) use ($membro, $telefoneLimpo) {
                        $q->where('nom_destinatario', $membro->nom_membro);
                        if ($telefoneLimpo) {
                            $q->orWhere('tel_destinatario', $telefoneLimpo);
                        }
                    })
                    ->orderByDesc('dat_envio')
                    ->orderByDesc('idt_mensagem_envio')
                    ->get()
                    ->map(fn (MensagemEnvio $envio) => [
                        'id' => $envio->idt_mensagem_envio,
                        'mensagem_id' => $envio->idt_mensagem,
                        'titulo' => $envio->mensagem?->nom_campanha ?? 'Mensagem sem título',
                        'data' => $envio->dat_envio?->format('d/m/Y H:i') ?? $envio->updated_at?->format('d/m/Y H:i') ?? '—',
                    ])
                    ->values()
                    ->all();
            }
        } else {
            return;
        }

        $meses = [];
        $total = 0.0;
        $mesesPagos = 0;

        for ($m = 1; $m <= 12; $m++) {
            $valor = (float) $resumos->where('num_mes', $m)->sum('val_total');
            $pago = $valor > 0;
            if ($pago) {
                $mesesPagos++;
            }
            $total += $valor;
            $meses[] = [
                'num_mes' => $m,
                'nome' => $nomesMeses[$m],
                'sigla' => substr($nomesMeses[$m], 0, 3),
                'value' => $valor,
                'has_payment' => $pago,
            ];
        }

        $this->pagadorDetalhe = [
            'chave' => $chave,
            'nome' => $nome,
            'ano' => $ano,
            'situacao' => $situacao,
            'total' => $total,
            'meses_pagos' => $mesesPagos,
            'membro_id' => $membroId,
            'is_member' => $isMember,
            'is_aprovado' => $isAprovado,
            'url_mapa' => $urlMapa,
            'url_foto_portao' => $urlFotoPortao,
            'meses' => $meses,
            'mensagens_enviadas' => $mensagensEnviadas,
        ];

        $this->dispatch('open-modal', name: 'pagador-detalhe-modal');
    }

    private function obterTaxaVigente(?Associacao $associacao, array &$cache): mixed
    {
        if (! $associacao) {
            return null;
        }

        $assocId = $associacao->idt_associacao;
        if (! array_key_exists($assocId, $cache)) {
            $cache[$assocId] = $associacao->getTaxaVigenteEm();
        }

        return $cache[$assocId];
    }

    private function calcularSituacaoMembro(Membro $membro, $resumosMembro, int $selectedYear, array &$taxasCache = []): string
    {
        $isHonorario = $membro->tip_associado === Perfil::HONORARIO || $membro->tip_associado?->value === 'honorario';
        if ($isHonorario) {
            return 'Isento';
        }

        $taxaVigente = $this->obterTaxaVigente($membro->associacao, $taxasCache);
        $valTaxa = (float) ($taxaVigente?->val_taxa ?? 0);
        $valAnual = (float) ($taxaVigente?->val_anual ?? 0);
        $totalPago = (float) $resumosMembro->sum('val_total');

        if ($valAnual > 0 && $totalPago >= $valAnual) {
            return 'Adimplente';
        }

        $currentYear = (int) date('Y');
        $currentMonth = (int) date('n');
        $monthsToConsider = $selectedYear === $currentYear ? $currentMonth : 12;

        $dataAdesao = $membro->dat_adesao ? Carbon::parse($membro->dat_adesao) : $membro->created_at;
        $dataInicioAssoc = $membro->associacao?->dat_inicio_cobranca
            ? Carbon::parse($membro->associacao->dat_inicio_cobranca)
            : Carbon::create(2025, 1, 1);

        $dataInicioObrigacao = ($dataAdesao && $dataAdesao->greaterThan($dataInicioAssoc))
            ? $dataAdesao
            : $dataInicioAssoc;

        $startYear = (int) $dataInicioObrigacao->format('Y');
        $startMonth = (int) $dataInicioObrigacao->format('n');

        $mesesDevidos = 0;
        if ($selectedYear >= $startYear) {
            for ($m = 1; $m <= $monthsToConsider; $m++) {
                if ($startYear < $selectedYear || ($startYear === $selectedYear && $startMonth <= $m)) {
                    $mesesDevidos++;
                }
            }
        }

        $valorEsperado = $mesesDevidos * $valTaxa;

        if ($valTaxa > 0) {
            return $totalPago >= $valorEsperado ? 'Adimplente' : 'Inadimplente';
        }

        return $totalPago > 0 ? 'Adimplente' : 'Inadimplente';
    }

    public function abrirFotoPortao(int $membroId): void
    {
        $user = auth()->user();

        $query = Membro::withoutGlobalScope('associacao')
            ->where('idt_membro', $membroId)
            ->where('ind_aprovado', true);

        if ($user->isDiretor()) {
            $associacaoId = $user->getMembroAssociacaoId();
            if ($associacaoId === null) {
                return;
            }
            $query->where('idt_associacao', $associacaoId);
        } elseif (! $user->isAdmin()) {
            $query->where('idt_membro', $user->idt_membro);
        }

        $membro = $query->first();

        if (! $membro || ! $membro->urlFotoPortao()) {
            return;
        }

        $this->fotoModalUrl = $membro->urlFotoPortao();
        $this->fotoModalNome = $membro->nom_membro;
        $this->fotoModalMapa = $membro->urlMapa();
        $this->dispatch('open-modal', name: 'foto-portao-modal');
    }

    public function submitContact(): void
    {
        $membro = auth()->user()->membro;
        $this->contactAssociacaoId = auth()->user()->membro?->idt_associacao;
        $rules = [
            'contactName' => 'required|string|max:100',
            'contactEmail' => 'required|email|max:100',
            'contactMessage' => 'required|string|max:1000',
        ];
        if (! $membro) {
            $rules['contactAssociacaoId'] = 'nullable';
        }
        $this->validate($rules);

        Contato::create([
            'nome' => $this->contactName,
            'email' => $this->contactEmail,
            'mensagem' => $this->contactMessage,
            'idt_associacao' => $membro ? $membro->idt_associacao : $this->contactAssociacaoId,
        ]);

        $botToken = config('services.telegram.bot_token', '');
        $chatId = config('services.telegram.contact_chat_id') ?: env('TELEGRAM_CONTACT_CHAT_ID', '');
        $enviouTelegram = false;
        if (filled($botToken) && filled($chatId)) {
            $texto = "📩 <b>Nova Mensagem de Contato</b>\n".
                     "👤 <b>Nome:</b> {$this->contactName}\n".
                     "✉️ <b>E-mail:</b> {$this->contactEmail}\n".
                     "💬 <b>Mensagem:</b>\n{$this->contactMessage}";
            try {
                $response = Http::post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $texto,
                    'parse_mode' => 'HTML',
                ]);
                $enviouTelegram = $response->successful();
            } catch (Exception $e) {
                // ignore
            }
        }
        if ($enviouTelegram) {
            $this->dispatch('toast', variant: 'success', message: 'Mensagem enviada com sucesso!');
        } else {
            $this->dispatch('toast', variant: 'warning', message: 'Mensagem registrada. (Falha temporária ao enviar ao Telegram)');
        }
        $this->reset(['contactMessage']);
    }

    public function atualizarPagamentos(): void
    {
        $user = auth()->user();
        if (! $user->isAdmin() && ! $user->isDiretor()) {
            $this->dispatch('toast', variant: 'error', message: 'Sem permissão.');

            return;
        }

        $associacaoId = $this->selectedAssociacaoId;
        $membrosQuery = Membro::query();
        if ($associacaoId) {
            $membrosQuery->where('idt_associacao', $associacaoId);
        }
        $membros = $membrosQuery->get();

        $totalResumosAfetados = 0;
        $totalTransacoesAfetadas = 0;

        DB::beginTransaction();
        try {
            foreach ($membros as $membro) {
                $membroCpf = $membro->num_cpf_membro ? preg_replace('/\D/', '', $membro->num_cpf_membro) : null;

                if (! $membroCpf) {
                    continue; // Pula membros sem CPF, já que a busca é estrita
                }

                $transacoesQuery = Transacao::withoutGlobalScope('associacao')
                    ->whereNull('idt_membro')
                    ->when($membro->idt_associacao, function ($q) use ($membro) {
                        $q->whereHas('ofx', function ($ofxQ) use ($membro) {
                            $ofxQ->withoutGlobalScope('associacao')->where('idt_associacao', $membro->idt_associacao);
                        });
                    })
                    ->where(function ($query) use ($membroCpf) {
                        $query->whereRaw("REPLACE(REPLACE(num_cpf_pagador, '.', ''), '-', '') = ?", [$membroCpf]);
                        $query->orWhereRaw("REPLACE(REPLACE(num_cpf_pagador, '.', ''), '-', '') LIKE ?", ['%'.$membroCpf]);
                    });

                $transacoes = $transacoesQuery->get();
                $afetadosTransacao = $transacoesQuery->update([
                    'idt_membro' => $membro->idt_membro,
                ]);

                $totalTransacoesAfetadas += $afetadosTransacao;

                $idtResumos = $transacoes->pluck('idt_resumo')->filter()->unique();
                if ($idtResumos->isNotEmpty()) {
                    $afetadosResumo = Resumo::withoutGlobalScope('associacao')
                        ->whereIn('idt_resumo', $idtResumos)
                        ->update(['idt_membro' => $membro->idt_membro]);

                    $totalResumosAfetados += $afetadosResumo;
                }
            }

            DB::commit();
            $this->dispatch('toast', variant: 'success', message: "Atualização concluída: {$totalTransacoesAfetadas} transações vinculadas.");
        } catch (Exception $e) {
            DB::rollBack();
            $this->dispatch('toast', variant: 'error', message: 'Erro ao atualizar pagamentos: '.$e->getMessage());
        }
    }

    public function with(): array
    {
        $user = auth()->user();

        if (! $user->isAdmin() && ! $user->isDiretor()) {
            $membro = $user->membro;
            $resumosPendentes = collect();
            $resumosRegularizados = collect();
            if ($membro) {
                $todosResumos = Resumo::where('idt_membro', $membro->idt_membro)
                    ->orderByDesc('num_ano')
                    ->orderByDesc('num_mes')
                    ->get();

                $resumosPendentes = $todosResumos->where('ind_pago', false);
                $resumosRegularizados = $todosResumos->where('ind_pago', true);
            }

            return [
                'isMembroDashboard' => true,
                'membro' => $membro,
                'todosResumos' => $todosResumos ?? collect(),
                'resumosPendentes' => $resumosPendentes,
                'resumosRegularizados' => $resumosRegularizados,
                'associacoes' => Associacao::orderBy('nom_associacao')->get(),
            ];
        }

        $isAdmin = $user->isAdmin();
        $isManager = $isAdmin || $user->isDiretor();
        $isAdminDashboard = $isAdmin && ! $user->isDiretor();

        if (! $isAdmin) {
            $this->selectedAssociacaoId = $user->membro?->idt_associacao;
        }

        // Anos disponíveis baseados em transações
        $yearsQuery = Transacao::query();
        if ($this->selectedAssociacaoId) {
            $yearsQuery->whereHas('ofx', function ($q) {
                $q->withoutGlobalScope('associacao')->where('idt_associacao', $this->selectedAssociacaoId);
            });
        } else {
            $yearsQuery->whereHas('ofx', function ($q) {
                $q->withoutGlobalScope('associacao');
            });
        }

        $years = $yearsQuery->selectRaw('YEAR(dat_transacao) as year')
            ->distinct()
            ->whereNotNull('dat_transacao')
            ->pluck('year')
            ->map(fn ($y) => (int) $y)
            ->sortDesc()
            ->values();

        if ($years->isEmpty()) {
            $years = collect([(int) date('Y')]);
        }

        if (! $this->selectedYear || ! $years->contains($this->selectedYear)) {
            $this->selectedYear = $years->first();
        }
        $selectedYear = $this->selectedYear;

        // Meses disponíveis com transações no ano selecionado
        $monthsQuery = Transacao::query();
        if ($this->selectedAssociacaoId) {
            $monthsQuery->whereHas('ofx', function ($q) {
                $q->withoutGlobalScope('associacao')->where('idt_associacao', $this->selectedAssociacaoId);
            });
        } else {
            $monthsQuery->whereHas('ofx', function ($q) {
                $q->withoutGlobalScope('associacao');
            });
        }
        $availableMonths = $monthsQuery->whereYear('dat_transacao', $selectedYear)
            ->selectRaw('MONTH(dat_transacao) as month')
            ->distinct()
            ->whereNotNull('dat_transacao')
            ->pluck('month')
            ->map(fn ($m) => (int) $m)
            ->sort()
            ->values();

        if ($this->selectedMonth && ! $availableMonths->contains($this->selectedMonth)) {
            $this->selectedMonth = null;
        }
        $selectedMonth = $this->selectedMonth;

        // 1. Transações para Total Recebido, Total Pago (Despesas) e Não Identificado
        $transacoesQuery = Transacao::query();
        if ($this->selectedAssociacaoId) {
            $transacoesQuery->whereHas('ofx', function ($q) {
                $q->withoutGlobalScope('associacao')->where('idt_associacao', $this->selectedAssociacaoId);
            });
        } else {
            $transacoesQuery->whereHas('ofx', function ($q) {
                $q->withoutGlobalScope('associacao');
            });
        }
        $transacoesQuery->whereYear('dat_transacao', $selectedYear);
        if ($selectedMonth) {
            $transacoesQuery->whereMonth('dat_transacao', $selectedMonth);
        }

        $cloneCreditos = clone $transacoesQuery;
        $cloneDebitos = clone $transacoesQuery;
        $cloneNaoIdentificados = clone $transacoesQuery;

        $totalRecebido = (float) $cloneCreditos->where('tip_transacao', 'CREDIT')->where('ind_computa_receita', true)->sum('val_transacao');
        $totalPagoDespesas = abs((float) $cloneDebitos->where('tip_transacao', 'DEBIT')->where('ind_computa_despesa', true)->sum('val_transacao'));
        $totalNaoIdentificado = (float) $cloneNaoIdentificados->where('tip_transacao', 'CREDIT')->where('ind_computa_receita', true)->whereNull('idt_membro')->sum('val_transacao');

        // A tabela de acompanhamento mensal (abaixo) usa os resumos (Resumo), que já são
        // gerados somente com transações computáveis na importação (FEAT-002), portanto não
        // precisa de filtro adicional aqui.

        // 2. Membros e Adimplência / Inadimplência no Ano
        $membrosQuery = Membro::withoutGlobalScope('associacao')->with('associacao')->where('ind_aprovado', true);
        if ($this->selectedAssociacaoId) {
            $membrosQuery->where('idt_associacao', $this->selectedAssociacaoId);
        }
        $membrosAtivos = $membrosQuery->get();
        $totalMembrosAtivos = $membrosAtivos->count();

        $resumosAno = Resumo::withoutGlobalScope('associacao')->where('num_ano', $selectedYear);
        if ($this->selectedAssociacaoId) {
            $resumosAno->whereHas('ofx', function ($q) {
                $q->withoutGlobalScope('associacao')->where('idt_associacao', $this->selectedAssociacaoId);
            });
        }
        $resumosAnoCollection = $resumosAno->get();
        $pagosPorMembro = $resumosAnoCollection->where('ind_pago', true)->groupBy('idt_membro');

        $currentYear = (int) date('Y');
        $currentMonth = (int) date('n');
        $isCurrentYear = $selectedYear === $currentYear;
        $monthsToConsider = $isCurrentYear ? $currentMonth : 12;

        $totalAdimplentes = 0;
        $totalInadimplentes = 0;
        $totalIsentos = 0;
        $taxasPorAssociacao = [];

        foreach ($membrosAtivos as $membro) {
            $isHonorario = $membro->tip_associado === Perfil::HONORARIO || $membro->tip_associado?->value === 'honorario';
            if ($isHonorario) {
                $totalIsentos++;

                continue;
            }

            $taxaVigente = $this->obterTaxaVigente($membro->associacao, $taxasPorAssociacao);
            $valTaxa = (float) ($taxaVigente?->val_taxa ?? 0);
            $valAnual = (float) ($taxaVigente?->val_anual ?? 0);

            $pagos = $pagosPorMembro->get($membro->idt_membro, collect());
            $totalPagoAno = (float) $pagos->sum('val_total');

            if ($valAnual > 0 && $totalPagoAno >= $valAnual) {
                $totalAdimplentes++;

                continue;
            }

            $dataAdesao = $membro->dat_adesao ? Carbon::parse($membro->dat_adesao) : $membro->created_at;
            $dataInicioAssoc = $membro->associacao?->dat_inicio_cobranca
                ? Carbon::parse($membro->associacao->dat_inicio_cobranca)
                : Carbon::create(2025, 1, 1);

            $dataInicioObrigacao = ($dataAdesao && $dataAdesao->greaterThan($dataInicioAssoc))
                ? $dataAdesao
                : $dataInicioAssoc;

            $startYear = (int) $dataInicioObrigacao->format('Y');
            $startMonth = (int) $dataInicioObrigacao->format('n');

            $mesesDevidos = 0;
            if ($selectedYear >= $startYear) {
                for ($m = 1; $m <= $monthsToConsider; $m++) {
                    if ($startYear < $selectedYear || ($startYear === $selectedYear && $startMonth <= $m)) {
                        $mesesDevidos++;
                    }
                }
            }

            $valorEsperado = $mesesDevidos * $valTaxa;

            if ($valTaxa > 0) {
                if ($totalPagoAno >= $valorEsperado) {
                    $totalAdimplentes++;
                } else {
                    $totalInadimplentes++;
                }
            } else {
                $totalPagoAno > 0 ? $totalAdimplentes++ : $totalInadimplentes++;
            }
        }

        // 3. Acompanhamento Mensal por Pagador (totais globais + lista paginada)
        $dadosDashboard = [];
        $mesesDisponiveis = collect();
        $totaisPorMes = [];

        $nomesMeses = [
            1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
            5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
            9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro',
        ];

        for ($m = 1; $m <= 12; $m++) {
            $mesesDisponiveis->push((object) [
                'num_ano' => $selectedYear,
                'num_mes' => $m,
                'nom_mes' => substr($nomesMeses[$m], 0, 3),
                'nom_completo' => $nomesMeses[$m],
                'letra' => mb_substr($nomesMeses[$m], 0, 1),
            ]);
            $totaisPorMes[$selectedYear.'-'.$m] = ['total' => 0, 'identificado' => 0];
        }

        // Transações Avulsas / Não Identificadas
        $resumosAvulsos = $resumosAnoCollection->whereNull('idt_membro');
        if ($resumosAvulsos->isNotEmpty()) {
            $linha = [
                'chave' => 'avulso',
                'nome' => 'Transações Avulsas / Não Identificadas',
                'membro_id' => null,
                'is_member' => false,
                'is_aprovado' => false,
                'url_mapa' => null,
                'url_foto_portao' => null,
                'meses' => [],
                'meses_pagos' => 0,
                'total' => 0,
                'situacao' => 'Adimplente',
            ];
            foreach ($mesesDisponiveis as $mesRef) {
                $valor = (float) $resumosAvulsos->where('num_mes', $mesRef->num_mes)->sum('val_total');
                $pago = $valor > 0;
                if ($pago) {
                    $linha['meses_pagos']++;
                }
                $linha['meses'][] = [
                    'key' => $mesRef->num_ano.'-'.$mesRef->num_mes,
                    'value' => $valor,
                    'has_payment' => $pago,
                ];
                $linha['total'] += $valor;
                $totaisPorMes[$mesRef->num_ano.'-'.$mesRef->num_mes]['total'] += $valor;
            }
            $dadosDashboard[] = $linha;
        }

        foreach ($membrosAtivos as $membro) {
            $membroId = $membro->idt_membro;
            $resumosMembro = $resumosAnoCollection->where('idt_membro', $membroId);

            $linha = [
                'chave' => 'membro-'.$membroId,
                'nome' => $membro->nom_membro,
                'membro_id' => $membroId,
                'is_member' => true,
                'is_aprovado' => true,
                'url_mapa' => $membro->urlMapa(),
                'url_foto_portao' => $membro->urlFotoPortao(),
                'meses' => [],
                'meses_pagos' => 0,
                'total' => 0,
                'situacao' => 'Adimplente',
            ];

            foreach ($mesesDisponiveis as $mesRef) {
                $m = $mesRef->num_mes;
                $valor = (float) $resumosMembro->where('num_mes', $m)->sum('val_total');
                $pago = $valor > 0;
                if ($pago) {
                    $linha['meses_pagos']++;
                }

                $linha['meses'][] = [
                    'key' => $mesRef->num_ano.'-'.$mesRef->num_mes,
                    'value' => $valor,
                    'has_payment' => $pago,
                ];
                $linha['total'] += $valor;

                $totaisPorMes[$mesRef->num_ano.'-'.$mesRef->num_mes]['total'] += $valor;
                $totaisPorMes[$mesRef->num_ano.'-'.$mesRef->num_mes]['identificado'] += $valor;
            }

            $linha['situacao'] = $this->calcularSituacaoMembro($membro, $resumosMembro, $selectedYear, $taxasPorAssociacao);

            $dadosDashboard[] = $linha;
        }

        $membrosIdsAtivos = $membrosAtivos->pluck('idt_membro')->toArray();
        $resumosInativos = $resumosAnoCollection->whereNotNull('idt_membro')->whereNotIn('idt_membro', $membrosIdsAtivos)->groupBy('idt_membro');
        foreach ($resumosInativos as $membroId => $resumosMembro) {
            $membroInativo = Membro::withoutGlobalScope('associacao')->find($membroId);
            $aprovadoInativo = (bool) $membroInativo?->ind_aprovado;
            $linha = [
                'chave' => 'membro-'.$membroId,
                'nome' => ($membroInativo ? $membroInativo->nom_membro : 'Membro Excluído').' (Inativo)',
                'membro_id' => $membroId,
                'is_member' => true,
                'is_aprovado' => $aprovadoInativo,
                'url_mapa' => $aprovadoInativo ? $membroInativo->urlMapa() : null,
                'url_foto_portao' => $aprovadoInativo ? $membroInativo->urlFotoPortao() : null,
                'meses' => [],
                'meses_pagos' => 0,
                'total' => 0,
                'situacao' => 'Inativo',
            ];
            foreach ($mesesDisponiveis as $mesRef) {
                $m = $mesRef->num_mes;
                $valor = (float) $resumosMembro->where('num_mes', $m)->sum('val_total');
                $pago = $valor > 0;
                if ($pago) {
                    $linha['meses_pagos']++;
                }
                $linha['meses'][] = [
                    'key' => $mesRef->num_ano.'-'.$mesRef->num_mes,
                    'value' => $valor,
                    'has_payment' => $pago,
                ];
                $linha['total'] += $valor;
                $totaisPorMes[$mesRef->num_ano.'-'.$mesRef->num_mes]['total'] += $valor;
                $totaisPorMes[$mesRef->num_ano.'-'.$mesRef->num_mes]['identificado'] += $valor;
            }
            $dadosDashboard[] = $linha;
        }

        // Contadores de situação sobre TODO o conjunto do ano
        $colecaoCompleta = collect($dadosDashboard);
        $contadoresSituacao = [
            'todos' => $colecaoCompleta->count(),
            'inadimplente' => $colecaoCompleta->where('is_member', true)->where('situacao', 'Inadimplente')->count(),
            'adimplente' => $colecaoCompleta->where('is_member', true)->where('situacao', 'Adimplente')->count(),
            'isento' => $colecaoCompleta->where('is_member', true)->where('situacao', 'Isento')->count(),
            'inativo' => $colecaoCompleta->where('situacao', 'Inativo')->count(),
            'nao_identificado' => $colecaoCompleta->where('is_member', false)->count(),
        ];

        // Filtro por situação
        $colecaoFiltrada = match ($this->filtroSituacao) {
            'inadimplente' => $colecaoCompleta->where('is_member', true)->where('situacao', 'Inadimplente'),
            'adimplente' => $colecaoCompleta->where('is_member', true)->where('situacao', 'Adimplente'),
            'isento' => $colecaoCompleta->where('is_member', true)->where('situacao', 'Isento'),
            'inativo' => $colecaoCompleta->where('situacao', 'Inativo'),
            'nao_identificado' => $colecaoCompleta->where('is_member', false),
            default => $colecaoCompleta,
        };

        // Busca por nome
        $termoBusca = trim($this->buscaPagador);
        if ($termoBusca !== '') {
            $termoLower = Str::lower($termoBusca);
            $colecaoFiltrada = $colecaoFiltrada->filter(
                fn (array $row) => str_contains(Str::lower($row['nome']), $termoLower)
            );
        }

        // Ordenação
        $prioridadeSituacao = function (array $row): int {
            if (! $row['is_member']) {
                return 1;
            }

            return match ($row['situacao']) {
                'Inadimplente' => 0,
                'Adimplente' => 2,
                'Isento' => 3,
                'Inativo' => 4,
                default => 5,
            };
        };

        $colecaoOrdenada = match ($this->ordenacao) {
            'nome' => $colecaoFiltrada->sortBy(fn (array $row) => Str::lower($row['nome'])),
            'total_desc' => $colecaoFiltrada->sortBy([
                ['total', 'desc'],
                fn (array $a, array $b) => strcmp(Str::lower($a['nome']), Str::lower($b['nome'])),
            ]),
            'total_asc' => $colecaoFiltrada->sortBy([
                ['total', 'asc'],
                fn (array $a, array $b) => strcmp(Str::lower($a['nome']), Str::lower($b['nome'])),
            ]),
            default => $colecaoFiltrada->sortBy(
                fn (array $row) => sprintf('%d-%s', $prioridadeSituacao($row), Str::lower($row['nome']))
            ),
        };

        $porPagina = 20;
        $totalFiltrados = $colecaoOrdenada->count();
        $paginaAtual = max(1, (int) $this->getPage());
        $ultimaPagina = max(1, (int) ceil($totalFiltrados / $porPagina));
        if ($paginaAtual > $ultimaPagina) {
            $paginaAtual = $ultimaPagina;
            $this->setPage($paginaAtual);
        }

        $pagadoresPaginados = new LengthAwarePaginator(
            $colecaoOrdenada->forPage($paginaAtual, $porPagina)->values(),
            $totalFiltrados,
            $porPagina,
            $paginaAtual,
            ['path' => request()->url(), 'pageName' => 'page']
        );

        // Indicador de duplicidades pendentes (Req 9.2/9.3/9.4).
        $duplicidadesPendentes = null;
        $associacaoIndicador = $isAdmin ? $this->selectedAssociacaoId : $user->getMembroAssociacaoId();
        if ($associacaoIndicador !== null) {
            try {
                $duplicidadesPendentes = app(\App\Services\AuditoriaService::class)->contarPendentes((int) $associacaoIndicador);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Falha ao contar duplicidades pendentes: '.$e->getMessage());
                $duplicidadesPendentes = null;
            }
        }

        $selectedAssociacao = $this->selectedAssociacaoId ? Associacao::find($this->selectedAssociacaoId) : null;

        return [
            'isMembroDashboard' => false,
            'duplicidadesPendentes' => $duplicidadesPendentes,
            'isAdminDashboard' => $isAdminDashboard,
            'isDiretor' => $user->isDiretor(),
            'isAdmin' => $isAdmin,
            'selectedAssociacao' => $selectedAssociacao,
            'dadosDashboard' => $dadosDashboard,
            'pagadoresPaginados' => $pagadoresPaginados,
            'contadoresSituacao' => $contadoresSituacao,
            'mesesDisponiveis' => $mesesDisponiveis,
            'totaisPorMes' => $totaisPorMes,
            'totalRecebido' => $totalRecebido,
            'totalPagoDespesas' => $totalPagoDespesas,
            'totalNaoIdentificado' => $totalNaoIdentificado,
            'availableYears' => $years,
            'availableMonths' => $availableMonths,
            'nomesMeses' => $nomesMeses,
            'totalAdimplentes' => $totalAdimplentes,
            'totalInadimplentes' => $totalInadimplentes,
            'totalIsentos' => $totalIsentos,
            'totalMembrosAtivos' => $totalMembrosAtivos,
        ];
    }
}; ?>

<div
    class="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-5 p-4 sm:gap-6 sm:p-6"
    x-data="{}"
    x-on:open-wa-link.window="window.open($event.detail.url, '_blank')"
>
    @if($isMembroDashboard)
        @if(! $membro)
            {{-- Membro não vinculado --}}
            <x-ui.page-header
                eyebrow="Associação"
                title="Minha Associação"
                subtitle="Solicite a vinculação do seu cadastro à sua associação."
                icon="building-office-2"
            />

            <div class="mx-auto w-full max-w-xl space-y-5">
                <div role="alert" class="alert alert-warning items-start">
                    <x-heroicon-o-exclamation-triangle class="size-5 shrink-0 mt-0.5" aria-hidden="true" />
                    <div class="min-w-0">
                        <h2 class="font-bold">Cadastro não localizado</h2>
                        <p class="mt-0.5 text-sm">
                            O e-mail <strong>{{ auth()->user()->email }}</strong> não está vinculado a nenhum membro. Envie uma solicitação abaixo.
                        </p>
                    </div>
                </div>

                <div class="card border border-base-300 bg-base-100">
                    <div class="card-body gap-4 p-4 sm:p-6">
                        <h2 class="card-title flex items-center gap-2 text-sm font-bold uppercase tracking-wider text-base-content/70">
                            <x-heroicon-o-envelope class="size-5 text-secondary" aria-hidden="true" />
                            Solicitar registro de associado
                        </h2>

                        <form wire:submit="submitContact" class="flex flex-col gap-3">
                            <x-ui.input
                                label="Seu nome"
                                wire:model="contactName"
                                required
                            />
                            <x-ui.input
                                label="Seu e-mail"
                                type="email"
                                wire:model="contactEmail"
                                disabled
                            />
                            <x-select-associacao
                                label="Associação"
                                wire:model="contactAssociacaoId"
                                placeholder="Selecione a associação..."
                                disabled
                            />
                            <x-ui.textarea
                                label="Mensagem para a administração"
                                wire:model="contactMessage"
                                rows="4"
                                placeholder="Olá, gostaria de solicitar a vinculação do meu e-mail à minha conta de associado..."
                                required
                            />
                            <button
                                type="submit"
                                wire:loading.attr="disabled"
                                class="btn btn-primary mt-2 min-h-12 w-full"
                            >
                                <x-heroicon-o-paper-airplane class="size-5" aria-hidden="true" />
                                <span wire:loading.remove wire:target="submitContact">Enviar solicitação</span>
                                <span wire:loading wire:target="submitContact">Enviando...</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @elseif(! $membro->ind_aprovado)
            {{-- Vinculação pendente de aprovação --}}
            <x-ui.page-header
                eyebrow="Associação"
                title="Minha Associação"
                icon="clock"
            />

            <div class="mx-auto w-full max-w-xl">
                <div role="alert" class="alert alert-warning items-start">
                    <x-heroicon-o-information-circle class="size-5 shrink-0 mt-0.5" aria-hidden="true" />
                    <div class="min-w-0">
                        <h2 class="font-bold">Aprovação Pendente</h2>
                        <p class="mt-0.5 text-sm">
                            Sua vinculação à associação <strong>{{ $membro->associacao?->nom_associacao }}</strong> está aguardando aprovação de um diretor ou administrador. Por favor, aguarde a liberação do seu cadastro.
                        </p>
                    </div>
                </div>
            </div>
        @else
            {{-- Associado aprovado --}}
            <x-ui.page-header
                eyebrow="Associação"
                :title="$membro->associacao?->nom_associacao ?? 'Minha Associação'"
                :subtitle="'Membro desde '.$membro->created_at->format('M/Y')"
                icon="home"
            />

            <div class="grid grid-cols-1 gap-5 lg:grid-cols-3 lg:items-start">
                {{-- Coluna lateral (sobe no mobile para destacar situação financeira) --}}
                <div class="order-1 space-y-4 lg:order-2">
                    {{-- Situação financeira --}}
                    <section class="card border border-base-300 bg-base-100" aria-labelledby="titulo-situacao-financeira">
                        <div class="card-body gap-4 p-4 sm:p-5">
                            <h2 id="titulo-situacao-financeira" class="text-xs font-bold uppercase tracking-wider text-base-content/60">
                                Situação financeira
                            </h2>

                            @if($resumosPendentes->count() > 0)
                                @php $totalPendente = $resumosPendentes->sum('val_total'); @endphp
                                <div class="flex items-start gap-3">
                                    <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-error/15 text-error">
                                        <x-heroicon-o-exclamation-triangle class="size-6" aria-hidden="true" />
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-semibold uppercase tracking-wider text-base-content/60">Status</p>
                                        <p class="text-base font-bold text-error">Pendente de pagamento</p>
                                        <p class="text-xs text-base-content/70">{{ $resumosPendentes->count() }} pendência(s)</p>
                                    </div>
                                </div>

                                <div class="space-y-2 border-t border-base-300 pt-4">
                                    <p class="text-sm font-bold text-base-content">Realize o pagamento</p>
                                    <p class="text-xs text-base-content/70">Valor total em aberto</p>
                                    <p class="text-2xl font-extrabold tabular-nums text-error">
                                        R$ {{ number_format($totalPendente, 2, ',', '.') }}
                                    </p>

                                    @if($membro->associacao?->chave_pix)
                                        <div
                                            class="mt-3 rounded-lg border border-base-300 bg-base-200 p-3"
                                            x-data="{ copiado: false, chave: @js($membro->associacao->chave_pix) }"
                                        >
                                            <p class="text-[11px] font-semibold uppercase tracking-wider text-base-content/60">
                                                Chave PIX para pagamento
                                            </p>
                                            <p class="mt-1 break-all text-sm font-semibold text-base-content select-all">
                                                {{ $membro->associacao->chave_pix }}
                                            </p>
                                            <button
                                                type="button"
                                                @click="navigator.clipboard?.writeText(chave); copiado = true; setTimeout(() => copiado = false, 2000)"
                                                class="btn btn-outline btn-sm mt-2 min-h-10 w-full"
                                            >
                                                <x-heroicon-o-clipboard-document class="size-4" aria-hidden="true" />
                                                <span x-text="copiado ? 'Chave copiada!' : 'Copiar chave PIX'">Copiar chave PIX</span>
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            @else
                                <div class="flex items-start gap-3">
                                    <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-success/15 text-success">
                                        <x-heroicon-o-check-circle class="size-6" aria-hidden="true" />
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-semibold uppercase tracking-wider text-base-content/60">Status</p>
                                        <p class="text-base font-bold text-success">Regularizado</p>
                                        <p class="text-xs text-base-content/70">Sem débitos pendentes</p>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </section>

                    {{-- Perfil resumido --}}
                    <section class="card border border-base-300 bg-base-100" aria-labelledby="titulo-perfil-membro">
                        <div class="card-body gap-4 p-4 sm:p-5">
                            <div class="flex items-center justify-between gap-2">
                                <h2 id="titulo-perfil-membro" class="text-xs font-bold uppercase tracking-wider text-base-content/60">
                                    Perfil
                                </h2>
                                <a
                                    href="{{ route('profile.edit') }}"
                                    wire:navigate
                                    class="inline-flex min-h-9 items-center text-xs font-semibold text-info hover:underline"
                                >
                                    Editar Perfil
                                </a>
                            </div>

                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-base-content/60">Tipo de associação</p>
                                <span class="badge badge-neutral badge-outline mt-1">{{ $membro->tip_associado->label() }}</span>
                            </div>

                            <div>
                                <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-base-content/60">Nome registrado</p>
                                <div class="flex items-center gap-3">
                                    @if($membro->urlFotoPortao())
                                        <button
                                            type="button"
                                            wire:click="abrirFotoPortao({{ $membro->idt_membro }})"
                                            title="Foto do portão cadastrada — clique para ampliar"
                                            aria-label="Ver foto do portão de {{ $membro->nom_membro }}"
                                            class="size-12 shrink-0 overflow-hidden rounded-lg border border-base-300 transition hover:opacity-90"
                                        >
                                            <img
                                                src="{{ $membro->urlFotoPortao() }}"
                                                alt="Foto do portão de {{ $membro->nom_membro }}"
                                                loading="lazy"
                                                class="size-full object-cover"
                                            />
                                        </button>
                                    @else
                                        <a
                                            href="{{ route('profile.edit') }}"
                                            wire:navigate
                                            title="Foto do portão não cadastrada — clique para enviar no perfil"
                                            aria-label="Foto do portão de {{ $membro->nom_membro }} não cadastrada"
                                            class="flex size-12 shrink-0 items-center justify-center rounded-lg border border-dashed border-base-300 bg-base-200 px-1 text-center text-[10px] font-medium leading-tight text-base-content/60 transition hover:border-info hover:text-info"
                                        >
                                            Sem foto
                                        </a>
                                    @endif

                                    <div class="flex min-w-0 flex-1 items-center gap-1.5 flex-wrap">
                                        <span class="text-sm font-semibold text-base-content break-words">{{ $membro->nom_membro }}</span>
                                        @if($membro->urlMapa())
                                            <a
                                                href="{{ $membro->urlMapa() }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                title="Localização cadastrada — abrir no Google Maps"
                                                aria-label="Abrir localização de {{ $membro->nom_membro }} no Google Maps"
                                                class="btn btn-ghost btn-xs btn-square min-h-9 min-w-9 bg-success/15 text-success hover:bg-success/25"
                                            >
                                                <x-heroicon-o-map-pin class="size-4" aria-hidden="true" />
                                            </a>
                                        @else
                                            <a
                                                href="{{ route('profile.edit') }}"
                                                wire:navigate
                                                title="Localização não cadastrada — clique para informar no perfil"
                                                aria-label="Localização de {{ $membro->nom_membro }} não cadastrada"
                                                class="btn btn-ghost btn-xs btn-square min-h-9 min-w-9 text-base-content/40 hover:text-info"
                                            >
                                                <x-heroicon-o-map-pin class="size-4" aria-hidden="true" />
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-base-content/60">E-mail</p>
                                <p class="mt-0.5 break-all text-sm text-base-content/80">{{ $membro->eml_membro }}</p>
                            </div>

                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-base-content/60">Membro desde</p>
                                <p class="mt-0.5 text-sm text-base-content/80">{{ $membro->created_at->format('d/m/Y') }}</p>
                            </div>
                        </div>
                    </section>
                </div>

                {{-- Coluna principal: Minhas Mensalidades --}}
                <section class="order-2 card border border-base-300 bg-base-100 lg:order-1 lg:col-span-2" aria-labelledby="titulo-minhas-mensalidades">
                    <div class="flex items-center justify-between gap-2 border-b border-base-300 px-4 py-3 sm:px-5">
                        <h2 id="titulo-minhas-mensalidades" class="text-xs font-bold uppercase tracking-wider text-base-content/70">
                            Minhas Mensalidades
                        </h2>
                        <span class="badge badge-ghost badge-sm tabular-nums">{{ $todosResumos->count() }}</span>
                    </div>

                    @if($todosResumos->isEmpty())
                        <div class="flex flex-col items-center justify-center px-6 py-12 text-center text-base-content/60">
                            <x-heroicon-o-calendar-days class="mb-3 size-10 opacity-50" aria-hidden="true" />
                            <p class="text-sm font-medium">Nenhum registro de mensalidade encontrado para você até o momento.</p>
                        </div>
                    @else
                        {{-- Mobile: lista em cards --}}
                        <ul class="divide-y divide-base-300 md:hidden">
                            @foreach($todosResumos as $r)
                                <li wire:key="resumo-mob-{{ $r->idt_resumo ?? $loop->index }}" class="flex items-center justify-between gap-3 px-4 py-3.5">
                                    <div class="min-w-0">
                                        <p class="font-semibold tabular-nums text-base-content">{{ $r->num_mes }}/{{ $r->num_ano }}</p>
                                        <p class="text-xs text-base-content/60">Ano {{ $r->num_ano }}</p>
                                    </div>
                                    <div class="flex shrink-0 flex-col items-end gap-1">
                                        <span class="text-sm font-bold tabular-nums text-base-content">
                                            R$ {{ number_format($r->val_total, 2, ',', '.') }}
                                        </span>
                                        @if($r->ind_pago)
                                            <span class="badge badge-success badge-soft badge-sm font-semibold">Pago</span>
                                        @else
                                            <span class="badge badge-error badge-soft badge-sm font-semibold">Pendente</span>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>

                        {{-- Desktop: tabela --}}
                        <div class="hidden overflow-x-auto md:block">
                            <table class="table">
                                <thead>
                                    <tr class="text-xs uppercase tracking-wider text-base-content/60">
                                        <th>Competência</th>
                                        <th>Ano</th>
                                        <th class="text-right">Valor</th>
                                        <th class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($todosResumos as $r)
                                        <tr wire:key="resumo-desk-{{ $r->idt_resumo ?? $loop->index }}" class="hover:bg-base-200/60">
                                            <td class="font-semibold tabular-nums text-base-content">{{ $r->num_mes }}/{{ $r->num_ano }}</td>
                                            <td class="tabular-nums text-base-content/80">{{ $r->num_ano }}</td>
                                            <td class="text-right font-semibold tabular-nums text-base-content">
                                                R$ {{ number_format($r->val_total, 2, ',', '.') }}
                                            </td>
                                            <td class="text-center">
                                                @if($r->ind_pago)
                                                    <span class="badge badge-success badge-soft badge-sm font-semibold">Pago</span>
                                                @else
                                                    <span class="badge badge-error badge-soft badge-sm font-semibold">Pendente</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            </div>
        @endif
    @else
        {{-- Visão Admin / Diretor --}}
        <div x-data="{ showFilters: false, showCards: true }" class="space-y-5">
            <x-ui.page-header
                eyebrow="Painel"
                title="Acompanhamento Financeiro"
                subtitle="Visão geral de arrecadação, despesas e adimplência dos associados."
                icon="squares-2x2"
            >
                <x-slot:actions>
                    <button
                        type="button"
                        @click="showFilters = !showFilters"
                        :aria-expanded="showFilters.toString()"
                        aria-controls="dashboard-filtros"
                        class="btn btn-outline min-h-12"
                        :class="showFilters ? 'btn-active' : ''"
                    >
                        <x-heroicon-o-funnel class="size-5" aria-hidden="true" />
                        <span x-text="showFilters ? 'Ocultar filtros' : 'Filtros'">Filtros</span>
                    </button>

                    <button
                        type="button"
                        @click="showCards = !showCards"
                        :aria-expanded="showCards.toString()"
                        aria-controls="dashboard-kpis"
                        class="btn btn-ghost min-h-12"
                    >
                        <x-heroicon-o-chart-pie class="size-5" aria-hidden="true" />
                        <span x-text="showCards ? 'Ocultar resumo' : 'Resumo'">Ocultar resumo</span>
                    </button>
                </x-slot:actions>
            </x-ui.page-header>

            {{-- Filtros unificados --}}
            <section
                id="dashboard-filtros"
                x-show="showFilters"
                x-cloak
                x-transition
                aria-label="Filtros do painel"
                class="card border border-base-300 bg-base-100"
            >
                <div class="card-body gap-4 p-4 sm:p-5">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4 lg:items-end">
                        <div class="md:col-span-2 lg:col-span-1">
                            <x-select-associacao
                                label="Associação"
                                wire:model.live="selectedAssociacaoId"
                                class="w-full"
                                :show-all-option="$isAdmin"
                                :disabled="! $isAdmin"
                            />
                        </div>

                        <div>
                            <x-ui.select label="Ano" wire:model.live="selectedYear">
                                @foreach($availableYears as $y)
                                    <option value="{{ $y }}">{{ $y }}</option>
                                @endforeach
                            </x-ui.select>
                        </div>

                        <div>
                            <x-ui.select label="Mês" wire:model.live="selectedMonth">
                                <option value="">Todos os Meses</option>
                                @foreach($availableMonths as $m)
                                    <option value="{{ $m }}">{{ $nomesMeses[$m] ?? $m }}</option>
                                @endforeach
                            </x-ui.select>
                        </div>

                        <div class="flex items-end">
                            <button
                                type="button"
                                wire:click="atualizarPagamentos"
                                wire:loading.attr="disabled"
                                class="btn btn-primary min-h-12 w-full"
                            >
                                <x-heroicon-o-arrow-path class="size-5" wire:loading.class="animate-spin" wire:target="atualizarPagamentos" aria-hidden="true" />
                                <span wire:loading.remove wire:target="atualizarPagamentos">Atualizar Pagamentos</span>
                                <span wire:loading wire:target="atualizarPagamentos">Atualizando...</span>
                            </button>
                        </div>
                    </div>

                    @if($selectedAssociacao)
                        @php $taxaVigenteSelected = $selectedAssociacao?->getTaxaVigenteEm(); @endphp
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 border-t border-base-300 pt-3 text-xs text-base-content/70">
                            <span>Taxa mensal: <strong class="tabular-nums text-base-content">R$ {{ number_format($taxaVigenteSelected?->val_taxa ?? 0, 2, ',', '.') }}</strong></span>
                            <span aria-hidden="true">•</span>
                            <span>Anuidade: <strong class="tabular-nums text-base-content">R$ {{ number_format($taxaVigenteSelected?->val_anual ?? 0, 2, ',', '.') }}</strong></span>
                        </div>
                    @endif
                </div>
            </section>

            {{-- Indicador de duplicidades pendentes de auditoria --}}
            @if($duplicidadesPendentes > 0)
                <a
                    href="{{ route('auditoria') }}"
                    wire:navigate
                    role="alert"
                    class="alert alert-warning items-center justify-between gap-3 border border-warning/40 transition hover:brightness-95"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <x-heroicon-o-shield-exclamation class="size-6 shrink-0" aria-hidden="true" />
                        <div class="min-w-0">
                            <p class="font-bold">
                                {{ $duplicidadesPendentes }} duplicidade(s) pendente(s) de auditoria
                            </p>
                            <p class="text-xs opacity-80">Clique para revisar e corrigir no relatório de auditoria.</p>
                        </div>
                    </div>
                    <x-heroicon-o-chevron-right class="size-5 shrink-0" aria-hidden="true" />
                </a>
            @endif

            {{-- Cards de estatísticas (KPIs) --}}
            <section
                id="dashboard-kpis"
                x-show="showCards"
                x-transition
                aria-label="Resumo financeiro"
                class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6"
            >
                <div class="card border border-base-300 bg-base-100">
                    <div class="card-body gap-2 p-3.5 sm:p-4">
                        <div class="flex items-center justify-between gap-1.5">
                            <p class="truncate text-[10px] font-bold uppercase tracking-wider text-base-content/60">Total Recebido</p>
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-success/15 text-success">
                                <x-heroicon-o-banknotes class="size-4" aria-hidden="true" />
                            </span>
                        </div>
                        <p class="truncate text-lg font-extrabold tabular-nums text-base-content sm:text-xl">
                            R$ {{ number_format($totalRecebido, 2, ',', '.') }}
                        </p>
                    </div>
                </div>

                <div class="card border border-base-300 bg-base-100">
                    <div class="card-body gap-2 p-3.5 sm:p-4">
                        <div class="flex items-center justify-between gap-1.5">
                            <p class="truncate text-[10px] font-bold uppercase tracking-wider text-base-content/60">Total Pago</p>
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-error/15 text-error">
                                <x-heroicon-o-arrow-trending-down class="size-4" aria-hidden="true" />
                            </span>
                        </div>
                        <p class="truncate text-lg font-extrabold tabular-nums text-error sm:text-xl">
                            R$ {{ number_format($totalPagoDespesas, 2, ',', '.') }}
                        </p>
                    </div>
                </div>

                <div class="card border border-base-300 bg-base-100">
                    <div class="card-body gap-2 p-3.5 sm:p-4">
                        <div class="flex items-center justify-between gap-1.5">
                            <p class="truncate text-[10px] font-bold uppercase tracking-wider text-base-content/60">Adimplentes</p>
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-success/15 text-success">
                                <x-heroicon-o-check-circle class="size-4" aria-hidden="true" />
                            </span>
                        </div>
                        <p class="truncate text-lg font-extrabold tabular-nums text-success sm:text-xl">
                            {{ $totalAdimplentes }}
                        </p>
                    </div>
                </div>

                <div class="card border border-base-300 bg-base-100">
                    <div class="card-body gap-2 p-3.5 sm:p-4">
                        <div class="flex items-center justify-between gap-1.5">
                            <p class="truncate text-[10px] font-bold uppercase tracking-wider text-base-content/60">Inadimplentes</p>
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-error/15 text-error">
                                <x-heroicon-o-exclamation-triangle class="size-4" aria-hidden="true" />
                            </span>
                        </div>
                        <p class="truncate text-lg font-extrabold tabular-nums text-error sm:text-xl">
                            {{ $totalInadimplentes }}
                        </p>
                    </div>
                </div>

                <div class="card border border-base-300 bg-base-100">
                    <div class="card-body gap-2 p-3.5 sm:p-4">
                        <div class="flex items-center justify-between gap-1.5">
                            <p class="truncate text-[10px] font-bold uppercase tracking-wider text-base-content/60">Isentos</p>
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-info/15 text-info">
                                <x-heroicon-o-star class="size-4" aria-hidden="true" />
                            </span>
                        </div>
                        <p class="truncate text-lg font-extrabold tabular-nums text-info sm:text-xl">
                            {{ $totalIsentos }}
                        </p>
                    </div>
                </div>

                <div class="card border border-base-300 bg-base-100">
                    <div class="card-body gap-2 p-3.5 sm:p-4">
                        <div class="flex items-center justify-between gap-1.5">
                            <p class="truncate text-[10px] font-bold uppercase tracking-wider text-base-content/60">Membros Ativos</p>
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-lg bg-info/15 text-info">
                                <x-heroicon-o-users class="size-4" aria-hidden="true" />
                            </span>
                        </div>
                        <p class="truncate text-lg font-extrabold tabular-nums text-info sm:text-xl">
                            {{ $totalMembrosAtivos }}
                        </p>
                    </div>
                </div>
            </section>

            {{-- Acompanhamento por Pagador (zero rolagem horizontal) --}}
            @php
                $totalMembrosAno = array_sum(array_column($totaisPorMes, 'identificado'));
                $totalGeralAno = array_sum(array_column($totaisPorMes, 'total'));
                $filtrosChips = [
                    ['chave' => 'todos', 'label' => 'Todos', 'badgeClass' => 'badge-neutral'],
                    ['chave' => 'inadimplente', 'label' => 'Inadimplentes', 'badgeClass' => 'badge-error'],
                    ['chave' => 'adimplente', 'label' => 'Adimplentes', 'badgeClass' => 'badge-success'],
                    ['chave' => 'isento', 'label' => 'Isentos', 'badgeClass' => 'badge-info'],
                ];
                if ($contadoresSituacao['nao_identificado'] > 0) {
                    $filtrosChips[] = ['chave' => 'nao_identificado', 'label' => 'Não identificados', 'badgeClass' => 'badge-warning'];
                }
                if ($contadoresSituacao['inativo'] > 0) {
                    $filtrosChips[] = ['chave' => 'inativo', 'label' => 'Inativos', 'badgeClass' => 'badge-ghost'];
                }
            @endphp

            <section id="secao-pagadores" class="card overflow-hidden border border-base-300 bg-base-100 scroll-mt-20" aria-labelledby="titulo-acompanhamento-mensal">
                {{-- Cabeçalho + Busca + Ordenação + Chips --}}
                <div class="space-y-4 border-b border-base-300 bg-base-200/40 p-4 sm:p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 id="titulo-acompanhamento-mensal" class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-base-content/80 sm:text-sm">
                            <x-heroicon-o-users class="size-5 shrink-0 text-secondary" aria-hidden="true" />
                            <span>Acompanhamento por Pagador</span>
                        </h2>
                        <span class="badge badge-ghost badge-sm tabular-nums">
                            {{ $pagadoresPaginados->total() }} de {{ $contadoresSituacao['todos'] }} pagadores
                        </span>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-[1fr_14rem] sm:items-end">
                        <x-ui.input
                            wire:model.live.debounce.300ms="buscaPagador"
                            icon="magnifying-glass"
                            placeholder="Buscar pagador por nome..."
                            aria-label="Buscar pagador"
                        />

                        <x-ui.select wire:model.live="ordenacao" aria-label="Ordenar pagadores">
                            <option value="situacao">Inadimplentes primeiro</option>
                            <option value="nome">Nome (A–Z)</option>
                            <option value="total_desc">Maior total</option>
                            <option value="total_asc">Menor total</option>
                        </x-ui.select>
                    </div>

                    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filtrar por situação">
                        @foreach($filtrosChips as $chip)
                            @php
                                $ativo = $filtroSituacao === $chip['chave'];
                                $qtd = $contadoresSituacao[$chip['chave']] ?? 0;
                            @endphp
                            <button
                                type="button"
                                wire:click="$set('filtroSituacao', '{{ $chip['chave'] }}')"
                                aria-pressed="{{ $ativo ? 'true' : 'false' }}"
                                class="btn btn-sm min-h-10 gap-2 {{ $ativo ? 'btn-primary' : 'btn-outline border-base-300 bg-base-100' }}"
                            >
                                <span>{{ $chip['label'] }}</span>
                                <span class="badge badge-xs tabular-nums {{ $ativo ? 'badge-ghost bg-primary-content/20 text-primary-content border-0' : $chip['badgeClass'].' badge-soft' }}">
                                    {{ $qtd }}
                                </span>
                            </button>
                        @endforeach

                        @if($buscaPagador !== '' || $filtroSituacao !== 'todos')
                            <button
                                type="button"
                                wire:click="$set('buscaPagador', ''); $set('filtroSituacao', 'todos')"
                                class="btn btn-ghost btn-sm min-h-10 text-base-content/70"
                            >
                                <x-heroicon-o-x-mark class="size-4" aria-hidden="true" />
                                Limpar
                            </button>
                        @endif
                    </div>
                </div>

                {{-- Mobile: cards compactos de 2 linhas --}}
                <div class="divide-y divide-base-300 md:hidden">
                    @forelse($pagadoresPaginados as $row)
                        <article
                            wire:key="pagador-mob-{{ $row['chave'] }}"
                            class="space-y-3 p-4 {{ $row['situacao'] === 'Inadimplente' ? 'bg-error/5' : '' }}"
                        >
                            <div class="flex items-start gap-3">
                                @if($row['is_aprovado'] && $row['membro_id'])
                                    @if($row['url_foto_portao'])
                                        <button
                                            type="button"
                                            wire:click="abrirFotoPortao({{ $row['membro_id'] }})"
                                            title="Foto do portão cadastrada — clique para ampliar"
                                            aria-label="Ver foto do portão de {{ $row['nome'] }}"
                                            class="size-12 shrink-0 overflow-hidden rounded-lg border border-base-300 transition hover:opacity-90"
                                        >
                                            <img
                                                src="{{ $row['url_foto_portao'] }}"
                                                alt="Foto do portão de {{ $row['nome'] }}"
                                                loading="lazy"
                                                class="size-full object-cover"
                                            />
                                        </button>
                                    @else
                                        <a
                                            href="{{ route('membros.edit', $row['membro_id']) }}"
                                            wire:navigate
                                            title="Foto do portão não cadastrada — clique para editar membro"
                                            aria-label="Foto do portão de {{ $row['nome'] }} não cadastrada"
                                            class="flex size-12 shrink-0 items-center justify-center rounded-lg border border-dashed border-base-300 bg-base-200 px-1 text-center text-[10px] font-medium leading-tight text-base-content/60 hover:border-info hover:text-info"
                                        >
                                            Sem foto
                                        </a>
                                    @endif
                                @endif

                                <div class="min-w-0 flex-1">
                                    <p class="font-semibold leading-snug text-base-content break-words">{{ $row['nome'] }}</p>
                                    <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                        @if($row['is_member'])
                                            <span class="badge badge-info badge-soft badge-xs font-semibold">Membro</span>
                                        @else
                                            <span class="badge badge-ghost badge-xs">Não cadastrado</span>
                                        @endif

                                        @if($row['situacao'] === 'Adimplente')
                                            <span class="badge badge-success badge-soft badge-xs gap-1 font-semibold">
                                                <x-heroicon-o-check-circle class="size-3" aria-hidden="true" /> Adimplente
                                            </span>
                                        @elseif($row['situacao'] === 'Isento')
                                            <span class="badge badge-info badge-soft badge-xs gap-1 font-semibold">
                                                <x-heroicon-o-star class="size-3" aria-hidden="true" /> Isento
                                            </span>
                                        @elseif($row['situacao'] === 'Inativo')
                                            <span class="badge badge-ghost badge-xs font-semibold">Inativo</span>
                                        @else
                                            <span class="badge badge-error badge-soft badge-xs gap-1 font-semibold">
                                                <x-heroicon-o-exclamation-triangle class="size-3" aria-hidden="true" /> Inadimplente
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                @if($row['is_aprovado'] && $row['membro_id'])
                                    @if($row['url_mapa'])
                                        <a
                                            href="{{ $row['url_mapa'] }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            title="Localização cadastrada — abrir no Google Maps"
                                            aria-label="Abrir localização de {{ $row['nome'] }} no Google Maps"
                                            class="btn btn-ghost btn-square min-h-11 min-w-11 shrink-0 bg-success/15 text-success hover:bg-success/25"
                                        >
                                            <x-heroicon-o-map-pin class="size-5" aria-hidden="true" />
                                        </a>
                                    @else
                                        <a
                                            href="{{ route('membros.edit', $row['membro_id']) }}"
                                            wire:navigate
                                            title="Localização não cadastrada — clique para editar membro"
                                            aria-label="Localização de {{ $row['nome'] }} não cadastrada"
                                            class="btn btn-ghost btn-square min-h-11 min-w-11 shrink-0 text-base-content/40 hover:text-info"
                                        >
                                            <x-heroicon-o-map-pin class="size-5" aria-hidden="true" />
                                        </a>
                                    @endif
                                @endif
                            </div>

                            {{-- Barra compacta de 12 pílulas (J..D) --}}
                            <div class="grid grid-cols-12 gap-1" aria-label="{{ $row['meses_pagos'] }} de 12 meses pagos">
                                @foreach($row['meses'] as $idx => $m)
                                    @php $mesMeta = $mesesDisponiveis[$idx] ?? null; @endphp
                                    <span
                                        title="{{ $mesMeta?->nom_completo ?? ($idx + 1) }}: {{ $m['has_payment'] ? 'R$ '.number_format($m['value'], 2, ',', '.') : 'Em aberto' }}"
                                        class="flex h-6 items-center justify-center rounded text-[10px] font-bold {{ $m['has_payment'] ? 'bg-success/20 text-success' : 'bg-base-200 text-base-content/40' }}"
                                    >
                                        {{ $mesMeta?->letra ?? ($idx + 1) }}
                                    </span>
                                @endforeach
                            </div>

                            <div class="flex items-center justify-between gap-2">
                                <div class="text-sm">
                                    <span class="font-extrabold tabular-nums text-base-content">
                                        R$ {{ number_format($row['total'], 2, ',', '.') }}
                                    </span>
                                    <span class="ml-1.5 text-xs tabular-nums text-base-content/60">
                                        {{ $row['meses_pagos'] }}/12 pagos
                                    </span>
                                </div>

                                <button
                                    type="button"
                                    wire:click="abrirDetalhesPagador('{{ $row['chave'] }}')"
                                    class="btn btn-outline btn-sm min-h-11"
                                >
                                    Detalhes
                                </button>
                            </div>
                        </article>
                    @empty
                        <div class="flex flex-col items-center justify-center px-4 py-12 text-center text-base-content/60">
                            <x-heroicon-o-users class="mb-2 size-8 opacity-50" aria-hidden="true" />
                            <p class="text-sm font-medium">
                                {{ $contadoresSituacao['todos'] === 0 ? 'Nenhuma pessoa identificada neste ano.' : 'Nenhum pagador encontrado para os filtros aplicados.' }}
                            </p>
                        </div>
                    @endforelse
                </div>

                {{-- Desktop: tabela enxuta de 5 colunas (zero rolagem horizontal) --}}
                <div class="hidden md:block">
                    <table class="table">
                        <thead>
                            <tr class="bg-base-200/70 text-xs uppercase tracking-wider text-base-content/70">
                                <th>Pagador</th>
                                <th>Meses ({{ $selectedYear }})</th>
                                <th class="text-right">Total</th>
                                <th class="text-center">Situação</th>
                                <th class="text-right">Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($pagadoresPaginados as $row)
                                <tr
                                    wire:key="pagador-desk-{{ $row['chave'] }}"
                                    class="hover:bg-base-200/50 {{ $row['situacao'] === 'Inadimplente' ? 'bg-error/5' : '' }}"
                                >
                                    <td>
                                        <div class="flex items-center gap-3">
                                            @if($row['is_aprovado'] && $row['membro_id'])
                                                @if($row['url_foto_portao'])
                                                    <button
                                                        type="button"
                                                        wire:click="abrirFotoPortao({{ $row['membro_id'] }})"
                                                        title="Foto do portão cadastrada — clique para ampliar"
                                                        aria-label="Ver foto do portão de {{ $row['nome'] }}"
                                                        class="size-10 shrink-0 overflow-hidden rounded-lg border border-base-300 transition hover:opacity-90"
                                                    >
                                                        <img
                                                            src="{{ $row['url_foto_portao'] }}"
                                                            alt="Foto do portão de {{ $row['nome'] }}"
                                                            loading="lazy"
                                                            class="size-full object-cover"
                                                        />
                                                    </button>
                                                @else
                                                    <a
                                                        href="{{ route('membros.edit', $row['membro_id']) }}"
                                                        wire:navigate
                                                        title="Foto do portão não cadastrada — clique para editar membro"
                                                        aria-label="Foto do portão de {{ $row['nome'] }} não cadastrada"
                                                        class="flex size-10 shrink-0 items-center justify-center rounded-lg border border-dashed border-base-300 bg-base-200 px-1 text-center text-[9px] font-medium leading-tight text-base-content/60 transition hover:border-info hover:text-info"
                                                    >
                                                        Sem foto
                                                    </a>
                                                @endif
                                            @endif

                                            <div class="min-w-0">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <p class="font-semibold text-base-content break-words">{{ $row['nome'] }}</p>
                                                    @if($row['is_aprovado'] && $row['membro_id'])
                                                        @if($row['url_mapa'])
                                                            <a
                                                                href="{{ $row['url_mapa'] }}"
                                                                target="_blank"
                                                                rel="noopener noreferrer"
                                                                title="Localização cadastrada — abrir no Google Maps"
                                                                aria-label="Abrir localização de {{ $row['nome'] }} no Google Maps"
                                                                class="btn btn-ghost btn-xs btn-square min-h-8 min-w-8 bg-success/15 text-success hover:bg-success/25"
                                                            >
                                                                <x-heroicon-o-map-pin class="size-4" aria-hidden="true" />
                                                            </a>
                                                        @else
                                                            <a
                                                                href="{{ route('membros.edit', $row['membro_id']) }}"
                                                                wire:navigate
                                                                title="Localização não cadastrada — clique para editar membro"
                                                                aria-label="Localização de {{ $row['nome'] }} não cadastrada"
                                                                class="btn btn-ghost btn-xs btn-square min-h-8 min-w-8 text-base-content/40 hover:text-info"
                                                            >
                                                                <x-heroicon-o-map-pin class="size-4" aria-hidden="true" />
                                                            </a>
                                                        @endif
                                                    @endif
                                                </div>

                                                @if($row['is_member'])
                                                    <span class="badge badge-info badge-soft badge-xs mt-0.5 font-semibold">Membro</span>
                                                @else
                                                    <span class="badge badge-ghost badge-xs mt-0.5">Não cadastrado</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>

                                    <td class="w-64">
                                        <div class="flex items-center gap-2.5">
                                            <div class="grid flex-1 grid-cols-12 gap-1" aria-label="{{ $row['meses_pagos'] }} de 12 meses pagos">
                                                @foreach($row['meses'] as $idx => $m)
                                                    @php $mesMeta = $mesesDisponiveis[$idx] ?? null; @endphp
                                                    <span
                                                        title="{{ $mesMeta?->nom_completo ?? ($idx + 1) }}: {{ $m['has_payment'] ? 'R$ '.number_format($m['value'], 2, ',', '.') : 'Em aberto' }}"
                                                        class="flex h-6 items-center justify-center rounded text-[10px] font-bold {{ $m['has_payment'] ? 'bg-success/20 text-success' : 'bg-base-200 text-base-content/40' }}"
                                                    >
                                                        {{ $mesMeta?->letra ?? ($idx + 1) }}
                                                    </span>
                                                @endforeach
                                            </div>
                                            <span class="w-9 shrink-0 text-right text-xs font-semibold tabular-nums text-base-content/70">
                                                {{ $row['meses_pagos'] }}/12
                                            </span>
                                        </div>
                                    </td>

                                    <td class="whitespace-nowrap text-right font-bold tabular-nums text-base-content">
                                        R$ {{ number_format($row['total'], 2, ',', '.') }}
                                    </td>

                                    <td class="whitespace-nowrap text-center">
                                        @if($row['situacao'] === 'Adimplente')
                                            <span class="badge badge-success badge-soft badge-sm gap-1 font-semibold">
                                                <x-heroicon-o-check-circle class="size-3.5" aria-hidden="true" /> Adimplente
                                            </span>
                                        @elseif($row['situacao'] === 'Isento')
                                            <span class="badge badge-info badge-soft badge-sm gap-1 font-semibold">
                                                <x-heroicon-o-star class="size-3.5" aria-hidden="true" /> Isento
                                            </span>
                                        @elseif($row['situacao'] === 'Inativo')
                                            <span class="badge badge-ghost badge-sm font-semibold">Inativo</span>
                                        @else
                                            <span class="badge badge-error badge-soft badge-sm gap-1 font-semibold">
                                                <x-heroicon-o-exclamation-triangle class="size-3.5" aria-hidden="true" /> Inadimplente
                                            </span>
                                        @endif
                                    </td>

                                    <td class="whitespace-nowrap text-right">
                                        <button
                                            type="button"
                                            wire:click="abrirDetalhesPagador('{{ $row['chave'] }}')"
                                            class="btn btn-outline btn-sm min-h-10"
                                        >
                                            Detalhes
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12 text-center text-base-content/60">
                                        {{ $contadoresSituacao['todos'] === 0 ? 'Nenhuma pessoa identificada neste ano.' : 'Nenhum pagador encontrado para os filtros aplicados.' }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($pagadoresPaginados->hasPages())
                    <div class="border-t border-base-300 bg-base-200/40 px-4 py-3 sm:px-5">
                        {{ $pagadoresPaginados->links(data: ['scrollTo' => '#secao-pagadores']) }}
                    </div>
                @endif
            </section>

            {{-- Card de Totais Mensais (grid-cols-6 no desktop, sem rolagem horizontal) --}}
            @if($contadoresSituacao['todos'] > 0)
                <section class="card border border-base-300 bg-base-100" aria-labelledby="titulo-totais-mensais">
                    <div class="flex flex-col gap-2 border-b border-base-300 bg-base-200/40 px-4 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:px-5">
                        <h2 id="titulo-totais-mensais" class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-base-content/80 sm:text-sm">
                            <x-heroicon-o-calendar-days class="size-5 shrink-0 text-secondary" aria-hidden="true" />
                            <span>Totais Mensais ({{ $selectedYear }})</span>
                        </h2>

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs">
                            <span class="text-base-content/70">
                                Membros:
                                <strong class="tabular-nums text-success">R$ {{ number_format($totalMembrosAno, 2, ',', '.') }}</strong>
                            </span>
                            <span class="text-base-content/70">
                                Geral:
                                <strong class="tabular-nums text-base-content">R$ {{ number_format($totalGeralAno, 2, ',', '.') }}</strong>
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5 p-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 sm:p-5">
                        @foreach($mesesDisponiveis as $month)
                            @php
                                $key = $month->num_ano.'-'.$month->num_mes;
                                $tot = $totaisPorMes[$key] ?? ['identificado' => 0, 'total' => 0];
                            @endphp
                            <div class="rounded-box border border-base-300 bg-base-200/40 p-3">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-base-content/60">
                                    {{ $month->nom_mes }}
                                </p>
                                <p class="mt-1 text-sm font-extrabold tabular-nums {{ $tot['identificado'] > 0 ? 'text-success' : 'text-base-content/40' }}">
                                    R$ {{ number_format($tot['identificado'], 0, ',', '.') }}
                                </p>
                                <p class="mt-0.5 text-[11px] tabular-nums text-base-content/60">
                                    Geral: R$ {{ number_format($tot['total'], 0, ',', '.') }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    @endif

    {{-- Bottom Sheet / Modal de Detalhes Mensais do Pagador --}}
    <x-ui.sheet
        name="pagador-detalhe-modal"
        :title="$pagadorDetalhe['nome'] ?? 'Detalhes do Pagador'"
        :subtitle="$pagadorDetalhe ? 'Extrato de '.$pagadorDetalhe['ano'].' • '.$pagadorDetalhe['meses_pagos'].'/12 meses pagos' : null"
        max-width="xl"
    >
        @if($pagadorDetalhe)
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-box border border-base-300 bg-base-200/60 p-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-base-content/60">Total no ano</p>
                    <p class="mt-0.5 text-2xl font-extrabold tabular-nums text-base-content">
                        R$ {{ number_format($pagadorDetalhe['total'], 2, ',', '.') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if($pagadorDetalhe['situacao'] === 'Adimplente')
                        <span class="badge badge-success badge-soft gap-1 font-semibold">
                            <x-heroicon-o-check-circle class="size-4" aria-hidden="true" /> Adimplente
                        </span>
                    @elseif($pagadorDetalhe['situacao'] === 'Isento')
                        <span class="badge badge-info badge-soft gap-1 font-semibold">
                            <x-heroicon-o-star class="size-4" aria-hidden="true" /> Isento
                        </span>
                    @elseif($pagadorDetalhe['situacao'] === 'Inativo')
                        <span class="badge badge-ghost font-semibold">Inativo</span>
                    @elseif($pagadorDetalhe['situacao'] === 'Não identificado')
                        <span class="badge badge-warning badge-soft font-semibold">Não identificado</span>
                    @else
                        <span class="badge badge-error badge-soft gap-1 font-semibold">
                            <x-heroicon-o-exclamation-triangle class="size-4" aria-hidden="true" /> Inadimplente
                        </span>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                @foreach($pagadorDetalhe['meses'] as $mes)
                    <div class="rounded-box border p-3 {{ $mes['has_payment'] ? 'border-success/30 bg-success/10' : 'border-base-300 bg-base-100' }}">
                        <p class="text-xs font-bold {{ $mes['has_payment'] ? 'text-success' : 'text-base-content/70' }}">
                            {{ $mes['nome'] }}
                        </p>
                        <p class="mt-1 text-sm font-extrabold tabular-nums {{ $mes['has_payment'] ? 'text-success' : 'text-base-content/45' }}">
                            {{ $mes['has_payment'] ? 'R$ '.number_format($mes['value'], 2, ',', '.') : 'Em aberto' }}
                        </p>
                    </div>
                @endforeach
            </div>

            {{-- Mensagens enviadas à pessoa --}}
            <section class="space-y-2.5 border-t border-base-300 pt-4" aria-labelledby="titulo-mensagens-enviadas-sheet">
                <div class="flex items-center justify-between gap-2">
                    <h3 id="titulo-mensagens-enviadas-sheet" class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-base-content/75">
                        <x-heroicon-o-chat-bubble-left-right class="size-4 shrink-0 text-secondary" aria-hidden="true" />
                        <span>Mensagens enviadas</span>
                    </h3>
                    <span class="badge badge-ghost badge-sm tabular-nums">
                        {{ count($pagadorDetalhe['mensagens_enviadas'] ?? []) }}
                    </span>
                </div>

                @if(empty($pagadorDetalhe['mensagens_enviadas']))
                    <p class="rounded-box border border-dashed border-base-300 bg-base-200/40 px-4 py-4 text-center text-xs text-base-content/60">
                        Nenhuma mensagem enviada para esta pessoa.
                    </p>
                @else
                    <ul class="max-h-56 divide-y divide-base-300 overflow-y-auto rounded-box border border-base-300 bg-base-100">
                        @foreach($pagadorDetalhe['mensagens_enviadas'] as $msg)
                            <li wire:key="pagador-msg-{{ $msg['id'] }}" class="flex items-center justify-between gap-3 px-3.5 py-2.5">
                                <a
                                    href="{{ route('mensagens.show', $msg['mensagem_id']) }}"
                                    wire:navigate
                                    class="link link-hover min-w-0 truncate text-sm font-medium text-base-content hover:text-primary"
                                    title="{{ $msg['titulo'] }}"
                                >
                                    {{ $msg['titulo'] }}
                                </a>
                                <span class="shrink-0 text-xs tabular-nums text-base-content/60">
                                    {{ $msg['data'] }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif

        <x-slot:footer>
            @if($pagadorDetalhe && $pagadorDetalhe['is_aprovado'] && $pagadorDetalhe['membro_id'])
                @if($pagadorDetalhe['url_foto_portao'])
                    <button
                        type="button"
                        @click="$dispatch('close-modal', { name: 'pagador-detalhe-modal' })"
                        wire:click="abrirFotoPortao({{ $pagadorDetalhe['membro_id'] }})"
                        class="btn btn-outline min-h-12"
                    >
                        <x-heroicon-o-photo class="size-5" aria-hidden="true" />
                        Foto do portão
                    </button>
                @endif

                @if($pagadorDetalhe['url_mapa'])
                    <a
                        href="{{ $pagadorDetalhe['url_mapa'] }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="btn btn-outline min-h-12"
                    >
                        <x-heroicon-o-map-pin class="size-5" aria-hidden="true" />
                        Google Maps
                    </a>
                @endif

                <a
                    href="{{ route('membros.edit', $pagadorDetalhe['membro_id']) }}"
                    wire:navigate
                    class="btn btn-ghost min-h-12"
                >
                    <x-heroicon-o-pencil class="size-5" aria-hidden="true" />
                    Editar membro
                </a>
            @endif

            <button
                type="button"
                @click="$dispatch('close-modal', { name: 'pagador-detalhe-modal' })"
                class="btn btn-primary min-h-12"
            >
                Fechar
            </button>
        </x-slot:footer>
    </x-ui.sheet>

    {{-- Bottom Sheet / Modal da Foto do Portão --}}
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
