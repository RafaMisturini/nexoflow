@php
    $editando = $producao->exists;
    $titulo = $editando ? 'Editar produção' : 'Registrar produção do acabamento';
    $acao = $editando ? route('producoes.update', $producao) : route('producoes.store');
@endphp
<x-app-layout>
    <x-slot name="header">{{ $titulo }}</x-slot>
    <div class="max-w-3xl mx-auto">
        <h1 class="text-2xl font-bold mb-2">{{ $titulo }}@if($editando) #{{ $producao->id }}@endif</h1>
        <p class="text-gray-500 mb-6">{{ $editando ? 'Atualize os dados do lançamento. O responsável original será preservado.' : 'Informe a produção realizada pelo colaborador.' }}</p>
        <form method="POST" action="{{ $acao }}" class="bg-white rounded-xl p-6">
            @if($editando)
                @method('PUT')
                <input type="hidden" name="versao" value="{{ $versao }}">
            @endif
            @csrf
            @if($errors->any())
                <div role="alert" class="bg-red-100 text-red-800 p-4 rounded-lg mb-6">
                    <p class="font-semibold">Revise os campos abaixo para salvar a produção.</p>
                    <ul class="list-disc pl-5 mt-2">@foreach($errors->all() as $erro)<li>{{ $erro }}</li>@endforeach</ul>
                </div>
            @endif
            @if($colaboradores->isEmpty())
                <div role="status" class="bg-gray-50 p-4 border mb-6">Não há colaboradores ativos. Solicite o cadastro ou a ativação de um colaborador ao gerente.</div>
            @endif
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div class="sm:col-span-2">
                    <label for="colaborador_id" class="block text-sm font-medium mb-2">Colaborador</label>
                    <select id="colaborador_id" name="colaborador_id" required class="w-full" @error('colaborador_id') aria-invalid="true" @enderror>
                        <option value="">Selecione um colaborador</option>
                        @foreach($colaboradores as $colaborador)
                            <option value="{{ $colaborador->id }}" @selected(old('colaborador_id', $producao->colaborador_id) == $colaborador->id)>{{ $colaborador->nome }}{{ $colaborador->ativo ? '' : ' (inativo — registro original)' }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('colaborador_id')" class="mt-2" />
                </div>
                <div>
                    <label for="tipo_produto" class="block text-sm font-medium mb-2">Tipo de peça</label>
                    <select id="tipo_produto" name="tipo_produto" required class="w-full" @error('tipo_produto') aria-invalid="true" @enderror>
                        <option value="">Selecione o tipo</option>
                        @foreach(['cuba' => 'Cuba', 'tampo' => 'Tampo'] as $valor => $rotulo)<option value="{{ $valor }}" @selected(old('tipo_produto', $producao->tipo_produto) === $valor)>{{ $rotulo }}</option>@endforeach
                    </select>
                    <x-input-error :messages="$errors->get('tipo_produto')" class="mt-2" />
                </div>
                <div>
                    <label for="quantidade" class="block text-sm font-medium mb-2">Quantidade de peças</label>
                    <input id="quantidade" name="quantidade" type="number" min="0" max="4294967295" step="1" required value="{{ old('quantidade', $producao->quantidade) }}" class="w-full" @error('quantidade') aria-invalid="true" @enderror>
                    <x-input-error :messages="$errors->get('quantidade')" class="mt-2" />
                </div>
                <div>
                    <label for="data_producao" class="block text-sm font-medium mb-2">Data da produção</label>
                    <input id="data_producao" name="data_producao" type="date" required min="1000-01-01" max="{{ now('America/Sao_Paulo')->toDateString() }}" value="{{ old('data_producao', $producao->data_producao?->format('Y-m-d')) }}" class="w-full" @error('data_producao') aria-invalid="true" @enderror>
                    <x-input-error :messages="$errors->get('data_producao')" class="mt-2" />
                </div>
                <div>
                    <label for="dias_equivalentes" class="block text-sm font-medium mb-2">Dias trabalhados</label>
                    <select id="dias_equivalentes" name="dias_equivalentes" required class="block w-full" aria-describedby="dias-ajuda" @error('dias_equivalentes') aria-invalid="true" @enderror>
                        <option value="" disabled @selected(old('dias_equivalentes', $producao->dias_equivalentes) === null)>Selecione</option>
                        @foreach(['0.5' => '0,5 — meio dia', '1.0' => '1 — dia inteiro'] as $valor => $rotulo)<option value="{{ $valor }}" @selected(old('dias_equivalentes', $producao->dias_equivalentes) == $valor)>{{ $rotulo }}</option>@endforeach
                    </select>
                    <p id="dias-ajuda" class="text-xs text-gray-500 mt-2">Tempo trabalhado nesta data: meio dia ou dia inteiro. Usado no cálculo da meta.</p>
                    <x-input-error :messages="$errors->get('dias_equivalentes')" class="mt-2" />
                </div>
            </div>
            <div class="bg-gray-50 border rounded-lg p-4 mt-6"><p class="text-sm text-gray-600">Responsável pelo registro: <strong>{{ $producao->exists ? $producao->usuario->name : auth()->user()->name }}</strong></p></div>
            @if($editando)
                <label for="justificativa" class="block text-sm font-medium mt-5">Motivo da correção</label>
                <textarea id="justificativa" name="justificativa" required minlength="5" maxlength="500" rows="2" class="block w-full mt-2">{{ old('justificativa') }}</textarea>
                <x-input-error :messages="$errors->get('justificativa')" class="mt-2" />
            @endif
            <div class="flex flex-wrap items-center gap-4 mt-8 border-t pt-6">
                <button type="submit" @disabled($colaboradores->isEmpty()) class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-3 rounded-lg font-medium disabled:opacity-50">{{ $producao->exists ? 'Salvar alterações' : 'Registrar produção' }}</button>
                <a href="{{ route('producoes.index') }}" class="text-gray-600 hover:underline">Cancelar</a>
            </div>
        </form>
        @if($editando && auth()->user()->can('gerenciar-desempenho'))
            <section class="bg-white rounded-xl p-6 mt-6">
                <h2 class="text-lg font-bold mb-4">Histórico de correções</h2>
                @forelse($historicos as $evento)
                    <article class="space-y-4 mb-8 pb-8 border-b last:border-b-0 last:mb-0 last:pb-0">
                        <p class="text-sm font-semibold">{{ $evento->created_at->copy()->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }} — {{ $evento->usuario->name }}</p>
                        @php
                            $alteracoes = $evento->depois['alteracoes'] ?? preg_split(
                                '/\. (?=(?:Colaborador|Tipo de peça|Quantidade|Data da produção|Dias trabalhados):)/u',
                                rtrim($evento->depois['resumo'] ?? '', '.')
                            );
                        @endphp
                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach($alteracoes as $alteracao)
                                @php($campo = explode(': ', $alteracao, 2))
                                <div>
                                    <dt class="text-sm text-gray-600">{{ $campo[0] }}</dt>
                                    <dd class="font-medium mt-1">{{ $campo[1] ?? '' }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        <div>
                            <p class="text-sm font-semibold">Motivo da correção</p>
                            <p class="text-base leading-relaxed mt-1 whitespace-pre-wrap break-words">{{ $evento->justificativa }}</p>
                        </div>
                    </article>
                @empty
                    <p class="text-sm text-gray-600">Nenhuma correção registrada.</p>
                @endforelse
                <div class="mt-3">{{ $historicos->links() }}</div>
            </section>
        @endif
    </div>
</x-app-layout>
