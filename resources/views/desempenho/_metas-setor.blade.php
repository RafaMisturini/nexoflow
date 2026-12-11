<section class="bg-white rounded-xl p-6 space-y-6">
    @php
        $metasExibidas = $metasSetor->filter(fn ($meta) => ($meta->tipo_produto === \App\Models\MetaSetor::TIPO_INJETORA) === $metaColetiva);
        $unidade = $metaColetiva ? 'peças por dia útil' : 'peças por pessoa/dia';
    @endphp
    <div>
        <h2 class="text-xl font-bold">
            {{ $metaColetiva ? 'Meta coletiva da Produção' : $setor->nome }}
        </h2>
        <p class="text-gray-600 mt-2">
            {{ $metaColetiva ? 'O total do setor vem da injetora, somando cubas e tampos.' : 'Meta diária por tipo de peça, igual para todos no setor.' }}
        </p>
    </div>
    @if($metaColetiva)
        @php($vigente = $metasExibidas->first(fn ($meta) => $meta->inicio->toDateString() <= $calculo['fim']))
        <div class="bg-gray-50 rounded-lg p-4">
            <p class="text-sm text-gray-600">
                Meta ao fim do mês selecionado
            </p>
            <p class="text-2xl font-bold">
                {{ number_format($vigente?->meta_diaria ?? \App\Models\MetaSetor::META_INICIAL_INJETORA, 0, ',', '.') }} {{ $unidade }}
            </p>
            <p class="text-sm text-gray-600">
                Válida a partir de {{ $vigente?->inicio->format('d/m/Y') ?? '01/10/2026' }}.
            </p>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @foreach(\App\Support\TipoProduto::OPCOES as $tipo => $rotulo)
                @php($metaVigente = $metasSetor->first(fn ($meta) => $meta->tipo_produto === $tipo && $meta->inicio->toDateString() <= $calculo['fim']))
                <div class="bg-gray-50 rounded-lg p-4">
                    <h3 class="font-semibold">
                        {{ $rotulo }}
                    </h3>
                    @if($metaVigente)
                        <p class="text-2xl font-bold mt-2">
                            {{ number_format($metaVigente->meta_diaria, 0, ',', '.') }}
                            <span class="text-sm font-normal">
                                peças por pessoa/dia
                            </span>
                        </p>
                        <p class="text-sm text-gray-600 mt-2">
                            Válida desde {{ $metaVigente->inicio->format('d/m/Y') }}.
                        </p>
                    @else
                        <p class="text-gray-600 mt-2">
                            Nenhuma meta do setor cadastrada até o fim deste mês.
                        </p>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
    @if(auth()->user()->perfil === 'gerente')
        <form method="POST" action="{{ route('metas.setor.store') }}" class="space-y-4"
            data-setor="{{ $setor->nome }}"
            data-unidade="{{ $unidade }}"
            data-inicio="{{ \App\Support\FormatoBr::data(\App\Models\MetaSetor::inicioProximaMeta()) }}"
            onsubmit="return window.confirm(
                'Confirma o cadastro desta meta?\n\n' +
                'Setor: ' + this.dataset.setor + '\n' +
                'Tipo: ' + (this.elements.tipo_produto.tagName === 'SELECT' ? this.elements.tipo_produto.selectedOptions[0].textContent.trim() : 'Injetora (cubas e tampos)') + '\n' +
                'Meta: ' + Number(this.elements.meta_diaria.value).toLocaleString('pt-BR') + ' ' + this.dataset.unidade + '\n' +
                'Válida a partir de: ' + this.dataset.inicio + '\n\n' +
                'Confira os dados. Após salvar, esta meta não poderá ser editada.'
            )">
            @csrf
            <h3 class="font-semibold">
                Cadastrar ou alterar meta do setor
            </h3>
            <input type="hidden" name="setor_id" value="{{ $setor->id }}">
            <input type="hidden" name="mes" value="{{ $mes }}">
            <input type="hidden" name="ano" value="{{ $ano }}">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                @if($metaColetiva)
                    <input type="hidden" name="tipo_produto" value="{{ \App\Models\MetaSetor::TIPO_INJETORA }}">
                @else
                    <label class="block text-sm font-medium">
                        Tipo de produto
                        <select name="tipo_produto" required class="block w-full mt-2">
                            @foreach(\App\Support\TipoProduto::OPCOES as $tipo => $rotulo)
                                <option value="{{ $tipo }}" @selected(old('tipo_produto') === $tipo)>
                                    {{ $rotulo }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <label class="block text-sm font-medium">
                    {{ ucfirst($unidade) }}
                    <input type="number" name="meta_diaria" min="1" max="99999999" step="1" inputmode="numeric" required value="{{ old('meta_diaria') }}" class="block w-full mt-2">
                </label>
                <div class="text-sm font-medium">
                    Válida a partir de
                    <p class="mt-2">
                        {{ \App\Support\FormatoBr::data(\App\Models\MetaSetor::inicioProximaMeta()) }}
                    </p>
                </div>
            </div>
            <label class="block text-sm font-medium">
                Observação (opcional)
                <textarea name="justificativa" maxlength="500" class="block w-full mt-2">{{ old('justificativa') }}</textarea>
            </label>
            <p class="text-sm text-gray-600">
                Válida no próximo mês. Metas anteriores ficam no histórico.
            </p>
            <button class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-3 rounded-lg">
                Salvar meta para o setor
            </button>
        </form>
    @endif
    <details>
        <summary class="cursor-pointer text-blue-600 font-semibold">
            Ver histórico de metas do setor
        </summary>
        <div class="mt-4 space-y-4">
            @foreach($metasExibidas as $meta)
                <article>
                    <p class="font-semibold">
                        {{ $metaColetiva ? 'Injetora' : \App\Support\TipoProduto::rotulo($meta->tipo_produto) }} · {{ number_format($meta->meta_diaria, 0, ',', '.') }} {{ $unidade }} · a partir de {{ $meta->inicio->format('d/m/Y') }}
                    </p>
                    <p class="text-sm text-gray-600">
                        {{ $meta->usuario->name }}@if($meta->justificativa) · {{ $meta->justificativa }}@endif
                    </p>
                </article>
            @endforeach
            @if($metaColetiva)
                <p>
                    Meta inicial · {{ \App\Models\MetaSetor::META_INICIAL_INJETORA }} {{ $unidade }} · a partir de 01/10/2026.
                </p>
            @elseif($metasExibidas->isEmpty())
                <p class="text-gray-600">
                    Sem metas do setor cadastradas.
                </p>
            @endif
        </div>
    </details>
</section>
