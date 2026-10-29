
<x-app-layout>
    <x-slot name="header">
        Gerenciamento de Colaboradores
    </x-slot>

    <div class="max-w-7xl mx-auto">

        <div class="flex justify-between items-center mb-6">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">
                    Colaboradores
                </h2>
                <p class="text-gray-500 mt-1">
                    Gerencie os colaboradores da empresa.
                </p>
            </div>

            <a href="{{ route('colaboradores.create') }}"
               class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-3 rounded-lg font-medium">
                + Novo Colaborador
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
                            <th class="px-6 py-4">Sigla</th>
                            <th class="px-6 py-4">Setor</th>
                            <th class="px-6 py-4">Situação</th>
                            <th class="px-6 py-4 text-right">Ações</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y">
                        @forelse ($colaboradores as $colaborador)
                            <tr>
                                <td class="px-6 py-4 font-medium text-gray-800">
                                    {{ $colaborador->nome }}
                                </td>

                                <td class="px-6 py-4 text-gray-600">
                                    {{ $colaborador->sigla }}
                                </td>

                                <td class="px-6 py-4 text-gray-600">
                                    {{ $colaborador->setor?->nome ?? 'Sem setor' }}
                                </td>

                                <td class="px-6 py-4">
                                    @if ($colaborador->ativo)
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
                                        <a href="{{ route('colaboradores.edit', $colaborador) }}"
                                           class="text-blue-600 hover:underline">
                                            Editar
                                        </a>

                                        @if ($colaborador->ativo)
                                            <form action="{{ route('colaboradores.destroy', $colaborador) }}"
                                                  method="POST"
                                                  onsubmit="return confirm('Deseja realmente desativar este colaborador?')">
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
                                <td colspan="5"
                                    class="px-6 py-12 text-center text-gray-500">
                                    Nenhum colaborador cadastrado.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="mt-6">
            {{ $colaboradores->links() }}
        </div>

    </div>
</x-app-layout>
