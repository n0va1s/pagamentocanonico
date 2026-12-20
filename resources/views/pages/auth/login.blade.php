<x-layouts::auth :title="__('Log in')">
    <div class="flex flex-col gap-5">
        <x-auth-header :title="__('Log in to your account')" :description="__('Enter your email and password below to log in')" />

        <x-auth-session-status :status="session('status')" />

        <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-4">
            @csrf

            <x-ui.input
                name="email"
                :label="__('Email address')"
                type="email"
                required
                autofocus
                autocomplete="email"
                placeholder="email@exemplo.com"
            />

            <div class="relative">
                <x-ui.input
                    name="password"
                    :label="__('Password')"
                    type="password"
                    required
                    autocomplete="current-password"
                    :placeholder="__('Password')"
                    viewable
                />

                @if (Route::has('password.request'))
                    <a
                        class="link link-hover link-info absolute top-0.5 right-0 text-xs font-medium sm:text-sm"
                        href="{{ route('password.request') }}"
                        wire:navigate
                    >
                        {{ __('Forgot your password?') }}
                    </a>
                @endif
            </div>

            <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm text-base-content">
                <input
                    type="checkbox"
                    name="remember"
                    value="1"
                    class="checkbox checkbox-primary checkbox-sm"
                    @checked(old('remember'))
                />
                <span>{{ __('Remember me') }}</span>
            </label>

            <button type="submit" class="btn btn-primary min-h-12 w-full" data-test="login-button">
                {{ __('Log in') }}
            </button>
        </form>

        @if (Route::has('register'))
            <p class="text-center text-sm text-base-content/70">
                <span>{{ __('Don\'t have an account?') }}</span>
                <a href="{{ route('register') }}" wire:navigate class="link link-hover link-info ml-1 font-semibold">
                    {{ __('Sign up') }}
                </a>
            </p>
        @endif
    </div>
</x-layouts::auth>
