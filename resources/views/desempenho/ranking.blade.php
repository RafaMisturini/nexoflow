<x-app-layout>
    <x-slot name="header">
        Ranking de produção
    </x-slot>
    <div class="max-w-7xl mx-auto space-y-6">
        <div>
            <h1 class="text-2xl font-bold">
                Ranking mensal de produção
            </h1>
            <p class="text-gray-600 mt-2">
                Quem mais produziu no mês, considerando o tipo de produto selecionado. Quantidades iguais compartilham a posição.
            </p>
        </div>
        @include('desempenho._avisos')
        <form action="{{ route('ranking.index') }}" class="bg-white p-6 rounded-xl">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                <div>
                    <label for="ranking-mes" class="block text-sm font-medium mb-2">
                        Mês
                    </label>
                    <select id="ranking-mes" name="mes" required class="block w-full">
                        @foreach(['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'] as $indice => $nome)
                            <option value="{{ $indice + 1 }}" @selected($mes === $indice + 1)>
                                {{ $nome }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="ranking-ano" class="block text-sm font-medium mb-2">
                        Ano
                    </label>
                    <input id="ranking-ano" name="ano" type="number" min="2000" max="2100" value="{{ $ano }}" required class="block w-full">
                </div>
                <div>
                    <label for="ranking-tipo" class="block text-sm font-medium mb-2">
                        Tipo de produto
                    </label>
                    <select id="ranking-tipo" name="tipo_produto" class="block w-full">
                        <option value="">
                            Todas: cubas e tampos
                        </option>
                        <option value="cuba" @selected($tipoProduto === 'cuba')>
                            Cuba
                        </option>
                        <option value="tampo" @selected($tipoProduto === 'tampo')>
                            Tampo
                        </option>
                    </select>
                </div>
                <button class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-lg w-full">
                    Consultar ranking
                </button>
            </div>
        </form>
        <p class="text-sm text-gray-600">
            Período do primeiro ao último dia do mês. Filtro atual: {{ $tipoProduto ? \App\Support\TipoProduto::rotulo($tipoProduto) : 'Cubas e tampos' }}. Total e posições consideram apenas esse filtro. Inclui colaboradores com produção registrada, mesmo sem avaliação ou atualmente inativos. A pontuação de desempenho e o prêmio não alteram a posição. A produção agregada da injetora não entra neste ranking.
        </p>
        <div class="bg-white rounded-xl overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-gray-50">
                    <tr>
                        @foreach(['Posição', 'Colaborador', 'Setor atual', 'Total de peças', 'Cubas', 'Tampos', 'Ações'] as $coluna)
                            <th scope="col" class="p-4">
                                {{ $coluna }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($ranking as $colaborador)
                        <tr>
                            <td class="p-4 font-bold">
                                {{ $colaborador->posicao }}º
                            </td>
                            <td class="p-4">
                                {{ $colaborador->nome }}{{ $colaborador->ativo ? '' : ' (inativo)' }}
                            </td>
                            <td class="p-4">
                                {{ $colaborador->setor?->nome }}
                            </td>
                            <td class="p-4 font-bold">
                                {{ number_format($colaborador->total_produzido, 0, ',', '.') }}
                            </td>
                            <td class="p-4">
                                {{ number_format($colaborador->cubas, 0, ',', '.') }}
                            </td>
                            <td class="p-4">
                                {{ number_format($colaborador->tampos, 0, ',', '.') }}
                            </td>
                            <td class="p-4">
                                <a class="text-blue-600 hover:underline" href="{{ route('relatorios.index', ['tipo' => 'producao', 'inicio' => sprintf('%04d-%02d-01', $ano, $mes), 'fim' => \Carbon\CarbonImmutable::create($ano, $mes, 1)->endOfMonth()->toDateString(), 'colaborador_id' => $colaborador->id, 'tipo_produto' => $tipoProduto]) }}">
                                    Ver produção
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-gray-500">
                                Nenhuma produção registrada neste mês.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $ranking->links() }}
    </div>
</x-app-layout>
