<x-app-layout>
    <x-slot name="header">
        Metas e prêmios
    </x-slot>
    <div class="max-w-7xl mx-auto">
        @include('desempenho._metas-nav', ['abaAtiva' => 'metas'])
        <h1 class="text-2xl font-bold mb-2">
            Definir metas
        </h1>
        <p class="text-gray-600 mb-6">
            Selecione o setor para consultar ou definir suas metas.
        </p>
        @include('desempenho._avisos')
        <form action="{{ route('metas.index') }}" class="bg-white rounded-xl p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end mb-6">
            <input type="hidden" name="aba" value="metas">
            <label class="block text-sm font-medium">
                Setor
                <select name="setor_id" required class="block w-full mt-2">
                    @foreach($setores as $opcao)
                        <option value="{{ $opcao->id }}" @selected($setor?->id === $opcao->id)>
                            {{ $opcao->nome }}
                        </option>
                    @endforeach
                </select>
            </label>
            @include('desempenho._periodo')
            <button class="bg-blue-600 text-white px-5 py-3 rounded-lg">
                Consultar metas
            </button>
        </form>
        @if($setor)
            @include('desempenho._metas-setor', ['metaColetiva' => \App\Models\MetaSetor::usaMetaColetiva($setor, $calculo['inicio'])])
        @else
            <p class="bg-white p-6 rounded-xl">
                Cadastre um setor antes de definir as metas.
            </p>
        @endif

    </div>
</x-app-layout>
