export default function calendarioPeriodo(inicio = '', fim = '', ano = new Date().getFullYear(), hoje = '') {
    const referencia = inicio ? new Date(inicio + 'T12:00:00') : new Date();

    return {
        hoje,
        inicioPeriodo: inicio,
        fimPeriodo: fim,
        anoEscolhido: ano,
        aberto: false,
        escolhendoFim: false,
        mesVisivel: referencia.getMonth(),
        anoVisivel: referencia.getFullYear(),

        get tituloMes() {
            return new Date(this.anoVisivel, this.mesVisivel, 1)
                .toLocaleDateString('pt-BR', { month: 'long', year: 'numeric' });
        },

        get rotuloPeriodo() {
            const formatar = data => data.split('-').reverse().join('/');
            if (!this.inicioPeriodo && !this.fimPeriodo) return 'Selecionar período';
            if (!this.inicioPeriodo) return 'Até ' + formatar(this.fimPeriodo);
            if (!this.fimPeriodo) return 'Desde ' + formatar(this.inicioPeriodo);
            return formatar(this.inicioPeriodo) + ' a ' + formatar(this.fimPeriodo);
        },

        get diasCalendario() {
            const primeiro = new Date(this.anoVisivel, this.mesVisivel, 1);
            const quantidade = new Date(this.anoVisivel, this.mesVisivel + 1, 0).getDate();
            return Array.from({ length: 42 }, (_, indice) => {
                const numero = indice - primeiro.getDay() + 1;
                if (numero < 1 || numero > quantidade) return { data: '', numero: '' };
                const data = [this.anoVisivel, String(this.mesVisivel + 1).padStart(2, '0'),
                    String(numero).padStart(2, '0')].join('-');
                return { data, numero };
            });
        },

        mudarMes(passo) {
            const proximo = new Date(this.anoVisivel, this.mesVisivel + passo, 1);
            if (proximo.getFullYear() < 2000 || proximo.getFullYear() > 2100 || (this.hoje && proximo.getFullYear() * 100 + proximo.getMonth() + 1 > Number(this.hoje.slice(0, 4)) * 100 + Number(this.hoje.slice(5, 7)))) return;
            this.mesVisivel = proximo.getMonth();
            this.anoVisivel = proximo.getFullYear();
        },

        selecionarDia(data) {
            if (!data || (this.hoje && data > this.hoje)) return;
            if (!this.escolhendoFim) {
                this.inicioPeriodo = data;
                this.fimPeriodo = data;
                this.escolhendoFim = true;
                return;
            }
            const limites = [this.inicioPeriodo, data].sort();
            this.inicioPeriodo = limites[0];
            this.fimPeriodo = limites[1];
            this.escolhendoFim = false;
            this.aberto = false;
            this.$nextTick(() => this.$refs.campoPeriodo.focus());
        },

        limparPeriodo() {
            this.inicioPeriodo = '';
            this.fimPeriodo = '';
            this.escolhendoFim = false;
        },
    };
}
