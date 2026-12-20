<?php

use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component
{
    #[Locked]
    public bool $requiresConfirmation;

    #[Locked]
    public string $qrCodeSvg = '';

    #[Locked]
    public string $manualSetupKey = '';

    public bool $showVerificationStep = false;

    public bool $setupComplete = false;

    #[Validate('required|string|size:6', onUpdate: false)]
    public string $code = '';

    /**
     * Mount the component.
     */
    public function mount(bool $requiresConfirmation): void
    {
        $this->requiresConfirmation = $requiresConfirmation;
    }

    #[On('start-two-factor-setup')]
    public function startTwoFactorSetup(): void
    {
        $enableTwoFactorAuthentication = app(EnableTwoFactorAuthentication::class);
        $enableTwoFactorAuthentication(auth()->user());

        $this->loadSetupData();
    }

    /**
     * Load the two-factor authentication setup data for the user.
     */
    private function loadSetupData(): void
    {
        $user = auth()->user()?->fresh();

        try {
            if (! $user || ! $user->two_factor_secret) {
                throw new Exception('Two-factor setup secret is not available.');
            }

            $this->qrCodeSvg = $user->twoFactorQrCodeSvg();
            $this->manualSetupKey = decrypt($user->two_factor_secret);
        } catch (Exception) {
            $this->addError('setupData', __('Failed to fetch setup data.'));

            $this->reset('qrCodeSvg', 'manualSetupKey');
        }
    }

    /**
     * Show the two-factor verification step if necessary.
     */
    public function showVerificationIfNecessary(): void
    {
        if ($this->requiresConfirmation) {
            $this->showVerificationStep = true;

            $this->resetErrorBag();

            return;
        }

        $this->closeModal();
        $this->dispatch('two-factor-enabled');
    }

    /**
     * Confirm two-factor authentication for the user.
     */
    public function confirmTwoFactor(ConfirmTwoFactorAuthentication $confirmTwoFactorAuthentication): void
    {
        $this->validate();

        $confirmTwoFactorAuthentication(auth()->user(), $this->code);

        $this->setupComplete = true;

        $this->closeModal();

        $this->dispatch('two-factor-enabled');
    }

    /**
     * Reset two-factor verification state.
     */
    public function resetVerification(): void
    {
        $this->reset('code', 'showVerificationStep');

        $this->resetErrorBag();
    }

    /**
     * Close the two-factor authentication modal.
     */
    public function closeModal(): void
    {
        $this->reset(
            'code',
            'manualSetupKey',
            'qrCodeSvg',
            'showVerificationStep',
            'setupComplete',
        );

        $this->resetErrorBag();
        $this->dispatch('close-modal', name: 'two-factor-setup-modal');
    }

    /**
     * Get the current modal configuration state.
     */
    #[Computed]
    public function modalConfig(): array
    {
        if ($this->setupComplete) {
            return [
                'title' => __('Two-factor authentication enabled'),
                'description' => __('Two-factor authentication is now enabled. Scan the QR code or enter the setup key in your authenticator app.'),
                'buttonText' => __('Close'),
            ];
        }

        if ($this->showVerificationStep) {
            return [
                'title' => __('Verify authentication code'),
                'description' => __('Enter the 6-digit code from your authenticator app.'),
                'buttonText' => __('Continue'),
            ];
        }

        return [
            'title' => __('Enable two-factor authentication'),
            'description' => __('To finish enabling two-factor authentication, scan the QR code or enter the setup key in your authenticator app.'),
            'buttonText' => __('Continue'),
        ];
    }
}; ?>

<x-ui.sheet
    name="two-factor-setup-modal"
    max-width="md"
    x-on:close="$wire.closeModal()"
>
    <div class="space-y-5">
        <div class="flex flex-col items-center gap-3 text-center">
            <div class="flex size-12 items-center justify-center rounded-full border border-base-300 bg-base-200 text-base-content">
                <x-heroicon-o-qr-code class="size-6" aria-hidden="true" />
            </div>

            <div class="space-y-1">
                <h2 class="text-lg font-bold text-base-content">{{ $this->modalConfig['title'] }}</h2>
                <p class="text-sm text-base-content/70">{{ $this->modalConfig['description'] }}</p>
            </div>
        </div>

        @if ($showVerificationStep)
            <div class="space-y-5">
                <div
                    class="flex flex-col items-center justify-center"
                    x-data
                    x-init="$nextTick(() => $el.querySelector('input[type=text]')?.focus())"
                >
                    <x-ui.otp
                        name="code"
                        wire:model="code"
                        length="6"
                        :label="__('OTP Code')"
                    />
                </div>

                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        wire:click="resetVerification"
                        class="btn btn-outline min-h-12 flex-1"
                    >
                        {{ __('Back') }}
                    </button>

                    <button
                        type="button"
                        wire:click="confirmTwoFactor"
                        x-bind:disabled="$wire.code.length < 6"
                        class="btn btn-primary min-h-12 flex-1"
                    >
                        {{ __('Confirm') }}
                    </button>
                </div>
            </div>
        @else
            @error('setupData')
                <div role="alert" class="alert alert-error text-sm">
                    <x-heroicon-o-x-circle class="size-5 shrink-0" aria-hidden="true" />
                    <span>{{ $message }}</span>
                </div>
            @enderror

            <div class="flex justify-center">
                <div class="relative flex aspect-square w-60 items-center justify-center overflow-hidden rounded-box border border-base-300 bg-white p-3">
                    @empty($qrCodeSvg)
                        <span class="loading loading-spinner loading-lg text-neutral" aria-label="Carregando QR code"></span>
                    @else
                        <div class="flex size-full items-center justify-center">
                            {!! $qrCodeSvg !!}
                        </div>
                    @endempty
                </div>
            </div>

            <button
                type="button"
                @disabled($errors->has('setupData'))
                wire:click="showVerificationIfNecessary"
                class="btn btn-primary min-h-12 w-full"
            >
                {{ $this->modalConfig['buttonText'] }}
            </button>

            <div class="space-y-3">
                <div class="divider text-xs text-base-content/60">
                    {{ __('or, enter the code manually') }}
                </div>

                <div
                    x-data="{
                        copied: false,
                        async copy() {
                            try {
                                await navigator.clipboard.writeText(@js($manualSetupKey));
                                this.copied = true;
                                setTimeout(() => this.copied = false, 1500);
                            } catch (e) {
                                console.warn('Could not copy to clipboard');
                            }
                        }
                    }"
                    class="join w-full"
                >
                    @empty($manualSetupKey)
                        <div class="flex min-h-12 w-full items-center justify-center rounded-lg border border-base-300 bg-base-200">
                            <span class="loading loading-spinner loading-sm" aria-label="Carregando chave"></span>
                        </div>
                    @else
                        <input
                            type="text"
                            readonly
                            value="{{ $manualSetupKey }}"
                            aria-label="Chave de configuração manual"
                            class="input input-bordered join-item min-h-12 w-full font-mono text-sm"
                        />
                        <button
                            type="button"
                            @click="copy()"
                            class="btn btn-outline join-item min-h-12 min-w-12"
                            aria-label="Copiar chave manual"
                        >
                            <span x-show="!copied">
                                <x-heroicon-o-document-duplicate class="size-5" aria-hidden="true" />
                            </span>
                            <span x-show="copied" x-cloak class="text-success">
                                <x-heroicon-o-check class="size-5" aria-hidden="true" />
                            </span>
                        </button>
                    @endempty
                </div>
            </div>
        @endif
    </div>
</x-ui.sheet>
