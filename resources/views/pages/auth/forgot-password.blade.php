<x-layouts::auth :title="__('Forgot password')">
    <div class="flex flex-col gap-5">
        <x-auth-header :title="__('Forgot password')" :description="__('Enter your email to receive a password reset link')" />

        <x-auth-session-status :status="session('status')" />

        <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-4">
            @csrf

            <x-ui.input
                name="email"
                :label="__('Email address')"
                type="email"
                required
                autofocus
                placeholder="email@exemplo.com"
            />

            <button type="submit" class="btn btn-primary min-h-12 w-full" data-test="email-password-reset-link-button">
                {{ __('Email password reset link') }}
            </button>
        </form>

        <p class="text-center text-sm text-base-content/70">
            <span>{{ __('Or, return to') }}</span>
            <a href="{{ route('login') }}" wire:navigate class="link link-hover link-info ml-1 font-semibold">
                {{ __('log in') }}
            </a>
        </p>
    </div>
</x-layouts::auth>
