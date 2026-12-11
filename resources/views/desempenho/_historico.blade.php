@php
    $primeiroFechamento = $historicos->where('tipo', 'avaliacao')->sortBy('id')
        ->first(fn ($item) => data_get($item->depois, 'premio_dados.status') === 'aprovado');
    $historicosVisiveis = $historicos->filter(fn ($item) => $item->tipo !== 'avaliacao'
        || ($primeiroFechamento && $item->id > $primeiroFechamento->id
            && data_get($item->depois, 'premio_dados.status') === 'aprovado'));
@endphp
<h2 class="text-xl font-semibold mt-8 mb-4">
    Histórico e responsáveis
</h2>
@forelse($historicosVisiveis->sortByDesc('id') as $historico)
    <article class="py-6 border-b border-gray-200 last:border-b-0">
        <h3 class="font-semibold">
            {{ $historico->created_at->copy()->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i') }} — {{ $historico->usuario->name }}
        </h3>
        <p class="mt-3 text-base break-words">
            <span class="font-semibold">Motivo:</span>
            {{ $historico->justificativa }}
        </p>
        @if($historico->tipo === 'avaliacao')
            @include('desempenho._alteracoes-avaliacao', ['antes' => $historico->antes ?? [], 'depois' => $historico->depois ?? []])
        @endif
    </article>
@empty
    <p class="text-gray-500">
        Nenhuma correção após o fechamento.
    </p>
@endforelse
