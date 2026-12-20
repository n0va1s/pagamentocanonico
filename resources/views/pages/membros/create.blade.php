<?php

use Livewire\Attributes\Title;
use Livewire\Volt\Component;

new #[Title('Novo Membro')] class extends Component
{
    //
}; ?>

<div class="mx-auto w-full max-w-3xl space-y-5 p-4 sm:space-y-6 sm:p-6">
    <div class="breadcrumbs text-sm text-base-content/70">
        <ul>
            <li><a href="{{ route('membros.index') }}" wire:navigate>Membros</a></li>
            <li>Novo membro</li>
        </ul>
    </div>

    <x-ui.page-header
        eyebrow="Cadastros"
        title="Novo Membro"
        subtitle="Preencha os dados para cadastrar um novo associado."
        icon="user-plus"
    />

    <livewire:pages.membros.form />
</div>
