<?php

use App\Models\Membro;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Title('Editar Membro')] class extends Component
{
    public Membro $membro;

    public function mount(Membro $membro): void
    {
        $this->membro = $membro;
    }
}; ?>

<div class="mx-auto w-full max-w-3xl space-y-5 p-4 sm:space-y-6 sm:p-6">
    <div class="breadcrumbs text-sm text-base-content/70">
        <ul>
            <li><a href="{{ route('membros.index') }}" wire:navigate>Membros</a></li>
            <li>{{ $membro->nom_membro }}</li>
        </ul>
    </div>

    <x-ui.page-header
        eyebrow="Cadastros"
        title="Editar Membro"
        :subtitle="$membro->nom_membro"
        icon="user"
    />

    <livewire:pages.membros.form :membro="$membro" />
</div>
