@php
    $blocos = $matrizInjetora['dias']->keys()->chunk(7);
@endphp
@if($matrizInjetora['dias']->isEmpty())
    <p class="bg-white p-6 rounded-xl">Nenhum registro para os filtros selecionados.</p>
@else
    @foreach($blocos as $dias)
        @php
            $valoresDoBloco = $matrizInjetora['dias']->only($dias->all());
            $subtotalBloco = $valoresDoBloco->sum(fn ($valores) => $valores->sum());
        @endphp
        <section class="matriz-injetora {{ ($impressaoMatriz ?? false) ? '' : 'matriz-tela' }} {{ ($impressaoMatriz ?? false) && $matrizInjetora['referencias']->count() > 20 ? 'matriz-pagina' : '' }} {{ ($impressaoMatriz ?? false) && $dias->count() < 4 ? 'matriz-bloco-curto' : '' }} bg-white rounded-xl overflow-x-auto">
            <table class="w-full text-sm text-right" style="border-collapse: collapse;">
                <caption class="p-4 text-left font-semibold">Produção por referência e data @if($blocos->count() > 1) · Parte {{ $loop->iteration }} de {{ $blocos->count() }} @endif</caption>
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="p-4 text-left whitespace-nowrap">Referência</th>
                        @foreach($dias as $dia)
                            <th scope="col" class="p-4 whitespace-nowrap">{{ \Carbon\CarbonImmutable::parse($dia)->format('d/m') }}</th>
                        @endforeach
                        <th scope="col" class="p-4 whitespace-nowrap">{{ $blocos->count() > 1 ? 'Subtotal' : 'Total' }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($matrizInjetora['referencias'] as $referencia)
                        <tr class="border-t border-gray-200 even:bg-gray-50">
                            <th scope="row" class="p-4 text-left font-medium whitespace-nowrap">{{ $referencia }}</th>
                            @foreach($dias as $dia)
                                @php($valores = $matrizInjetora['dias']->get($dia))
                                <td class="p-4">{{ $valores->has($referencia) ? \App\Support\FormatoBr::numero($valores->get($referencia), 0) : '—' }}</td>
                            @endforeach
                            <td class="p-4 font-semibold">{{ \App\Support\FormatoBr::numero($valoresDoBloco->sum(fn ($valores) => $valores->get($referencia, 0)), 0) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-50 font-semibold border-t border-gray-200">
                    <tr>
                        <th scope="row" class="p-4 text-left whitespace-nowrap">Total por dia</th>
                        @foreach($dias as $dia)<td class="p-4">{{ \App\Support\FormatoBr::numero($matrizInjetora['dias']->get($dia)->sum(), 0) }}</td>@endforeach
                        <td class="p-4">{{ \App\Support\FormatoBr::numero($subtotalBloco, 0) }}</td>
                    </tr>
                </tfoot>
            </table>
        </section>
    @endforeach
    <p class="text-sm text-gray-600 mt-3">— Sem lançamento. 0 = produção registrada como zero.</p>
@endif
@if($impressaoMatriz ?? false)
    <style>
        @page { size: A4 landscape; margin: 8mm; }
        body { font-size: 10px; margin: 12px; }
        h1 { font-size: 18px; margin: 0 0 8px; }
        .matriz-injetora + .matriz-injetora { break-before: auto; page-break-before: auto; margin-top: 14px; }
        .matriz-injetora + .matriz-pagina { break-before: page; page-break-before: always; margin-top: 0; }
        .matriz-injetora { border-radius: 0; overflow: visible; page-break-inside: auto; break-inside: auto; }
        .matriz-injetora table { table-layout: fixed; font-size: 10px; width: 100%; font-variant-numeric: tabular-nums; }
        .matriz-injetora td, .matriz-injetora th { text-align: center; padding: 3px; line-height: 1.2; border: 1px solid #d5dbd8; }
        .matriz-injetora th:first-child { text-align: left; width: 75px; white-space: nowrap; }
        .matriz-injetora th:last-child { width: 52px; }
        .matriz-injetora thead th { background: #e9eeeb; white-space: normal; overflow-wrap: anywhere; padding-top: 4px; padding-bottom: 4px; }
        .matriz-injetora tbody th { font-weight: normal; }
        .matriz-injetora tbody tr:nth-child(even) { background: #f6f8f7; }
        .matriz-injetora tbody td:last-child { font-weight: bold; background: #eef2ef; }
        .matriz-injetora tfoot th, .matriz-injetora tfoot td { font-weight: bold; background: #e9eeeb; border-top: 2px solid #87998e; }
        .matriz-injetora { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        .matriz-injetora caption { text-align: left; font-size: 11px; font-weight: bold; padding: 6px 0; }
        @media print { body { margin: 0; } }
    </style>
@endif
