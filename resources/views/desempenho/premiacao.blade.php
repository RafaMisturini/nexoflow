<x-app-layout>
    <x-slot name="header">
        Metas e prêmios
    </x-slot>
    <div class="max-w-5xl mx-auto space-y-6">
        @include('desempenho._metas-nav', ['abaAtiva' => 'apuracao'])
        <div>
            <a class="text-blue-600 hover:underline" href="{{ route('premiacao.resumo', ['mes' => $mes, 'ano' => $ano]) }}">
                ← Voltar à visão do mês
            </a>
            <h1 class="text-2xl font-bold mt-3">
                Avaliar colaborador
            </h1>
        </div>
        @include('desempenho._avisos')
        <p class="text-gray-600">
            Selecione o colaborador e o mês. Valores de prêmio são uma simulação.
        </p>
        <form method="GET" action="{{ route('metas.index') }}" class="bg-white p-6 rounded-xl grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
            <input type="hidden" name="aba" value="apuracao">
            <label class="block text-sm font-medium">
                Colaborador
                <select name="colaborador_id" required class="block w-full mt-2">
                    <option value="">
                        Selecione
                    </option>
                    @foreach($colaboradores as $p)
                        <option value="{{ $p->id }}" @selected($colaborador?->id === $p->id)>
                            {{ $p->nome }}
                        </option>
                    @endforeach
                </select>
            </label>
            @include('desempenho._periodo')
            <button class="px-5 py-3 rounded-lg bg-blue-600 text-white">
                Consultar
            </button>
        </form>
        @if($colaborador)
            <section class="bg-white p-6 rounded-xl space-y-4">
                <div>
                    <p class="text-sm text-gray-500">
                        Atingimento de metas · até 30 pontos
                    </p>
                    <h2 class="text-xl font-bold">
                        {{ $colaborador->nome }}
                    </h2>
                    <p class="text-gray-600">
                        {{ \Carbon\CarbonImmutable::parse($calculo['inicio'])->format('d/m/Y') }} a {{ \Carbon\CarbonImmutable::parse($calculo['fim'])->format('d/m/Y') }}
                    </p>
                </div>
                <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                    @foreach([($metaColetiva ? 'Produção da injetora' : 'Produção registrada') => number_format($producaoRegistrada, 0, ',', '.').' peças', 'Dias trabalhados' => number_format($diasTrabalhadosRegistrados, 1, ',', '.').' dias', 'Média diária' => $mediaProducaoDiaria === null ? 'Dias a conferir' : number_format($mediaProducaoDiaria, 2, ',', '.').' peças/dia', 'Atingimento da meta' => $calculo['atingimento'] === null ? 'Pendente de conferência' : number_format($calculo['atingimento'], 2, ',', '.').'%', 'Pontos por metas' => $calculo['pontos_metas'] === null ? 'Pendente' : $calculo['pontos_metas'].' / 30'] as $rotulo => $valor)
                        <div class="bg-gray-50 rounded-lg p-4">
                            <dt class="text-sm text-gray-600">
                                {{ $rotulo }}
                            </dt>
                            <dd class="text-xl font-semibold mt-2">
                                {{ is_numeric($valor) ? \App\Support\FormatoBr::numero($valor, 0) : $valor }}
                            </dd>
                        </div>
                    @endforeach
                </dl>
                @if($metaColetiva)
                    <p class="text-sm text-gray-600">
                        Meta coletiva acumulada: {{ number_format($calculo['meta'], 0, ',', '.') }} peças. Soma de cubas e tampos; dias sem lançamento contam como zero.
                    </p>
                @endif
                @if($calculo['pendencias'])
                    <div role="alert" class="bg-red-100 text-red-800 rounded-lg p-4">
                        <h3 class="font-semibold">
                            O que falta conferir
                        </h3>
                        <p class="mt-2">
                            Resolva as pendências para calcular os pontos de produção.
                        </p>
                        <ul class="list-disc pl-5 mt-2">
                            @foreach($calculo['pendencias'] as $pendencia)
                                <li>
                                    {{ $pendencia }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <details>
                    <summary class="cursor-pointer text-blue-600 font-semibold">
                        Como os pontos de produção são calculados
                    </summary>
                    <p class="mt-3 text-sm text-gray-600">
                        @if($metaColetiva)
                            O atingimento usa a produção da injetora dividida pela meta acumulada dos dias trabalhados.
                        @else
                            A meta acumulada considera as metas e os dias trabalhados de cada lançamento.
                        @endif
                        Atingimento acima de 90% vale 30 pontos; de 70% até 90%, 15 pontos; abaixo de 70%, zero.
                    </p>
                </details>
            </section>

            @if($avaliacao?->premio_dados)
                <p>
                    <a class="injetora-acao" href="{{ route('premiacao.ficha', $avaliacao) }}">
                        Imprimir ficha / PDF
                    </a>
                </p>
                @php($p = $avaliacao->premio_dados)
                <section class="bg-white p-6 rounded-xl">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-2">
                        <h2 class="text-xl font-bold">Resultado da avaliação</h2>
                        <span class="bg-gray-50 border rounded-lg px-3 py-1 text-sm font-semibold">{{ ucfirst($p['status']) }}</span>
                    </div>
                    <p class="text-sm text-gray-500">{{ \App\Support\FormatoBr::data($p['inicio']) }} a {{ \App\Support\FormatoBr::data($p['fim']) }}</p>
                    <dl class="grid grid-cols-1 sm:grid-cols-3 gap-3 mt-5">
                        <div class="bg-gray-50 p-4 rounded-lg"><dt class="text-sm text-gray-600">Pontuação final</dt><dd class="text-2xl font-bold mt-1">{{ \App\Support\FormatoBr::numero($avaliacao->pontuacao) }} <span class="text-sm font-normal">/ 100</span></dd></div>
                        <div class="bg-gray-50 p-4 rounded-lg"><dt class="text-sm text-gray-600">Percentual do prêmio</dt><dd class="text-2xl font-bold mt-1">{{ isset($p['percentual']) ? \App\Support\FormatoBr::numero($p['percentual']).'%' : 'Não registrado' }}</dd></div>
                        <div class="bg-gray-50 p-4 rounded-lg"><dt class="text-sm text-gray-600">Valor estimado · simulação</dt><dd class="text-2xl font-bold mt-1">{{ $p['valor_centavos'] === null ? 'Pendente' : 'R$ '.number_format($p['valor_centavos']/100, 2, ',', '.') }}</dd></div>
                    </dl>
                    @if($avaliacao->observacoes)
                        <p class="text-sm text-gray-600 mt-4">{{ $avaliacao->observacoes }}</p>
                    @endif
                    <h3 class="font-semibold mt-5 mb-3">Pontuação registrada</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border">
                            <thead class="bg-gray-50"><tr><th class="p-3">Critério</th><th class="p-3 text-right">Máximo</th><th class="p-3 text-right">Pontos</th></tr></thead>
                            <tbody class="divide-y">
                                @forelse($avaliacao->criterios_registrados ?? [] as $criterio)
                                    <tr><td class="p-3">{{ $criterio['nome'] }}</td><td class="p-3 text-right">{{ \App\Support\FormatoBr::numero($criterio['peso']) }}</td><td class="p-3 text-right font-semibold">{{ \App\Support\FormatoBr::numero($criterio['pontos']) }}</td></tr>
                                @empty
                                    <tr><td colspan="3" class="p-3">Sem critérios detalhados neste registro.</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot class="bg-gray-50 border-t"><tr><th colspan="2" class="p-3">Pontuação final</th><td class="p-3 text-right font-bold">{{ \App\Support\FormatoBr::numero($avaliacao->pontuacao) }} / 100</td></tr></tfoot>
                        </table>
                    </div>
                    <details class="mt-4 text-sm text-gray-600">
                        <summary class="cursor-pointer font-semibold">Detalhes e evidências</summary>
                        <p class="my-3">Aprovado por usuário {{ $p['aprovado_por'] ?? '—' }} em {{ \App\Support\FormatoBr::horario($p['aprovado_em'] ?? null) }}. Dados preservados na avaliação.</p>
                        @foreach($p['producao_injetora_por_dia'] ?? [] as $data => $pecas)
                            <p>
                                {{ \App\Support\FormatoBr::data($data) }} — {{ $pecas }} peças na injetora
                            </p>
                        @endforeach
                        @foreach($p['evidencias'] as $e)
                            <p>
                                {{ \App\Support\FormatoBr::data($e['data']) }} — #{{ $e['producao_id'] }} — {{ \App\Support\TipoProduto::rotulo($e['tipo']) }} — {{ \App\Support\FormatoBr::numero($e['quantidade'], 0) }} peças — dias trabalhados {{ \App\Support\FormatoBr::numero($e['ct'], 1) }} — meta {{ \App\Support\FormatoBr::numero($e['meta_diaria']) }}
                            </p>
                        @endforeach
                    </details>
                </section>
            @endif
            @if(auth()->user()->perfil === 'gerente' && ($avaliacao?->premio_dados['status'] ?? '') === 'aprovado')
                <details class="bg-white p-6 rounded-xl" @if($errors->any()) open @endif>
                    <summary class="cursor-pointer font-semibold text-blue-600">Reabrir avaliação</summary>
                    <form method="POST" action="{{ route('premiacao.store') }}" class="mt-4 space-y-4">
                        @csrf
                        <input type="hidden" name="colaborador_id" value="{{ $colaborador->id }}">
                        <input type="hidden" name="mes" value="{{ $mes }}">
                        <input type="hidden" name="ano" value="{{ $ano }}">
                        <input type="hidden" name="versao" value="{{ $versao }}">
                        <input type="hidden" name="conferencia" value="1">
                        @foreach(['zelo' => 1, 'assiduidade' => 2, 'relacionamento' => 3] as $campo => $indice)
                            <input type="hidden" name="{{ $campo }}" value="{{ (int) ($avaliacao->criterios_registrados[$indice]['pontos'] ?? 0) }}">
                        @endforeach
                        <label class="block">Justificativa da reabertura
                            <textarea name="justificativa" required minlength="10" maxlength="500" class="block w-full mt-2">{{ old('justificativa') }}</textarea>
                        </label>
                        <button name="acao" value="reabrir" class="bg-blue-600 text-white px-5 py-3 rounded-lg">Reabrir com justificativa</button>
                    </form>
                </details>
            @endif
            @if(auth()->user()->perfil === 'gerente' && (!$avaliacao || ($avaliacao->premio_dados && ($avaliacao->premio_dados['status'] ?? '') !== 'aprovado')))
                <form method="POST" action="{{ route('premiacao.store') }}" class="bg-white p-6 rounded-xl space-y-4">
                    @csrf
                    <h2 class="text-xl font-bold">
                        Avaliação do gerente
                    </h2>
                    <input type="hidden" name="colaborador_id" value="{{ $colaborador->id }}">
                    <input type="hidden" name="mes" value="{{ $mes }}">
                    <input type="hidden" name="ano" value="{{ $ano }}">
                    <input type="hidden" name="versao" value="{{ $versao }}">
                    <p>
                        Produção calculada automaticamente. Avalie os demais critérios abaixo. Base da simulação: R$ 1.000,00.
                    </p>
                    @foreach(['zelo'=>['Zelo patrimonial e materiais', [20 => 'Uso impecável, sem desperdício ou avaria por mau uso', 10 => 'Uso regular, com incidentes menores', 0 => 'Perda relevante ou falta de cuidado'], 1], 'assiduidade'=>['Assiduidade e pontualidade', [40 => 'Sem falta injustificada ou atraso relevante', 10 => 'Até uma falta injustificada ou atrasos esporádicos', 0 => 'Mais de uma falta injustificada ou atrasos recorrentes'], 2], 'relacionamento'=>['Relacionamento interpessoal', [10 => 'Excelente colaboração e postura ética', 5 => 'Relacionamento neutro e cumprimento das normas', 0 => 'Conflitos ou falta de colaboração'], 3]] as $campo=>$info)
                        <label class="block font-semibold">
                            {{ $info[0] }}
                            <select name="{{ $campo }}" required class="block w-full mt-2">
                                <option value="">
                                    Selecione a avaliação
                                </option>
                                @foreach($info[1] as $pontos => $descricao)
                                    <option value="{{ $pontos }}" @selected((string) old($campo, $avaliacao ? (int) ($avaliacao->criterios_registrados[$info[2]]['pontos'] ?? -1) : '') === (string) $pontos)>
                                        {{ $pontos }} pontos — {{ $descricao }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                    @endforeach
                    <label class="block">
                        Observações da avaliação (opcional)
                        <textarea name="observacoes" maxlength="2000" class="w-full">{{ old('observacoes',$avaliacao?->observacoes) }}</textarea>
                    </label>
                    <label class="block">
                        <input type="checkbox" name="conferencia" value="1" required>
                        Conferi os dias trabalhados e as evidências da avaliação.
                    </label>
                    @if($avaliacao)
                        <label class="block">
                            Justificativa da correção ou reabertura
                            <textarea name="justificativa" @required(($avaliacao->premio_dados['status'] ?? '') === 'aprovado') minlength="10" maxlength="500" class="w-full">{{ old('justificativa') }}</textarea>
                            <span class="text-sm text-gray-600">
                                Obrigatória ao alterar dados ou reabrir uma avaliação. Apenas aprovar um rascunho sem alterações não exige justificativa.
                            </span>
                        </label>
                    @endif
                    @if(($avaliacao?->premio_dados['status'] ?? '') === 'aprovado')
                        <button name="acao" value="reabrir" class="bg-blue-600 text-white p-3">
                            Reabrir com justificativa
                        </button>
                    @else
                        <button name="acao" value="salvar" class="bg-blue-600 text-white p-3">
                            Salvar rascunho
                        </button>
                        <button name="acao" value="aprovar" class="bg-green-700 text-white p-3">
                            Aprovar apuração encerrada
                        </button>
                    @endif
                </form>
            @endif
            <details class="bg-white rounded-xl p-6">
                <summary class="cursor-pointer font-semibold text-blue-600">
                    Ver histórico de correções
                </summary>
                @include('desempenho._historico')
            </details>
        @else
            <div class="bg-white p-8 rounded-xl text-gray-600">
                Selecione um colaborador acima e clique em
                <strong>
                    Consultar
                </strong>
                para ver a produção, as metas do período e a avaliação.
            </div>
        @endif
    </div>
</x-app-layout>
