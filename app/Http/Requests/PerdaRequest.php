<?php

namespace App\Http\Requests;

use App\Models\Perda;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PerdaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $perda = $this->route('perda');

        return $perda instanceof Perda
            ? $this->user()->can('update', $perda)
            : $this->user()->can('create', Perda::class);
    }

    public function rules(): array
    {
        $perda = $this->route('perda');
        $produtoAtual = $perda instanceof Perda ? $perda->produto_id : null;
        $motivos = Perda::MOTIVOS;
        if ($perda instanceof Perda && $perda->motivo !== null) {
            $motivos[] = $perda->motivo;
        }

        return [
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'produto_id' => ['required', 'integer', Rule::exists('produtos', 'id')->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('ativo', true)->when($produtoAtual, fn ($q) => $q->orWhere('id', $produtoAtual))))],
            'setor_id' => ['required', 'integer', Rule::exists('setores', 'id')->when($this->user()->perfil === 'embalador', fn ($regra) => $regra->where('nome', 'Embalagem'))],
            'quantidade' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'motivo' => ['required', 'string', 'max:255', Rule::in($motivos)],
            'data_perda' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:'.now('America/Sao_Paulo')->toDateString()],
            'justificativa' => [$perda instanceof Perda ? 'required' : 'exclude', 'string', 'min:10', 'max:500'],
            'versao' => [$perda instanceof Perda ? 'required' : 'exclude', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'motivo.in' => 'Selecione um dos motivos disponíveis.',
            'required' => 'O campo :attribute é obrigatório.',
            'integer' => 'O campo :attribute deve ser um número inteiro.',
            'exists' => 'Selecione um :attribute válido e disponível.',
            'string' => 'O campo :attribute deve ser um texto.',
            'max' => 'O campo :attribute excede o limite permitido (:max).',
            'min' => 'O campo :attribute deve ter no mínimo :min.',
            'data_perda.date_format' => 'Informe uma data válida.',
            'data_perda.before_or_equal' => 'A data da perda não pode estar no futuro.',
            'data_perda.after_or_equal' => 'Informe uma data a partir de 01/01/1000.',
        ];
    }

    public function attributes(): array
    {
        return ['produto_id' => 'referência', 'setor_id' => 'setor', 'data_perda' => 'data da perda', 'versao' => 'versão do registro'];
    }
}
