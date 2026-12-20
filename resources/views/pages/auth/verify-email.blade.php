<x-layouts::auth :title="__('Email verification')">
    <div class="flex flex-col gap-5">
        <x-auth-header
            :title="__('Email verification')"
            :description="__('Please verify your email address by clicking on the link we just emailed to you.')"
        />

        @if (session('status') == 'verification-link-sent')
            <div role="status" class="alert alert-success text-sm">
                <x-heroicon-o-check-circle class="size-5 shrink-0" aria-hidden="true" />
                <span>{{ __('A new verification link has been sent to the email address you provided during registration.') }}</span>
            </div>
        @endif

        <div class="flex flex-col gap-3">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="btn btn-primary min-h-12 w-full">
                    {{ __('Resend verification email') }}
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-ghost min-h-12 w-full" data-test="logout-button">
                    {{ __('Log out') }}
                </button>
            </form>
        </div>
    </div>
</x-layouts::auth>
