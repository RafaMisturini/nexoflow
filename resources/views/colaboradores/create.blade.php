<x-app-layout>
    <x-slot name="header">
        Cadastrar Colaborador
    </x-slot>

    <div class="max-w-3xl mx-auto">
        <div class="bg-white rounded-xl shadow-sm p-8">

            <h2 class="text-2xl font-bold text-gray-800 mb-2">
                Novo Colaborador
            </h2>

            <p class="text-gray-500 mb-6">
                Preencha os dados para cadastrar um colaborador.
            </p>

            <form action="{{ route('colaboradores.store') }}" method="POST">
                @csrf

                <div class="mb-5">
                    <label for="nome"
                           class="block text-sm font-medium text-gray-700 mb-2">
                        Nome do colaborador *
                    </label>

                    <input
                        type="text"
                        id="nome"
                        name="nome"
                        value="{{ old('nome') }}"
                        maxlength="150"
                        required
                        class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                        placeholder="Ex.: João da Silva"
                    >

                    @error('nome')
                        <p class="text-red-600 text-sm mt-2">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-5">
                    <label for="sigla"
                           class="block text-sm font-medium text-gray-700 mb-2">
                        Sigla do colaborador *
                    </label>

                    <input
                        type="text"
                        id="sigla"
                        name="sigla"
                        value="{{ old('sigla') }}"
                        maxlength="20"
                        required
                        class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                        placeholder="Ex.: JS"
                    >

                    @error('sigla')
                        <p class="text-red-600 text-sm mt-2">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-5">
                    <label for="setor_id"
                           class="block text-sm font-medium text-gray-700 mb-2">
                        Setor *
                    </label>

                    <select
                        id="setor_id"
                        name="setor_id"
                        required
                        class="w-full rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500"
                    >
                        <option value="">Selecione um setor</option>

                        @foreach ($setores as $setor)
                            <option
                                value="{{ $setor->id }}"
                                {{ old('setor_id') == $setor->id ? 'selected' : '' }}
                            >
                                {{ $setor->nome }}
                            </option>
                        @endforeach
                    </select>

                    @error('setor_id')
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
                        <option value="1" {{ old('ativo', '1') == '1' ? 'selected' : '' }}>
                            Ativo
                        </option>
                        <option value="0" {{ old('ativo') === '0' ? 'selected' : '' }}>
                            Inativo
                        </option>
                    </select>

                    @error('ativo')
                        <p class="text-red-600 text-sm mt-2">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-3">
                    <a href="{{ route('colaboradores.index') }}"
                       class="px-5 py-3 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg">
                        Cancelar
                    </a>

                    <button
                        type="submit"
                        class="px-5 py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium">
                        Salvar Colaborador
                    </button>
                </div>
            </form>

        </div>
    </div>
</x-app-layout>
