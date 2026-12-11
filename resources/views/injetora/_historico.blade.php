@can('gerenciar-desempenho')
@forelse($historicos as $evento)
    <article class="bg-white rounded-xl p-6 mb-4">
        <h3 class="font-semibold">{{ $evento->created_at->copy()->timezone('America/Sao_Paulo')->format('d/m/Y H:i:s') }} — {{ $evento->usuario->name }}</h3>
        <p class="mt-3 whitespace-pre-wrap break-words">{{ $evento->justificativa }}</p>
        @if($evento->tipo === 'injetora_permissao')
            <p class="mt-3">Usuário: {{ $evento->depois['nome'] ?? 'Registro #'.$evento->registro_id }}</p>
        @else
            <div class="overflow-x-auto mt-4"><table class="w-full text-left"><caption class="sr-only">Dados do lançamento antes e depois</caption><thead class="bg-gray-50"><tr><th scope="col" class="p-3">Campo</th><th scope="col" class="p-3">Antes</th><th scope="col" class="p-3">Depois</th></tr></thead><tbody class="divide-y">
            @foreach(['data_producao' => 'Data da produção', 'codigo_modelo' => 'Referência', 'quantidade' => 'Quantidade total'] as $campo => $rotulo)
                <tr><th scope="row" class="p-3">{{ $rotulo }}</th>@foreach([$evento->antes, $evento->depois] as $retrato)<td class="p-3">{{ $retrato === null ? 'Sem registro' : ($campo === 'data_producao' ? \Carbon\Carbon::parse($retrato[$campo])->format('d/m/Y') : ($campo === 'quantidade' ? number_format($retrato[$campo], 0, ',', '.') : $retrato[$campo])) }}</td>@endforeach</tr>
            @endforeach
            </tbody></table></div>
        @endif
    </article>
@empty<p class="bg-white rounded-xl p-6 text-gray-500">Nenhum evento registrado.</p>@endforelse
@if($historicos instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator){{ $historicos->links() }}@endif
@endcan
