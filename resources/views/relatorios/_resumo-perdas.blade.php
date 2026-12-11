<div class="resumo-perdas grid grid-cols-1 lg:grid-cols-2 gap-6">
    <section class="bg-white rounded-xl p-6">
        <h2 class="text-lg font-bold mb-2">Motivos mais frequentes</h2>
        <table class="w-full text-left text-sm">
            <thead><tr class="border-b"><th scope="col" class="py-3">Motivo</th><th scope="col" class="py-3 text-right">Ocorrências</th><th scope="col" class="py-3 text-right">Peças</th></tr></thead>
            <tbody>@forelse($motivosFrequentes as $item)
                <tr class="border-b border-gray-100"><td class="py-3">{{ $item->motivo }}</td><td class="py-3 text-right">{{ number_format($item->ocorrencias, 0, ',', '.') }}</td><td class="py-3 text-right">{{ number_format($item->pecas, 0, ',', '.') }}</td></tr>
            @empty<tr><td colspan="3" class="py-4 text-gray-500">Sem perdas no período.</td></tr>@endforelse</tbody>
        </table>
    </section>
    <section class="bg-white rounded-xl p-6">
        <h2 class="text-lg font-bold mb-2">Referências com mais perdas</h2>
        <table class="w-full text-left text-sm">
            <thead><tr class="border-b"><th scope="col" class="py-3">Referência</th><th scope="col" class="py-3 text-right">Peças perdidas</th></tr></thead>
            <tbody>@forelse($referenciasComPerdas as $item)
                <tr class="border-b border-gray-100"><td class="py-3">{{ $item->produto?->codigo ?? '—' }}</td><td class="py-3 text-right font-semibold">{{ number_format($item->pecas, 0, ',', '.') }}</td></tr>
            @empty<tr><td colspan="2" class="py-4 text-gray-500">Sem perdas no período.</td></tr>@endforelse</tbody>
        </table>
    </section>
</div>
@if(in_array($filtros['formato'] ?? '', ['imprimir', 'pdf']))
<style>.resumo-perdas { display: flex; gap: 20px; margin: 18px 0; } .resumo-perdas section { flex: 1; min-width: 0; break-inside: avoid; } .resumo-perdas h2 { font-size: 15px; margin: 0 0 6px; } .resumo-perdas p { font-size: 11px; } .resumo-perdas th:last-child, .resumo-perdas td:last-child { text-align: right; }</style>
@endif
