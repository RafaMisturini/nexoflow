<div class="flex flex-wrap items-center gap-3">
    <a class="relatorio-acao relatorio-acao-secundaria" href="{{ route('relatorios.index', array_merge($filtros, ['tipo' => $tipo, 'formato' => 'csv'])) }}">Exportar CSV</a>
    <a class="relatorio-acao" target="_blank" rel="noopener" href="{{ route('relatorios.index', array_merge($filtros, ['tipo' => $tipo, 'formato' => 'pdf'])) }}">Imprimir / PDF</a>
</div>
