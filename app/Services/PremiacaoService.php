<?php

namespace App\Services;

use App\Models\Colaborador;
use App\Models\MetaSetor;
use App\Models\Pontuacao;
use App\Models\Producao;
use App\Models\ProducaoInjetora;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class PremiacaoService
{
    public function agora(): CarbonImmutable
    {
        return CarbonImmutable::now('America/Sao_Paulo');
    }

    public function periodo(int $mes, int $ano): array
    {
        $inicio = CarbonImmutable::create($ano, $mes, 1, 0, 0, 0, 'America/Sao_Paulo');

        return [$inicio, $inicio->endOfMonth()->startOfDay()];
    }

    public function valor(int $pontosCentesimos): int
    {
        // Exemplo: 85 pontos = 8.500 centésimos = 85.000 centavos = R$ 850.
        $pontuacaoLimitada = max(0, min(10000, $pontosCentesimos));

        return $pontuacaoLimitada * 10;
    }

    public function calcular(int $colaborador, int $mes, int $ano): array
    {
        [$inicio, $fim] = $this->periodo($mes, $ano);
        $pessoa = Colaborador::withTrashed()->with('setor')->findOrFail($colaborador);
        if (MetaSetor::usaMetaColetiva($pessoa->setor, $inicio->toDateString())) {
            return $this->calcularMetaInjetora($inicio, $fim, $pessoa->setor_id);
        }
        $producoes = Producao::where('colaborador_id', $colaborador)
            ->whereDate('data_producao', '>=', $inicio->toDateString())
            ->whereDate('data_producao', '<=', $fim->toDateString())
            ->orderBy('data_producao')->orderBy('id')->get();
        $setorId = $pessoa->setor_id;
        $metasSetor = MetaSetor::where('setor_id', $setorId)->whereDate('inicio', '<=', $fim->toDateString())->orderByDesc('inicio')->get();
        $pendencias = [];
        $evidencias = [];
        $quantidade = 0;
        $metaDobrada = 0;
        $totalMeiosDias = 0;
        if ($producoes->isEmpty()) {
            $pendencias[] = 'Sem produção no período. Conferir dias sem produção antes de avaliar.';
        }

        $producoesPorDia = $producoes->groupBy(function ($producao) {
            return $producao->data_producao->toDateString();
        });
        foreach ($producoesPorDia as $dia => $registrosDoDia) {
            $meiosDiasNestaData = 0;
            foreach ($registrosDoDia as $producao) {
                // A coleção está ordenada da vigência mais recente para a mais antiga.
                $vigencia = $metasSetor->first(fn ($meta) => $meta->tipo_produto === $producao->tipo_produto && $meta->inicio->toDateString() <= $dia);
                $pendencia = $this->conferirLancamento($producao, $vigencia, $dia);
                if ($pendencia !== null) {
                    $pendencias[] = $pendencia;

                    continue;
                }
                $meiosDias = $producao->dias_equivalentes === '0.5' ? 1 : 2;
                $meiosDiasNestaData += $meiosDias;
                $totalMeiosDias += $meiosDias;
                // Inteiros evitam arredondamento prematuro. Dia inteiro = dois meios dias.
                $metaDobrada += app(DesempenhoService::class)->centesimos($vigencia->meta_diaria) * $meiosDias;
                $quantidade += $producao->quantidade;
                $evidencias[] = $this->montarEvidencia($producao, $vigencia, $dia);
            }
            if ($meiosDiasNestaData > 2) {
                $pendencias[] = "Dias trabalhados somam mais de um dia em {$dia}; confira duplicidades.";
            }
        }

        $calculoValido = empty($pendencias) && $metaDobrada > 0;
        $pontos = null;
        $atingimento = null;
        if ($calculoValido) {
            $pontos = $this->calcularPontosMetas($quantidade, $metaDobrada);
            $atingimento = round($quantidade * 20000 / $metaDobrada, 4);
        }

        // Os nomes das chaves permanecem iguais aos dos históricos já salvos.
        return [
            'regra' => '2026-11-v2-mensal-percentual', 'inicio' => $inicio->toDateString(), 'fim' => $fim->toDateString(),
            'quantidade' => $quantidade, 'dias_equivalentes' => $totalMeiosDias / 2, 'meta' => $metaDobrada / 200,
            'atingimento' => $atingimento, 'pontos_metas' => $pontos,
            'pendencias' => array_values(array_unique($pendencias)), 'evidencias' => $evidencias,
        ];
    }

    public function calcularMetaInjetora(CarbonImmutable $inicio, CarbonImmutable $fim, int $setorId, bool $detalharDias = false): array
    {
        $limite = $fim->min($this->agora()->startOfDay());
        $lancamentos = ProducaoInjetora::whereBetween('data_producao', [$inicio->toDateString(), $limite->toDateString()])
            ->selectRaw('data_producao, SUM(quantidade) as total')->groupBy('data_producao')->get()
            ->keyBy(fn ($registro) => $registro->data_producao->toDateString());
        $dias = [];
        $detalhes = [];
        $meta = 0;
        $vigencias = MetaSetor::where('setor_id', $setorId)->where('tipo_produto', MetaSetor::TIPO_INJETORA)
            ->whereDate('inicio', '<=', $limite->toDateString())->latest('inicio')->get();
        $temLancamento = false;
        for ($dia = $inicio; $dia->lte($limite); $dia = $dia->addDay()) {
            if ($dia->isWeekday()) {
                $data = $dia->toDateString();
                $vigencia = $vigencias->first(fn ($item) => $item->inicio->toDateString() <= $data);
                $metaDia = $vigencia ? (int) $vigencia->meta_diaria : MetaSetor::META_INICIAL_INJETORA;
                $meta += $metaDia;
                $temLancamento = $temLancamento || $lancamentos->has($data);
                $dias[$data] = (int) ($lancamentos->get($data)?->total ?? 0);
                if ($detalharDias) {
                    $detalhes[$data] = ['meta' => $metaDia, 'quantidade' => $dias[$data], 'lancado' => $lancamentos->has($data)];
                }
            }
        }
        $quantidade = array_sum($dias);

        return [
            'regra' => '2026-10-meta-coletiva-injetora', 'inicio' => $inicio->toDateString(), 'fim' => $fim->toDateString(),
            'quantidade' => $quantidade, 'dias_equivalentes' => count($dias), 'meta' => $meta,
            'atingimento' => $temLancamento ? round($quantidade * 100 / $meta, 4) : null,
            'pontos_metas' => $temLancamento ? $this->calcularPontosMetas($quantidade, $meta * 200) : null,
            'pendencias' => $temLancamento ? [] : ['Sem lançamentos da injetora nos dias úteis do período.'],
            'evidencias' => [], 'producao_injetora_por_dia' => $dias,
            ...($detalharDias ? ['detalhes_diarios' => $detalhes] : []),
        ];
    }

    private function conferirLancamento(Producao $producao, ?MetaSetor $vigencia, string $dia): ?string
    {
        if ($vigencia === null || $vigencia->tipo_produto !== $producao->tipo_produto) {
            return "Meta do setor ausente ou incompatível em {$dia}.";
        }
        if (! in_array($producao->dias_equivalentes, ['0.5', '1.0'], true)) {
            return "Dias trabalhados não conferidos em {$dia} (#{$producao->id}).";
        }

        return null;
    }

    private function calcularPontosMetas(int $quantidade, int $metaDobrada): int
    {
        // Mesma escala da meta: 100 centésimos × 2 meios dias × 100 por cento.
        $producaoNaEscalaDaMeta = $quantidade * 20000;
        if ($producaoNaEscalaDaMeta > $metaDobrada * 90) {
            return 30;
        }
        if ($producaoNaEscalaDaMeta >= $metaDobrada * 70) {
            return 15;
        }

        return 0;
    }

    private function montarEvidencia(Producao $producao, MetaSetor $vigencia, string $dia): array
    {
        return ['producao_id' => $producao->id, 'data' => $dia, 'tipo' => $producao->tipo_produto,
            'quantidade' => $producao->quantidade, 'ct' => $producao->dias_equivalentes,
            'meta_setor_id' => $vigencia->id, 'setor_id' => $vigencia->setor_id, 'meta_diaria' => $vigencia->meta_diaria];
    }

    public function conferirProducoes(array $dados, ?Producao $original = null): void
    {
        $producoesParaConferir = [new Producao($dados)];
        if ($original !== null) {
            array_unshift($producoesParaConferir, $original);
        }
        foreach ($producoesParaConferir as $producao) {
            if (! $producao->data_producao || ! $producao->colaborador_id) {
                continue;
            }
            if ($this->possuiPremioAprovado($producao)) {
                throw ValidationException::withMessages(['data_producao' => 'Período com prêmio aprovado. Reabra a apuração com justificativa antes de alterar a produção.']);
            }
        }
    }

    private function possuiPremioAprovado(Producao $producao): bool
    {
        $dia = $producao->data_producao->toDateString();
        $avaliacoes = Pontuacao::where('colaborador_id', $producao->colaborador_id)->whereNotNull('premio_dados')->get();
        foreach ($avaliacoes as $avaliacao) {
            $premio = $avaliacao->premio_dados;
            if (($premio['status'] ?? null) !== 'aprovado') {
                continue;
            }
            // Respeita tanto o mês civil quanto os ciclos antigos preservados.
            if ($dia >= $premio['inicio'] && $dia <= $premio['fim']) {
                return true;
            }
        }

        return false;
    }
}
