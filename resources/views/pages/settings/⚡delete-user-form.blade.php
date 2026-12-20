<?php

use Livewire\Component;

new class extends Component {}; ?>

<section class="mt-8 space-y-4 border-t border-base-300 pt-6">
    <div>
        <h3 class="text-base font-bold text-base-content">{{ __('Delete account') }}</h3>
        <p class="mt-1 text-sm text-base-content/70">{{ __('Delete your account and all of its resources') }}</p>
    </div>

    <button
        type="button"
        x-data
        @click="$dispatch('open-modal', { name: 'confirm-user-deletion' })"
        class="btn btn-error min-h-12"
        data-test="delete-user-button"
    >
        {{ __('Delete account') }}
    </button>

    <livewire:pages::settings.delete-user-modal />
</section>
