                <div class="relative col-span-2 lg:col-span-2" @click.outside="aberto = false" @keydown.escape.prevent="aberto = false; $refs.campoPeriodo.focus()">
                    <label id="rotulo_periodo" class="block text-sm font-medium mb-2">Período</label>
                    <input type="hidden" name="inicio" :value="inicioPeriodo">
                    <input type="hidden" name="fim" :value="fimPeriodo">
                    <button type="button" x-ref="campoPeriodo" aria-labelledby="rotulo_periodo texto_periodo" aria-controls="calendario_periodo" :aria-expanded="aberto"
                        class="injetora-acao w-full justify-between gap-2" @click="aberto = !aberto">
                        <span id="texto_periodo" x-text="rotuloPeriodo">Selecionar período</span>
                        <span aria-hidden="true">▾</span>
                    </button>
                    <div id="calendario_periodo" x-show="aberto" style="display: none" class="absolute right-0 z-20 w-full bg-white border rounded-lg shadow-lg p-3 mt-2" aria-label="Calendário do período">
                        <div class="flex justify-between items-center gap-2 mb-3">
                            <button type="button" class="injetora-icone" @click="mudarMes(-1)" aria-label="Mês anterior">‹</button>
                            <strong class="text-sm capitalize" x-text="tituloMes"></strong>
                            <button type="button" class="injetora-icone" @click="mudarMes(1)" :disabled="anoVisivel * 100 + mesVisivel + 1 >= Number(hoje.slice(0, 4)) * 100 + Number(hoje.slice(5, 7))" aria-label="Próximo mês">›</button>
                        </div>
                        <p class="text-xs text-gray-600 mb-2" role="status" x-text="escolhendoFim ? 'Selecione o último dia.' : 'Selecione o primeiro dia.'"></p>
                        <div class="grid grid-cols-7 text-center text-xs text-gray-500 mb-1" aria-hidden="true">
                            @foreach(['D', 'S', 'T', 'Q', 'Q', 'S', 'S'] as $diaSemana)<span>{{ $diaSemana }}</span>@endforeach
                        </div>
                        <div class="grid grid-cols-7 gap-1">
                            <template x-for="(dia, indice) in diasCalendario" :key="indice">
                                <button type="button" class="h-10 rounded text-sm touch-manipulation disabled:opacity-30 disabled:cursor-not-allowed"
                                    :class="dia.data && (dia.data === inicioPeriodo || dia.data === fimPeriodo) ? 'bg-blue-600 text-white font-semibold' : (dia.data && dia.data > inicioPeriodo && dia.data < fimPeriodo ? 'bg-gray-100 text-blue-600' : 'hover:bg-gray-100')"
                                    :disabled="!dia.data || dia.data > hoje" :aria-label="dia.data ? dia.data.split('-').reverse().join('/') : 'Sem dia'"
                                    :aria-pressed="!!dia.data && dia.data >= inicioPeriodo && dia.data <= fimPeriodo"
                                    @click="selecionarDia(dia.data)" x-text="dia.numero"></button>
                            </template>
                        </div>
                        <div class="flex justify-between gap-2 border-t mt-3 pt-3">
                            <button type="button" class="text-sm text-gray-600 px-2 py-2" @click="limparPeriodo()">Limpar</button>
                            <button type="button" class="injetora-acao" @click="aberto = false; $refs.campoPeriodo.focus()">Concluir</button>
                        </div>
                    </div>
                </div>
