@php($periodoNavegacao = ['mes' => $mes, 'ano' => $ano])
<nav aria-label="Seções de metas e prêmios" class="flex flex-wrap gap-3 mb-6">
    @foreach(['resumo' => ['Visão do mês', route('premiacao.resumo', $periodoNavegacao)], 'metas' => ['Definir metas', route('metas.index', [...$periodoNavegacao, 'aba' => 'metas'])], 'historico' => ['Histórico', route('avaliacoes.index', $periodoNavegacao)]] as $aba => [$rotulo, $endereco])
        <a href="{{ $endereco }}" @class(['px-5 py-3 rounded-lg font-semibold', 'bg-blue-600 text-white' => $abaAtiva === $aba || ($abaAtiva === 'apuracao' && $aba === 'resumo'), 'bg-white text-gray-700 hover:bg-gray-50' => $abaAtiva !== $aba && !($abaAtiva === 'apuracao' && $aba === 'resumo')]) @if($abaAtiva === $aba || ($abaAtiva === 'apuracao' && $aba === 'resumo')) aria-current="page" @endif>
            {{ $rotulo }}
        </a>
    @endforeach
</nav>
