<x-layouts::auth :title="__('Register')" maxWidth="2xl">
    <div class="flex flex-col gap-5">
        <x-auth-header :title="__('Create an account')" :description="__('Enter your details below to create your account')" />

        <x-auth-session-status :status="session('status')" />

        <form method="POST" action="{{ route('register.store') }}" class="flex flex-col gap-4">
            @csrf

            <x-select-associacao
                name="idt_associacao"
                :label="__('Associação')"
                placeholder="Selecione a associação..."
                required
            />

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <x-ui.input
                    name="num_cpf_membro"
                    label="CPF"
                    type="text"
                    inputmode="numeric"
                    maxlength="14"
                    required
                    placeholder="000.000.000-00"
                    x-data
                    x-on:input="
                        let v = $el.value.replace(/\D/g, '').slice(0, 11);
                        v = v.replace(/(\d{3})(\d)/, '$1.$2');
                        v = v.replace(/(\d{3})(\d)/, '$1.$2');
                        v = v.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
                        $el.value = v;
                    "
                />
                <x-ui.input
                    name="name"
                    :label="__('Nome')"
                    type="text"
                    required
                    autofocus
                    autocomplete="name"
                    :placeholder="__('Nome completo')"
                />
            </div>

            <x-ui.input
                name="nom_apelido"
                label="Apelido"
                type="text"
                placeholder="Como é conhecido(a)"
            />

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <x-ui.input
                    id="num_cep"
                    name="num_cep"
                    label="CEP"
                    type="text"
                    inputmode="numeric"
                    maxlength="9"
                    placeholder="00000-000"
                    x-data
                    x-on:input="
                        let v = $el.value.replace(/\D/g, '').slice(0, 8);
                        if (v.length > 5) v = v.slice(0, 5) + '-' + v.slice(5);
                        $el.value = v;
                    "
                    x-on:blur="
                        let cep = $el.value.replace(/\D/g, '');
                        if (cep.length === 8) {
                            fetch(`https://viacep.com.br/ws/${cep}/json/`)
                                .then(res => res.json())
                                .then(data => {
                                    if (!data.erro) {
                                        let address = data.logradouro || '';
                                        if (data.bairro) address += ' - ' + data.bairro;
                                        if (data.localidade) address += ' - ' + data.localidade + '/' + data.uf;
                                        let logradouroInput = document.getElementById('end_logradouro');
                                        if (logradouroInput) logradouroInput.value = address;
                                    }
                                })
                                .catch(() => {});
                        }
                    "
                />
                <x-ui.input
                    id="end_logradouro"
                    name="end_logradouro"
                    label="Endereço"
                    type="text"
                    placeholder="Ex: Rua Jerivá, Quadra 01"
                />
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <x-ui.input
                    id="end_numero"
                    name="end_numero"
                    label="Número"
                    type="text"
                    placeholder="Ex: 123"
                />
                <x-ui.input
                    id="end_complemento"
                    name="end_complemento"
                    label="Complemento"
                    type="text"
                    placeholder="Lote C - Casa 1"
                />
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <x-ui.input
                    name="tel_membro"
                    label="Celular"
                    type="tel"
                    inputmode="tel"
                    maxlength="15"
                    placeholder="(61) 98888-7777"
                    x-data
                    x-on:input="
                        let v = $el.value.replace(/\D/g, '').slice(0, 11);
                        if (v.length > 6) v = v.replace(/^(\d{2})(\d{5})(\d{0,4}).*/, '($1) $2-$3');
                        else if (v.length > 2) v = v.replace(/^(\d{2})(\d{0,5})/, '($1) $2');
                        else if (v.length > 0) v = '(' + v;
                        $el.value = v;
                    "
                />
                <x-ui.input
                    name="email"
                    :label="__('Email address')"
                    type="email"
                    required
                    autocomplete="email"
                    placeholder="seunome@gmail.com"
                />
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <x-ui.input
                    name="password"
                    :label="__('Password')"
                    type="password"
                    required
                    autocomplete="new-password"
                    :placeholder="__('Password')"
                    passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                    viewable
                />
                <x-ui.input
                    name="password_confirmation"
                    :label="__('Confirm password')"
                    type="password"
                    required
                    autocomplete="new-password"
                    :placeholder="__('Confirm password')"
                    passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                    viewable
                />
            </div>

            <button type="submit" class="btn btn-primary mt-2 min-h-12 w-full" data-test="register-user-button">
                {{ __('Create account') }}
            </button>
        </form>

        <p class="text-center text-sm text-base-content/70">
            <span>{{ __('Already have an account?') }}</span>
            <a href="{{ route('login') }}" wire:navigate class="link link-hover link-info ml-1 font-semibold">
                {{ __('Log in') }}
            </a>
        </p>
    </div>

    <script>
        (function () {
            function initAddressFields() {
                const endNumero = document.getElementById('end_numero');
                const endComplemento = document.getElementById('end_complemento');

                if (endNumero && endComplemento) {
                    if (endNumero.dataset.hasListener) return;
                    endNumero.dataset.hasListener = 'true';

                    endNumero.addEventListener('input', function () {
                        const val = this.value;
                        if (/[a-zA-Z]/.test(val)) {
                            const numbers = val.replace(/[^0-9]/g, '');
                            const letters = val.replace(/[^a-zA-Z]/g, '');
                            this.value = numbers;

                            const lotInfo = `Lote ${letters.toUpperCase()}`;
                            if (endComplemento.value.trim() === '') {
                                endComplemento.value = lotInfo;
                            } else if (!endComplemento.value.includes(lotInfo)) {
                                endComplemento.value = `${endComplemento.value.trim()} ${lotInfo}`;
                            }
                        } else {
                            this.value = val.replace(/[^0-9]/g, '');
                        }
                    });
                }
            }

            document.addEventListener('DOMContentLoaded', initAddressFields);
            document.addEventListener('livewire:navigated', initAddressFields);
        })();
    </script>
</x-layouts::auth>
