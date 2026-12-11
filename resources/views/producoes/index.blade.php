<x-app-layout>
    <x-slot name="header">Produção do acabamento</x-slot>
    <div class="max-w-7xl mx-auto">
        <div class="flex flex-wrap justify-between items-center gap-4 mb-6">
            <div><h1 class="text-2xl font-bold text-gray-800">Produção do acabamento</h1><p class="text-gray-500 mt-1">{{ auth()->user()->perfil === 'embalador' ? 'Consulte e atualize seus lançamentos de produção.' : 'Acompanhe os lançamentos de produção da equipe.' }}</p></div>
            @can('create', \App\Models\Producao::class)
                <a href="{{ route('producoes.create') }}" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-3 rounded-lg font-medium">+ Registrar produção</a>
            @endcan
        </div>
        @include('desempenho._avisos')
        @if($gerente)
            <form action="{{ route('producoes.index') }}" method="GET" class="producao-filtros bg-white border rounded-xl p-4 mb-5" aria-label="Filtrar produção por período e colaborador"
                x-data="calendarioPeriodo(@js($filtros['inicio']), @js($filtros['fim']), @js((int) now('America/Sao_Paulo')->year), @js(now('America/Sao_Paulo')->toDateString()))">
                <div class="producao-filtros-campos">
                <div class="col-span-2 min-w-0">
                    <label for="producao-colaborador" class="block text-sm font-medium mb-2">Colaborador</label>
                    <select id="producao-colaborador" name="colaborador_id" class="w-full rounded border-gray-300">
                        <option value="">Todos os colaboradores</option>
                        @foreach($colaboradores as $colaborador)
                            <option value="{{ $colaborador->id }}" @selected(($filtros['colaborador_id'] ?? '') == $colaborador->id)>{{ $colaborador->nome }}{{ $colaborador->trashed() ? ' (excluído)' : (!$colaborador->ativo ? ' (inativo)' : '') }}</option>
                        @endforeach
                    </select>
                </div>
                <x-calendario-periodo />
                </div>
                <div class="producao-filtros-acoes">
                    <button type="submit" class="injetora-acao font-semibold">Filtrar</button>
                    <a href="{{ route('producoes.index') }}" class="injetora-acao">Limpar filtros</a>
                </div>
            </form>
        @endif
        @if(auth()->user()->perfil === 'embalador')
            <div class="producao-mobile" aria-label="Lançamentos de produção por data">
                <div class="producao-mobile-cabecalho" aria-hidden="true">
                    <span>Data</span><span>Colaborador</span><span>Quantidade</span><span></span>
                </div>
                <ul>
                @forelse($producoes as $lancamento)
                                <li class="producao-mobile-linha">
                                    <time class="producao-mobile-data" datetime="{{ $lancamento->data_producao->format('Y-m-d') }}">{{ $lancamento->data_producao->format('d/m/Y') }}</time>
                                    <span class="producao-mobile-nome" title="{{ $lancamento->colaborador->nome }}">{{ $lancamento->colaborador->nome }}</span>
                                    <span class="producao-mobile-quantidade" aria-label="{{ $lancamento->quantidade }} peças">{{ number_format($lancamento->quantidade, 0, ',', '.') }}</span>
                                    @can('update', $lancamento)
                                        <a href="{{ route('producoes.edit', $lancamento) }}" class="producao-mobile-editar" aria-label="Editar produção de {{ $lancamento->colaborador->nome }} em {{ $lancamento->data_producao->format('d/m/Y') }}">Editar</a>
                                    @endcan
                                </li>
                @empty
                    <li class="p-6 text-center text-gray-500">Nenhuma produção registrada.</li>
                @endforelse
                </ul>
            </div>
        @endif
        <div class="bg-white rounded-xl overflow-hidden {{ auth()->user()->perfil === 'embalador' ? 'producao-tabela-embalador' : '' }}">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <caption class="sr-only">Registros de produção</caption>
                    <thead class="bg-gray-50 border-b"><tr>
                        @foreach(['Data', 'Colaborador / setor', 'Peça', 'Quantidade', 'Responsável', 'Ações'] as $coluna)
                            <th scope="col" class="px-6 py-4">{{ $coluna }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody class="divide-y">
                        @forelse($producoes as $producao)
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $producao->data_producao->format('d/m/Y') }}</td>
                                <td class="px-6 py-4"><span class="font-medium">{{ $producao->colaborador->nome }}</span><span class="block text-xs text-gray-500">{{ $producao->colaborador->setor->nome }}</span></td>
                                <td class="px-6 py-4">{{ \App\Support\TipoProduto::rotulo($producao->tipo_produto) }}</td>
                                <td class="px-6 py-4">{{ number_format($producao->quantidade, 0, ',', '.') }}</td>
                                <td class="px-6 py-4">{{ $producao->usuario->name }}</td>
                                <td class="px-6 py-4"><div class="flex flex-wrap gap-3 items-center">@can('update', $producao)<a href="{{ route('producoes.edit', $producao) }}" class="text-blue-600 hover:underline" aria-label="Editar produção {{ $producao->id }}">Editar</a>@endcan
                                    <x-excluir-producao :registro="$producao" rota="producoes.destroy" tipo="producao_correcao" />
                                </div></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-12 text-center text-gray-500">Nenhuma produção registrada.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-6">{{ $producoes->links() }}</div>
    </div>
</x-app-layout>
