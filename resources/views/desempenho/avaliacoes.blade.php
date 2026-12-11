<x-app-layout>
    <x-slot name="header">
        Metas e prêmios
    </x-slot>
    <div class="max-w-7xl mx-auto">
        <div class="flex flex-wrap justify-between gap-4 mb-6">
            <h1 class="text-2xl font-bold">
                Histórico de avaliações
            </h1>
            @if(auth()->user()->perfil === 'gerente')
                <a href="{{ route('premiacao.resumo', ['mes' => $mes, 'ano' => $ano]) }}" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-3 rounded-lg">
                    Avaliar colaboradores
                </a>
            @endif
        </div>
        @include('desempenho._metas-nav', ['abaAtiva' => 'historico'])
        @include('desempenho._avisos')
        <form action="{{ route('avaliacoes.index') }}" class="bg-white p-6 rounded-xl grid grid-cols-1 sm:grid-cols-3 items-end gap-4 mb-6">
            @include('desempenho._periodo')
            <button class="bg-blue-600 text-white px-5 py-2 rounded-lg">
                Consultar
            </button>
        </form>
        <p class="text-sm text-gray-500 mb-4">
            Consulte as avaliações do período. Para avaliar um colaborador, abra a Visão do mês.
        </p>
        <div class="bg-white rounded-xl overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-gray-50">
                    <tr>
                        @foreach(['Colaborador', 'Pontuação', 'Bônus simulado', 'Responsável', 'Situação', 'Ações'] as $coluna)
                            <th scope="col" class="p-4">
                                {{ $coluna }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($avaliacoes as $avaliacao)
                        <tr>
                            <td class="p-4">
                                {{ $avaliacao->colaborador->nome }}
                            </td>
                            <td class="p-4">
                                {{ \App\Support\FormatoBr::numero($avaliacao->pontuacao) }} / 100
                            </td>
                            <td class="p-4">
                                {{ $avaliacao->premio_dados ? ($avaliacao->premio_dados['valor_centavos'] === null ? 'Pendente' : 'R$ '.number_format($avaliacao->premio_dados['valor_centavos']/100,2,',','.').' — '.$avaliacao->premio_dados['status']) : 'Pendente de apuração' }}
                            </td>
                            <td class="p-4">
                                {{ $avaliacao->usuario->name }}
                            </td>
                            <td class="p-4">
                                {{ ($avaliacao->premio_dados['status'] ?? null) === 'aprovado' ? 'Aprovado' : 'Rascunho' }}
                            </td>
                            <td class="p-4">
                                <a href="{{ route('avaliacoes.show', $avaliacao) }}" class="text-blue-600 hover:underline">
                                    Visualizar
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-gray-500">
                                Nenhuma avaliação neste período.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-6">
            {{ $avaliacoes->links() }}
        </div>
    </div>
</x-app-layout>
