<x-app-layout>
    <x-slot name="header">Registrar produção da injetora</x-slot>
    @php
        $modoLider = auth()->user()->perfil === 'lider';
        $semModelos = $produtos->isEmpty() || $produtos->every(fn ($produto) => $registrosDia->has($produto->id));
        $totalRegistrados = $produtos->filter(fn ($produto) => $registrosDia->has($produto->id))->count();
    @endphp
    <div class="max-w-7xl mx-auto space-y-4" x-data="{ dataEscolhida: @js($dataSelecionada), dataCarregada: @js($dataSelecionada), mostrarRegistrados: @js($semModelos), quantidadesAlteradas: @js(session()->hasOldInput('quantidades')) }">
        @unless($modoLider)
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h1 class="text-2xl font-bold">{{ $modoLider ? 'Lançar produção' : 'Produção da injetora por modelo' }}</h1>

        </div>
        @endunless
        @include('desempenho._avisos')
        <form method="GET" action="{{ route('injetora.create') }}" class="injetora-data bg-white rounded-xl p-4 flex flex-wrap items-end gap-3">
            <div>
                <label for="data_producao" class="block text-sm font-medium mb-2">Data da produção</label>
                <input id="data_producao" name="data_producao" type="date" required min="2000-01-01" max="{{ $hoje }}" value="{{ $dataSelecionada }}" x-model="dataEscolhida"
                    @change="
                        if (!$el.checkValidity() || $el.value === dataCarregada) return;
                        if (quantidadesAlteradas && !confirm('Há quantidades ainda não salvas. Trocar a data e descartar essas quantidades?')) {
                            dataEscolhida = dataCarregada;
                            return;
                        }
                        $el.form.requestSubmit();
                    ">
            </div>
            @if($modoLider)
                <a href="{{ route('injetora.index', ['data' => $dataSelecionada]) }}" class="injetora-acao gap-2">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
                    Consultar lançamentos
                </a>
            @endif
            <noscript><button class="bg-blue-600 text-white px-5 py-3 rounded-lg">Consultar data</button></noscript>
        </form>
        <p x-show="dataEscolhida !== dataCarregada" style="display: none" role="status" class="bg-gray-50 border p-4 text-sm">Atualizando os modelos da data selecionada…</p>
        <form method="POST" action="{{ route('injetora.store') }}" class="space-y-6" @input="quantidadesAlteradas = true" @submit="if (dataEscolhida !== dataCarregada) $event.preventDefault()">
            @csrf
            <input type="hidden" name="data_producao" value="{{ $dataSelecionada }}">
            @if($modoLider)
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm text-gray-600">Preencha as quantidades abaixo. Deixe em branco o que não deseja lançar.</p>
                    @if($totalRegistrados)
                        <button type="button" class="injetora-acao gap-2" @click="mostrarRegistrados = !mostrarRegistrados" :aria-pressed="mostrarRegistrados">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 11 2 2 4-4M7 3h10a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/></svg>
                            <span x-text="mostrarRegistrados ? 'Ocultar já lançados' : 'Ver já lançados ({{ $totalRegistrados }})'">Ver já lançados ({{ $totalRegistrados }})</span>
                        </button>
                    @endif
                </div>
            @else
                <div class="bg-white rounded-xl p-6"><p class="font-semibold">Data do lançamento: {{ $dataSelecionada }}</p><p class="text-sm text-gray-500 mt-2">Deixe em branco os modelos que não deseja lançar. Digite 0 para registrar produção zero. Use Tab para avançar entre os campos.</p><p class="text-sm text-gray-500 mt-2">Modelos já registrados nesta data ficam bloqueados para novos lançamentos; use a correção individual.</p></div>
            @endif
            <div class="bg-white rounded-xl md:overflow-x-auto">
                <table class="block md:table w-full text-left" role="table"><caption class="sr-only">Modelos ativos e quantidades de produção da injetora</caption>
                    <thead class="block md:table-header-group bg-gray-50"><tr class="grid grid-cols-[minmax(0,1fr)_minmax(0,2fr)] gap-x-3 px-4 py-3 md:table-row"><th scope="col" class="block md:table-cell md:p-4">Referência</th><th scope="col" class="block md:table-cell md:p-4">Quantidade</th></tr></thead>
                    <tbody class="block md:table-row-group divide-y" role="rowgroup">
                    @forelse($produtos as $produto)
                        @php($existente = $registrosDia->get($produto->id))
                        @php($quantidadePreenchida = old('quantidades.'.$produto->id))
                        <tr class="grid grid-cols-[minmax(0,1fr)_minmax(0,2fr)] items-center gap-x-3 gap-y-2 px-4 py-3 md:table-row" role="row" @if($modoLider && $existente) x-show="mostrarRegistrados" @endif>
                            <th scope="row" class="block md:table-cell text-left md:p-4" role="rowheader">
                                <label for="quantidade_{{ $produto->id }}" class="block text-lg font-bold leading-tight tracking-normal text-gray-900 md:text-base">{{ $produto->codigo }}</label>

                            </th>

                            <td class="block md:table-cell min-w-0 md:p-4" role="cell">
                                @if($existente)
                                    <div class="flex items-center gap-2">
                                        <input id="quantidade_{{ $produto->id }}" type="number" value="{{ $existente->quantidade }}" disabled class="min-w-0 w-full md:w-36 bg-gray-50 text-gray-600 text-right font-semibold" aria-label="Quantidade já registrada do modelo {{ $produto->codigo }}">
                                        @if($existente->usuario_id === auth()->id())
                                            <a href="{{ route('injetora.edit', $existente) }}" class="injetora-icone" title="Corrigir total"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m16 4 4 4M4 20l4-1L20 7a2.8 2.8 0 0 0-4-4L4 15l-1 6 1-1Z"/></svg><span class="sr-only">Corrigir total</span></a>
                                        @endif
