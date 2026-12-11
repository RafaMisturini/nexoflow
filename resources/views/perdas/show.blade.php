<x-app-layout>
    <x-slot name="header">Detalhes da perda</x-slot>
    <div class="max-w-7xl mx-auto">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6"><h1 class="text-2xl font-bold">Perda #{{ $perda->id }}</h1><div class="flex items-center gap-4"><a href="{{ (auth()->user()->perfil === 'embalador' ? route('dashboard') : route('perdas.index')) }}" class="text-gray-600 hover:underline">{{ auth()->user()->perfil === 'embalador' ? 'Voltar ao painel' : 'Voltar à listagem' }}</a>@can('update', $perda)<a href="{{ route('perdas.edit', $perda) }}" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-3 rounded-lg">Corrigir registro</a>@endcan</div></div>
        <dl class="bg-white rounded-xl p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach(['Referência' => $perda->produto->codigo, 'Setor' => $perda->setor->nome, 'Data da perda' => $perda->data_perda->format('d/m/Y'), 'Quantidade' => number_format($perda->quantidade, 0, ',', '.'), 'Valor unitário registrado' => 'R$ '.number_format($perda->valor_unitario_registrado, 2, ',', '.'), 'Prejuízo estimado' => 'R$ '.number_format($perda->valor_total, 2, ',', '.'), 'Responsável original' => $perda->usuario->name, 'Registrado em' => $perda->created_at->copy()->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i:s')] as $rotulo => $valor)<div><dt class="text-sm text-gray-500">{{ $rotulo }}</dt><dd class="font-medium mt-2">{{ $valor }}</dd></div>@endforeach
            <div class="sm:col-span-2"><dt class="text-sm text-gray-500">Motivo</dt><dd class="mt-2 whitespace-pre-wrap break-words">{{ $perda->motivo }}</dd></div>
        </dl>
        @if($perda->foto)
            <section class="bg-white rounded-xl p-6 mt-6">
                <h2 class="text-xl font-semibold mb-4">Foto da perda</h2>
                <a href="{{ route('perdas.foto', $perda) }}">
                    <img src="{{ route('perdas.foto', $perda) }}" alt="Foto da perda registrada" class="max-w-full max-h-96 rounded-lg object-contain">
                </a>
            </section>
        @endif
        @can('gerenciar-desempenho')
        <h2 class="text-xl font-semibold mt-8 mb-4">Histórico de correções</h2>
        @forelse($correcoes as $correcao)
            <article class="bg-white rounded-xl p-6 mb-4">
                <h3 class="font-semibold">{{ $correcao->created_at->copy()->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i:s') }} — {{ $correcao->usuario->name }}</h3>
                <p class="text-sm mt-2 whitespace-pre-wrap break-words">{{ $correcao->justificativa }}</p>
                <div class="overflow-x-auto mt-4"><table class="w-full text-left"><caption class="sr-only">Alterações da correção {{ $correcao->id }}</caption><thead class="bg-gray-50"><tr><th scope="col" class="p-3">Campo</th><th scope="col" class="p-3">Antes</th><th scope="col" class="p-3">Depois</th></tr></thead><tbody class="divide-y">
                    @foreach(['produto' => 'Referência', 'setor' => 'Setor', 'quantidade' => 'Quantidade', 'motivo' => 'Motivo', 'data_perda' => 'Data da perda', 'valor_unitario_registrado' => 'Valor unitário (R$)', 'valor_total' => 'Prejuízo (R$)'] as $campo => $rotulo)
                        <tr><th scope="row" class="p-3">{{ $rotulo }}</th>
                            @foreach([$correcao->antes, $correcao->depois] as $retrato)<td class="p-3 whitespace-pre-wrap break-words">{{ in_array($campo, ['valor_unitario_registrado', 'valor_total']) ? number_format($retrato[$campo], 2, ',', '.') : ($campo === 'data_perda' ? \Carbon\Carbon::parse($retrato[$campo])->format('d/m/Y') : $retrato[$campo]) }}</td>@endforeach
                        </tr>
                    @endforeach
                </tbody></table></div>
            </article>
        @empty<p class="bg-white rounded-xl p-6 text-gray-500">Este registro ainda não recebeu correções.</p>@endforelse
        {{ $correcoes->links() }}
        @endcan
    </div>
</x-app-layout>
