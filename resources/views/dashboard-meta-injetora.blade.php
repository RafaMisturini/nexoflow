@php
    $diasInjetora = collect($metaInjetora['detalhes_diarios']);
    $escala = max(1, $diasInjetora->max('quantidade'), $diasInjetora->max('meta'));
@endphp
<section class="bg-white rounded-xl p-6 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-xl font-bold">Injetora × meta</h2>
        <a class="injetora-acao" href="{{ route('relatorios.index', ['tipo' => 'injetora', 'inicio' => $inicio->toDateString(), 'fim' => $fim->toDateString()]) }}">Ver relatório do período</a>
    </div>
    <dl class="grid grid-cols-2 gap-4">
        <div><dt class="text-sm text-gray-600">Peças produzidas</dt><dd class="text-2xl font-bold">{{ number_format($metaInjetora['quantidade'], 0, ',', '.') }}</dd></div>
        <div><dt class="text-sm text-gray-600">Meta acumulada</dt><dd class="text-2xl font-bold">{{ number_format($metaInjetora['meta'], 0, ',', '.') }}</dd></div>
        <div><dt class="text-sm text-gray-600">Média por dia útil</dt><dd class="text-2xl font-bold">{{ $diasInjetora->isEmpty() ? '—' : number_format($metaInjetora['quantidade'] / $diasInjetora->count(), 2, ',', '.') }}</dd></div>
        <div><dt class="text-sm text-gray-600">Atingimento</dt><dd class="text-2xl font-bold">{{ $metaInjetora['atingimento'] === null ? 'Pendente' : number_format($metaInjetora['atingimento'], 2, ',', '.').'%' }}</dd></div>
    </dl>
    @if($metaInjetora['atingimento'] !== null)
        <div class="bg-gray-100 rounded-lg overflow-hidden h-3" aria-hidden="true">
            <div class="bg-blue-600 h-full" style="width: {{ min(100, max(0, $metaInjetora['atingimento'])) }}%"></div>
        </div>
    @endif
    @if($diasInjetora->isNotEmpty())
        <details>
            <summary class="cursor-pointer font-semibold text-blue-600">Ver produção e meta por dia</summary>
            <p class="text-sm text-gray-600 mt-3">A barra mostra a produção. O traço vertical marca a meta.</p>
            <div class="overflow-x-auto mt-3" style="max-height: 320px">
                <table class="w-full text-left">
                    <thead class="bg-gray-50"><tr><th class="p-2" scope="col">Data</th><th class="p-2" scope="col">Produção × meta</th><th class="p-2" scope="col">Peças</th><th class="p-2" scope="col">Meta</th></tr></thead>
                    <tbody class="divide-y">
                    @foreach($diasInjetora as $data => $dia)
                        <tr>
                            <th scope="row" class="p-2 whitespace-nowrap">{{ \App\Support\FormatoBr::data($data) }}</th>
                            <td class="w-full p-2"><div class="relative h-3 bg-gray-100 rounded-lg" aria-hidden="true">
                                <div class="h-3 bg-blue-600 rounded-lg" style="width: {{ $dia['quantidade'] * 100 / $escala }}%"></div>
                                <span class="absolute top-0 h-3 border-l-2 border-gray-800" style="left: {{ $dia['meta'] * 100 / $escala }}%"></span>
                            </div></td>
                            <td class="p-2">{{ $dia['lancado'] ? number_format($dia['quantidade'], 0, ',', '.') : '—' }}</td>
                            <td class="p-2">{{ number_format($dia['meta'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @endif
</section>
