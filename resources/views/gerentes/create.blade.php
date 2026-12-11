<x-app-layout>
<x-slot name="header">Cadastrar gerente</x-slot>
<div class="max-w-3xl mx-auto bg-white rounded-xl p-6 sm:p-8">
<h1 class="text-2xl font-bold">Novo gerente</h1><p class="text-gray-500 mt-2 mb-6">Esta conta terá acesso aos cadastros, relatórios e demais funções de gerente.</p>
@include('perdas._errors')
<form method="POST" action="{{ route('gerentes.store') }}" class="space-y-5">@csrf
<div><label for="name" class="block font-medium mb-2">Nome</label><input id="name" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name" class="w-full"></div>
<div><label for="email" class="block font-medium mb-2">E-mail de acesso</label><input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="off" class="w-full"></div>
<div class="grid grid-cols-1 sm:grid-cols-2 gap-5"><div><label for="password" class="block font-medium mb-2">Senha</label><input id="password" name="password" type="password" required minlength="8" maxlength="128" autocomplete="new-password" class="w-full"><p class="text-sm text-gray-500 mt-2">Pelo menos 8 caracteres.</p></div><div><label for="password_confirmation" class="block font-medium mb-2">Confirmar senha</label><input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" maxlength="128" autocomplete="new-password" class="w-full"></div></div>
<div class="flex flex-wrap items-center gap-4 pt-4"><button type="submit" class="relatorio-acao">Cadastrar gerente</button><a href="{{ route('gerentes.index') }}" class="relatorio-acao relatorio-acao-secundaria">Cancelar</a></div>
</form></div>
</x-app-layout>
