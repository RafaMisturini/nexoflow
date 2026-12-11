<x-app-layout>
    <x-slot name="header">
        Metas e prêmios
    </x-slot>
    <div class="max-w-7xl mx-auto space-y-6">
        @include('desempenho._metas-nav', ['abaAtiva' => 'resumo'])
        <div>
            <h1 class="text-2xl font-bold">
                Visão do mês
            </h1>
            <p class="text-gray-600 mt-2">
                Acompanhe a produção individual, confira as metas e abra a avaliação de cada colaborador. Prêmios estimados, sem pagamentos pelo sistema.
            </p>
        </div>
        @include('desempenho._avisos')
        <form action="{{ route('premiacao.resumo') }}" class="bg-white p-6 rounded-xl grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
            @include('desempenho._periodo')
            <button class="bg-blue-600 text-white px-5 py-3 rounded-lg">
                Consultar mês
            </button>
        </form>
        <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach(['Aguardando conclusão' => $pendentes, 'Rascunhos' => $rascunhos, 'Aprovados' => $aprovados, 'Prêmios estimados registrados' => 'R$ '.number_format($totalCentavos / 100, 2, ',', '.')] as $titulo => $valor)
                <div class="bg-white p-6 rounded-xl">
                    <dt class="text-sm text-gray-600">
                        {{ $titulo }}
                    </dt>
                    <dd class="text-2xl font-bold mt-2">
                        {{ is_numeric($valor) ? \App\Support\FormatoBr::numero($valor, 0) : $valor }}
                    </dd>
                </div>
            @endforeach
        </dl>
        @if($linhas->isNotEmpty() && $aprovados === $linhas->count())
            <p role="status" class="bg-green-100 text-green-800 p-4 rounded-lg">
                Todas as avaliações deste resumo estão aprovadas. Para corrigir, abra a apuração do colaborador e reabra com justificativa.
            </p>
        @endif
        <div class="bg-white rounded-xl overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-gray-50">
                    <tr>
                        @foreach(['Colaborador / setor', 'Produção no mês', 'Atingimento da meta', 'Situação', 'Pontos', 'Percentual do prêmio', 'Prêmio estimado', 'Ações'] as $titulo)
                            <th scope="col" class="p-4">
                                {{ $titulo }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse($linhas as $linha)
                        @php($pessoa = $linha['colaborador'])
                        @php($registro = $linha['avaliacao'])
                        @php($indicador = $indicadores[$pessoa->id])
                        <tr>
                            <td class="p-4 font-semibold">
                                {{ $pessoa->nome }}
                                <span class="block text-xs text-gray-500">
                                    {{ $pessoa->setor?->nome }}{{ $pessoa->ativo ? '' : ' · Inativo' }}
                                </span>
                            </td>
                            <td class="p-4 whitespace-nowrap">
                                {{ number_format($indicador['quantidade'], 0, ',', '.') }} peças
                                @if($indicador['metaColetiva'])
                                    <span class="block text-xs text-gray-500">
                                        Injetora · setor
                                    </span>
                                @endif
                            </td>
                            <td class="p-4">
                                {{ $indicador['atingimento'] === null ? 'A conferir' : number_format($indicador['atingimento'], 2, ',', '.').'%' }}
                            </td>
                            <td class="p-4">
                                <span @class(['inline-block text-sm px-3 py-1 rounded-lg', 'bg-green-100 text-green-800' => $indicador['situacao'] === 'Aprovado', 'bg-gray-100 text-gray-700' => $indicador['situacao'] !== 'Aprovado'])>
                                    {{ $indicador['situacao'] }}
                                </span>
                            </td>
                            <td class="p-4">
                                {{ $registro ? \App\Support\FormatoBr::numero($registro->pontuacao) : '—' }}
                            </td>
                            <td class="p-4">
                                {{ isset($registro?->premio_dados['percentual']) ? \App\Support\FormatoBr::numero($registro->premio_dados['percentual']).'%' : ($registro ? 'Regra anterior' : '—') }}
                            </td>
                            <td class="p-4">
                                {{ isset($registro?->premio_dados['valor_centavos']) ? 'R$ '.number_format($registro->premio_dados['valor_centavos']/100, 2, ',', '.') : '—' }}
                            </td>
                            <td class="p-4">
                                <div class="flex flex-col gap-2">
                                    <a class="text-blue-600 hover:underline font-semibold" href="{{ route('metas.index', ['aba' => 'apuracao', 'colaborador_id' => $pessoa->id, 'mes' => $mes, 'ano' => $ano]) }}">
                                        {{ $registro ? 'Consultar avaliação' : (auth()->user()->perfil === 'gerente' ? 'Avaliar' : 'Consultar') }}
                                    </a>
                                    @if($indicador['situacao'] === 'Sem meta')
                                        <a class="text-blue-600 hover:underline" href="{{ route('metas.index', ['aba' => 'metas', 'colaborador_id' => $pessoa->id, 'mes' => $mes, 'ano' => $ano]) }}">
                                            Definir meta
                                        </a>
                                    @endif
                                    @if($registro)
                                        <a class="text-blue-600 hover:underline" href="{{ route('premiacao.ficha', $registro) }}">
                                            Ficha / imprimir
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-8 text-center text-gray-500">
                                Nenhum colaborador ativo ou avaliação neste mês.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="text-sm text-gray-600">
            Produção e atingimento mostram os dados atuais; pontos e prêmios mostram a avaliação registrada. No setor Produção, os indicadores da injetora são coletivos. O total soma apenas prêmios já registrados. Colaboradores inativos com avaliação continuam visíveis.
        </p>
        @if(auth()->user()->perfil === 'gerente' && $rascunhos)
            <section class="bg-white p-6 rounded-xl space-y-4">
                <h2 class="text-xl font-bold">
                    Conferir e aprovar o mês
                </h2>
                <p class="text-gray-600">
                    Aprova todos os rascunhos em uma única operação. Exige mês encerrado, ausência de avaliações pendentes e produção igual à conferida nos rascunhos. Cada aprovação registra seu responsável e justificativa.
                </p>
                <form action="{{ route('premiacao.fechar') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="mes" value="{{ $mes }}">
                    <input type="hidden" name="ano" value="{{ $ano }}">
                    <input type="hidden" name="versao" value="{{ $versao }}">
                    <label class="block">
                        Justificativa do fechamento
                        <textarea name="justificativa" class="w-full mt-2" required minlength="10" maxlength="500">{{ old('justificativa') }}</textarea>
                    </label>
                    <label class="block">
                        <input type="checkbox" name="conferencia" value="1" required>
                        Conferi os colaboradores, as avaliações e os valores deste mês.
                    </label>
                    <button class="bg-blue-600 text-white px-5 py-3 rounded-lg" @disabled($pendentes > 0)>
                        Aprovar {{ $rascunhos }} rascunho(s)
                    </button>
                    @if($pendentes)
                        <p class="text-sm text-red-700">
                            Resolva as avaliações pendentes ou anteriores antes do fechamento.
                        </p>
                    @endif
                </form>
            </section>
        @endif
    </div>
</x-app-layout>
