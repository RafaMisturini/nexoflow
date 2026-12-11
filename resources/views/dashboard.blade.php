<x-app-layout><x-slot name="header">Painel inicial · NexoFlow</x-slot><div class="max-w-7xl mx-auto space-y-6">
<div><h1 class="text-2xl font-bold">Visão geral da operação</h1><p class="text-gray-600 mt-2">{{ $inicio->format('d/m/Y') }} a {{ $fim->format('d/m/Y') }} · {{ $visao === 'dia' ? 'Resumo de hoje' : 'Resumo mensal' }}</p></div>
@include('perdas._errors')
@if(!auth()->user()->ativo)<p role="alert" class="bg-white p-6 rounded-xl">Conta inativa. Solicite ao gerente a revisão do acesso.</p>@else
<form action="{{ route('dashboard') }}" class="bg-white p-6 rounded-xl" x-data="{ visao: @js($visao) }"><div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
@if($podeGestao)
<div><label for="dash-visao" class="block text-sm font-medium mb-2">Visualização</label><select id="dash-visao" name="visao" x-model="visao" class="w-full"><option value="dia">Hoje</option><option value="mes">Mês</option></select></div>
@endif
<div><label for="dash-mes" class="block text-sm font-medium mb-2">Mês</label><select id="dash-mes" name="mes" :disabled="visao === 'dia'" class="w-full">@foreach(['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'] as $i => $nome)<option value="{{ $i+1 }}" @selected($mes === $i+1)>{{ $nome }}</option>@endforeach</select></div>
<div><label for="dash-ano" class="block text-sm font-medium mb-2">Ano</label><input id="dash-ano" :disabled="visao === 'dia'" type="number" name="ano" min="2000" max="2100" required value="{{ $ano }}" class="w-full"></div>
<div><label for="dash-tipo" class="block text-sm font-medium mb-2">Produção individual</label><select id="dash-tipo" name="tipo_produto" class="w-full"><option value="">Cubas e tampos</option><option value="cuba" @selected($tipoProduto === 'cuba')>Cuba</option><option value="tampo" @selected($tipoProduto === 'tampo')>Tampo</option></select></div><button class="bg-blue-600 text-white px-5 py-2 rounded-lg w-full">Atualizar painel</button>
</div></form>
@if(!$podeGestao && !(auth()->user()->perfil === 'lider' && $podeInjetora))
<div class="flex flex-wrap gap-3">@can('create', \App\Models\Producao::class)<a class="bg-blue-600 text-white px-5 py-3 rounded-lg" href="{{ route('producoes.create') }}">Registrar produção</a>@endcan @if($podeInjetora)<a class="bg-white text-blue-600 px-5 py-3 rounded-lg" href="{{ route('injetora.create') }}">Registrar injetora</a>@endif @can('create', \App\Models\Perda::class)<a class="bg-white text-blue-600 px-5 py-3 rounded-lg" href="{{ route('perdas.create') }}">Registrar perda</a>@endcan</div>
@endif
<dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
@if($podeProducao)<div class="bg-white p-6 rounded-xl"><dt class="text-sm text-gray-600">Produção do acabamento {{ $visao === 'dia' ? 'hoje' : 'no mês' }}</dt><dd class="text-3xl font-bold mt-2">{{ number_format($producaoMes, 0, ',', '.') }}</dd><p class="text-xs text-gray-500 mt-2">Peças · {{ $tipoProduto ? \App\Support\TipoProduto::rotulo($tipoProduto) : 'Cubas e tampos' }}{{ auth()->user()->perfil === 'embalador' ? ' · Seus lançamentos' : '' }}</p></div>@endif
@if($podeInjetora)<div class="bg-white p-6 rounded-xl"><dt class="text-sm text-gray-600">Produção da injetora</dt><dd class="text-3xl font-bold mt-2">{{ number_format($injetoraMes, 0, ',', '.') }}</dd><p class="text-xs text-gray-500 mt-2">{{ $visao === 'dia' ? 'Peças hoje' : 'Peças no mês' }}</p></div>@endif
@if($podePerdas)<div class="bg-white p-6 rounded-xl"><dt class="text-sm text-gray-600">Peças perdidas {{ $visao === 'dia' ? 'hoje' : 'no mês' }}</dt><dd class="text-3xl font-bold mt-2">{{ number_format($perdas->quantidade, 0, ',', '.') }}</dd><a class="injetora-acao mt-3" href="{{ route('perdas.index', ['inicio' => $inicio->toDateString(), 'fim' => $fim->toDateString()]) }}">Analisar perdas</a></div><div class="bg-white p-6 rounded-xl"><dt class="text-sm text-gray-600">Prejuízo estimado {{ $visao === 'dia' ? 'hoje' : 'no mês' }}</dt><dd class="text-2xl font-bold mt-2">R$ {{ number_format($perdas->prejuizo, 2, ',', '.') }}</dd></div>@endif
</dl>

