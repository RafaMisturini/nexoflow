<x-app-layout>
    <x-slot name="header">Relatórios</x-slot>
    <div class="max-w-7xl mx-auto space-y-6">
        @include('relatorios._nav')
        <h1 class="text-2xl font-bold">{{ $titulo }}</h1>
        @include('perdas._errors')
        <form action="{{ route('relatorios.index') }}" class="bg-white rounded-xl p-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4 items-end">
            <input type="hidden" name="tipo" value="{{ $tipo }}">
            @include('desempenho._periodo')
            <label class="block text-sm font-medium">
                Data específica
                <input type="date" name="data" min="2000-01-01" max="2100-12-31" value="{{ $dataSelecionada }}" class="block w-full mt-2">
            </label>
            <p class="text-xs text-gray-600 sm:col-span-2 lg:col-span-4">A data específica tem prioridade sobre mês e ano. Limpe a data para consultar o mês inteiro.</p>
            <button class="bg-blue-600 text-white rounded-lg px-4 py-2">Consultar</button>
        </form>
        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach(['Peças injetadas' => $totalInjetado, 'Peças acabadas' => $totalAcabado, 'Peças avariadas' => $totalAvariado, ($dataSelecionada ? 'Diferença do dia' : 'Diferença acumulada') => $saldo] as $rotulo => $valor)
                <div class="bg-white rounded-xl p-4">
                    <dt class="text-sm text-gray-600">{{ $rotulo }}</dt>
                    <dd class="text-2xl font-bold">{{ $valor === null ? '—' : number_format($valor, 0, ',', '.') }}</dd>
                </div>
            @endforeach
        </dl>
        @if($linhas)
            <section class="bg-white rounded-xl p-4 space-y-3" aria-label="Comparação dos volumes do período">
                <h2 class="font-semibold">Volumes do período</h2>
                @foreach(['Injetadas' => $totalInjetado, 'Acabadas' => $totalAcabado] as $rotulo => $valor)
                    <div>
                        <p class="flex justify-between text-sm"><span>{{ $rotulo }}</span><strong>{{ number_format($valor, 0, ',', '.') }}</strong></p>
                        <div class="bg-gray-100 rounded-lg h-3 mt-1" aria-hidden="true">
                            <div class="{{ $loop->first ? 'bg-blue-600' : 'bg-gray-500' }} rounded-lg h-3" style="width: {{ 100 * $valor / max(1, $totalInjetado, $totalAcabado) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </section>
        @endif
        <p class="text-sm text-gray-600">{{ $descricao }}</p>
        <div class="overflow-x-auto bg-white rounded-xl">
            @include('relatorios._tabela')
        </div>
        @if($diasPendentes)
            <p class="text-sm font-semibold">{{ $diasPendentes }} {{ $diasPendentes === 1 ? 'dia a conferir' : 'dias a conferir' }}</p>
        @endif
        @if($detalhes)
            <details class="bg-white rounded-xl p-4">
                <summary class="cursor-pointer font-semibold">Ver cubas e tampos por dia</summary>
                <div class="mt-3 overflow-x-auto">
                    @include('relatorios._tabela', ['cabecalhos' => ['Data', 'Cubas acabadas', 'Tampos acabados'], 'linhas' => $detalhes])
                </div>
            </details>
        @endif
        @include('relatorios._acoes')
    </div>
</x-app-layout>
