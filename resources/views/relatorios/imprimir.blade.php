<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $titulo }} · NexoFlow</title><style>
body{font:12px/1.4 Arial,sans-serif;color:#202321;margin:24px}h1{font-size:23px}table{width:100%;border-collapse:collapse;table-layout:auto}td,th{border:1px solid #ccc;padding:7px;text-align:left;overflow-wrap:anywhere}th{background:#eee}.acoes{display:flex;gap:18px;align-items:center;margin-bottom:22px}button{background:#276477;color:white;padding:12px;border:0;cursor:pointer}a{color:#276477}thead{display:table-header-group}tr{break-inside:avoid}@page{size:A4 landscape;margin:12mm}@media print{body{margin:0}.acoes{display:none}h1{break-after:avoid}}
</style></head><body>
@unless($pdf ?? false)
<div class="acoes"><button onclick="window.print()">Imprimir / salvar em PDF</button><a href="{{ route('relatorios.index', array_merge($filtros, ['tipo' => $tipo, 'formato' => 'tela'])) }}">Voltar aos relatórios</a></div>
@endunless
<h1>NexoFlow · {{ $titulo }}</h1><p>{{ $tipo === 'premiacao' ? 'Mês de referência' : 'Período' }}: {{ \Carbon\CarbonImmutable::parse($filtros['inicio'])->format('d/m/Y') }} a {{ \Carbon\CarbonImmutable::parse($filtros['fim'])->format('d/m/Y') }}.<br>{{ implode(' · ', $contexto) ?: 'Todos os lançamentos do período.' }}</p>
<p><strong>@isset($resumoImpressao){{ $resumoImpressao }}@else{{ $totais->registros }} registros · {{ number_format($totais->quantidade, 0, ',', '.') }} peças @if($tipo === 'perdas') · Prejuízo estimado: R$ {{ number_format($totais->prejuizo, 2, ',', '.') }}@endif @endisset</strong></p>
@if(!empty($descricao) && !in_array($tipo, ['producao', 'perdas']))
<p>{{ $descricao }}</p>
@endif
@if(($matrizInjetora ?? null) !== null)
@include('relatorios._matriz-injetora', ['impressaoMatriz' => true])
@elseif(($matrizAcabamento ?? null) !== null)
@include($resumido ? 'relatorios._matriz-acabamento' : 'relatorios._acabamento-detalhado')
@else
@include('relatorios._tabela')
@endif
@if($tipo === 'perdas')
@include('relatorios._resumo-perdas')
@endif
<p>Emitido em {{ \Carbon\CarbonImmutable::now('America/Sao_Paulo')->format('d/m/Y H:i') }} por {{ auth()->user()->name }}.</p>
@if($pdf ?? false)
<style>
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; line-height: 1.2; margin: 0; }
    h1 { font-size: 18px; margin: 0 0 8px; }
    p { margin: 6px 0; }
    table { font-size: 10px; }
    th, td { padding: 3px 5px; line-height: 1.2; }
    tr { page-break-inside: avoid; }
    .matriz-injetora table { font-size: 9.5px; }
    .matriz-injetora th, .matriz-injetora td { font-size: 9.5px; padding: 1px 3px; line-height: 1.05; }
    .matriz-injetora thead th { padding-top: 3px; padding-bottom: 3px; }
    .matriz-bloco-curto { width: 110mm; max-width: 100%; }
    .matriz-injetora + .matriz-injetora { page-break-before: auto; margin-top: 12px; }
    .matriz-injetora + .matriz-pagina { page-break-before: always; margin-top: 0; }
    .resumo-perdas { display: block; }
    .resumo-perdas section { margin-top: 18px; page-break-inside: avoid; }
</style>
@endif
</body></html>
