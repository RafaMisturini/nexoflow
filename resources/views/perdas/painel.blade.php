<x-app-layout>
<x-slot name="header">Perdas · Painel mensal</x-slot>
<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4"><div><h1 class="text-2xl font-bold">Painel de perdas</h1><p class="text-gray-600 mt-2">{{ $inicio->format('d/m/Y') }} a {{ $fim->format('d/m/Y') }} · Resumo do mês.</p></div><a class="injetora-acao" href="{{ route('perdas.index', array_filter(['inicio' => $inicio->toDateString(), 'fim' => $fim->toDateString(), 'produto_id' => $filtros['produto_id'] ?? null, 'setor_id' => $filtros['setor_id'] ?? null])) }}">Ver lançamentos</a></div>
    @include('perdas._errors')
    <form action="{{ route('perdas.painel') }}" class="bg-white rounded-xl p-6 space-y-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <label>Mês<select name="mes" class="block w-full mt-2">@foreach(['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'] as $indice => $nome)<option value="{{ $indice + 1 }}" @selected($mes === $indice + 1)>{{ $nome }}</option>@endforeach</select></label>
            <label>Ano<input type="number" name="ano" min="2000" max="2100" required value="{{ $ano }}" class="block w-full mt-2"></label>
            <label>Referência<select name="produto_id" class="block w-full mt-2"><option value="">Todas as referências</option>@foreach($produtos as $produto)<option value="{{ $produto->id }}" @selected(($filtros['produto_id'] ?? '') == $produto->id)>{{ $produto->codigo }}{{ $produto->ativo ? '' : ' (inativo)' }}</option>@endforeach</select></label>
            <label>Setor<select name="setor_id" class="block w-full mt-2"><option value="">Todos os setores</option>@foreach($setores as $setor)<option value="{{ $setor->id }}" @selected(($filtros['setor_id'] ?? '') == $setor->id)>{{ $setor->nome }}</option>@endforeach</select></label>
        </div><div class="flex flex-wrap items-center gap-4"><button class="bg-blue-600 text-white px-5 py-3 rounded-lg">Filtrar painel</button><a class="injetora-acao" href="{{ route('perdas.painel') }}">Limpar filtros</a></div>
    </form>
    <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        @foreach(['Peças perdidas' => number_format($totais->quantidade, 0, ',', '.'), 'Prejuízo estimado' => 'R$ '.number_format($totais->prejuizo, 2, ',', '.'), 'Registros de perda' => number_format($totais->registros, 0, ',', '.')] as $rotulo => $valor)<div class="bg-white rounded-xl p-6"><dt class="text-sm text-gray-600">{{ $rotulo }}</dt><dd class="text-3xl font-bold mt-2">{{ $valor }}</dd></div>@endforeach
    </dl>
    <p class="text-sm text-gray-600">Totais do período filtrado. Prejuízo calculado com os valores registrados nas perdas.</p>
    @if(!$totais->registros)<p role="status" class="bg-white p-6 rounded-xl">Nenhuma perda registrada para os filtros selecionados.</p>@endif
    <section class="bg-white rounded-xl overflow-hidden"><div class="p-6"><h2 class="text-xl font-bold">Motivos mais frequentes</h2><p class="text-sm text-gray-600 mt-2">Ordenados pela quantidade de lançamentos.</p></div><div class="overflow-x-auto"><table class="w-full text-left"><thead class="bg-gray-50"><tr><th scope="col" class="p-4">Motivo</th><th scope="col" class="p-4">Registros</th><th scope="col" class="p-4">Peças</th><th scope="col" class="p-4">Prejuízo</th></tr></thead><tbody class="divide-y">
    @forelse($motivos as $motivo)<tr><td class="p-4 whitespace-pre-wrap break-words">{{ $motivo->motivo ?: 'Sem motivo informado' }}</td><td class="p-4">{{ $motivo->registros }}</td><td class="p-4">{{ number_format($motivo->quantidade, 0, ',', '.') }}</td><td class="p-4 whitespace-nowrap">R$ {{ number_format($motivo->prejuizo, 2, ',', '.') }}</td></tr>@empty<tr><td colspan="4" class="p-6 text-gray-500">Sem motivos no período.</td></tr>@endforelse
    </tbody></table></div></section>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @foreach(['produto' => ['Perdas por referência', $porProduto], 'setor' => ['Perdas por setor', $porSetor]] as $tipo => [$titulo, $linhas])
        <section class="bg-white rounded-xl overflow-hidden" x-data="{ limite: 6 }"><h2 class="text-xl font-bold p-6">{{ $titulo }}</h2><div class="overflow-x-auto"><table class="w-full text-left"><thead class="bg-gray-50"><tr><th scope="col" class="p-4">{{ $tipo === 'produto' ? 'Referência' : 'Setor' }}</th><th scope="col" class="p-4">Peças</th><th scope="col" class="p-4">Prejuízo</th></tr></thead><tbody class="divide-y">
        @forelse($linhas as $linha)<tr @if($tipo === 'produto') x-show="{{ $loop->index }} < limite" @if($loop->index >= 6) style="display: none" @endif @endif><td class="p-4">{{ $tipo === 'produto' ? $linha->produto?->codigo : $linha->setor?->nome }}</td><td class="p-4">{{ number_format($linha->quantidade, 0, ',', '.') }}</td><td class="p-4 whitespace-nowrap">R$ {{ number_format($linha->prejuizo, 2, ',', '.') }}</td></tr>@empty<tr><td colspan="3" class="p-6 text-gray-500">Sem perdas no período.</td></tr>@endforelse
        </tbody></table></div>@if($tipo === 'produto' && $linhas->count() > 6)<div class="p-6 flex flex-wrap items-center gap-4"><span class="text-sm text-gray-500">Exibindo <span x-text="Math.min(limite, {{ $linhas->count() }})">6</span> de {{ $linhas->count() }} referências</span><button type="button" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg" x-show="limite < {{ $linhas->count() }}" @click="limite += 6">Mostrar mais</button><button type="button" class="text-blue-600 hover:underline" x-show="limite > 6" style="display: none" @click="limite = 6">Mostrar menos</button></div>@endif</section>@endforeach
    </div>
    <section class="bg-white rounded-xl overflow-hidden" x-data="{ limite: 6 }"><div class="p-6"><h2 class="text-xl font-bold">Evolução diária</h2><p class="text-sm text-gray-600 mt-2">Peças perdidas por dia. Zero indica que não há perdas registradas.</p></div><div class="overflow-x-auto"><table class="w-full text-left"><thead class="bg-gray-50"><tr><th scope="col" class="p-4">Dia</th><th scope="col" class="p-4">Peças perdidas</th><th scope="col" class="p-4">Prejuízo</th></tr></thead><tbody class="divide-y">
    @php($maximo = max(1, $dias->max('quantidade')))
    @foreach($dias as $dia)<tr x-show="{{ $loop->index }} < limite" @if($loop->index >= 6) style="display: none" @endif><td class="p-4">{{ $dia['data']->format('d/m') }}</td><td class="p-4"><span>{{ number_format($dia['quantidade'], 0, ',', '.') }}</span><div aria-hidden="true" class="bg-gray-100 h-2 rounded-lg mt-2"><div class="bg-blue-600 h-2 rounded-lg" style="width: {{ round($dia['quantidade'] * 100 / $maximo, 2) }}%"></div></div></td><td class="p-4 whitespace-nowrap">R$ {{ number_format($dia['prejuizo'], 2, ',', '.') }}</td></tr>@endforeach
    </tbody></table></div>
    @if($dias->count() > 6)
        <div class="p-6 flex flex-wrap items-center gap-4">
            <span class="text-sm text-gray-500">Exibindo <span x-text="Math.min(limite, {{ $dias->count() }})">6</span> de {{ $dias->count() }} dias</span>
            <button type="button" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg" x-show="limite < {{ $dias->count() }}" @click="limite += 6">Mostrar mais</button>
            <button type="button" class="text-blue-600 hover:underline" x-show="limite > 6" style="display: none" @click="limite = 6">Mostrar menos</button>
        </div>
    @endif
    </section>
</div>
</x-app-layout>
