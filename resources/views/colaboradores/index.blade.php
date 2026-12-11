
<x-app-layout>
    <x-slot name="header">
        Gerenciamento de Colaboradores
    </x-slot>

    <div class="max-w-7xl mx-auto">

        <form action="{{ route('colaboradores.index') }}" class="bg-white rounded-xl p-4 mb-6 flex flex-wrap items-end gap-3">
            @if($excluidos)<input type="hidden" name="excluidos" value="1">@endif
            <div class="flex-1 min-w-0">
                <label for="busca" class="block text-sm font-medium mb-2">Nome ou sigla</label>
                <input id="busca" name="busca" type="search" maxlength="150" value="{{ $busca }}" class="block w-full">
            </div>
            <button class="bg-blue-600 text-white px-5 py-3 rounded-lg">Pesquisar</button>
            <a href="{{ route('colaboradores.index') }}" class="injetora-acao">Limpar</a>
        </form>

        <div class="flex gap-4 mb-5"><a href="{{ route('colaboradores.index') }}" class="{{ !$excluidos ? 'font-bold' : 'text-gray-500' }}">Cadastros</a><a href="{{ route('colaboradores.index', ['excluidos' => 1]) }}" class="{{ $excluidos ? 'font-bold' : 'text-gray-500' }}">Excluídos</a></div>
        <x-aviso-restauracao tipo="colaboradores" />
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



        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-gray-50 border-b">
                        <tr>
                            <th class="px-6 py-4">Nome</th>
                            <th class="px-6 py-4">Sigla</th>
                            <th class="px-6 py-4">Setor</th>
                            <th class="px-6 py-4">Situação</th>
                            <th class="px-6 py-4">Acesso ao sistema</th>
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

                                <td class="px-6 py-4 text-sm">
                                    @if($colaborador->usuario)
                                        <span class="font-medium">{{ $colaborador->usuario->perfil === 'lider' ? 'Líder' : 'Embalador' }}</span>
                                        <span class="block text-xs text-gray-500">{{ $colaborador->usuario->email }}</span>
                                        <span class="block text-xs text-gray-500">{{ $colaborador->usuario->ativo ? 'Acesso ativo' : 'Acesso desativado' }}</span>
                                    @else
                                        <span class="text-gray-500">Sem conta de acesso</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4">
                                    <x-acoes-cadastro :registro="$colaborador" tipo="colaboradores" />
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6"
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
