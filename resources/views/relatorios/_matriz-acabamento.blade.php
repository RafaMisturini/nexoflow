<style>
.acabamento-resumo{padding:16px;overflow-x:auto}.acabamento-resumo table{width:100%;border-collapse:collapse;font-size:13px;font-variant-numeric:tabular-nums}.acabamento-resumo th,.acabamento-resumo td{padding:12px 16px;border:1px solid #dce5de;text-align:right;white-space:nowrap}.acabamento-resumo th:first-child,.acabamento-resumo td:first-child{text-align:left;white-space:normal}.acabamento-resumo thead th{background:#dfeae4;color:#294c3d}.acabamento-resumo tbody tr:nth-child(even){background:#f5f8f5}.acabamento-resumo .pecas-periodo{font-weight:700}.acabamento-resumo .media-periodo{font-weight:600;color:#32614d;background:#f0f5f1}.acabamento-resumo tfoot{background:#e4ede6;font-weight:700;border-top:2px solid #a3b8aa}.acabamento-resumo .nota{font-size:12px;color:#65766c;margin:12px 0 0}
@media print{.acabamento-resumo{padding:0;overflow:visible}.acabamento-resumo th,.acabamento-resumo td{font-size:10px;padding:6px 8px}}
</style>
@if($pdf ?? false)
<style>.acabamento-resumo{padding:0;overflow:visible}.acabamento-resumo th,.acabamento-resumo td{font-size:10px;padding:6px 8px}.acabamento-resumo .nota{font-size:9px}</style>
@endif
<div class="acabamento-resumo">
<table><thead><tr><th scope="col">Colaborador</th><th scope="col">Total de peças</th><th scope="col">Dias trabalhados</th><th scope="col">Média (peças/dia)</th></tr></thead>
<tbody>
@forelse($matrizAcabamento['pessoas'] as $id => $nome)
@php($indicador = $matrizAcabamento['indicadores'][$id])
<tr><td>{{ $nome }}</td><td class="pecas-periodo">{{ number_format($indicador['pecas'], 0, ',', '.') }}</td><td>{{ $indicador['dias'] === null ? '—' : number_format($indicador['dias'], 1, ',', '.') }}</td><td class="media-periodo">{{ $indicador['media'] === null ? '—' : number_format($indicador['media'], 2, ',', '.') }}</td></tr>
@empty
<tr><td colspan="4">Nenhum registro para os filtros selecionados.</td></tr>
@endforelse
</tbody><tfoot><tr><th scope="row">Total do período</th><td>{{ number_format($totais->quantidade, 0, ',', '.') }}</td><td>—</td><td>—</td></tr></tfoot></table>
<p class="nota">Média = total de peças ÷ dias trabalhados no período. Meio dia corresponde a 0,5.</p>
</div>
