<?php

namespace App\Http\Controllers;

use App\Services\MetaSetorService;
use App\Models\MetaSetor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MetaSetorController extends Controller
{
    public function store(Request $request, MetaSetorService $service)
    {
        abort_unless($request->user()?->ativo && $request->user()->perfil === 'gerente', 403);
        $dados = $request->validate([
            'setor_id' => ['required', 'integer', 'exists:setores,id'],
            'tipo_produto' => ['required', Rule::in(['cuba', 'tampo', MetaSetor::TIPO_INJETORA])],
            'meta_diaria' => ['required', 'integer', 'min:1', 'max:99999999'],
            'justificativa' => ['nullable', 'string', 'max:500'],
            'mes' => ['nullable', 'integer', 'between:1,12'],
            'ano' => ['nullable', 'integer', 'between:2000,2100'],
        ]);
        $meta = $service->cadastrar(collect($dados)->only(['setor_id', 'tipo_produto', 'meta_diaria', 'justificativa'])->all(), $request->user());

        return redirect()->route('metas.index', [...$request->only(['setor_id', 'mes', 'ano']), 'aba' => 'metas'])
            ->with('success', 'Meta do setor salva. Ela começa a valer em '.$meta->inicio->format('d/m/Y').'.');
    }
}
