<x-app-layout><x-slot name="header">Relatórios</x-slot><div class="max-w-7xl mx-auto space-y-6">
<div><h1 class="text-2xl font-bold">Relatórios</h1><p class="text-gray-600 mt-2">Consulte, exporte e imprima produção do acabamento, perdas, injetora e premiação.</p></div>
@include('relatorios._nav')
@include('perdas._errors')
<form action="{{ route('relatorios.index') }}" class="bg-white p-6 rounded-xl space-y-4" x-data="calendarioPeriodo(@js($filtros['inicio']), @js($filtros['fim']), @js((int) now('America/Sao_Paulo')->year), @js(now('America/Sao_Paulo')->toDateString()))"><input type="hidden" name="tipo" value="{{ $tipo }}">
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
<x-calendario-periodo />
@if($tipo === 'producao')
<label>Visualização<select name="visao" class="block w-full mt-2"><option value="resumo" @selected(($filtros['visao'] ?? 'resumo') === 'resumo')>Resumo por colaborador no período</option><option value="detalhado" @selected(($filtros['visao'] ?? '') === 'detalhado')>Lançamentos detalhados</option></select></label>
@endif
@if($tipo === 'perdas')
<label>Setor<select name="setor_id" class="block w-full mt-2"><option value="">Todos os setores</option>@foreach($setores as $setor)<option value="{{ $setor->id }}" @selected(($filtros['setor_id'] ?? '') == $setor->id)>{{ $setor->nome }}</option>@endforeach</select></label>
@endif
@if($tipo === 'perdas')<label>Referência<select name="produto_id" class="block w-full mt-2"><option value="">Todas as referências</option>@foreach($produtos as $produto)<option value="{{ $produto->id }}" @selected(($filtros['produto_id'] ?? '') == $produto->id)>{{ $produto->codigo }}{{ $produto->nome ? ' · '.$produto->nome : '' }}{{ $produto->ativo ? '' : ' (inativo)' }}</option>@endforeach</select></label>
@else<label>Colaborador<select name="colaborador_id" class="block w-full mt-2"><option value="">Todos os colaboradores</option>@foreach($colaboradores as $colaborador)<option value="{{ $colaborador->id }}" @selected(($filtros['colaborador_id'] ?? '') == $colaborador->id)>{{ $colaborador->nome }}{{ $colaborador->ativo ? '' : ' (inativo)' }}</option>@endforeach</select></label>
<label>Tipo de produto<select name="tipo_produto" class="block w-full mt-2"><option value="">Cubas e tampos</option>@foreach(['cuba' => 'Cuba', 'tampo' => 'Tampo'] as $valor => $rotulo)<option value="{{ $valor }}" @selected(($filtros['tipo_produto'] ?? '') === $valor)>{{ $rotulo }}</option>@endforeach</select></label>@endif
</div><div class="flex flex-wrap items-center gap-4"><button class="bg-blue-600 text-white px-5 py-3 rounded-lg">Consultar</button><a class="text-gray-600 hover:underline" href="{{ route('relatorios.index', ['tipo' => $tipo]) }}">Limpar filtros</a></div></form>
<dl class="grid grid-cols-1 sm:grid-cols-3 gap-4"><div class="bg-white p-6 rounded-xl"><dt>Registros</dt><dd class="text-3xl font-bold mt-2">{{ number_format($totais->registros, 0, ',', '.') }}</dd></div><div class="bg-white p-6 rounded-xl"><dt>Quantidade de peças</dt><dd class="text-3xl font-bold mt-2">{{ number_format($totais->quantidade, 0, ',', '.') }}</dd></div>@if($tipo === 'perdas')<div class="bg-white p-6 rounded-xl"><dt>Prejuízo estimado</dt><dd class="text-3xl font-bold mt-2">R$ {{ number_format($totais->prejuizo, 2, ',', '.') }}</dd></div>@endif</dl>
<div class="flex flex-wrap items-center justify-between gap-4"><h2 class="text-xl font-bold">{{ $titulo }}</h2>@include('relatorios._acoes')</div>
<p class="text-sm text-gray-600">Totais e impressão consideram todos os registros filtrados, incluindo outras páginas. {{ $tipo === 'perdas' ? 'Valores baseados nos preços históricos dos lançamentos.' : 'Produção da injetora não está incluída.' }} @if(auth()->user()->perfil === 'embalador')Você consulta somente os lançamentos feitos por sua conta.@endif</p>
<div class="bg-white rounded-xl overflow-x-auto">@if($matrizAcabamento !== null) @include($resumido ? 'relatorios._matriz-acabamento' : 'relatorios._acabamento-detalhado') @else @include('relatorios._tabela') @endif</div>
@if($matrizAcabamento === null){{ $registros->links() }}@endif
@if($tipo === 'perdas')
@include('relatorios._resumo-perdas')
@endif

</div></x-app-layout>
