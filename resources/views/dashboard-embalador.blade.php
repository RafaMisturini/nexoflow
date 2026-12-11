<x-app-layout>
    <x-slot name="header">Embalagem</x-slot>
    <div class="max-w-5xl mx-auto space-y-6">
        <div>
            <h1 class="text-2xl font-bold">Produção do acabamento</h1>
            <p class="text-sm text-gray-600">{{ \App\Support\FormatoBr::data($hoje) }}</p>
        </div>
        <div class="grid gap-3 sm:grid-cols-3">
            <a class="embalagem-botao embalagem-botao-producao" href="{{ route('producoes.create') }}">Registrar produção</a>
            <a class="embalagem-botao embalagem-botao-consulta" href="{{ route('producoes.index', ['data' => $hoje]) }}">Meus lançamentos de hoje</a>
            <a class="embalagem-botao embalagem-botao-avaria" href="{{ route('perdas.create') }}">Registrar avaria</a>
        </div>
        <dl class="grid grid-cols-2 gap-4">
            @foreach(['cuba' => 'Cubas', 'tampo' => 'Tampos'] as $tipo => $nome)
                <div class="bg-white rounded-xl p-5">
                    <dt class="text-sm text-gray-600">{{ $nome }} registradas hoje</dt>
                    <dd class="text-3xl font-bold mt-2">{{ number_format($resumo->get($tipo, 0), 0, ',', '.') }}</dd>
                </div>
            @endforeach
        </dl>
        <section class="bg-white rounded-xl p-4">
            <h2 class="text-lg font-bold mb-3">Lançamentos de hoje</h2>
            <ul class="divide-y">
                @forelse($lancamentos as $registro)
                    <li class="py-3 flex items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold">{{ $registro->colaborador->nome }}</p>
                            <p class="text-sm text-gray-600">{{ \App\Support\TipoProduto::rotulo($registro->tipo_produto) }} · {{ number_format($registro->quantidade, 0, ',', '.') }} peças</p>
                        </div>
                        @can('update', $registro)
                            <a class="injetora-acao" href="{{ route('producoes.edit', $registro) }}">Corrigir</a>
                        @endcan
                    </li>
                @empty
                    <li class="text-sm text-gray-600 py-3">Nenhum lançamento hoje.</li>
                @endforelse
            </ul>
            <a class="injetora-acao mt-4" href="{{ route('producoes.index') }}">Todos os meus lançamentos</a>
        </section>
    </div>
</x-app-layout>
