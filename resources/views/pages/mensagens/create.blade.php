<?php

use App\Models\Associacao;
use App\Models\Membro;
use App\Models\Mensagem;
use App\Models\MensagemEnvio;
use App\Models\Ofx;
use App\Models\Resumo;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Title('Nova Mensagem')] class extends Component
{
    public ?int $associacaoId = null;

    public string $nom_campanha = '';

    public string $txt_mensagem = '';

    public string $tip_destinatario = 'A'; // A - Todos, D - Adimplentes, I - Inadimplentes

    public int $previewSpinCounter = 0;

    public function mount(): void
    {
        $primeiraAssociacao = Associacao::orderBy('nom_associacao', 'asc')->first();
        if ($primeiraAssociacao) {
            $this->associacaoId = $primeiraAssociacao->idt_associacao;
        }
        $this->txt_mensagem = '{Olá|Oi|Tudo bem?}, {nome}! Confirmamos que seu cadastro na associação {associacao} está atualizado.';
        $this->nom_campanha = 'Informativo Geral - '.($primeiraAssociacao ? $primeiraAssociacao->nom_associacao : '');
    }

    public function updatedAssociacaoId($value): void
    {
        $associacao = Associacao::find($value);
        if ($associacao) {
            $this->nom_campanha = 'Informativo Geral - '.$associacao->nom_associacao;
        }
    }

    public function girarPrevia(): void
    {
        $this->previewSpinCounter++;
    }

    #[Computed]
    public function associacoes(): \Illuminate\Database\Eloquent\Collection
    {
        return Associacao::orderBy('nom_associacao', 'asc')->get();
    }

    #[Computed]
    public function destinatariosEstimados(): array
    {
        return $this->obterDestinatarios();
    }

    #[Computed]
    public function previewText(): string
    {
        $spin = $this->previewSpinCounter;

        if (! $this->txt_mensagem) {
            return 'Digite uma mensagem para ver a prévia...';
        }

        $data = [
            'nome' => 'Maria Silva',
            'apelido' => 'Mari',
            'associacao' => 'Associação Exemplo',
            'participante' => 'Maria Silva',
            'responsavel_nome' => '',
        ];

        if ($this->associacaoId) {
            $associacao = Associacao::find($this->associacaoId);
            if ($associacao) {
                $data['associacao'] = $associacao->nom_associacao;
            }

            $dest = $this->obterDestinatarios();
            if (! empty($dest)) {
                $primeiro = $dest[0];
                $data['nome'] = $primeiro['nom_destinatario'];
            }
        }

        return Mensagem::formatar($this->txt_mensagem, $data);
    }

    public function criarCampanha()
    {
        $this->validate([
            'associacaoId' => 'required|exists:associacoes,idt_associacao',
            'nom_campanha' => 'required|string|max:150',
            'txt_mensagem' => 'required|string',
            'tip_destinatario' => 'required|in:A,D,I',
        ]);

        $destinatarios = $this->obterDestinatarios();

        if (count($destinatarios) === 0) {
            $this->dispatch('toast', variant: 'error', message: 'Nenhum destinatário com telefone válido foi encontrado.');

            return;
        }

        $mensagem = Mensagem::create([
            'idt_associacao' => $this->associacaoId,
            'usu_inclusao' => auth()->id(),
            'nom_campanha' => $this->nom_campanha,
            'txt_mensagem' => $this->txt_mensagem,
            'tip_destinatario' => $this->tip_destinatario,
            'qtd_impactados' => count($destinatarios),
        ]);

        foreach ($destinatarios as $dest) {
            MensagemEnvio::create([
                'idt_mensagem' => $mensagem->idt_mensagem,
                'nom_destinatario' => $dest['nom_destinatario'],
                'tel_destinatario' => $dest['tel_destinatario'],
                'nom_responsavel' => null,
                'ind_enviado' => false,
                'dat_envio' => null,
            ]);
        }

        $this->dispatch('toast', variant: 'success', message: __('messages.alerts.success.saved'));

        return redirect()->route('mensagens.show', ['mensagem' => $mensagem->idt_mensagem]);
    }

    private function obterDestinatarios(): array
    {
        if (! $this->associacaoId) {
            return [];
        }

        $destinatarios = [];
        $latestOfx = Ofx::latest()->first();
        $membros = Membro::where('idt_associacao', $this->associacaoId)->get();

        foreach ($membros as $membro) {
            $telefone = $membro->tel_membro;
            if (! $telefone) {
                continue;
            }

            $isOverdue = false;
            if ($latestOfx) {
                $isOverdue = Resumo::where('idt_ofx', $latestOfx->idt_ofx)
                    ->where('idt_membro', $membro->idt_membro)
                    ->where('ind_pago', false)
                    ->exists();
            }

            if ($this->tip_destinatario === 'D' && $isOverdue) {
                continue;
            }
            if ($this->tip_destinatario === 'I' && ! $isOverdue) {
                continue;
            }

            $destinatarios[] = [
                'nom_destinatario' => $membro->nom_membro,
                'tel_destinatario' => \App\Services\PhoneService::clean($telefone),
                'nom_responsavel' => null,
            ];
        }

        return $destinatarios;
    }
}; ?>