@can('gerenciar-desempenho')
                                        <a href="{{ route('injetora.show', $existente) }}" class="injetora-icone" title="Histórico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10a9 9 0 1 1 2 8M3 4v6h6m3-3v5l3 2"/></svg><span class="sr-only">Histórico</span></a>
@endcan
                                    </div>
                                @else
                                    <input id="quantidade_{{ $produto->id }}" name="quantidades[{{ $produto->id }}]" type="number" min="0" max="4294967295" step="1" inputmode="numeric" value="{{ is_scalar($quantidadePreenchida) ? $quantidadePreenchida : '' }}" placeholder="Não lançar" class="w-full md:w-36 text-right" aria-label="Quantidade do modelo {{ $produto->codigo }}" @error('quantidades.'.$produto->id) aria-invalid="true" @enderror>
                                    <x-input-error :messages="$errors->get('quantidades.'.$produto->id)" class="mt-2" />
                                @endif
                            </td>

                        </tr>
                    @empty<tr><td colspan="2" class="p-8 text-center text-gray-500">Nenhum modelo ativo cadastrado. Solicite ao gerente o cadastro dos modelos em Produtos.</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
            <div @class(['flex flex-wrap items-center gap-4 bg-white rounded-xl p-4', 'sticky bottom-0 z-10 md:static' => $modoLider, 'justify-between p-6' => !$modoLider])>
                @unless($modoLider)
                    <p class="text-sm text-gray-500">Responsável: <strong>{{ auth()->user()->name }}</strong></p>
                    <a href="{{ route('injetora.index') }}" class="text-gray-600 hover:underline">Voltar</a>
                @endunless
                <button @class(['bg-blue-600 hover:bg-blue-700 text-white px-5 py-3 rounded-lg disabled:opacity-50', 'w-full' => $modoLider]) @disabled($semModelos) :disabled="dataEscolhida !== dataCarregada || {{ $semModelos ? 'true' : 'false' }}">{{ $modoLider ? 'Salvar produção' : 'Salvar quantidades preenchidas' }}</button>
            </div>
        </form>
    </div>
</x-app-layout>
