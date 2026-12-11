<x-app-layout>
    <x-slot name="header">Histórico da produção da injetora</x-slot>
    <div class="max-w-5xl mx-auto space-y-6">
        <div class="flex flex-wrap justify-between items-center gap-4"><h1 class="text-2xl font-bold">Lançamento #{{ $registro->id }}</h1><a href="{{ route('injetora.index') }}" class="text-blue-600 hover:underline">Voltar à listagem</a></div>
        <dl class="bg-white p-6 rounded-xl grid grid-cols-1 sm:grid-cols-2 gap-6">
            @foreach(['Data da produção' => $registro->data_producao->format('d/m/Y'), 'Referência' => $registro->codigo_modelo, 'Quantidade total' => number_format($registro->quantidade, 0, ',', '.'), 'Responsável original' => $registro->usuario->name, 'Registrado em' => $registro->created_at->copy()->timezone('America/Sao_Paulo')->format('d/m/Y H:i:s')] as $rotulo => $valor)<div><dt class="text-sm text-gray-500">{{ $rotulo }}</dt><dd class="font-medium mt-2">{{ $valor }}</dd></div>@endforeach
        </dl>
        @if(auth()->user()->podeRegistrarInjetora() && $registro->usuario_id === auth()->id())<a class="inline-block bg-blue-600 hover:bg-blue-700 text-white px-5 py-3 rounded-lg" href="{{ route('injetora.edit', $registro) }}">Corrigir total</a>@endif
        <h2 class="text-xl font-semibold">Histórico de lançamentos e correções</h2>
        @include('injetora._historico')
    </div>
</x-app-layout>
