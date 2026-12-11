<x-app-layout>
    <x-slot name="header">Produção da injetora</x-slot>
    <div class="injetora-consulta max-w-7xl mx-auto space-y-6">
        <div class="injetora-topo flex flex-wrap justify-between items-center gap-4">
            <div><h1 class="text-2xl font-bold">Produção da injetora</h1></div>
            @if(auth()->user()->podeRegistrarInjetora())<a class="injetora-registrar bg-blue-600 hover:bg-blue-700 text-white px-5 py-3 rounded-lg" href="{{ route('injetora.create') }}">Registrar produção</a>@endif
        </div>
        @include('desempenho._avisos')
        <form method="GET" action="{{ route('injetora.index') }}" class="injetora-filtros bg-white p-4 md:p-6 rounded-xl" x-data="calendarioPeriodo(@js($f['inicio'] ?? $f['data'] ?? ''), @js($f['fim'] ?? $f['data'] ?? ''), @js((int) $f['ano']), @js(now('America/Sao_Paulo')->toDateString()))">
            <div class="injetora-grade-filtros grid grid-cols-2 gap-4 items-end">
                <div class="col-span-2 lg:col-span-2"><label for="modelo_filtro" class="block text-sm font-medium mb-2">Referência</label><select id="modelo_filtro" name="produto_id" class="block w-full"><option value="">Todas as referências</option>@foreach($produtos as $produto)<option value="{{ $produto->id }}" @selected(($f['produto_id'] ?? '') == $produto->id)>{{ $produto->codigo }}{{ $produto->ativo ? '' : ' (inativo)' }}</option>@endforeach</select></div>
                <x-calendario-periodo />
            </div>
            <div class="injetora-filtros-acoes grid grid-cols-2 gap-3 items-stretch mt-4 sm:flex sm:flex-wrap"><button class="injetora-acao injetora-consultar px-3 py-3 rounded-lg text-sm font-semibold">Consultar produção</button><a href="{{ route('injetora.index') }}" class="injetora-acao">Limpar filtros</a></div>
        </form>
        <dl class="injetora-indicadores grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach(['Peças produzidas' => number_format($total, 0, ',', '.'), 'Dias com lançamento' => $diasComLancamento, 'Média por dia registrado' => number_format($mediaDiaria, 2, ',', '.'), 'Referências com produção' => $modelosComProducao] as $rotulo => $valor)<div class="bg-white p-6 rounded-xl"><dt class="text-sm text-gray-500">{{ $rotulo }}</dt><dd class="text-3xl font-bold mt-2">{{ $valor }}</dd></div>@endforeach
        </dl>
        <p class="text-sm text-gray-500">Totais do filtro. Média por dia com lançamento.</p>
        <section class="bg-white rounded-xl overflow-hidden"><div class="p-6"><h2 class="text-xl font-bold">Resumo por dia</h2></div><div class="overflow-x-auto" style="max-height: 420px; overflow-y: auto"><table class="w-full text-left"><thead class="bg-gray-50 sticky top-0"><tr><th scope="col" class="p-4">Data</th><th scope="col" class="p-4 text-right">Peças</th><th scope="col" class="hidden md:table-cell p-4 text-right">Referências com produção</th><th scope="col" class="p-4">Detalhes</th></tr></thead><tbody class="divide-y">
            @forelse($resumoDiario as $dia)<tr><th scope="row" class="p-4 font-medium">{{ \App\Support\FormatoBr::data($dia->data) }}</th><td class="p-4 text-right font-bold">{{ number_format($dia->quantidade, 0, ',', '.') }}</td><td class="hidden md:table-cell p-4 text-right">{{ $dia->modelos }}</td><td class="p-4"><a class="text-blue-600 hover:underline" href="{{ route('injetora.index', array_merge($f, ['data' => $dia->data])) }}#lancamentos-modelo">Ver referências</a></td></tr>@empty<tr><td colspan="4" class="p-8 text-center text-gray-500">Nenhum registro encontrado para os filtros.</td></tr>@endforelse
        </tbody></table></div></section>
        <details id="lancamentos-modelo" class="bg-white rounded-xl p-4 md:p-6" @if(!empty($f['data']) || !empty($f['produto_id']) || request()->filled('page')) open @endif>
            <summary class="text-xl font-bold cursor-pointer">Lançamentos por referência <span class="text-sm font-normal text-gray-500">({{ number_format($registros->total(), 0, ',', '.') }} registros)</span></summary>
            <table class="block md:table w-full text-left mt-4" role="table">
                <caption class="sr-only">Produção da injetora por referência e dia</caption>
                <thead class="block md:table-header-group bg-gray-50">
                    <tr class="injetora-lista-linha md:table-row">
                        <th scope="col" class="hidden md:table-cell p-4">Data</th>
                        <th scope="col" class="block md:table-cell md:p-4">Referência</th>
                        <th scope="col" class="block md:table-cell text-right md:text-left md:p-4">Quantidade</th>
                        <th scope="col" class="block md:table-cell md:p-4"><span class="sr-only md:not-sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody class="block md:table-row-group divide-y" role="rowgroup">
                    @forelse($registros as $r)
                        <tr class="injetora-lista-linha md:table-row" role="row">
                            <td class="hidden md:table-cell md:p-4 whitespace-nowrap text-gray-500" role="cell">{{ $r->data_producao->format('d/m/Y') }}</td>
                            <td class="block md:table-cell min-w-0 md:p-4 break-words" role="cell">
                                <strong class="block text-lg font-bold leading-tight text-gray-900 md:text-base">{{ $r->codigo_modelo }}</strong>
                                <span class="block md:hidden text-xs text-gray-500 mt-1">{{ $r->data_producao->format('d/m/Y') }}</span>
                            </td>
                            <td class="block md:table-cell md:p-4 font-semibold text-right md:text-left" role="cell">{{ number_format($r->quantidade, 0, ',', '.') }}</td>
                            <td class="block md:table-cell md:p-4" role="cell">
                                <div class="flex gap-1 items-center justify-end md:justify-start">
                                    @if(auth()->user()->podeRegistrarInjetora() && $r->usuario_id === auth()->id())
                                        <a href="{{ route('injetora.edit', $r) }}" class="injetora-icone" title="Corrigir total"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m16 4 4 4M4 20l4-1L20 7a2.8 2.8 0 0 0-4-4L4 15l-1 6 1-1Z"/></svg><span class="sr-only">Corrigir total</span></a>
                                    @endif
@can('gerenciar-desempenho')
                                    <a href="{{ route('injetora.show', $r) }}" class="injetora-icone" title="Histórico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10a9 9 0 1 1 2 8M3 4v6h6m3-3v5l3 2"/></svg><span class="sr-only">Histórico</span></a>
@endcan
                                    <x-excluir-producao :registro="$r" rota="injetora.destroy" tipo="injetora" />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-4 text-gray-500">Nenhum registro encontrado para os filtros.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-4">{{ $registros->fragment('lancamentos-modelo')->links() }}</div>
        </details>
        @if(auth()->user()->perfil === 'gerente')
            <details class="bg-white p-6 rounded-xl"><summary class="text-lg font-semibold cursor-pointer">Acesso automático e permissões</summary><p class="text-sm text-gray-500 mt-2">Acesso para gerentes e líderes ativos do setor Produção.</p><a href="{{ route('colaboradores.index') }}" class="inline-block text-blue-600 hover:underline mt-4">Gerenciar colaboradores e perfis</a></details>
        @endif
    </div>
</x-app-layout>
