@php
    $editando = $colaborador->exists;
    $titulo = $editando ? 'Editar colaborador' : 'Cadastrar colaborador';
    $acao = $editando ? route('colaboradores.update', $colaborador) : route('colaboradores.store');
@endphp
<x-app-layout>
    <x-slot name="header">{{ $titulo }}</x-slot>
    <div class="max-w-3xl mx-auto">
        <h1 class="text-2xl font-bold mb-2">{{ $editando ? $titulo : 'Novo colaborador' }}</h1>
        <p class="text-gray-500 mb-6">{{ $editando ? 'Atualize os dados, crie ou vincule uma conta e altere o perfil quando necessário.' : 'Cadastre o colaborador e, se necessário, sua conta de acesso como líder ou embalador.' }}</p>
        <form method="POST" action="{{ $acao }}" class="bg-white rounded-xl p-8">
            @if($editando)
                @method('PUT')
            @endif
            @csrf
            @if($colaborador->exists)<input type="hidden" name="versao" value="{{ old('versao', $versao) }}">@endif
            @include('desempenho._avisos')
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-8">
                <div class="sm:col-span-2"><label for="nome" class="block text-sm font-medium mb-2">Nome do colaborador</label><input id="nome" name="nome" required maxlength="150" value="{{ old('nome', $colaborador->nome) }}" class="w-full"></div>
                <div><label for="cpf" class="block text-sm font-medium mb-2">CPF</label><input id="cpf" name="cpf" required inputmode="numeric" maxlength="14" value="{{ old('cpf', $colaborador->cpf) }}" class="w-full" placeholder="000.000.000-00"></div>
                <div><label for="sigla" class="block text-sm font-medium mb-2">Sigla do colaborador</label><input id="sigla" name="sigla" required maxlength="20" value="{{ old('sigla', $colaborador->sigla) }}" class="w-full"></div>
                <div><label for="setor_id" class="block text-sm font-medium mb-2">Setor</label><select id="setor_id" name="setor_id" required class="w-full"><option value="">Selecione um setor</option>@foreach($setores as $setor)<option value="{{ $setor->id }}" @selected(old('setor_id', $colaborador->setor_id) == $setor->id)>{{ $setor->nome }}</option>@endforeach</select></div>
                <div><label for="ativo" class="block text-sm font-medium mb-2">Situação do colaborador</label><select id="ativo" name="ativo" required class="w-full"><option value="1" @selected((string) old('ativo', (int) $colaborador->ativo) === '1')>Ativo</option><option value="0" @selected((string) old('ativo', (int) $colaborador->ativo) === '0')>Inativo</option></select></div>
            </div>
            <section class="border-t pt-6" x-data="{ modo: @js(old('acesso', $colaborador->usuario_id ? 'manter' : 'sem')) }">
                <h2 class="text-xl font-semibold mb-2">Acesso ao sistema</h2>
                <p class="text-sm text-gray-500 mb-6">Defina uma conta para quem precisa entrar no NexoFlow. Líderes ativos vinculados ao setor Produção têm acesso automático à injetora.</p>
                @if($colaborador->usuario_id)
                    <input type="hidden" name="acesso" value="manter"><p class="text-sm mb-6">Conta vinculada: <strong>{{ $colaborador->usuario->email }}</strong>. Deixe a senha em branco para mantê-la.</p>
                @else
                    <label for="acesso" class="block text-sm font-medium mb-2">Conta de acesso</label><select id="acesso" name="acesso" x-model="modo" class="w-full mb-6"><option value="sem" @selected(old('acesso', 'sem') === 'sem')>Sem conta de acesso</option><option value="criar" @selected(old('acesso') === 'criar')>Criar uma nova conta</option></select>
                @endif
                <fieldset x-show="['criar', 'manter'].includes(modo)" :disabled="!['criar', 'manter'].includes(modo)" class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div class="sm:col-span-2"><label for="email_acesso" class="block text-sm font-medium mb-2">E-mail para entrar no sistema</label><input id="email_acesso" name="email_acesso" type="email" maxlength="255" :required="['criar', 'manter'].includes(modo)" value="{{ old('email_acesso', $colaborador->usuario?->email) }}" class="w-full" autocomplete="off"></div>
                    <div><label for="perfil_acesso" class="block text-sm font-medium mb-2">Perfil de acesso</label><select id="perfil_acesso" name="perfil_acesso" class="w-full"><option value="embalador" @selected(old('perfil_acesso', $colaborador->usuario?->perfil) === 'embalador')>Embalador</option><option value="lider" @selected(old('perfil_acesso', $colaborador->usuario?->perfil) === 'lider')>Líder</option></select></div>
                    <div><label for="acesso_ativo" class="block text-sm font-medium mb-2">Situação da conta</label><select id="acesso_ativo" name="acesso_ativo" class="w-full"><option value="1" @selected((string) old('acesso_ativo', (int) ($colaborador->usuario?->ativo ?? true)) === '1')>Acesso ativo</option><option value="0" @selected((string) old('acesso_ativo', (int) ($colaborador->usuario?->ativo ?? true)) === '0')>Acesso desativado</option></select></div>
                    <div><label for="password" class="block text-sm font-medium mb-2">{{ $colaborador->usuario_id ? 'Nova senha (opcional)' : 'Senha inicial' }}</label><input id="password" name="password" type="password" minlength="8" maxlength="128" :required="modo === 'criar'" autocomplete="new-password" class="w-full"><p class="text-xs text-gray-500 mt-2">Pelo menos 8 caracteres.</p></div>
                    <div><label for="password_confirmation" class="block text-sm font-medium mb-2">Confirmar senha</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="8" maxlength="128" :required="modo === 'criar'" autocomplete="new-password" class="w-full"></div>
                </fieldset>
                @if($colaborador->exists)
                    <div class="mt-6"><label for="justificativa_acesso" class="block text-sm font-medium mb-2">Justificativa da alteração de acesso</label><textarea id="justificativa_acesso" name="justificativa_acesso" minlength="10" maxlength="500" class="w-full">{{ old('justificativa_acesso') }}</textarea><p class="text-xs text-gray-500 mt-2">Obrigatória ao alterar perfil, e-mail, senha, situação de acesso ou setor.</p></div>
                @endif
            </section>
            <div class="flex flex-wrap justify-end items-center gap-4 mt-8 border-t pt-6"><a href="{{ route('colaboradores.index') }}" class="text-gray-600 hover:underline">Cancelar</a><button class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-3 rounded-lg font-medium">{{ $colaborador->exists ? 'Salvar alterações' : 'Salvar colaborador' }}</button></div>
        </form>
    @if($editando)
