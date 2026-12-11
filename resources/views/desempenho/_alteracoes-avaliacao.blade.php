@php
    $alteracoes = [];
    $campos = [
        'premio_dados.status' => 'Situação',
        'pontuacao' => 'Pontuação final',
        'premio_dados.percentual' => 'Percentual do prêmio',
        'premio_dados.valor_centavos' => 'Prêmio estimado',
        'observacoes' => 'Observações',
    ];
    $formatar = function ($campo, $valor) {
        if ($valor === null || $valor === '') return '—';
        return match ($campo) {
            'premio_dados.status' => match ($valor) {
                'aprovado' => 'Aprovado', 'rascunho' => 'Rascunho', default => ucfirst($valor),
            },
            'pontuacao' => \App\Support\FormatoBr::numero($valor).' / 100',
            'premio_dados.percentual' => \App\Support\FormatoBr::numero($valor).'%',
            'premio_dados.valor_centavos' => 'R$ '.\App\Support\FormatoBr::numero($valor / 100),
            default => $valor,
        };
    };
    foreach ($campos as $campo => $rotulo) {
        $anterior = data_get($antes, $campo);
        $novo = data_get($depois, $campo);
        if ((string) $anterior !== (string) $novo) {
            $alteracoes[] = [$rotulo, $formatar($campo, $anterior), $formatar($campo, $novo)];
        }
    }
    $criteriosAntes = collect($antes['criterios_registrados'] ?? $antes['criterios'] ?? [])->keyBy('nome');
    foreach ($depois['criterios_registrados'] ?? $depois['criterios'] ?? [] as $criterio) {
        $anterior = $criteriosAntes->get($criterio['nome']);
        if ((string) ($anterior['pontos'] ?? '') !== (string) ($criterio['pontos'] ?? '')) {
            $alteracoes[] = [$criterio['nome'], isset($anterior['pontos']) ? \App\Support\FormatoBr::numero($anterior['pontos']) : '—', isset($criterio['pontos']) ? \App\Support\FormatoBr::numero($criterio['pontos']) : '—'];
        }
    }
@endphp
@if($alteracoes)
    <div class="overflow-x-auto mt-4">
        <table class="w-full text-left">
            <thead><tr class="border-b"><th class="py-3 pr-4">Campo alterado</th><th class="py-3 pr-4">Anterior</th><th class="py-3">Atualizado</th></tr></thead>
            <tbody>
                @foreach($alteracoes as [$rotulo, $anterior, $novo])
                    <tr class="border-b border-gray-100 last:border-b-0"><th scope="row" class="py-3 pr-4 font-medium">{{ $rotulo }}</th><td class="py-3 pr-4 whitespace-pre-line break-words">{{ $anterior }}</td><td class="py-3 whitespace-pre-line break-words">{{ $novo }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <p class="mt-4 text-gray-600">Avaliação revisada, sem alteração na pontuação, no prêmio ou nas observações.</p>
@endif
