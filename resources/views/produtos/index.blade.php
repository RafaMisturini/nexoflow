<x-app-layout>
    <x-slot name="header">
        Gerenciamento de Produtos
    </x-slot>

    <div class="max-w-7xl mx-auto">

        <div class="flex justify-between items-center mb-6">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">
                    Produtos
                </h2>

                <p class="text-gray-500 mt-1">
                    Gerencie os modelos de cubas e pias da empresa.
                </p>
            </div>

            <a href="{{ route('produtos.create') }}"
               class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-3 rounded-lg font-medium">
                + Novo Produto
            </a>
        </div>

        @if (session('success'))
            <div class="bg-green-100 text-green-800 p-4 rounded-lg mb-5">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="bg-red-100 text-red-800 p-4 rounded-lg mb-5">
                {{ session('error') }}
            </div>
        @endif

        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left">

                    <thead class="bg-gray-50 border-b">
                        <tr>
                            <th class="px-6 py-4">Código</th>
                            <th class="px-6 py-4">Nome</th>
                            <th class="px-6 py-4">Tipo</th>
                            <th class="px-6 py-4">Valor de Referência</th>
                            <th class="px-6 py-4">Situação</th>
                            <th class="px-6 py-4 text-right">Ações</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y">
                        @forelse ($produtos as $produto)
                            <tr>
                                <td class="px-6 py-4 text-gray-700">
                                    {{ $produto->codigo }}
                                </td>

                                <td class="px-6 py-4 font-medium text-gray-800">
                                    {{ $produto->nome }}
                                </td>

                                <td class="px-6 py-4 text-gray-600">
                                    {{ ucfirst($produto->tipo_produto) }}
                                </td>

                                <td class="px-6 py-4 text-gray-700">
                                    R$ {{ number_format($produto->valor_referencia, 2, ',', '.') }}
                                </td>

                                <td class="px-6 py-4">
                                    @if ($produto->ativo)
                                        <span class="bg-green-100 text-green-700 px-3 py-1 rounded-full text-sm">
                                            Ativo
                                        </span>
                                    @else
                                        <span class="bg-red-100 text-red-700 px-3 py-1 rounded-full text-sm">
                                            Inativo
                                        </span>
                                    @endif
                                </td>

                                <td class="px-6 py-4">
                                    <div class="flex justify-end gap-4">

                                        <a href="{{ route('produtos.edit', $produto) }}"
                                           class="text-blue-600 hover:underline">
                                            Editar
                                        </a>

                                        @if ($produto->ativo)
                                            <form action="{{ route('produtos.destroy', $produto) }}"
                                                  method="POST"
                                                  onsubmit="return confirm('Deseja realmente desativar este produto?')">
                                                @csrf
                                                @method('DELETE')

                                                <button type="submit"
                                                        class="text-red-600 hover:underline">
                                                    Desativar
                                                </button>
                                            </form>
                                        @endif

                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6"
                                    class="px-6 py-12 text-center text-gray-500">
                                    Nenhum produto cadastrado.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                </table>
            </div>
        </div>

        <div class="mt-6">
            {{ $produtos->links() }}
        </div>

    </div>
</x-app-layout>
