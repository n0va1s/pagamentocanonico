<?php

use App\Models\Associacao;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Title('Editar Associação')] class extends Component
{
    public Associacao $associacao;

    public function mount(Associacao $associacao): void
    {
        if (! auth()->user()->isAdmin()) {
            abort(403, 'Acesso não autorizado.');
        }
        $this->associacao = $associacao;
    }
}; ?>

<div class="mx-auto w-full max-w-4xl space-y-5 p-4 sm:space-y-6 sm:p-6">
    <div class="breadcrumbs text-sm text-base-content/70">
        <ul>
            <li><a href="{{ route('associacoes.index') }}" wire:navigate>Associações</a></li>
            <li>{{ $associacao->nom_associacao }}</li>
        </ul>
    </div>

    <x-ui.page-header
        eyebrow="Cadastros"
        title="Editar Associação"
        subtitle="Atualize os dados da associação abaixo."
        icon="building-office-2"
    >
        <x-slot:actions>
            <a href="{{ route('associacoes.index') }}" wire:navigate class="btn btn-ghost min-h-12">
                <x-heroicon-o-arrow-left class="size-5" aria-hidden="true" />
                Voltar
            </a>
        </x-slot:actions>
    </x-ui.page-header>

    <livewire:pages.associacoes.form :associacao="$associacao" />
</div>
