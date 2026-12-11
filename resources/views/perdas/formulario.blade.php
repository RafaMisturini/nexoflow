@php
    $editando = $perda->exists;
    $titulo = $editando ? 'Corrigir perda' : 'Registrar perda';
    $acao = $editando ? route('perdas.update', $perda) : route('perdas.store');
@endphp
<x-app-layout>
    <x-slot name="header">{{ $titulo }}</x-slot>
    <div class="max-w-3xl mx-auto">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-3"><h1 class="text-2xl font-bold">{{ $titulo }}@if($editando) #{{ $perda->id }}@endif</h1><a class="relatorio-acao relatorio-acao-secundaria" href="{{ route('perdas.index') }}">Ver lançamentos</a></div>
        <p class="text-gray-500 mb-6">{{ $editando ? 'O lançamento anterior e a autoria serão preservados no histórico.' : 'Informe as peças perdidas e o motivo do lançamento.' }}</p>
        <form method="POST" enctype="multipart/form-data" action="{{ $acao }}" class="bg-white rounded-xl p-6">
            @if($editando)
                @method('PUT')
            @endif
            @csrf
            @include('perdas._errors')
            @if($perda->exists)<input type="hidden" name="versao" value="{{ $versao }}">@endif
            @if($produtos->isEmpty() || $setores->isEmpty())
                <p role="status" class="bg-gray-50 border p-4 mb-6">Cadastre uma referência ativa e um setor antes de registrar perdas.</p>
            @endif
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div><label for="produto_id" class="block text-sm font-medium mb-2">Referência</label>
                    <select id="produto_id" name="produto_id" required class="w-full">
                        <option value="">Selecione uma referência</option>
                        @foreach($produtos as $produto)
                            <option value="{{ $produto->id }}" @selected(old('produto_id', $perda->produto_id) == $produto->id)>{{ $produto->codigo }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('produto_id')" class="mt-2" />
                </div>
                <div><label for="setor_id" class="block text-sm font-medium mb-2">Setor</label><select id="setor_id" name="setor_id" required class="w-full"><option value="">Selecione um setor</option>@foreach($setores as $setor)<option value="{{ $setor->id }}" @selected(old('setor_id', $perda->setor_id) == $setor->id)>{{ $setor->nome }}</option>@endforeach</select><x-input-error :messages="$errors->get('setor_id')" class="mt-2" /></div>
                <div x-data="{
                    quantidade: @js(max(1, min(4294967295, (int) old('quantidade', $perda->quantidade ?? 1)))),
                    espera: null,
                    repeticao: null,
                    ajustar(passo) {
                        this.quantidade = Math.max(1, Math.min(4294967295, this.quantidade + passo))
                    },
                    iniciar(evento, passo) {
                        if (!evento.isPrimary || evento.button !== 0) return
                        this.parar()
                        evento.currentTarget.setPointerCapture(evento.pointerId)
                        this.ajustar(passo)
                        this.espera = setTimeout(() => {
                            this.ajustar(passo)
                            this.repeticao = setInterval(() => this.ajustar(passo), 70)
                        }, 300)
                    },
                    parar() {
                        clearTimeout(this.espera)
                        clearInterval(this.repeticao)
                    },
                    destroy() {
                        this.parar()
                    }
                }" @blur.window="parar()">
                    <label for="quantidade" class="block text-sm font-medium mb-2">Quantidade perdida</label>
                    <div class="flex items-center gap-2">
                        <button type="button" aria-label="Diminuir quantidade" class="bg-gray-100 text-xl px-4 py-2 rounded-lg disabled:opacity-50 touch-manipulation select-none"
                            @pointerdown="iniciar($event, -1)" @pointerup="parar()" @pointercancel="parar()" @lostpointercapture="parar()"
                            @click="if ($event.detail === 0) ajustar(-1)" @contextmenu.prevent :aria-disabled="quantidade <= 1">−</button>
                        <input id="quantidade" name="quantidade" type="text" readonly aria-live="polite" :value="quantidade" value="{{ max(1, min(4294967295, (int) old('quantidade', $perda->quantidade ?? 1))) }}" class="w-full text-center font-semibold">
                        <button type="button" aria-label="Aumentar quantidade" class="bg-blue-600 text-white text-xl px-4 py-2 rounded-lg disabled:opacity-50 touch-manipulation select-none"
                            @pointerdown="iniciar($event, 1)" @pointerup="parar()" @pointercancel="parar()" @lostpointercapture="parar()"
                            @click="if ($event.detail === 0) ajustar(1)" @contextmenu.prevent :aria-disabled="quantidade >= 4294967295">+</button>
                    </div>
                    <x-input-error :messages="$errors->get('quantidade')" class="mt-2" />
                </div>
                <div><label for="data_perda" class="block text-sm font-medium mb-2">Data da perda</label><input id="data_perda" name="data_perda" type="date" required min="1000-01-01" max="{{ now('America/Sao_Paulo')->toDateString() }}" value="{{ old('data_perda', $perda->data_perda?->format('Y-m-d')) }}" class="w-full"><x-input-error :messages="$errors->get('data_perda')" class="mt-2" /></div>
                <div class="sm:col-span-2"><label for="motivo" class="block text-sm font-medium mb-2">Motivo da perda</label>
                    <select id="motivo" name="motivo" required class="w-full">
                        <option value="">Selecione o motivo</option>
                        @foreach(\App\Models\Perda::MOTIVOS as $motivo)<option value="{{ $motivo }}" @selected(old('motivo', $perda->motivo) === $motivo)>{{ $motivo }}</option>@endforeach
                        @if($perda->exists && $perda->motivo !== null && !in_array($perda->motivo, \App\Models\Perda::MOTIVOS, true))
                            <option value="{{ $perda->motivo }}" @selected(old('motivo', $perda->motivo) === $perda->motivo)>{{ $perda->motivo }} (registro anterior)</option>
                        @endif
                    </select>
                    <x-input-error :messages="$errors->get('motivo')" class="mt-2" />
                </div>
                <div class="sm:col-span-2" x-data="{
                    previa: '',
                    erroFoto: '',
                    limparFoto() {
                        if (this.previa) URL.revokeObjectURL(this.previa);
                        this.previa = '';
                        this.$refs.foto.value = '';
                        this.erroFoto = '';
                    },
                    selecionarFoto(evento) {
                        if (this.previa) URL.revokeObjectURL(this.previa);
                        this.previa = '';
                        this.erroFoto = '';
                        const arquivo = evento.target.files[0];
                        if (!arquivo) return;
                        if (!['image/jpeg', 'image/png', 'image/webp'].includes(arquivo.type) || arquivo.size > 10 * 1024 * 1024) {
                            this.erroFoto = 'Escolha uma imagem JPG, PNG ou WebP de até 10 MB.';
                            evento.target.value = '';
                            return;
                        }
                        this.previa = URL.createObjectURL(arquivo);
                    },
                    destroy() {
                        if (this.previa) URL.revokeObjectURL(this.previa);
                    }
                }">
                    <label for="foto" class="block text-sm font-medium mb-2">{{ $perda->foto ? 'Substituir foto (opcional)' : 'Foto da perda (opcional)' }}</label>
                    <input id="foto" x-ref="foto" @change="selecionarFoto($event)" name="foto" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full">
                    <p class="text-xs text-gray-500 mt-2">Escolha uma foto ou use a câmera do celular. JPG, PNG ou WebP, até 10 MB.</p>
                    <p x-show="erroFoto" x-text="erroFoto" style="display: none" role="alert" class="text-sm text-red-700 mt-2"></p>
                    <template x-if="previa">
                        <div class="mt-3">
                            <img :src="previa" alt="Prévia da foto selecionada para a perda" class="block w-full max-w-sm max-h-64 object-contain rounded-lg border">
                            <button type="button" class="injetora-acao mt-2" @click="limparFoto()">Remover foto selecionada</button>
                        </div>
                    </template>
                    <x-input-error :messages="$errors->get('foto')" class="mt-2" />
                </div>
                @if($perda->exists)
                    <div class="sm:col-span-2"><label for="justificativa" class="block text-sm font-medium mb-2">Justificativa da correção</label><textarea id="justificativa" name="justificativa" required minlength="10" maxlength="500" rows="3" class="w-full">{{ old('justificativa') }}</textarea><p class="text-xs text-gray-500 mt-2">Descreva por que o lançamento precisa ser corrigido. A alteração ficará no histórico com seu nome.</p><x-input-error :messages="$errors->get('justificativa')" class="mt-2" /></div>
                @endif
            </div>
            <div class="bg-gray-50 p-4 border mt-6 text-sm text-gray-600">
                <p>Responsável original: <strong>{{ $perda->exists ? $perda->usuario->name : auth()->user()->name }}</strong></p>
                @if(auth()->user()->perfil !== 'embalador')<p class="mt-2">O valor unitário e o prejuízo total são calculados automaticamente ao salvar.</p>@endif
                @if($perda->exists)<p class="mt-2">O preço histórico é mantido para a referência original. Ao trocar a referência, será utilizado o preço atual da nova referência.</p>@endif
            </div>
            <div class="flex flex-wrap items-center gap-4 mt-8 border-t pt-6">
                <button type="submit" @disabled($produtos->isEmpty() || $setores->isEmpty()) class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-3 rounded-lg disabled:opacity-50">{{ $perda->exists ? 'Salvar correção' : 'Registrar perda' }}</button>
                <a href="{{ $perda->exists ? route('perdas.show', $perda) : (auth()->user()->perfil === 'embalador' ? route('dashboard') : route('perdas.index')) }}" class="text-gray-600 hover:underline">Cancelar</a>
            </div>
        </form>
    </div>
</x-app-layout>
