<?php

namespace App\Http\Requests;

use App\Models\Colaborador;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ColaboradorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->ativo && $this->user()?->perfil === 'gerente';
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('cpf'))) $this->merge(['cpf' => \App\Support\Cpf::numeros($this->input('cpf'))]);
        $colaborador = $this->route('colaborador');
        $this->merge(['acesso' => $this->input('acesso', $colaborador?->usuario_id ? 'preservar' : 'sem')]);
        if (is_string($this->input('email_acesso'))) {
            $this->merge(['email_acesso' => mb_strtolower(trim($this->input('email_acesso')))]);
        }
    }

    public function rules(): array
    {
        $colaborador = $this->route('colaborador');
        if (! $colaborador && $this->user()?->ativo && $this->user()?->perfil === 'gerente' && is_string($this->input('cpf'))) {
            $excluido = Colaborador::onlyTrashed()->where('cpf', $this->input('cpf'))->first();
            if ($excluido) throw new \Illuminate\Http\Exceptions\HttpResponseException(redirect()->route('colaboradores.index')->with('restaurar_colaborador', $excluido->id));
        }
        $vinculado = $colaborador?->usuario_id;
        $modos = $vinculado ? ['manter', 'preservar'] : ['sem', 'criar'];
        $editaConta = in_array($this->input('acesso'), ['criar', 'manter'], true);

        return [
            'nome' => ['required', 'string', 'max:150'],
            'cpf' => ['bail', 'required', 'string', 'size:11', function ($atributo, $valor, $falhar) {
                if (! \App\Support\Cpf::valido($valor)) $falhar('Informe um CPF válido.');
            }, Rule::unique('colaboradores', 'cpf')->ignore($colaborador?->id)],
            'sigla' => ['required', 'string', 'max:20', Rule::unique('colaboradores', 'sigla')->ignore($colaborador?->id)],
            'setor_id' => ['required', 'integer', 'exists:setores,id'],
            'ativo' => ['required', 'boolean'],
            'acesso' => ['required', Rule::in($modos)],
            'email_acesso' => [Rule::excludeIf(! $editaConta), 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($vinculado)],
            'perfil_acesso' => [Rule::excludeIf(! $editaConta), 'required', Rule::in(['embalador', 'lider'])],
            'acesso_ativo' => [Rule::excludeIf(! $editaConta), 'required', 'boolean'],
            'password' => [Rule::excludeIf(! $editaConta), $this->input('acesso') === 'criar' ? 'required' : 'nullable', 'string', 'min:8', 'max:128', 'confirmed'],
            'justificativa_acesso' => ['nullable', 'string', 'min:10', 'max:500'],
            'versao' => [$colaborador instanceof Colaborador && $this->input('acesso') !== 'preservar' ? 'required' : 'nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'cpf.required' => 'Informe o CPF.',
            'cpf.string' => 'Informe um CPF válido.',
            'cpf.size' => 'O CPF deve conter 11 números.',
            'cpf.unique' => 'Este CPF já está cadastrado.',
            'required' => 'O campo :attribute é obrigatório.',
            'unique' => 'Este :attribute já está em uso.',
            'exists' => 'Selecione um :attribute válido e disponível.',
            'in' => 'Selecione uma opção válida para :attribute.',
            'password.min' => 'A senha deve ter ao menos 8 caracteres.',
            'password.confirmed' => 'A confirmação da senha não confere.',
            'justificativa_acesso.min' => 'A justificativa deve ter ao menos 10 caracteres.',
        ];
    }

    public function attributes(): array
    {
        return ['email_acesso' => 'e-mail de acesso', 'perfil_acesso' => 'perfil de acesso', 'setor_id' => 'setor', 'versao' => 'versão do cadastro'];
    }
}