@if($podeGestao)
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
    @if($metaInjetora)
        @include('dashboard-meta-injetora')
    <section class="bg-white rounded-xl p-6 space-y-4">
        <h2 class="text-xl font-bold">Lançamentos a conferir</h2>
            @php($semLancamento = collect($metaInjetora['detalhes_diarios'])->where('lancado', false))
            @if($semLancamento->isNotEmpty())
                <p><strong>{{ $semLancamento->count() }}</strong> {{ $semLancamento->count() === 1 ? 'dia útil sem lançamento na injetora' : 'dias úteis sem lançamento na injetora' }}</p>
                <details>
                    <summary class="cursor-pointer text-blue-600">Ver dias sem lançamento</summary>
                    <ul class="mt-2 flex flex-wrap gap-3">
                        @foreach($semLancamento->keys() as $data)
                            <li><a class="text-blue-600 underline" href="{{ route('injetora.create', ['data_producao' => $data]) }}">{{ \App\Support\FormatoBr::data($data) }}</a></li>
                        @endforeach
                    </ul>
                </details>
            @else
                <p class="text-sm text-gray-600">Nenhum dia útil sem lançamento até agora neste período.</p>
            @endif
    </section>
    @endif
</div>
@endif
@if($podeProducao)
<section class="bg-white p-6 rounded-xl"><h2 class="text-xl font-bold">Produção individual por dia</h2><p class="text-sm text-gray-600 mt-2">{{ $tipoProduto ? \App\Support\TipoProduto::rotulo($tipoProduto) : 'Cubas e tampos' }}</p>
@if(!$producaoMes)<p class="text-gray-500 mt-4">Sem peças produzidas nos filtros selecionados.</p>@endif
@php($maximo = max(1, $dias->max('quantidade')))
<div class="overflow-x-auto mt-4" tabindex="0" role="region" aria-label="Gráfico de produção individual diária">
    <div class="flex items-end gap-1 py-3 border-b">
        @foreach($dias as $dia)
            <div class="flex flex-col items-center flex-1 min-w-[2.5rem]" aria-label="{{ $dia['data']->format('d/m') }} · {{ $dia['quantidade'] }} peças">
                <span class="text-xs font-semibold tabular-nums mb-2">{{ \App\Support\FormatoBr::numero($dia['quantidade'], 0) }}</span>
                <div aria-hidden="true" class="bg-blue-600 rounded-t w-2/3" style="height: {{ round($dia['quantidade'] * 112 / $maximo, 2) }}px"></div>
                <span class="text-xs text-gray-500 mt-2">{{ $dia['data']->format('d') }}</span>
            </div>
        @endforeach
    </div>
</div>
<details class="mt-4"><summary class="text-blue-600 cursor-pointer">Ver quantidades por dia</summary><table class="w-full text-left mt-3"><thead><tr><th scope="col" class="p-2">Data</th><th scope="col" class="p-2">Peças</th></tr></thead><tbody>@foreach($dias as $dia)<tr><td class="p-2">{{ $dia['data']->format('d/m/Y') }}</td><td class="p-2">{{ \App\Support\FormatoBr::numero($dia['quantidade'], 0) }}</td></tr>@endforeach</tbody></table></details></section>
@endif
@if($podeGestao && $visao === 'mes')<div>
<section class="bg-white rounded-xl p-6"><h2 class="text-xl font-bold">5 maiores produções</h2><ol class="mt-4 divide-y">@forelse($top as $pessoa)<li class="py-3 flex justify-between gap-4"><span>{{ $pessoa->posicao }}º · {{ $pessoa->nome }}</span><strong>{{ number_format($pessoa->total_produzido, 0, ',', '.') }}</strong></li>@empty<li class="py-4 text-gray-500">Sem produção registrada no período.</li>@endforelse</ol><a class="injetora-acao mt-4" href="{{ route('ranking.index', ['mes' => $mes, 'ano' => $ano, 'tipo_produto' => $tipoProduto]) }}">Ver ranking completo</a></section>

</div>@endif
@endif
</div></x-app-layout>
