<?php

use App\Models\Contato;
use Livewire\Volt\Component;

new class extends Component
{
    public string $nome = '';

    public string $email = '';

    public string $mensagem = '';

    public ?int $idt_associacao = null;

    public function submitContact(): void
    {
        $associacaoMembro = auth()->user()?->membro?->idt_associacao;
        if ($associacaoMembro) {
            $this->idt_associacao = $associacaoMembro;
        }

        $this->validate([
            'nome' => 'required|string|min:3|max:100',
            'email' => 'required|email|max:100',
            'mensagem' => 'required|string|min:10|max:1000',
            'idt_associacao' => 'required|exists:associacoes,idt_associacao',
        ], [
            'nome.required' => 'O seu nome é obrigatório.',
            'nome.min' => 'O nome deve ter no mínimo 3 caracteres.',
            'email.required' => 'O e-mail é obrigatório.',
            'email.email' => 'Informe um e-mail válido.',
            'mensagem.required' => 'A mensagem é obrigatória.',
            'mensagem.min' => 'A mensagem deve ter no mínimo 10 caracteres.',
            'idt_associacao.required' => 'A associação é obrigatória.',
            'idt_associacao.exists' => 'A associação selecionada é inválida.',
        ]);

        Contato::create([
            'nome' => $this->nome,
            'email' => $this->email,
            'mensagem' => $this->mensagem,
            'idt_associacao' => $this->idt_associacao,
        ]);

        $botToken = config('services.telegram.bot_token', '');
        $chatId = config('services.telegram.contact_chat_id') ?: env('TELEGRAM_CONTACT_CHAT_ID', '');
        $enviouTelegram = false;

        if (filled($botToken) && filled($chatId)) {
            $texto = "📩 <b>Nova Mensagem de Contato</b>\n".
                     "👤 <b>Nome:</b> {$this->nome}\n".
                     "✉️ <b>E-mail:</b> {$this->email}\n".
                     "💬 <b>Mensagem:</b>\n{$this->mensagem}";
            try {
                $response = \Illuminate\Support\Facades\Http::post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $texto,
                    'parse_mode' => 'HTML',
                ]);
                $enviouTelegram = $response->successful();
            } catch (\Exception $e) {
                // ignore
            }
        }

        if ($enviouTelegram) {
            $this->dispatch('toast', variant: 'success', message: 'Mensagem enviada com sucesso para a administração!');
        } else {
            $this->dispatch('toast', variant: 'warning', message: 'Mensagem registrada localmente. (Falha temporária ao enviar ao Telegram)');
        }
        $this->reset(['nome', 'email', 'mensagem', 'idt_associacao']);
        if ($associacaoMembro) {
            $this->idt_associacao = $associacaoMembro;
        }
    }

    public function mount(): void
    {
        $user = auth()->user();
        $associacaoMembro = $user?->membro?->idt_associacao;

        if ($associacaoMembro) {
            $this->idt_associacao = $associacaoMembro;
        }
        if ($user) {
            $this->nome = $this->nome ?: $user->name;
            $this->email = $this->email ?: $user->email;
        }
    }

    public function with(): array
    {
        return [
            'associacoes' => \App\Models\Associacao::orderBy('nom_associacao')->get(),
            'associacaoFixa' => filled(auth()->user()?->membro?->idt_associacao),
        ];
    }
}; ?>

<div class="w-full">
    <form wire:submit="submitContact" class="space-y-4">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-ui.input
                label="Seu Nome"
                wire:model="nome"
                placeholder="Digite seu nome completo"
                autocomplete="name"
                required
                icon="user"
            />
            <x-ui.input
                label="Seu E-mail"
                type="email"
                wire:model="email"
                placeholder="exemplo@email.com"
                autocomplete="email"
                required
                icon="envelope"
            />
        </div>

        <x-select-associacao
            label="Associação"
            wire:model="idt_associacao"
            placeholder="Selecione a associação..."
            :hint="$associacaoFixa ? 'Vinculada automaticamente ao seu cadastro de associado.' : 'Selecione a associação para a qual deseja enviar sua mensagem.'"
            :required="! $associacaoFixa"
            :disabled="$associacaoFixa"
        />

        <x-ui.textarea
            label="Sua Mensagem"
            wire:model="mensagem"
            rows="5"
            placeholder="Escreva como a administração pode lhe ajudar..."
            required
        />

        <button
            type="submit"
            wire:loading.attr="disabled"
            class="btn btn-primary min-h-12 w-full"
        >
            <span wire:loading wire:target="submitContact" class="loading loading-spinner loading-sm" aria-hidden="true"></span>
            <x-heroicon-o-paper-airplane wire:loading.remove wire:target="submitContact" class="size-5" aria-hidden="true" />
            <span wire:loading.remove wire:target="submitContact">Enviar Mensagem</span>
            <span wire:loading wire:target="submitContact">Enviando...</span>
        </button>
    </form>
</div>
