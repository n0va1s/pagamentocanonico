<?php

use App\Concerns\PasswordValidationRules;
use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{
    use PasswordValidationRules;

    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => $this->currentPasswordRules(),
        ]);

        tap(Auth::user(), $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<x-ui.sheet
    name="confirm-user-deletion"
    :title="__('Are you sure you want to delete your account?')"
    :subtitle="__('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.')"
    max-width="lg"
    :open="$errors->isNotEmpty()"
>
    <form method="POST" wire:submit="deleteUser" class="space-y-4">
        <x-ui.input
            wire:model="password"
            :label="__('Password')"
            type="password"
            viewable
        />

        <div class="flex flex-wrap justify-end gap-2 pt-2">
            <button
                type="button"
                @click="$dispatch('close-modal', { name: 'confirm-user-deletion' })"
                class="btn btn-ghost min-h-12"
            >
                {{ __('Cancel') }}
            </button>

            <button
                type="submit"
                class="btn btn-error min-h-12"
                data-test="confirm-delete-user-button"
            >
                {{ __('Delete account') }}
            </button>
        </div>
    </form>
</x-ui.sheet>
