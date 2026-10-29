<x-app-layout>
    <x-slot name="header">
        Editar Produto
    </x-slot>

    <div class="max-w-3xl mx-auto">
        <div class="bg-white rounded-xl shadow-sm p-8">

            <h2 class="text-2xl font-bold text-gray-800 mb-2">
                Editar Produto
            </h2>

            <p class="text-gray-500 mb-6">
                Atualize as informações do produto.
            </p>

            <form action="{{ route('produtos.update', $produto) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="mb-5">
                    <label for="codigo"
                           class="block text-sm font-medium text-gray-700 mb-2">
                        Código do produto *
                    </label>

                    <input
                        type="text"
                        id="codigo"
                        name="codigo"
                        value="{{ old('codigo', $produto->codigo) }}"
                        maxlength="50"
                        required
                        class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                    >

                    @error('codigo')
                        <p class="text-red-600 text-sm mt-2">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-5">
                    <label for="nome"
                           class="block text-sm font-medium text-gray-700 mb-2">
                        Nome do produto *
                    </label>

                    <input
                        type="text"
                        id="nome"
                        name="nome"
                        value="{{ old('nome', $produto->nome) }}"
                        maxlength="150"
                        required
                        class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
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
                        <option value="cuba"
                            {{ old('tipo_produto', $produto->tipo_produto) === 'cuba' ? 'selected' : '' }}>
                            Cuba
                        </option>

                        <option value="pia"
                            {{ old('tipo_produto', $produto->tipo_produto) === 'pia' ? 'selected' : '' }}>
                            Pia
                        </option>
                    </select>

                    @error('tipo_produto')
                        <p class="text-red-600 text-sm mt-2">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-5">
                    <label for="valor_referencia"
                           class="block text-sm font-medium text-gray-700 mb-2">
                        Valor de referência (R$) *
                    </label>

                    <input
                        type="number"
                        id="valor_referencia"
                        name="valor_referencia"
                        value="{{ old('valor_referencia', $produto->valor_referencia) }}"
                        min="0"
                        max="99999999.99"
                        step="0.01"
                        required
                        class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                    >

                    <p class="text-sm text-gray-500 mt-2">
                        Utilize ponto para separar os centavos. Exemplo: 95.50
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
                        <option value="1"
                            {{ old('ativo', (string) (int) $produto->ativo) === '1' ? 'selected' : '' }}>
                            Ativo
                        </option>

                        <option value="0"
                            {{ old('ativo', (string) (int) $produto->ativo) === '0' ? 'selected' : '' }}>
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
                        Salvar Alterações
                    </button>
                </div>
            </form>

        </div>
    </div>
</x-app-layout>