<div class="mx-auto w-full max-w-5xl space-y-5 p-4 sm:space-y-6 sm:p-6">
    <div class="breadcrumbs text-sm text-base-content/70">
        <ul>
            <li><a href="{{ route('mensagens.index') }}" wire:navigate>Mensagens</a></li>
            <li>Nova Mensagem</li>
        </ul>
    </div>

    <x-ui.page-header
        eyebrow="Comunicação"
        title="Configurar Nova Mensagem"
        subtitle="Escolha a associação, defina o público e elabore um modelo com mensagens rotativas (Spintax) anti-bloqueio."
        icon="chat-bubble-left-right"
    />

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-3">
        <div class="card border border-base-300 bg-base-100 xl:col-span-2">
            <div class="card-body p-4 sm:p-6">
                <form wire:submit="criarCampanha" class="space-y-5">
                    <x-select-associacao
                        wire:model.live="associacaoId"
                        label="Associação Associada"
                        placeholder="Selecione uma associação..."
                    />

                    <fieldset class="fieldset w-full">
                        <legend class="fieldset-legend text-sm font-medium text-base-content">Público-Alvo</legend>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <label class="flex cursor-pointer items-start gap-3 rounded-box border p-3.5 transition {{ $tip_destinatario === 'A' ? 'border-primary bg-primary/5' : 'border-base-300 hover:bg-base-200/60' }}">
                                <input type="radio" wire:model.live="tip_destinatario" value="A" class="radio radio-primary radio-sm mt-0.5" />
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold text-base-content">Todos</span>
                                    <span class="block text-xs text-base-content/70">Todos os associados com telefone.</span>
                                </span>
                            </label>

                            <label class="flex cursor-pointer items-start gap-3 rounded-box border p-3.5 transition {{ $tip_destinatario === 'D' ? 'border-primary bg-primary/5' : 'border-base-300 hover:bg-base-200/60' }}">
                                <input type="radio" wire:model.live="tip_destinatario" value="D" class="radio radio-primary radio-sm mt-0.5" />
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold text-base-content">Adimplentes</span>
                                    <span class="block text-xs text-base-content/70">Contribuições em dia.</span>
                                </span>
                            </label>

                            <label class="flex cursor-pointer items-start gap-3 rounded-box border p-3.5 transition {{ $tip_destinatario === 'I' ? 'border-primary bg-primary/5' : 'border-base-300 hover:bg-base-200/60' }}">
                                <input type="radio" wire:model.live="tip_destinatario" value="I" class="radio radio-primary radio-sm mt-0.5" />
                                <span class="min-w-0">
                                    <span class="block text-sm font-semibold text-base-content">Inadimplentes</span>
                                    <span class="block text-xs text-base-content/70">Contribuições pendentes.</span>
                                </span>
                            </label>
                        </div>
                        @error('tip_destinatario')
                            <p role="alert" class="label text-xs text-error whitespace-normal">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <x-ui.input
                        wire:model="nom_campanha"
                        label="Título da Campanha"
                        placeholder="Ex: Aviso Importante - Mensalidades"
                        required
                    />

                    <x-ui.textarea
                        wire:model.live="txt_mensagem"
                        label="Mensagem (Template)"
                        rows="6"
                        placeholder="Digite a mensagem..."
                        required
                    />

                    <div class="rounded-box border border-base-300 bg-base-200/60 p-3.5 text-xs text-base-content/80">
                        <p class="flex items-center gap-1.5 font-bold text-base-content">
                            <x-heroicon-o-information-circle class="size-4 text-info" aria-hidden="true" />
                            Dicas de Customização
                        </p>
                        <ul class="mt-2 list-disc space-y-1 pl-5">
                            <li><strong>{nome}</strong>: Nome do associado.</li>
                            <li><strong>{associacao}</strong>: Nome da associação.</li>
                            <li><strong>{Saudação1|Saudação2}</strong>: Blocos rotativos (ex: <code>{Olá|Oi|Bom dia}</code>) para evitar bloqueio por spam.</li>
                        </ul>
                    </div>

                    <div class="flex flex-col gap-3 border-t border-base-300 pt-4 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-sm text-base-content/70">
                            Destinatários estimados:
                            <strong class="tabular-nums text-base-content">{{ count($this->destinatariosEstimados) }} contatos válidos</strong>
                        </p>

                        <button type="submit" wire:loading.attr="disabled" class="btn btn-primary min-h-12 w-full sm:w-auto">
                            Criar e Iniciar Envios
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Prévia --}}
        <aside class="space-y-3 xl:sticky xl:top-6">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-sm font-bold uppercase tracking-wider text-base-content/80">Prévia do Envio</h2>
                @if (str_contains($txt_mensagem, '|'))
                    <button type="button" wire:click="girarPrevia" class="btn btn-ghost btn-xs min-h-9">
                        <x-heroicon-o-arrow-path class="size-4" aria-hidden="true" />
                        Girar Spintax
                    </button>
                @endif
            </div>

            <div class="overflow-hidden rounded-box border border-base-300 bg-base-200 shadow-sm">
                <div class="flex items-center gap-3 bg-success px-4 py-3 text-success-content">
                    <span class="flex size-8 items-center justify-center rounded-full bg-base-100 text-xs font-bold text-success">W</span>
                    <div>
                        <p class="text-xs font-bold">WhatsApp Preview</p>
                        <p class="text-[11px] opacity-85">online</p>
                    </div>
                </div>
                <div class="min-h-56 p-4">
                    <div class="max-w-[90%] whitespace-pre-wrap rounded-box rounded-tl-none border border-base-300 bg-base-100 p-3 text-xs leading-relaxed text-base-content shadow-xs">
                        {{ $this->previewText }}
                    </div>
                </div>
            </div>
        </aside>
    </div>
</div>
