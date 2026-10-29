
<x-app-layout>
    <x-slot name="header">
        Gerenciamento de Setores
    </x-slot>

    <div class="max-w-7xl mx-auto">

        <div class="flex justify-between items-center mb-6">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">
                    Setores
                </h2>
                <p class="text-gray-500 mt-1">
                    Gerencie os setores da empresa.
                </p>
            </div>

            <a href="{{ route('setores.create') }}"
               class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-3 rounded-lg font-medium">
                + Novo Setor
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
                            <th class="px-6 py-4">Nome</th>
                            <th class="px-6 py-4">Descrição</th>
                            <th class="px-6 py-4 text-right">Ações</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y">
                        @forelse ($setores as $setor)
                            <tr>
                                <td class="px-6 py-4 font-medium">
                                    {{ $setor->nome }}
                                </td>

                                <td class="px-6 py-4 text-gray-600">
                                    {{ $setor->descricao ?: 'Sem descrição' }}
                                </td>

                                <td class="px-6 py-4">
                                    <div class="flex justify-end gap-4">
                                        <a href="{{ route('setores.edit', $setor) }}"
                                           class="text-blue-600 hover:underline">
                                            Editar
                                        </a>

                                        <form action="{{ route('setores.destroy', $setor) }}"
                                              method="POST"
                                              onsubmit="return confirm('Deseja realmente excluir este setor?')">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit"
                                                    class="text-red-600 hover:underline">
                                                Excluir
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3"
                                    class="px-6 py-12 text-center text-gray-500">
                                    Nenhum setor cadastrado.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-6">
            {{ $setores->links() }}
        </div>

    </div>
</x-app-layout>
