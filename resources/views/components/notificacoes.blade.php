@php
    $avisos = [];
    foreach (['success' => ['sucesso', 'Ação concluída'], 'error' => ['erro', 'Não foi possível concluir'], 'warning' => ['atencao', 'Atenção']] as $chave => [$tipo, $titulo]) {
        if ($chave === 'success' && session('acao') === 'exclusao') {
            $tipo = 'exclusao';
            $titulo = 'Excluído com sucesso';
        }
        if (session($chave)) $avisos[] = ['tipo' => $tipo, 'titulo' => $titulo, 'mensagem' => session($chave)];
    }
    $mensagemPerfil = match (session('status')) {
        'profile-updated' => 'Dados da conta atualizados com sucesso.',
        'password-updated' => 'Senha atualizada com sucesso.',
        default => null,
    };
    if ($mensagemPerfil) $avisos[] = ['tipo' => 'sucesso', 'titulo' => 'Alterações salvas', 'mensagem' => $mensagemPerfil];
    if ($errors->any()) $avisos[] = ['tipo' => 'erro', 'titulo' => 'Revise os dados informados', 'mensagem' => $errors->first()];
@endphp
@if($avisos)
<div class="notificacoes" aria-label="Avisos do sistema">
    @foreach($avisos as $aviso)
        <section class="notificacao notificacao--{{ $aviso['tipo'] }}" x-data="{
                visivel: true,
                temporizador: null,
                init() {
                    @if(in_array($aviso['tipo'], ['sucesso', 'exclusao'], true))
                        this.temporizador = setTimeout(() => this.visivel = false, 7000);
                    @endif
                },
                destroy() { clearTimeout(this.temporizador); }
            }" x-show="visivel" x-transition.opacity.duration.150ms
            role="{{ $aviso['tipo'] === 'erro' ? 'alert' : 'status' }}" aria-atomic="true">
            <span class="notificacao-icone" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    @if($aviso['tipo'] === 'sucesso')
                        <path d="m6 12 4 4 8-8" />
                    @elseif($aviso['tipo'] === 'exclusao')
                        <path d="M3 6h18M9 6V4h6v2M5 6l1 14h12l1-14M10 10v6m4-6v6" />
                    @else
                        <path d="M12 7v6m0 4h.01" /><circle cx="12" cy="12" r="10" />
                    @endif
                </svg>
            </span>
            <div class="notificacao-conteudo"><strong>{{ $aviso['titulo'] }}</strong><p>{{ $aviso['mensagem'] }}</p></div>
            <button type="button" class="notificacao-fechar" @click="visivel = false" aria-label="Fechar aviso">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M6 18 18 6" /></svg>
            </button>
        </section>
    @endforeach
</div>
@endif
