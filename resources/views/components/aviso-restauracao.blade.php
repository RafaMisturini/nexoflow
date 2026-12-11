@props(['tipo'])
@php($idRestaurar = session($tipo === 'produtos' ? 'restaurar_produto' : 'restaurar_colaborador'))
@if($idRestaurar)
<div class="bg-blue-50 border border-blue-200 rounded-xl p-5 mb-5">
<p class="font-medium">{{ $tipo === 'produtos' ? 'Esta referência pertence a um produto excluído.' : 'Este CPF pertence a um colaborador excluído.' }}</p>
<p class="text-sm mt-2">Restaure o cadastro para continuar utilizando o mesmo histórico.</p>
<form action="{{ route($tipo.'.restaurar', $idRestaurar) }}" method="POST" class="mt-3" data-confirm="{{ $tipo === 'produtos' ? 'Restaurar este produto com o mesmo histórico?' : 'Restaurar este colaborador? O acesso continuará bloqueado.' }}" onsubmit="return confirm(this.dataset.confirm)">@csrf<button class="bg-blue-600 text-white px-4 py-2 rounded-lg">Restaurar cadastro</button></form>
</div>
@endif
