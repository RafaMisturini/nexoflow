@props(['registro', 'rota', 'tipo'])
@if(auth()->user()?->ativo && auth()->user()?->perfil === 'gerente')
    <form action="{{ route($rota, $registro) }}" method="POST"
        onsubmit="return confirm('Excluir definitivamente este lançamento? Esta ação não poderá ser desfeita.')">
        @csrf
        @method('DELETE')
        <input type="hidden" name="versao" value="{{ app(\App\Services\DesempenhoService::class)->versao($registro, $tipo) }}">
        <button type="submit" class="text-sm text-red-700 hover:underline px-2 py-2">Excluir</button>
    </form>
@endif
