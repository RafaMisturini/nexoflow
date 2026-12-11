@php($editando = $setor->exists)
<x-app-layout>
    <x-slot name="header">
        {{ $editando ? 'Editar Setor' : 'Cadastrar Setor' }}
    </x-slot>

    <div class="max-w-3xl mx-auto">
        <div class="bg-white rounded-xl shadow-sm p-8">

            <h2 class="text-2xl font-bold text-gray-800 mb-2">
                {{ $editando ? 'Editar Setor' : 'Novo Setor' }}
            </h2>

            <p class="text-gray-500 mb-6">
                {{ $editando ? 'Atualize as informações do setor.' : 'Preencha os dados para cadastrar um setor da empresa.' }}
            </p>

            <form action="{{ $editando ? route('setores.update', $setor) : route('setores.store') }}" method="POST">
                @csrf
                @if($editando) @method('PUT') @endif

                <div class="mb-5">
                    <label for="nome"
                           class="block text-sm font-medium text-gray-700 mb-2">
                        Nome do setor *
                    </label>

                    <input
                        type="text"
                        id="nome"
                        name="nome"
                        value="{{ old('nome', $setor->nome) }}"
                        maxlength="100"
                        required
                        class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                        placeholder="Ex.: Produção"
                    >

                    @error('nome')
                        <p class="text-red-600 text-sm mt-2">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div class="mb-6">
                    <label for="descricao"
                           class="block text-sm font-medium text-gray-700 mb-2">
                        Descrição
                    </label>

                    <textarea
                        id="descricao"
                        name="descricao"
                        rows="4"
                        class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                        placeholder="Descreva as atividades do setor"
                    >{{ old('descricao', $setor->descricao) }}</textarea>

                    @error('descricao')
                        <p class="text-red-600 text-sm mt-2">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                <div class="flex justify-end gap-3">
                    <a href="{{ route('setores.index') }}"
                       class="px-5 py-3 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg">
                        Cancelar
                    </a>

                    <button
                        type="submit"
                        class="px-5 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium">
                        {{ $editando ? 'Salvar Alterações' : 'Salvar Setor' }}
                    </button>
                </div>
            </form>

        </div>
    </div>
</x-app-layout>
