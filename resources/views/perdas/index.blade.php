<x-app-layout>
    <x-slot name="header">Registro de Perdas</x-slot>
    <div class="max-w-7xl mx-auto">
        @if(auth()->user()->perfil === 'embalador')<p class="text-sm text-gray-600 mb-4">Seus lançamentos de perdas.</p>@endif
        <div class="perdas-topo flex flex-wrap justify-between items-center gap-4 mb-6">
            <div class="perdas-titulo"><div class="flex items-center justify-between gap-4"><h1 class="text-2xl font-bold">Perdas</h1>
                @can('viewAny', \App\Models\Perda::class)<a href="{{ route('perdas.painel', array_filter(['mes' => !empty($filtros['inicio']) ? \Carbon\CarbonImmutable::parse($filtros['inicio'])->month : null, 'ano' => !empty($filtros['inicio']) ? \Carbon\CarbonImmutable::parse($filtros['inicio'])->year : null, 'produto_id' => $filtros['produto_id'] ?? null, 'setor_id' => $filtros['setor_id'] ?? null])) }}" class="perdas-link-painel">Painel mensal <span aria-hidden="true">›</span></a>@endcan
            </div><p class="text-gray-500 mt-1">Consulte as perdas registradas.</p></div>
            <a href="{{ route('perdas.create') }}" class="perdas-registrar bg-red-700 hover:bg-red-800 text-white px-5 py-3 rounded-lg">+ Registrar perda</a>
        </div>
        @include('perdas._errors')
        <form method="GET" action="{{ route('perdas.index') }}" class="perdas-filtros bg-white p-6 rounded-xl mb-6" x-data="calendarioPeriodo(@js($filtros['inicio'] ?? ''), @js($filtros['fim'] ?? ''), @js((int) now('America/Sao_Paulo')->year), @js(now('America/Sao_Paulo')->toDateString()))">
            <div class="perdas-filtros-grade grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <x-calendario-periodo />
                <div><label for="produto_id" class="block text-sm mb-2">Referência</label><select id="produto_id" name="produto_id" class="w-full"><option value="">Todas as referências</option>@foreach($produtos as $produto)<option value="{{ $produto->id }}" @selected(($filtros['produto_id'] ?? '') == $produto->id)>{{ $produto->codigo }}{{ $produto->ativo ? '' : ' (inativo)' }}</option>@endforeach</select></div>
                <div><label for="setor_id" class="block text-sm mb-2">Setor</label><select id="setor_id" name="setor_id" class="w-full"><option value="">Todos os setores</option>@foreach($setores as $setor)<option value="{{ $setor->id }}" @selected(($filtros['setor_id'] ?? '') == $setor->id)>{{ $setor->nome }}</option>@endforeach</select></div>
            </div>
            <div class="perdas-filtros-acoes flex flex-wrap items-center gap-4 mt-4"><button class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-lg">Aplicar filtros</button><a href="{{ route('perdas.index') }}" class="perdas-limpar">Limpar filtros</a></div>
        </form>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-6">
            <div class="bg-white p-6 rounded-xl"><p class="text-sm text-gray-500">Quantidade perdida</p><p class="text-3xl font-bold mt-2">{{ number_format($totais->quantidade, 0, ',', '.') }}</p></div>
            <div class="bg-white p-6 rounded-xl"><p class="text-sm text-gray-500">Prejuízo estimado</p><p class="text-3xl font-bold mt-2">R$ {{ number_format($totais->prejuizo, 2, ',', '.') }}</p></div>
        </div>
        <p class="text-xs text-gray-500 mb-4">Totais de todos os registros que correspondem aos filtros, incluindo as demais páginas. Valores baseados nos preços registrados no lançamento.</p>
        <div class="bg-white rounded-xl overflow-hidden"><div class="overflow-x-auto">
            @include('perdas._estilo-tabela')
            <table class="w-full text-left tabela-perdas-lista"><caption class="sr-only">Registros de perdas</caption>
                <thead class="bg-gray-50 border-b"><tr>@foreach(['Data', 'Referência', 'Setor', 'Quantidade', 'Prejuízo', 'Responsável', 'Ações'] as $coluna)<th scope="col" class="px-6 py-4">{{ $coluna }}</th>@endforeach</tr></thead>
                <tbody class="divide-y">@forelse($perdas as $perda)<tr>
                    <td class="px-6 py-4 whitespace-nowrap">{{ $perda->data_perda->format('d/m/Y') }}</td>
                    <td class="px-6 py-4">{{ $perda->produto->codigo }}</td>
                    <td class="px-6 py-4">{{ $perda->setor->nome }}</td><td class="px-6 py-4">{{ number_format($perda->quantidade, 0, ',', '.') }}</td>
                    <td class="px-6 py-4 whitespace-nowrap">R$ {{ number_format($perda->valor_total, 2, ',', '.') }}</td><td class="px-6 py-4">{{ $perda->usuario->name }}</td>
                    <td class="px-6 py-4"><a href="{{ route('perdas.show', $perda) }}" class="injetora-acao" aria-label="Visualizar perda {{ $perda->id }}">Visualizar</a></td>
                </tr>@empty<tr><td colspan="7" class="px-6 py-12 text-center text-gray-500">Nenhuma perda encontrada para os filtros selecionados.</td></tr>@endforelse</tbody>
            </table>
        </div></div>
        <div class="mt-6">{{ $perdas->links() }}</div>
    </div>
</x-app-layout>
