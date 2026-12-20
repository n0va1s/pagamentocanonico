<?php

use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Livewire\Attributes\Locked;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public array $recoveryCodes = [];

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->loadRecoveryCodes();
    }

    /**
     * Generate new recovery codes for the user.
     */
    public function regenerateRecoveryCodes(GenerateNewRecoveryCodes $generateNewRecoveryCodes): void
    {
        $generateNewRecoveryCodes(auth()->user());

        $this->loadRecoveryCodes();
    }

    /**
     * Load the recovery codes for the user.
     */
    private function loadRecoveryCodes(): void
    {
        $user = auth()->user();

        if ($user->hasEnabledTwoFactorAuthentication() && $user->two_factor_recovery_codes) {
            try {
                $this->recoveryCodes = json_decode(decrypt($user->two_factor_recovery_codes), true);
            } catch (Exception) {
                $this->addError('recoveryCodes', __('Failed to load recovery codes'));

                $this->recoveryCodes = [];
            }
        }
    }
}; ?>

<div
    class="card border border-base-300 bg-base-200/50"
    wire:cloak
    x-data="{ showRecoveryCodes: false }"
>
    <div class="card-body gap-4 p-4 sm:p-5">
        <div class="space-y-1">
            <h4 class="flex items-center gap-2 text-sm font-bold text-base-content">
                <x-heroicon-o-lock-closed class="size-4 shrink-0" aria-hidden="true" />
                {{ __('2FA recovery codes') }}
            </h4>
            <p class="text-xs text-base-content/70">
                {{ __('Recovery codes let you regain access if you lose your 2FA device. Store them in a secure password manager.') }}
            </p>
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <button
                type="button"
                x-show="!showRecoveryCodes"
                @click="showRecoveryCodes = true;"
                aria-expanded="false"
                aria-controls="recovery-codes-section"
                class="btn btn-primary min-h-12"
            >
                <x-heroicon-o-eye class="size-5" aria-hidden="true" />
                {{ __('View recovery codes') }}
            </button>

            <button
                type="button"
                x-show="showRecoveryCodes"
                x-cloak
                @click="showRecoveryCodes = false"
                aria-expanded="true"
                aria-controls="recovery-codes-section"
                class="btn btn-outline min-h-12"
            >
                <x-heroicon-o-eye-slash class="size-5" aria-hidden="true" />
                {{ __('Hide recovery codes') }}
            </button>

            @if (filled($recoveryCodes))
                <button
                    type="button"
                    x-show="showRecoveryCodes"
                    x-cloak
                    wire:click="regenerateRecoveryCodes"
                    class="btn btn-ghost min-h-12"
                >
                    <x-heroicon-o-arrow-path class="size-5" aria-hidden="true" />
                    {{ __('Regenerate codes') }}
                </button>
            @endif
        </div>

        <div
            x-show="showRecoveryCodes"
            x-cloak
            x-transition
            id="recovery-codes-section"
            class="space-y-3"
            x-bind:aria-hidden="!showRecoveryCodes"
        >
            @error('recoveryCodes')
                <div role="alert" class="alert alert-error text-sm">
                    <x-heroicon-o-x-circle class="size-5 shrink-0" aria-hidden="true" />
                    <span>{{ $message }}</span>
                </div>
            @enderror

            @if (filled($recoveryCodes))
                <div
                    class="grid grid-cols-1 gap-1.5 rounded-box border border-base-300 bg-base-100 p-4 font-mono text-sm sm:grid-cols-2"
                    role="list"
                    aria-label="{{ __('Recovery codes') }}"
                >
                    @foreach($recoveryCodes as $code)
                        <div
                            role="listitem"
                            class="select-all text-base-content"
                            wire:loading.class="opacity-50 animate-pulse"
                        >
                            {{ $code }}
                        </div>
                    @endforeach
                </div>
                <p class="text-xs text-base-content/70">
                    {{ __('Each recovery code can be used once to access your account and will be removed after use. If you need more, click Regenerate codes above.') }}
                </p>
            @endif
        </div>
    </div>
</div>
