@props(['registro', 'tipo'])
@if(auth()->user()?->ativo && auth()->user()?->perfil === 'gerente')
<div class="flex flex-wrap justify-end items-center gap-3">
@if($registro->trashed())
<form action="{{ route($tipo.'.restaurar', $registro->id) }}" method="POST" data-confirm="{{ $tipo === 'colaboradores' ? 'Restaurar este colaborador e seu histórico? O acesso ao sistema continuará bloqueado.' : 'Restaurar este produto com o mesmo histórico?' }}" onsubmit="return confirm(this.dataset.confirm)">@csrf<button class="text-blue-700 hover:underline" type="submit">Restaurar</button></form>
@else
<a class="text-blue-700 hover:underline" href="{{ route($tipo.'.edit', $registro) }}">Editar</a>
@if($registro->ativo)
<form action="{{ route($tipo.'.destroy', $registro) }}" method="POST" data-confirm="Inativar este cadastro? Ele continuará na lista, mas não estará disponível para novos lançamentos." onsubmit="return confirm(this.dataset.confirm)">@csrf @method('DELETE')<button type="submit" class="text-gray-600 hover:underline">Inativar</button></form>
@endif
@php($historico = $tipo === 'colaboradores' ? ! $registro->podeExcluir() : $registro->temHistorico())
<form action="{{ route($tipo.'.excluir', $registro) }}" method="POST" data-confirm="{{ $historico ? 'Este cadastro possui dados vinculados, que serão preservados nos históricos e relatórios. Deseja excluir mesmo assim?' : 'Deseja realmente excluir este cadastro?' }}" onsubmit="return confirm(this.dataset.confirm)">@csrf @method('DELETE')<button type="submit" class="text-red-700 hover:underline">Excluir</button></form>
@endif
</div>
@endif
