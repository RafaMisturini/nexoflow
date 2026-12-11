@php($editando = $produto->exists)
<x-app-layout>
    <x-slot name="header">
        {{ $editando ? 'Editar Produto' : 'Cadastrar Produto' }}
    </x-slot>

    <div class="max-w-3xl mx-auto">
        <div class="bg-white rounded-xl shadow-sm p-8">

            <h2 class="text-2xl font-bold text-gray-800 mb-2">
                {{ $editando ? 'Editar Produto' : 'Novo Produto' }}
            </h2>

            <p class="text-gray-500 mb-6">
                {{ $editando ? 'Atualize as informações do produto.' : 'Preencha os dados para cadastrar uma cuba ou tampo.' }}
            </p>

            <form action="{{ $editando ? route('produtos.update', $produto) : route('produtos.store') }}" method="POST">
                @csrf
                @if($editando) @method('PUT') @endif

                <div class="mb-5">
                    <label for="codigo"
                           class="block text-sm font-medium text-gray-700 mb-2">
                        Referência do produto *
                    </label>

                    <input
                        type="text"
                        id="codigo"
                        name="codigo"
                        value="{{ old('codigo', $produto->codigo) }}"
                        maxlength="50"
                        required
                        class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                        placeholder="Ex.: CUBA-001"
                    >

                    @error('codigo')
                        <p class="text-red-600 text-sm mt-2">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-5">
                    <label for="nome"
                           class="block text-sm font-medium text-gray-700 mb-2">
                        Descrição do modelo (opcional)
                    </label>

                    <input
                        type="text"
                        id="nome"
                        name="nome"
                        value="{{ old('nome', $produto->nome) }}"
                        maxlength="150"
                        class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                        placeholder="Ex.: Cuba Quadri 80x40"
                    >

                    @error('nome')
                        <p class="text-red-600 text-sm mt-2">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-5">
                    <label for="tipo_produto"
                           class="block text-sm font-medium text-gray-700 mb-2">
                        Tipo de produto *
                    </label>

                    <select
                        id="tipo_produto"
                        name="tipo_produto"
                        required
                        class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                    >
                        <option value="">Selecione o tipo</option>
                        <option value="cuba" {{ old('tipo_produto', $produto->tipo_produto) === 'cuba' ? 'selected' : '' }}>
                            Cuba
                        </option>
                        <option value="tampo" {{ old('tipo_produto', $produto->tipo_produto) === 'tampo' ? 'selected' : '' }}>Tampo</option>
                    </select>

                    @error('tipo_produto')
                        <p class="text-red-600 text-sm mt-2">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-5">
                    <label for="valor_referencia"
                           class="block text-sm font-medium text-gray-700 mb-2">
                        Valor de referência (R$ — opcional)
                    </label>

                    <input
                        type="number"
                        id="valor_referencia"
                        name="valor_referencia"
                        value="{{ old('valor_referencia', $produto->valor_referencia) }}"
                        min="0"
                        max="99999999.99"
                        step="0.01"
                        class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                        placeholder="Ex.: 85.00"
                    >

                    <p class="text-sm text-gray-500 mt-2">
                        Deixe em branco se o valor ainda não foi informado. O preço é necessário para calcular perdas.
                    </p>

                    @error('valor_referencia')
                        <p class="text-red-600 text-sm mt-2">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-6">
                    <label for="ativo"
                           class="block text-sm font-medium text-gray-700 mb-2">
                        Situação *
                    </label>

                    <select
                        id="ativo"
                        name="ativo"
                        required
                        class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                    >
                        <option value="1" {{ (string) old('ativo', (int) $produto->ativo) === '1' ? 'selected' : '' }}>
                            Ativo
                        </option>
                        <option value="0" {{ (string) old('ativo', (int) $produto->ativo) === '0' ? 'selected' : '' }}>
                            Inativo
                        </option>
                    </select>

                    @error('ativo')
                        <p class="text-red-600 text-sm mt-2">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-3">
                    <a href="{{ route('produtos.index') }}"
                       class="px-5 py-3 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg">
                        Cancelar
                    </a>

                    <button
                        type="submit"
                        class="px-5 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium">
                        {{ $editando ? 'Salvar Alterações' : 'Salvar Produto' }}
                    </button>
                </div>
            </form>

        </div>
    </div>
</x-app-layout>