<h2 class="text-xl font-semibold mt-8 mb-4">Histórico do cadastro e acesso</h2>
@forelse($historicos as $evento)<article class="bg-white rounded-xl p-6 mb-4"><h3 class="font-semibold">{{ $evento->created_at->copy()->timezone('America/Sao_Paulo')->format('d/m/Y H:i:s') }} — {{ $evento->usuario->name }}</h3><p class="mt-2">{{ $evento->justificativa }}</p><div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">@foreach(['Antes' => $evento->antes, 'Depois' => $evento->depois] as $rotulo => $dados)<div><h4 class="font-medium mb-2">{{ $rotulo }}</h4>@if($dados)<p class="text-sm">{{ $dados['nome'] }} / {{ $dados['ativo'] ? 'Ativo' : 'Inativo' }}</p>@if($dados['conta'])<p class="text-sm mt-2">{{ $dados['conta']['email'] }} / {{ $dados['conta']['perfil'] === 'lider' ? 'Líder' : 'Embalador' }} / {{ $dados['conta']['ativo'] ? 'Acesso ativo' : 'Acesso desativado' }}</p>@else<p class="text-sm text-gray-500 mt-2">Sem conta vinculada.</p>@endif @if($dados['senha_definida_ou_alterada'] ?? false)<p class="text-xs text-gray-500 mt-2">Senha definida ou alterada. O conteúdo não é registrado no histórico.</p>@endif @else<p class="text-sm text-gray-500">Cadastro inicial.</p>@endif</div>@endforeach</div></article>@empty<p class="text-gray-500">Nenhuma alteração registrada nesta funcionalidade.</p>@endforelse
    @endif
    </div>
</x-app-layout>
