<x-layouts::auth :title="__('Two-factor authentication')">
    <div
        class="flex flex-col gap-5"
        x-cloak
        x-data="{
            showRecoveryInput: @js($errors->has('recovery_code')),
            code: '',
            recovery_code: '',
            focusOtp() {
                this.$nextTick(() => this.$refs.otp?.querySelector('input[type=text]')?.focus());
            },
            init() {
                if (! this.showRecoveryInput) {
                    this.focusOtp();
                }
            },
            toggleInput() {
                this.showRecoveryInput = !this.showRecoveryInput;
                this.code = '';
                this.recovery_code = '';
                this.$nextTick(() => {
                    this.showRecoveryInput
                        ? document.getElementById('input-recovery_code')?.focus()
                        : this.focusOtp();
                });
            },
        }"
    >
        <div x-show="!showRecoveryInput">
            <x-auth-header
                :title="__('Authentication code')"
                :description="__('Enter the authentication code provided by your authenticator application.')"
            />
        </div>

        <div x-show="showRecoveryInput">
            <x-auth-header
                :title="__('Recovery code')"
                :description="__('Please confirm access to your account by entering one of your emergency recovery codes.')"
            />
        </div>

        <form method="POST" action="{{ route('two-factor.login.store') }}" class="flex flex-col gap-5">
            @csrf

            <div x-show="!showRecoveryInput" x-ref="otp" class="py-1">
                <x-ui.otp
                    x-model="code"
                    length="6"
                    name="code"
                    :label="__('OTP Code')"
                />
            </div>

            <div x-show="showRecoveryInput">
                <x-ui.input
                    type="text"
                    name="recovery_code"
                    label="Código de recuperação"
                    x-bind:required="showRecoveryInput"
                    autocomplete="one-time-code"
                    x-model="recovery_code"
                />
            </div>

            <button type="submit" class="btn btn-primary min-h-12 w-full">
                {{ __('Continue') }}
            </button>

            <div class="text-center text-sm text-base-content/70">
                <span>{{ __('or you can') }}</span>
                <button
                    type="button"
                    @click="toggleInput()"
                    class="link link-hover link-info ml-1 font-medium"
                >
                    <span x-show="!showRecoveryInput">{{ __('login using a recovery code') }}</span>
                    <span x-show="showRecoveryInput">{{ __('login using an authentication code') }}</span>
                </button>
            </div>
        </form>
    </div>
</x-layouts::auth>
