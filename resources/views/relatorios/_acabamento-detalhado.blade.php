<style>
.acabamento-detalhado{overflow-x:auto;padding:16px}.acabamento-detalhado table{width:100%;border-collapse:collapse;font-size:13px}.acabamento-detalhado th,.acabamento-detalhado td{border:1px solid #d5ddd5;padding:8px 10px;text-align:center;white-space:nowrap}.acabamento-detalhado thead th{background:#e9ede6}.acabamento-detalhado .nome{min-width:135px;white-space:normal}.acabamento-detalhado .data{text-align:left;vertical-align:middle;min-width:95px;font-weight:600}.acabamento-detalhado .dia-par{background:#f5f8f4}.acabamento-detalhado .inicio-dia td{border-top:2px solid #b8c6b9}.acabamento-detalhado .dias-trabalhados{width:55px;color:#60756d}.acabamento-detalhado tfoot{background:#e9ede6;font-weight:700}.acabamento-detalhado .legenda{font-size:12px;color:#607064;margin:10px 0 0}
@media print{.acabamento-detalhado{padding:0;overflow:visible}.acabamento-detalhado th,.acabamento-detalhado td{padding:3px 5px;font-size:9px}.acabamento-detalhado .nome,.acabamento-detalhado .data{min-width:0}}
.acabamento-detalhado table{font-variant-numeric:tabular-nums}.acabamento-detalhado thead tr:first-child th{background:#dce8e3;color:#24483e;padding-top:13px;padding-bottom:13px}.acabamento-detalhado thead tr:nth-child(2) th{font-size:11px;font-weight:600;color:#5c6e65;background:#f0f4f1}.acabamento-detalhado .nome{border-right:2px solid #b6c9c0}.acabamento-detalhado tbody td:nth-last-child(2n+1){border-right-color:#b6c9c0}.acabamento-detalhado tbody td:last-child{font-weight:600}.acabamento-detalhado tbody tr:hover td{background:#edf5f0}.acabamento-detalhado tfoot td{border-right:2px solid #b6c9c0}.acabamento-detalhado tfoot tr:first-child th,.acabamento-detalhado tfoot tr:first-child td{border-top:2px solid #91aa9e;padding-top:12px;padding-bottom:12px}.acabamento-detalhado .linha-media th,.acabamento-detalhado .linha-media td{background:#dcebe4;color:#24483e;padding-top:12px;padding-bottom:12px}.acabamento-detalhado .nota-media{margin:12px 0 0;font-size:12px;color:#65766c}
</style>
@if($pdf ?? false)
<style>.acabamento-detalhado{padding:0;overflow:visible}.acabamento-detalhado th,.acabamento-detalhado td{padding:3px;font-size:8px;white-space:normal}.acabamento-detalhado .nome,.acabamento-detalhado .data{min-width:0}.acabamento-detalhado .dias-trabalhados{width:auto}.acabamento-detalhado thead tr:first-child th{padding:6px 3px}.acabamento-detalhado tfoot tr:first-child th,.acabamento-detalhado tfoot tr:first-child td,.acabamento-detalhado .linha-media th,.acabamento-detalhado .linha-media td{padding:5px 3px}.acabamento-detalhado thead tr:nth-child(2) th,.acabamento-detalhado .nota-media{font-size:8px}</style>
@endif
<div class="acabamento-detalhado">
@if($matrizAcabamento['dias']->isEmpty())
<p>Nenhum registro para os filtros selecionados.</p>
@else
<table>
<thead><tr><th rowspan="2" class="data" scope="col">Data</th>@foreach($matrizAcabamento['pessoas'] as $nome)<th colspan="2" class="nome" scope="colgroup">{{ $nome }}</th>@endforeach</tr>
<tr>@foreach($matrizAcabamento['pessoas'] as $nome)<th scope="col">Dias</th><th scope="col">Peças</th>@endforeach</tr></thead>
<tbody>
@foreach($matrizAcabamento['dias'] as $dia => $pessoasDia)
@php($quantidadeLinhas = $pessoasDia->max(fn ($itens) => $itens->count()))
@php($classeDia = $loop->even ? 'dia-par' : '')
@for($indice = 0; $indice < $quantidadeLinhas; $indice++)
<tr class="{{ $classeDia }} {{ $indice === 0 ? 'inicio-dia' : '' }}">
@if($indice === 0)<td class="data" rowspan="{{ $quantidadeLinhas }}">{{ \Carbon\CarbonImmutable::parse($dia)->format('d/m/Y') }}</td>@endif
@foreach($matrizAcabamento['pessoas'] as $id => $nome)
@php($registro = $pessoasDia->get($id)?->get($indice))
<td class="dias-trabalhados">{{ $registro && $registro->dias_equivalentes !== null ? number_format((float) $registro->dias_equivalentes, 1, ',', '.') : '—' }}</td><td>{{ $registro ? number_format($registro->quantidade, 0, ',', '.') : '—' }}</td>
@endforeach
</tr>
@endfor
@endforeach
</tbody><tfoot><tr><th scope="row">Total</th>
@foreach($matrizAcabamento['pessoas'] as $id => $nome)
<td class="total-dias">{{ number_format($matrizAcabamento['indicadores'][$id]['dias'], 1, ',', '.') }}</td><td class="total-pecas">{{ number_format($matrizAcabamento['indicadores'][$id]['pecas'], 0, ',', '.') }}</td>
@endforeach
</tr><tr class="linha-media"><th scope="row">Média (peças/dia)</th>
@foreach($matrizAcabamento['pessoas'] as $id => $nome)
<td colspan="2" class="media-colaborador">{{ $matrizAcabamento['indicadores'][$id]['media'] === null ? '—' : number_format($matrizAcabamento['indicadores'][$id]['media'], 2, ',', '.') }}</td>
@endforeach
</tr></tfoot></table>
<p class="nota-media">Média = total de peças ÷ dias trabalhados. Meio dia corresponde a 0,5.</p>

@endif
</div>
