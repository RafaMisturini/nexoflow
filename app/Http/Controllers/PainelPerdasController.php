<?php

namespace App\Http\Controllers;

use App\Models\Perda;
use App\Models\Produto;
use App\Models\Setor;
use App\Services\PainelPerdasService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PainelPerdasController extends Controller
{
    public function __invoke(Request $request, PainelPerdasService $service)
    {
        Gate::authorize('viewAny', Perda::class);
        $filtros = $request->validate([
            'mes' => ['nullable', 'integer', 'between:1,12'],
            'ano' => ['nullable', 'integer', 'between:2000,2100'],
            'produto_id' => ['nullable', 'integer', 'exists:produtos,id'],
            'setor_id' => ['nullable', 'integer', 'exists:setores,id'],
        ]);
        $agora = CarbonImmutable::now('America/Sao_Paulo');
        $mes = (int) ($filtros['mes'] ?? $agora->month);
        $ano = (int) ($filtros['ano'] ?? $agora->year);
        $produto = ! empty($filtros['produto_id']) ? (int) $filtros['produto_id'] : null;
        $setor = ! empty($filtros['setor_id']) ? (int) $filtros['setor_id'] : null;
        $produtos = Produto::orderBy('nome')->get();
        $setores = Setor::orderBy('nome')->get();

        return view('perdas.painel', [...$service->mensal($mes, $ano, $produto, $setor), 'mes' => $mes, 'ano' => $ano, 'filtros' => $filtros, 'produtos' => $produtos, 'setores' => $setores]);
    }
}
