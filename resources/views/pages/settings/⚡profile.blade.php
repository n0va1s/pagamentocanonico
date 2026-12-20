<?php

use App\Concerns\ProfileValidationRules;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Configurações de perfil')] class extends Component
{
    use ProfileValidationRules;

    public string $name = '';

    public string $email = '';

    public bool $hasMembro = false;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $user = Auth::user();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->hasMembro = (bool) $user->membro?->exists;
    }

    #[On('profile-updated')]
    public function syncUserFromProfile(): void
    {
        $user = Auth::user()->fresh();
        $this->name = $user->name;
        $this->email = $user->email;
    }

    /**
     * Update the profile information for authenticated users without a linked Membro.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate($this->profileRules($user->id));

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->dispatch('toast', variant: 'success', message: __('Profile updated.'));
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        $this->dispatch('toast', variant: 'info', message: __('A new verification link has been sent to your email address.'));
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return Auth::user() instanceof MustVerifyEmail && ! Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        return ! Auth::user() instanceof MustVerifyEmail
            || (Auth::user() instanceof MustVerifyEmail && Auth::user()->hasVerifiedEmail());
    }
}; ?>

<section class="mx-auto w-full max-w-7xl space-y-6 p-4 sm:p-6">
    <div class="mx-auto w-full max-w-2xl">
        @include('partials.settings-heading')
    </div>

    <x-pages::settings.layout :heading="__('Profile')" :subheading="__('Update your name and email address')">
        @if ($hasMembro)
            <div>
                <livewire:pages.membros.form :membro="auth()->user()->membro" :modo-perfil="true" />
            </div>
        @else
            <form wire:submit="updateProfileInformation" class="w-full space-y-4">
                <x-ui.input wire:model="name" :label="__('Name')" type="text" required autofocus autocomplete="name" />

                <div>
                    <x-ui.input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />

                    @if ($this->hasUnverifiedEmail)
                        <p class="mt-3 text-sm text-warning">
                            {{ __('Your email address is unverified.') }}
                            <button
                                type="button"
                                wire:click.prevent="resendVerificationNotification"
                                class="link link-hover font-semibold"
                            >
                                {{ __('Click here to re-send the verification email.') }}
                            </button>
                        </p>
                    @endif
                </div>

                <div class="flex items-center gap-4 pt-2">
                    <button type="submit" class="btn btn-primary min-h-12" data-test="update-profile-button">
                        {{ __('Save') }}
                    </button>
                </div>
            </form>
        @endif

        @if ($this->showDeleteUser)
            <livewire:pages::settings.delete-user-form />
        @endif
    </x-pages::settings.layout>
</section>
