<nav aria-label="Tipos de relatório" class="flex flex-wrap gap-3">
@foreach(['producao' => 'Produção do acabamento', 'perdas' => 'Perdas', 'injetora' => 'Injetora', 'comparativo' => 'Injetora × Acabamento', 'premiacao' => 'Premiação mensal'] as $opcao => $rotulo)
    @if($opcao === 'producao' || ($opcao === 'perdas' && auth()->user()->can('viewAny', \App\Models\Perda::class)) || ($opcao === 'injetora' && auth()->user()->podeRegistrarInjetora()) || ($opcao === 'comparativo' && auth()->user()->ativo && auth()->user()->perfil === 'gerente') || ($opcao === 'premiacao' && auth()->user()->ativo && in_array(auth()->user()->perfil, ['gerente', 'lider'], true)))
        <a href="{{ route('relatorios.index', ['tipo' => $opcao]) }}" @class(['px-5 py-3 rounded-lg font-semibold', 'bg-blue-600 text-white' => $tipo === $opcao, 'bg-white text-gray-700' => $tipo !== $opcao]) @if($tipo === $opcao) aria-current="page" @endif>{{ $rotulo }}</a>
    @endif
@endforeach
</nav>
