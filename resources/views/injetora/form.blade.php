<x-app-layout>
    <x-slot name="header">Corrigir produção da injetora</x-slot>
    <div class="max-w-3xl mx-auto space-y-6"><h1 class="text-2xl font-bold">Corrigir total diário</h1>
        @include('desempenho._avisos')
        <form method="POST" action="{{ route('injetora.update', $registro) }}" class="bg-white p-6 rounded-xl space-y-5">
            @csrf @method('PUT')<input type="hidden" name="versao" value="{{ old('versao', $versao) }}">
            <p>{{ $registro->data_producao->format('d/m/Y') }} — {{ $registro->codigo_modelo }} — {{ $registro->descricao_modelo }}</p><p class="text-sm text-gray-500">Modelo, data e responsável original são preservados.</p>
            <label class="block">Quantidade total de peças<input type="number" name="quantidade" required min="0" max="4294967295" step="1" value="{{ old('quantidade', $registro->quantidade) }}" class="block mt-2"></label>
            <label class="block">Justificativa da correção<textarea name="justificativa" required minlength="10" maxlength="500" class="w-full mt-2">{{ old('justificativa') }}</textarea></label>
            <p>Responsável: {{ auth()->user()->name }}</p><div class="flex flex-wrap items-center gap-4"><button class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-3 rounded-lg">Salvar correção</button><a href="{{ route('injetora.index') }}" class="text-gray-600 hover:underline">Voltar</a></div>
        </form>
        @include('injetora._historico')
    </div>
</x-app-layout>
