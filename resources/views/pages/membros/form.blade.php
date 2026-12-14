<?php

use App\Enums\Perfil;
use App\Models\Membro;
use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    public ?Membro $membro = null;

    public bool $modoPerfil = false;

    // Dados pessoais
    public ?int $idt_associacao          = null;
    public string $nom_membro            = '';
    public string $num_cpf_membro        = '';
    public string $nom_apelido           = '';
    public string $eml_membro            = '';
    public string $tel_membro            = '';

    // Endereço e localização
    public string $num_cep               = '';
    public string $end_logradouro        = '';
    public string $end_numero            = '';
    public string $end_complemento       = '';
    public ?string $num_latitude         = null;
    public ?string $num_longitude        = null;
    public $fotoPortao                   = null;
    public ?string $arq_foto_portao_atual = null;

    // Associação
    public string $tip_associado         = '';
    public ?string $dat_adesao           = null;

    public function mount(?Membro $membro = null, bool $modoPerfil = false): void
    {
        $this->modoPerfil = $modoPerfil;
        $this->membro = $modoPerfil ? Auth::user()->membro : $membro;

        if ($this->membro?->exists) {
            $membroAtual = $this->membro;
            $this->idt_associacao        = $membroAtual->idt_associacao;
            $this->nom_membro            = $modoPerfil ? Auth::user()->name : $membroAtual->nom_membro;
            $this->num_cpf_membro        = $membroAtual->num_cpf_membro ?? '';
            $this->nom_apelido           = $membroAtual->nom_apelido ?? '';
            $this->eml_membro            = $modoPerfil ? Auth::user()->email : $membroAtual->eml_membro;
            $this->tel_membro            = $membroAtual->tel_membro ?? '';
            $this->num_cep               = $membroAtual->num_cep ?? '';
            $this->end_logradouro        = $membroAtual->end_logradouro ?? '';
            $this->end_numero            = $membroAtual->end_numero ?? '';
            $this->end_complemento       = $membroAtual->end_complemento ?? '';
            $this->num_latitude          = $membroAtual->num_latitude !== null ? (string) $membroAtual->num_latitude : null;
            $this->num_longitude         = $membroAtual->num_longitude !== null ? (string) $membroAtual->num_longitude : null;
            $this->arq_foto_portao_atual = $membroAtual->arq_foto_portao;
            $this->tip_associado         = $membroAtual->tip_associado->value ?? '';
            $this->dat_adesao            = $membroAtual->dat_adesao?->format('Y-m-d') ?? ($membroAtual->created_at?->format('Y-m-d') ?? date('Y-m-d'));

        } else {
            $this->idt_associacao        = auth()->user()->membro?->idt_associacao;
            $this->tip_associado         = Perfil::MEMBRO->value;
            $this->dat_adesao            = date('Y-m-d');
        }

        // Auto-select association if it is empty and only 1 association exists
        if (! $this->modoPerfil && empty($this->idt_associacao)) {
            $firstAssoc = \App\Models\Associacao::first();
            if ($firstAssoc && \App\Models\Associacao::count() === 1) {
                $this->idt_associacao = $firstAssoc->idt_associacao;
            }
        }
    }

    private function podeEditarDataAdesao(): bool
    {
        $user = Auth::user();

        return $user->isAdmin() || $user->isDiretor();
    }

    private function podeEditarTipoAssociado(): bool
    {
        $user = Auth::user();

        if ($user->isAdmin()) {
            return true;
        }

        if (! $user->isDiretor()) {
            return false;
        }

        // Diretor pode definir/alterar tipo, exceto de um membro que já seja Administrador
        return ! $this->membro?->exists || $this->membro->tip_associado !== Perfil::ADMIN;
    }

    /**
     * @return array<int, Perfil>
     */
    private function tiposAssociadoPermitidos(): array
    {
        if (Auth::user()->isAdmin()) {
            return Perfil::cases();
        }

        return array_values(array_filter(
            Perfil::cases(),
            fn (Perfil $perfil) => $perfil !== Perfil::ADMIN,
        ));
    }

    protected function regras(): array
    {
        $ignorarId = $this->membro?->idt_membro;
        $editando = $this->membro?->exists ?? false;

        $regrasEmail = [
            'required',
            'email',
            'max:255',
            Rule::unique('membros', 'eml_membro')->ignore($ignorarId, 'idt_membro'),
        ];

        if ($this->modoPerfil) {
            $regrasEmail[] = Rule::unique(User::class, 'email')->ignore(Auth::id());
        }

        $regras = [
            'nom_membro'             => ['required', 'string', 'max:255'],
            'nom_apelido'            => ['nullable', 'string', 'max:100'],
            'eml_membro'             => $regrasEmail,
            'tel_membro'             => ['nullable', 'string', 'max:20', new \App\Rules\Telefone],
            'num_cep'                => ['nullable', 'string', 'max:10'],
            'end_logradouro'         => ['nullable', 'string', 'max:150'],
            'end_numero'             => ['nullable', 'string', 'max:20'],
            'end_complemento'        => ['nullable', 'string', 'max:150'],
            'num_latitude'           => $editando
                ? ['nullable', 'required_with:num_longitude', 'numeric', 'between:-90,90']
                : ['required', 'numeric', 'between:-90,90'],
            'num_longitude'          => $editando
                ? ['nullable', 'required_with:num_latitude', 'numeric', 'between:-180,180']
                : ['required', 'numeric', 'between:-180,180'],
            'fotoPortao'             => $editando
                ? ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120']
                : ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];

        if ($this->podeEditarDataAdesao()) {
            $regras['dat_adesao'] = ['nullable', 'date'];
        }

        if (! $editando) {
            $regras['idt_associacao'] = ['required', 'exists:associacoes,idt_associacao'];
            $regras['num_cpf_membro'] = ['required', 'string', 'max:14', new \App\Rules\Cpf, Rule::unique('membros', 'num_cpf_membro')->ignore($ignorarId, 'idt_membro')];
        }

        if ($this->podeEditarTipoAssociado()) {
            $regras['tip_associado'] = [
                'required',
                Rule::in(array_map(fn (Perfil $perfil) => $perfil->value, $this->tiposAssociadoPermitidos())),
            ];
        }

        return $regras;
    }

    protected function mensagens(): array
    {
        return [
            'idt_associacao.required' => 'A associação é obrigatória.',
            'idt_associacao.exists'   => 'A associação selecionada é inválida.',
            'nom_membro.required'    => 'O nome do membro é obrigatório.',
            'num_cpf_membro.required' => 'O CPF do membro é obrigatório.',
            'num_cpf_membro.unique'   => 'Este CPF já está cadastrado.',
            'num_cpf_membro.max'      => 'O CPF não pode ultrapassar 14 caracteres.',
            'eml_membro.required'    => 'O e-mail é obrigatório.',
            'eml_membro.email'       => 'Informe um e-mail válido.',
            'eml_membro.unique'      => 'Este e-mail já está cadastrado.',
            'num_latitude.required'      => 'A latitude é obrigatória.',
            'num_latitude.required_with' => 'Informe a latitude junto com a longitude.',
            'num_latitude.numeric'       => 'A latitude deve ser um número válido.',
            'num_latitude.between'       => 'A latitude deve estar entre -90 e 90.',
            'num_longitude.required'      => 'A longitude é obrigatória.',
            'num_longitude.required_with' => 'Informe a longitude junto com a latitude.',
            'num_longitude.numeric'       => 'A longitude deve ser um número válido.',
            'num_longitude.between'       => 'A longitude deve estar entre -180 e 180.',
            'fotoPortao.required'         => 'A foto do portão é obrigatória.',
            'fotoPortao.image'            => 'O arquivo deve ser uma imagem válida.',
            'fotoPortao.mimes'            => 'A foto do portão deve estar no formato JPG, PNG ou WEBP.',
            'fotoPortao.max'              => 'A foto do portão deve ter no máximo 5MB.',
            'tip_associado.required' => 'O tipo de associação é obrigatório.',
            'tip_associado.enum'     => 'O tipo de associação selecionado é inválido.',
            'tip_associado.in'       => 'Você não tem permissão para atribuir o tipo de associação selecionado.',
        ];
    }

    private function normalizarCoordenada(?string $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        $limpo = str_replace(',', '.', trim($valor));

        return $limpo === '' ? null : $limpo;
    }

    private function normalizarNumeroEComplemento(): void
    {
        if ($this->end_numero === '') {
            return;
        }

        $digits = preg_replace('/[^0-9]/', '', $this->end_numero);
        $letters = trim(preg_replace('/[^a-zA-Z]/', '', $this->end_numero));

        $this->end_numero = $digits;

        if ($letters !== '') {
            $loteSuffix = 'Lote '.strtoupper($letters);
            if (trim($this->end_complemento) === '') {
                $this->end_complemento = $loteSuffix;
            } elseif (! str_contains($this->end_complemento, $loteSuffix)) {
                $this->end_complemento = trim($this->end_complemento).' '.$loteSuffix;
            }
        }
    }

    public function salvar(): void
    {
        if ($this->modoPerfil) {
            $this->membro = Auth::user()->membro;
            if (! $this->membro?->exists) {
                abort(403);
            }
        } elseif (! auth()->user()->isAdmin()) {
            $this->idt_associacao = auth()->user()->membro?->idt_associacao;
        }

        if (! $this->membro?->exists) {
            $this->num_cpf_membro = \App\Services\CpfService::format($this->num_cpf_membro) ?? '';
        }

        $this->tel_membro = \App\Services\PhoneService::format($this->tel_membro) ?? '';
        $this->normalizarNumeroEComplemento();
        $this->num_latitude = $this->normalizarCoordenada($this->num_latitude);
        $this->num_longitude = $this->normalizarCoordenada($this->num_longitude);

        $dados = $this->validate($this->regras(), $this->mensagens());
        unset($dados['fotoPortao']);

        if ($this->fotoPortao) {
            $novoCaminho = $this->fotoPortao->store('membros/portoes', 'public');

            if ($this->membro?->exists && $this->membro->arq_foto_portao && Storage::disk('public')->exists($this->membro->arq_foto_portao)) {
                Storage::disk('public')->delete($this->membro->arq_foto_portao);
            }

            $dados['arq_foto_portao'] = $novoCaminho;
            $this->arq_foto_portao_atual = $novoCaminho;
            $this->fotoPortao = null;
        }

        if ($this->modoPerfil) {
            $user = Auth::user();

            DB::transaction(function () use ($user, $dados) {
                $user->fill([
                    'name' => $dados['nom_membro'],
                    'email' => $dados['eml_membro'],
                ]);

                if ($user->isDirty('email')) {
                    $user->email_verified_at = null;
                }

                $user->save();
                $this->membro->update($dados);
            });

            $this->dispatch('profile-updated');
            \Flux::toast(variant: 'success', text: __('Profile updated.'));

            return;
        }

        if ($this->membro?->exists) {
            $this->membro->update($dados);
            \Flux::toast(variant: 'success', text: __('messages.alerts.success.saved'));
        } else {
            $dados['ind_aprovado'] = true; // Auto approve manually created members
            Membro::create($dados);
            \Flux::toast(variant: 'success', text: __('messages.alerts.success.saved'));
            $this->redirecionar();
        }
    }

    public function resendVerificationNotification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        \Flux::toast(text: __('A new verification link has been sent to your email address.'));
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return $this->modoPerfil
            && Auth::user() instanceof MustVerifyEmail
            && ! Auth::user()->hasVerifiedEmail();
    }

    public function redirecionar(): void
    {
        $this->redirectRoute('membros.index', navigate: true);
    }

    public function with(): array
    {
        $podeEditarTipo = $this->podeEditarTipoAssociado();

        return [
            'tiposAssociado' => $podeEditarTipo ? $this->tiposAssociadoPermitidos() : Perfil::cases(),
            'associacoes'    => \App\Models\Associacao::orderBy('nom_associacao')->get(),
            'editando'       => $this->membro?->exists ?? false,
            'podeEditarDataAdesao' => $this->podeEditarDataAdesao(),
            'podeEditarTipoAssociado' => $podeEditarTipo,
        ];
    }
}; ?>

