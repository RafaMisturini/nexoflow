<x-app-layout>
<x-slot name="header">Contas gerenciais</x-slot>
<div class="max-w-7xl mx-auto space-y-6">
<div class="flex flex-wrap items-center justify-between gap-4"><div><h1 class="text-2xl font-bold">Contas gerenciais</h1><p class="text-gray-500 mt-2">Gerentes com acesso à administração do sistema.</p></div><a href="{{ route('gerentes.create') }}" class="relatorio-acao">Novo gerente</a></div>
<div class="bg-white rounded-xl overflow-x-auto"><table class="w-full text-left"><thead class="bg-gray-50"><tr><th class="px-6 py-4">Nome</th><th class="px-6 py-4">E-mail</th><th class="px-6 py-4">Situação</th></tr></thead><tbody class="divide-y">
@foreach($gerentes as $gerente)<tr><td class="px-6 py-4 font-medium">{{ $gerente->name }} @if($gerente->id === auth()->id())<span class="text-sm text-gray-500">(você)</span>@endif</td><td class="px-6 py-4">{{ $gerente->email }}</td><td class="px-6 py-4">{{ $gerente->ativo ? 'Ativo' : 'Inativo' }}</td></tr>@endforeach
</tbody></table></div>
{{ $gerentes->links() }}
</div>
</x-app-layout>
