<x-app-layout><x-slot name="header">Relatórios</x-slot><div class="max-w-7xl mx-auto space-y-6">
<h1 class="text-2xl font-bold">{{ $titulo }}</h1>
@include('relatorios._nav')
@include('perdas._errors')
<form action="{{ route('relatorios.index') }}" class="bg-white p-6 rounded-xl space-y-4" x-data="calendarioPeriodo(@js($filtros['inicio']), @js($filtros['fim']), @js((int) now('America/Sao_Paulo')->year), @js(now('America/Sao_Paulo')->toDateString()))"><input type="hidden" name="tipo" value="{{ $tipo }}">
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
@if($tipo === 'injetora')
@if(!empty($filtros['detalhes']))<input type="hidden" name="detalhes" value="1">@endif
<x-calendario-periodo />
<label>Referência<select name="produto_id" class="block w-full mt-2"><option value="">Todas as referências</option>@foreach($produtos as $produto)<option value="{{ $produto->id }}" @selected(($filtros['produto_id'] ?? '') == $produto->id)>{{ $produto->codigo }}{{ $produto->nome ? ' · '.$produto->nome : '' }}{{ $produto->ativo ? '' : ' (inativo)' }}</option>@endforeach</select></label>
@else
<label>Mês de referência<input name="mes" type="number" min="1" max="12" value="{{ $filtros['mes'] }}" required class="block w-full mt-2"></label>
<label>Ano<input name="ano" type="number" min="2000" max="2100" value="{{ $filtros['ano'] }}" required class="block w-full mt-2"></label>
<label>Situação<select name="status" class="block w-full mt-2"><option value="">Todas as avaliações</option>@foreach(['aprovado' => 'Aprovadas', 'rascunho' => 'Rascunhos'] as $valor => $rotulo)<option value="{{ $valor }}" @selected(($filtros['status'] ?? '') === $valor)>{{ $rotulo }}</option>@endforeach</select></label>
<label>Colaborador<select name="colaborador_id" class="block w-full mt-2"><option value="">Todos os colaboradores</option>@foreach($colaboradores as $colaborador)<option value="{{ $colaborador->id }}" @selected(($filtros['colaborador_id'] ?? '') == $colaborador->id)>{{ $colaborador->nome }}{{ $colaborador->ativo ? '' : ' (inativo)' }}</option>@endforeach</select></label>
<label>Setor atual<select name="setor_id" class="block w-full mt-2"><option value="">Todos os setores</option>@foreach($setores as $setor)<option value="{{ $setor->id }}" @selected(($filtros['setor_id'] ?? '') == $setor->id)>{{ $setor->nome }}</option>@endforeach</select></label>
@endif
</div><div class="flex flex-wrap gap-4 items-center"><button class="bg-blue-600 text-white px-5 py-3 rounded-lg">Consultar</button><a class="text-gray-600 underline" href="{{ route('relatorios.index', ['tipo' => $tipo]) }}">Limpar filtros</a></div></form>
@if($tipo === 'injetora' && !$agruparPorDia)
<div><a class="relatorio-acao relatorio-acao-secundaria" href="{{ route('relatorios.index', ['tipo' => 'injetora', 'inicio' => $filtros['inicio'], 'fim' => $filtros['fim'], 'formato' => 'tela']) }}">Ver produção total</a></div>
@endif
@if($agruparPorDia)
<section class="bg-white rounded-xl p-6 flex flex-wrap items-center justify-between gap-4">
    <div class="space-y-2">
    <h2 class="text-sm text-gray-600">Total produzido no período</h2>
    <p class="text-3xl font-bold">{{ \App\Support\FormatoBr::numero($resumo['Peças produzidas'], 0) }} peças</p>
    <p class="text-sm text-gray-600">Dias trabalhados: <strong>{{ $resumo['Dias trabalhados'] }}</strong></p>
    </div>
    @if($resumo['Registros'])
        <a class="relatorio-acao relatorio-acao-secundaria" href="{{ route('relatorios.index', [...$filtros, 'tipo' => $tipo, 'detalhes' => 1]) }}">Ver por referência</a>
    @else
        <p class="text-sm text-gray-600">Nenhum registro no período.</p>
    @endif
</section>
@else
<dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">@foreach($resumo as $rotulo => $valor)<div class="bg-white rounded-xl p-6"><dt class="text-sm text-gray-600">{{ $rotulo }}</dt><dd class="text-3xl font-bold mt-2">{{ is_numeric($valor) ? \App\Support\FormatoBr::numero($valor, 0) : $valor }}</dd></div>@endforeach</dl>
@endif
<p class="text-sm text-gray-600">{{ $descricao }} Totais e impressão incluem todas as páginas dos registros filtrados.</p>
@include('relatorios._acoes')
@if($agruparPorDia && $totaisDiarios->isNotEmpty())
<section class="bg-white rounded-xl overflow-x-auto">
    <h2 class="text-xl font-bold p-6">Produção total por dia</h2>
    <table class="w-full text-left">
        <thead class="bg-gray-50"><tr><th scope="col" class="p-4">Data</th><th scope="col" class="p-4 text-right">Peças produzidas</th></tr></thead>
        <tbody class="divide-y">
            @foreach($totaisDiarios as $dia)
                <tr><th scope="row" class="p-4 font-medium">{{ \App\Support\FormatoBr::data($dia->dia) }}</th><td class="p-4 text-right">{{ \App\Support\FormatoBr::numero($dia->total, 0) }}</td></tr>
            @endforeach
        </tbody>
    </table>
</section>
@elseif($matrizInjetora !== null)
@include('relatorios._matriz-injetora')
@elseif(! $agruparPorDia)
<div class="bg-white rounded-xl overflow-x-auto">@include('relatorios._tabela')</div>
{{ $registros->links() }}
@endif
</div></x-app-layout>