<div>
    <form wire:submit="salvar" class="space-y-6">

        {{-- Bloco 1: Identificação --}}
        <flux:card class="space-y-5">
            <div class="pb-3 border-b border-neutral-200 dark:border-neutral-700">
                <h2 class="text-base font-semibold text-neutral-800 dark:text-neutral-100 flex items-center gap-2">
                    <flux:icon name="identification" class="size-5 text-blue-600" /> Identificação
                </h2>
                <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                    Dados pessoais de identificação do membro.
                </p>
            </div>

            {{-- CPF & Nome --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <flux:field>
                    <flux:label required for="num_cpf_membro">CPF</flux:label>
                    <flux:input
                        id="num_cpf_membro"
                        wire:model="num_cpf_membro"
                        type="text"
                        autocomplete="off"
                        :disabled="$editando"
                    />
                    <flux:error name="num_cpf_membro" />
                </flux:field>

                <flux:field>
                    <flux:label required for="nom_membro">Nome</flux:label>
                    <flux:input
                        id="nom_membro"
                        wire:model="nom_membro"
                        type="text"
                        autocomplete="off"
                    />
                    <flux:error name="nom_membro" />
                </flux:field>
            </div>

            {{-- Apelido --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <flux:field class="md:col-span-2">
                    <flux:label for="nom_apelido">Apelido</flux:label>
                    <flux:input
                        id="nom_apelido"
                        wire:model="nom_apelido"
                        type="text"
                        placeholder="Como é conhecido(a)"
                        autocomplete="off"
                    />
                    <flux:error name="nom_apelido" />
                </flux:field>
            </div>
        </flux:card>

        {{-- Bloco 2: Endereço --}}
        <flux:card class="space-y-5">
            <div class="pb-3 border-b border-neutral-200 dark:border-neutral-700">
                <h2 class="text-base font-semibold text-neutral-800 dark:text-neutral-100 flex items-center gap-2">
                    <flux:icon name="map-pin" class="size-5 text-blue-600" /> Endereço
                </h2>
                <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                    Localização do imóvel, coordenadas geográficas e foto do portão.
                </p>
            </div>

            {{-- CEP & Logradouro --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <flux:field>
                    <flux:label for="num_cep">CEP</flux:label>
                    <flux:input
                        id="num_cep"
                        wire:model="num_cep"
                        type="text"
                        mask="99999-999"
                        placeholder="00000-000"
                        x-on:blur="
                            let cep = $el.value.replace(/\D/g, '');
                            if (cep.length === 8) {
                                fetch(`https://viacep.com.br/ws/${cep}/json/`)
                                    .then(res => res.json())
                                    .then(data => {
                                        if (!data.erro) {
                                            let address = data.logradouro;
                                            if (data.bairro) address += ' - ' + data.bairro;
                                            if (data.localidade) address += ' - ' + data.localidade + '/' + data.uf;
                                            $wire.set('end_logradouro', address);
                                        }
                                    });
                            }
                        "
                    />
                    <flux:error name="num_cep" />
                </flux:field>

                <flux:field>
                    <flux:label for="end_logradouro">Endereço</flux:label>
                    <flux:input
                        id="end_logradouro"
                        wire:model="end_logradouro"
                        type="text"
                        placeholder="Rua, Avenida, etc."
                    />
                    <flux:error name="end_logradouro" />
                </flux:field>
            </div>

            {{-- Número & Complemento --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <flux:field>
                    <flux:label for="end_numero">Número</flux:label>
                    <flux:input
                        id="end_numero"
                        wire:model="end_numero"
                        type="text"
                        placeholder="Nº"
                        x-on:input="
                            let val = $el.value;
                            if (/[a-zA-Z]/.test(val)) {
                                let numbers = val.replace(/[^0-9]/g, '');
                                let letters = val.replace(/[^a-zA-Z]/g, '');
                                $el.value = numbers;
                                $wire.set('end_numero', numbers);

                                let lotInfo = 'Lote ' + letters.toUpperCase();
                                let compVal = $wire.get('end_complemento') || '';
                                if (compVal.trim() === '') {
                                    $wire.set('end_complemento', lotInfo);
                                } else if (!compVal.includes(lotInfo)) {
                                    $wire.set('end_complemento', compVal.trim() + ' ' + lotInfo);
                                }
                            } else {
                                let numbers = val.replace(/[^0-9]/g, '');
                                $el.value = numbers;
                                $wire.set('end_numero', numbers);
                            }
                        "
                    />
                    <flux:error name="end_numero" />
                </flux:field>

                <flux:field>
                    <flux:label for="end_complemento">Complemento</flux:label>
                    <flux:input
                        id="end_complemento"
                        wire:model="end_complemento"
                        type="text"
                        placeholder="Apto, Bloco, etc."
                    />
                    <flux:error name="end_complemento" />
                </flux:field>
            </div>

            {{-- Coordenadas geográficas (GPS + campos informativos + Google Maps) --}}
            <div
                class="rounded-xl border border-neutral-200 bg-neutral-50/70 p-4 space-y-4 dark:border-neutral-700 dark:bg-zinc-800/30"
                x-data="{
                    carregandoGps: false,
                    erroGps: '',
                    precisaoMetros: null,
                    watchId: null,
                    timerId: null,
                    pararCaptura() {
                        if (this.watchId !== null) {
                            navigator.geolocation.clearWatch(this.watchId);
                            this.watchId = null;
                        }
                        if (this.timerId !== null) {
                            clearTimeout(this.timerId);
                            this.timerId = null;
                        }
                        this.carregandoGps = false;
                    },
                    capturarLocalizacao() {
                        this.erroGps = '';
                        this.pararCaptura();

                        if (!navigator.geolocation) {
                            this.erroGps = 'Seu navegador não suporta geolocalização.';
                            return;
                        }

                        if (!window.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
                            this.erroGps = 'A captura de GPS exige conexão segura (HTTPS).';
                            return;
                        }

                        this.carregandoGps = true;
                        this.precisaoMetros = null;
                        let melhorPrecisao = Infinity;
                        let recebeuAlguma = false;

                        this.watchId = navigator.geolocation.watchPosition(
                            (pos) => {
                                const precisao = pos.coords.accuracy;
                                if (!recebeuAlguma || precisao < melhorPrecisao) {
                                    recebeuAlguma = true;
                                    melhorPrecisao = precisao;
                                    this.precisaoMetros = Math.round(precisao);
                                    $wire.set('num_latitude', pos.coords.latitude.toFixed(7));
                                    $wire.set('num_longitude', pos.coords.longitude.toFixed(7));
                                }

                                // Lock de GPS real (<= 10 metros): encerra imediatamente
                                if (precisao <= 10) {
                                    this.pararCaptura();
                                }
                            },
                            (err) => {
                                if (recebeuAlguma) {
                                    this.pararCaptura();
                                    return;
                                }
                                this.pararCaptura();
                                if (err.code === 1) {
                                    this.erroGps = 'Permissão de localização negada. Libere o acesso à localização no navegador e tente novamente.';
                                } else if (err.code === 2) {
                                    this.erroGps = 'Localização indisponível no momento. Ative o GPS do aparelho e tente novamente.';
                                } else if (err.code === 3) {
                                    this.erroGps = 'Tempo esgotado ao buscar o sinal de GPS. Tente novamente em local aberto.';
                                } else {
                                    this.erroGps = 'Não foi possível capturar sua localização.';
                                }
                            },
                            { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
                        );

                        // Refina o sinal por até 10 segundos, ficando com a leitura mais precisa
                        this.timerId = setTimeout(() => {
                            this.pararCaptura();
                            if (!recebeuAlguma) {
                                this.erroGps = 'Não foi possível obter uma leitura de GPS. Tente novamente.';
                            }
                        }, 10000);
                    }
                }"
                x-on:livewire:navigating.window="pararCaptura()"
            >
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-semibold text-neutral-800 dark:text-neutral-100">
                            Coordenadas geográficas
                        </h3>
                        <p class="text-xs text-neutral-500 dark:text-neutral-400">
                            Clique no botão abaixo para capturar automaticamente a latitude e longitude do portão.
                        </p>
                    </div>
                </div>

                {{-- Botão GPS na frente + Latitude & Longitude bloqueados (informativos) --}}
                <div class="flex flex-col md:flex-row md:items-end gap-3">
                    <div class="shrink-0">
                        <flux:button
                            type="button"
                            variant="primary"
                            icon="map-pin"
                            x-on:click="capturarLocalizacao()"
                            x-bind:disabled="carregandoGps"
                            class="w-full md:w-auto"
                        >
                            <span x-show="!carregandoGps">Usar minha localização atual</span>
                            <span x-show="carregandoGps" style="display: none;">Refinando GPS...</span>
                        </flux:button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 flex-1">
                        <flux:field>
                            <flux:label :required="!$editando" for="num_latitude">Latitude</flux:label>
                            <flux:input
                                id="num_latitude"
                                wire:model="num_latitude"
                                type="text"
                                placeholder="Não capturada"
                                disabled
                                aria-readonly="true"
                            />
                        </flux:field>

                        <flux:field>
                            <flux:label :required="!$editando" for="num_longitude">Longitude</flux:label>
                            <flux:input
                                id="num_longitude"
                                wire:model="num_longitude"
                                type="text"
                                placeholder="Não capturada"
                                disabled
                                aria-readonly="true"
                            />
                        </flux:field>
                    </div>
                </div>

                {{-- Ação: Ver no Google Maps --}}
                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    @if(filled($num_latitude) && filled($num_longitude))
                        <flux:button
                            size="sm"
                            variant="outline"
                            icon="arrow-top-right-on-square"
                            href="https://www.google.com/maps?q={{ urlencode(str_replace(',', '.', trim($num_latitude))) }},{{ urlencode(str_replace(',', '.', trim($num_longitude))) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            title="Abrir coordenadas no Google Maps"
                        >
                            Ver no Google Maps
                        </flux:button>
                    @else
                        <flux:button
                            type="button"
                            size="sm"
                            variant="outline"
                            icon="arrow-top-right-on-square"
                            disabled
                            title="Capture a localização para abrir no Google Maps"
                        >
                            Ver no Google Maps
                        </flux:button>
                    @endif

                    <span class="text-[11px] text-neutral-500 dark:text-neutral-400">
                        Campos preenchidos automaticamente via GPS.
                    </span>
                </div>

                @if($errors->has('num_latitude') || $errors->has('num_longitude'))
                    <div class="space-y-1">
                        <flux:error name="num_latitude" />
                        <flux:error name="num_longitude" />
                    </div>
                @endif

                {{-- Feedback de precisão do GPS --}}
                <div
                    x-show="carregandoGps"
                    style="display: none;"
                    class="flex items-center justify-between gap-2 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs text-blue-700 dark:border-blue-900/50 dark:bg-blue-950/30 dark:text-blue-300"
                >
                    <span class="flex items-center gap-1.5">
                        <flux:icon name="arrow-path" class="size-3.5 animate-spin" />
                        <span x-text="precisaoMetros !== null ? `Refinando sinal de GPS... melhor leitura atual: ±${precisaoMetros} m` : 'Buscando sinal de GPS de alta precisão...'"></span>
                    </span>
                    <button
                        type="button"
                        x-show="precisaoMetros !== null"
                        x-on:click="pararCaptura()"
                        class="font-semibold underline hover:no-underline"
                    >
                        Usar esta leitura
                    </button>
                </div>

                <div
                    x-show="!carregandoGps && precisaoMetros !== null && precisaoMetros <= 20"
                    style="display: none;"
                    class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-700 dark:border-emerald-900/50 dark:bg-emerald-950/30 dark:text-emerald-300"
                >
                    Localização capturada com alta precisão (<strong x-text="`±${precisaoMetros} m`"></strong>). Confira no botão <strong>Ver no Google Maps</strong>.
                </div>

                <div
                    x-show="!carregandoGps && precisaoMetros !== null && precisaoMetros > 20 && precisaoMetros <= 60"
                    style="display: none;"
                    class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-300"
                >
                    Localização capturada com precisão moderada (<strong x-text="`±${precisaoMetros} m`"></strong>). Confira no Google Maps ou tente capturar novamente ao ar livre.
                </div>

                <div
                    x-show="!carregandoGps && precisaoMetros !== null && precisaoMetros > 60"
                    style="display: none;"
                    class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-300"
                >
                    Precisão baixa (<strong x-text="`±${precisaoMetros} m`"></strong>). Computadores sem GPS estimam a posição por Wi-Fi/IP e podem ficar distantes do ponto exato. Para máxima precisão, capture pelo <strong>celular em frente ao portão com o GPS ligado</strong>.
                </div>

                <div
                    x-show="erroGps"
                    style="display: none;"
                    role="alert"
                    class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700 dark:border-red-900/50 dark:bg-red-950/30 dark:text-red-300"
                    x-text="erroGps"
                ></div>
            </div>

            {{-- Foto do Portão --}}
            <flux:field>
                <flux:label :required="!$editando" for="fotoPortao">Foto do portão</flux:label>
                <flux:input
                    id="fotoPortao"
                    type="file"
                    wire:model="fotoPortao"
                    accept="image/jpeg,image/png,image/webp"
                />
                <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">
                    Formatos aceitos: JPG, PNG ou WEBP (máx. 5MB).
                    @if($editando && $arq_foto_portao_atual)
                        Envie uma nova imagem apenas se desejar substituir a foto atual.
                    @endif
                </p>
                <div wire:loading wire:target="fotoPortao" class="mt-1 flex items-center gap-1.5 text-xs text-blue-600 dark:text-blue-400">
                    <flux:icon name="arrow-path" class="size-3.5 animate-spin" />
                    Carregando pré-visualização da foto...
                </div>
                <flux:error name="fotoPortao" />

                @if($fotoPortao && method_exists($fotoPortao, 'isPreviewable') && $fotoPortao->isPreviewable())
                    <div class="mt-3">
                        <p class="text-xs font-medium text-neutral-600 dark:text-neutral-300 mb-1.5">Pré-visualização da nova foto:</p>
                        <img
                            src="{{ $fotoPortao->temporaryUrl() }}"
                            alt="Pré-visualização da foto do portão"
                            class="h-44 w-full max-w-sm rounded-lg border border-neutral-200 object-cover dark:border-neutral-700"
                        />
                    </div>
                @elseif($arq_foto_portao_atual)
                    <div class="mt-3">
                        <p class="text-xs font-medium text-neutral-600 dark:text-neutral-300 mb-1.5">Foto atual do portão:</p>
                        <a href="{{ Storage::disk('public')->url($arq_foto_portao_atual) }}" target="_blank" rel="noopener noreferrer" class="inline-block">
                            <img
                                src="{{ Storage::disk('public')->url($arq_foto_portao_atual) }}"
                                alt="Foto atual do portão de {{ $nom_membro ?: 'membro' }}"
                                class="h-44 w-full max-w-sm rounded-lg border border-neutral-200 object-cover transition hover:opacity-90 dark:border-neutral-700"
                            />
                        </a>
                    </div>
                @endif
            </flux:field>
        </flux:card>

        {{-- Bloco 3: Contatos --}}
        <flux:card class="space-y-5">
            <div class="pb-3 border-b border-neutral-200 dark:border-neutral-700">
                <h2 class="text-base font-semibold text-neutral-800 dark:text-neutral-100 flex items-center gap-2">
                    <flux:icon name="phone" class="size-5 text-blue-600" /> Contatos
                </h2>
                <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                    Canais de comunicação para contato e notificações.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <flux:field>
                    <flux:label for="tel_membro">Celular</flux:label>
                    <flux:input
                        id="tel_membro"
                        wire:model="tel_membro"
                        type="text"
                        mask="(99) 99999-9999"
                        placeholder="(61) 99999-9999"
                    />
                    <flux:error name="tel_membro" />
                </flux:field>

                <flux:field>
                    <flux:label required for="eml_membro">E-mail</flux:label>
                    <flux:input
                        id="eml_membro"
                        type="email"
                        wire:model="eml_membro"
                        autocomplete="off"
                    />
                    <flux:error name="eml_membro" />

                    @if ($this->hasUnverifiedEmail)
                        <flux:text class="mt-3 text-xs">
                            {{ __('Your email address is unverified.') }}

                            <flux:link class="text-xs cursor-pointer" wire:click.prevent="resendVerificationNotification">
                                {{ __('Click here to re-send the verification email.') }}
                            </flux:link>
                        </flux:text>
                    @endif
                </flux:field>
            </div>
        </flux:card>

        {{-- Bloco 4: Associação --}}
        <flux:card class="space-y-5">
            <div class="pb-3 border-b border-neutral-200 dark:border-neutral-700">
                <h2 class="text-base font-semibold text-neutral-800 dark:text-neutral-100 flex items-center gap-2">
                    <flux:icon name="building-office-2" class="size-5 text-blue-600" /> Associação
                </h2>
                <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                    Vínculo, perfil e data de filiação do membro.
                </p>
            </div>

            @if($editando || auth()->user()->isAdmin())
                <flux:field>
                    <flux:label :required="!$editando" for="idt_associacao">Associação</flux:label>
                    <x-select-associacao id="idt_associacao" wire:model="idt_associacao" placeholder="Selecione..." :disabled="$editando" />
                    <flux:error name="idt_associacao" />
                </flux:field>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <flux:field>
                    <flux:label :required="$podeEditarTipoAssociado" for="tip_associado">Tipo de associação</flux:label>
                    <flux:select id="tip_associado" wire:model="tip_associado" :disabled="!$podeEditarTipoAssociado">
                        <flux:select.option value="">Selecione...</flux:select.option>
                        @foreach ($tiposAssociado as $tipo)
                            <flux:select.option value="{{ $tipo->value }}">
                                {{ $tipo->label() }}
                            </flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:error name="tip_associado" />
                </flux:field>

                <flux:field>
                    <flux:label for="dat_adesao">Data de Adesão / Filiação</flux:label>
                    <flux:input
                        id="dat_adesao"
                        type="date"
                        wire:model="dat_adesao"
                        :disabled="!$podeEditarDataAdesao"
                    />
                    <flux:error name="dat_adesao" />
                </flux:field>
            </div>
        </flux:card>



        {{-- Ações --}}
        <div class="flex items-center {{ $modoPerfil ? 'justify-start' : 'justify-end' }} gap-3">
            @unless($modoPerfil)
                <flux:button
                    type="button"
                    variant="ghost"
                    wire:click="redirecionar"
                >
                    Cancelar
                </flux:button>
            @endunless

            <flux:button type="submit" variant="primary" wire:loading.attr="disabled" data-test="update-profile-button">
                <span wire:loading.remove>
                    Salvar
                </span>
                <span wire:loading>Salvando...</span>
            </flux:button>
        </div>

    </form>
</div>
