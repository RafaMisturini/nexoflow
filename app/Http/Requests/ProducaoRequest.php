<?php

namespace App\Http\Requests;

use App\Models\Producao;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProducaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $producao = $this->route('producao');

        return $producao instanceof Producao
            ? $this->user()->can('update', $producao)
            : $this->user()->can('create', Producao::class);
    }

    public function rules(): array
    {
        $producao = $this->route('producao');
        // Preserva os registros históricos quando o colaborador original é desativado.
        $colaboradorAtual = $producao instanceof Producao ? $producao->colaborador_id : null;

        return [
            'justificativa' => [$producao instanceof Producao ? 'required' : 'exclude', 'string', 'min:5', 'max:500'],
            'versao' => [$producao instanceof Producao ? 'required' : 'exclude', 'string'],
            'colaborador_id' => ['required', 'integer', Rule::exists('colaboradores', 'id')
                ->where(fn ($query) => $query->where(fn ($query) => $query
                    ->where(fn ($query) => $query->where('ativo', true)
                        ->whereIn('setor_id', \App\Models\Setor::whereRaw('LOWER(TRIM(nome)) = ?', ['acabamento'])->select('id')))
                    ->when($colaboradorAtual, fn ($query) => $query->orWhere('id', $colaboradorAtual))))],
            'tipo_produto' => ['required', Rule::in(['cuba', 'tampo'])],
            'dias_equivalentes' => ['required', Rule::in(['0.5', '1', '1.0'])],
            'quantidade' => ['required', 'integer', $this->filled('dias_equivalentes') ? 'min:0' : 'min:1', 'max:4294967295'],
            'data_producao' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:'.now('America/Sao_Paulo')->toDateString()],
        ];
    }

    public function messages(): array
    {
        return [
            'dias_equivalentes.required' => 'Informe se foi meio dia ou dia inteiro de trabalho.',
            'dias_equivalentes.in' => 'Selecione meio dia ou dia inteiro de trabalho.',
            'colaborador_id.required' => 'Selecione um colaborador.',
            'colaborador_id.integer' => 'Selecione um colaborador válido.',
            'colaborador_id.exists' => 'Selecione um colaborador ativo do Acabamento.',
            'tipo_produto.required' => 'Selecione o tipo de peça.',
            'tipo_produto.in' => 'O tipo de peça deve ser cuba ou tampo.',
            'quantidade.required' => 'Informe a quantidade produzida.',
            'quantidade.integer' => 'A quantidade deve ser um número inteiro.',
            'quantidade.min' => 'A quantidade deve ser maior que zero.',
            'quantidade.max' => 'A quantidade excede o limite permitido.',
            'data_producao.required' => 'Informe a data da produção.',
            'data_producao.date_format' => 'Informe uma data válida.',
            'data_producao.after_or_equal' => 'Informe uma data a partir de 01/01/1000.',
            'data_producao.before_or_equal' => 'A data da produção não pode estar no futuro.',
        ];
    }
}
