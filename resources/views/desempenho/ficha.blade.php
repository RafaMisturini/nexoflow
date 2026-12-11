<!DOCTYPE html>
<html lang="pt-BR">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>
            Ficha de avaliação — {{ $avaliacao->colaborador->nome }}
        </title>
        <style>
body{font:15px/1.5 Arial,sans-serif;color:#202321;background:#eff0ec;margin:0}main{max-width:900px;margin:24px auto;padding:32px;background:white}h1{font-size:24px}h2{font-size:18px;margin-top:28px}table{border-collapse:collapse;width:100%}th,td{border:1px solid #ccc;padding:12px;text-align:left}th{background:#f0f1ed}.acoes{display:flex;gap:16px;align-items:center;margin-bottom:24px}button{background:#276477;color:white;border:0;padding:12px;cursor:pointer}a{color:#276477}.observacoes{white-space:pre-wrap;overflow-wrap:anywhere}.assinatura{margin-top:50px;border-top:1px solid #777;padding-top:8px}small{color:#555}@page{size:A4;margin:15mm}@media print{body{background:white}main{margin:0;padding:0;max-width:none}.acoes{display:none}tr{break-inside:avoid}h2{break-after:avoid}thead{display:table-header-group}th,td{padding:8px;font-size:12px}}
</style>
    </head>
    <body>
        <main>
            <div class="acoes">
                <button onclick="window.print()">
                    Imprimir / salvar em PDF
                </button>
                <a href="{{ route('premiacao.resumo', ['mes' => $avaliacao->mes, 'ano' => $avaliacao->ano]) }}">
                    Voltar ao resumo
                </a>
            </div>
            <h1>
                Ficha de avaliação de desempenho
            </h1>
            <p>
                Prêmio por metas · {{ str_pad($avaliacao->mes, 2, '0', STR_PAD_LEFT) }}/{{ $avaliacao->ano }}
            </p>
            @php($premio = $avaliacao->premio_dados)
            <p>
                <strong>
                    Colaborador:
                </strong>
                {{ $avaliacao->colaborador->nome }}
                <br>
                <strong>
                    Setor atual:
                </strong>
                {{ $avaliacao->colaborador->setor?->nome ?? 'Não informado' }}
                <br>
                <strong>
                    Avaliador:
                </strong>
                {{ $avaliacao->usuario->name }}
                <br>
                <strong>
                    Período:
                </strong>
                {{ $premio ? \Carbon\CarbonImmutable::parse($premio['inicio'])->format('d/m/Y').' a '.\Carbon\CarbonImmutable::parse($premio['fim'])->format('d/m/Y') : 'Mês da avaliação anterior' }}
                <br>
                <strong>
                    Situação:
                </strong>
                {{ $premio['status'] ?? 'Avaliação anterior' }}
            </p>
            <h2>
                Pontuação registrada
            </h2>
            <table>
                <thead>
                    <tr>
                        <th>
                            Critério
                        </th>
                        <th>
                            Máximo
                        </th>
                        <th>
                            Pontos
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($avaliacao->criterios_registrados ?? [] as $criterio)
                        <tr>
                            <td>
                                {{ $criterio['nome'] }}
                            </td>
                            <td>
                                {{ \App\Support\FormatoBr::numero($criterio['peso']) }}
                            </td>
                            <td>
                                {{ \App\Support\FormatoBr::numero($criterio['pontos']) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3">
                                Registro anterior sem critérios detalhados.
                            </td>
                        </tr>
                    @endforelse
                    <tr>
                        <th colspan="2">
                            Pontuação final
                        </th>
                        <td>
                            {{ \App\Support\FormatoBr::numero($avaliacao->pontuacao) }} / 100
                        </td>
                    </tr>
                </tbody>
            </table>
            <h2>
                Resultado do prêmio
            </h2>
            <p>
                <strong>
                    Percentual:
                </strong>
                {{ isset($premio['percentual']) ? \App\Support\FormatoBr::numero($premio['percentual']).'%' : 'Não registrado na regra anterior' }}
                <br>
                <strong>
                    Valor:
                </strong>
                {{ isset($premio['valor_centavos']) ? 'R$ '.number_format($premio['valor_centavos']/100, 2, ',', '.') : 'Não registrado' }}
                <br>
                <strong>
                    Base:
                </strong>
                {{ isset($premio['base_centavos']) ? 'R$ '.number_format($premio['base_centavos']/100, 2, ',', '.') : 'Não registrada' }}
            </p>
            @if($premio)
                <h2>
                    {{ isset($premio['producao_injetora_por_dia']) ? 'Produção coletiva da injetora' : 'Produção conferida' }}
                </h2>
                <table>
                    <tbody>
                        <tr><th>Quantidade produzida</th><td>{{ \App\Support\FormatoBr::numero($premio['quantidade'], 0) }} peças</td></tr>
                        <tr><th>Dias trabalhados considerados</th><td>{{ \App\Support\FormatoBr::numero($premio['dias_equivalentes'], 1) }}</td></tr>
                        <tr><th>Média diária</th><td>{{ ($premio['dias_equivalentes'] ?? 0) > 0 ? \App\Support\FormatoBr::numero($premio['quantidade'] / $premio['dias_equivalentes']) . ' peças/dia' : 'Não disponível' }}</td></tr>
                        <tr><th>Meta acumulada no período</th><td>{{ \App\Support\FormatoBr::numero($premio['meta'], 0) }} peças</td></tr>
                        <tr><th>Atingimento da meta</th><td>{{ isset($premio['atingimento']) ? \App\Support\FormatoBr::numero($premio['atingimento']).'%' : 'Pendente' }}</td></tr>
                    </tbody>
                </table>
                @if(!empty($premio['producao_injetora_por_dia']))
                    <h2>Produção coletiva por dia</h2>
                    <p>Quantidade total da injetora usada na avaliação do setor, sem atribuição individual.</p>
                    <table>
                        <thead><tr><th>Data</th><th>Quantidade produzida</th></tr></thead>
                        <tbody>
                            @foreach($premio['producao_injetora_por_dia'] as $data => $quantidade)
                                <tr><td>{{ \App\Support\FormatoBr::data($data) }}</td><td>{{ \App\Support\FormatoBr::numero($quantidade, 0) }} peças</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                @elseif(!empty($premio['evidencias']))
                    <h2>Produção e metas por lançamento</h2>
                    <table>
                        <thead><tr><th>Data</th><th>Tipo</th><th>Peças</th><th>Dias trabalhados</th><th>Meta diária</th></tr></thead>
                        <tbody>
                            @foreach($premio['evidencias'] as $evidencia)
                                <tr>
                                    <td>{{ \App\Support\FormatoBr::data($evidencia['data']) }}</td>
                                    <td>{{ \App\Support\TipoProduto::rotulo($evidencia['tipo']) }}</td>
                                    <td>{{ \App\Support\FormatoBr::numero($evidencia['quantidade'], 0) }}</td>
                                    <td>{{ \App\Support\FormatoBr::numero($evidencia['ct'], 1) }}</td>
                                    <td>{{ \App\Support\FormatoBr::numero($evidencia['meta_diaria'], 0) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            @endif
            <h2>
                Observações da avaliação
            </h2>
            <p class="observacoes">
                {{ $avaliacao->observacoes ?? 'Sem observações registradas.' }}
            </p>
            <p class="assinatura">
                Assinatura do avaliador / responsável
            </p>
        </main>
    </body>
</html>
