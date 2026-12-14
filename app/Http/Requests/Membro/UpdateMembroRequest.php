<?php

namespace App\Http\Requests\Membro;

use App\Enums\Perfil;
use App\Rules\Cpf;
use App\Rules\Telefone;
use App\Services\CpfService;
use App\Services\PhoneService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMembroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('num_cpf_membro')) {
            $this->merge([
                'num_cpf_membro' => CpfService::format($this->num_cpf_membro),
            ]);
        }
        if ($this->has('tel_membro')) {
            $this->merge([
                'tel_membro' => PhoneService::format($this->tel_membro),
            ]);
        }
    }

    public function rules(): array
    {
        $membroId = $this->route('membro')?->idt_membro;

        return [
            'nom_membro' => ['sometimes', 'required', 'string', 'max:255'],
            'num_cpf_membro' => ['sometimes', 'required', 'string', 'max:14', new Cpf, Rule::unique('membros', 'num_cpf_membro')->ignore($membroId, 'idt_membro')],
            'nom_apelido' => ['nullable', 'string', 'max:100'],
            'eml_membro' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('membros', 'eml_membro')->ignore($membroId, 'idt_membro')],
            'tel_membro' => ['nullable', 'string', 'max:20', new Telefone],
            'end_logradouro' => ['nullable', 'string', 'max:150'],
            'end_numero' => ['nullable', 'string', 'max:20'],
            'end_complemento' => ['nullable', 'string', 'max:150'],
            'num_latitude' => ['nullable', 'required_with:num_longitude', 'numeric', 'between:-90,90'],
            'num_longitude' => ['nullable', 'required_with:num_latitude', 'numeric', 'between:-180,180'],
            'arq_foto_portao' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'tip_associado' => ['sometimes', 'required', 'string', Rule::enum(Perfil::class)],
            'des_telegram_chat_id' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'nom_membro.required' => 'O nome do membro é obrigatório.',
            'nom_membro.max' => 'O nome não pode ultrapassar 255 caracteres.',
            'num_cpf_membro.required' => 'O CPF do membro é obrigatório.',
            'num_cpf_membro.unique' => 'Este CPF já está cadastrado.',
            'num_cpf_membro.max' => 'O CPF não pode ultrapassar 14 caracteres.',
            'eml_membro.required' => 'O e-mail é obrigatório.',
            'eml_membro.email' => 'Informe um e-mail válido.',
            'eml_membro.unique' => 'Este e-mail já está cadastrado.',
            'tip_associado.required' => 'O tipo de associação é obrigatório.',
            'tip_associado.in' => 'O tipo de associação selecionado é inválido.',
            'num_latitude.numeric' => 'A latitude deve ser um número válido.',
            'num_latitude.between' => 'A latitude deve estar entre -90 e 90.',
            'num_latitude.required_with' => 'Informe a latitude junto com a longitude.',
            'num_longitude.numeric' => 'A longitude deve ser um número válido.',
            'num_longitude.between' => 'A longitude deve estar entre -180 e 180.',
            'num_longitude.required_with' => 'Informe a longitude junto com a latitude.',
            'arq_foto_portao.image' => 'O arquivo deve ser uma imagem válida.',
            'arq_foto_portao.mimes' => 'A foto do portão deve estar no formato JPG, PNG ou WEBP.',
            'arq_foto_portao.max' => 'A foto do portão deve ter no máximo 5MB.',
        ];
    }
}
