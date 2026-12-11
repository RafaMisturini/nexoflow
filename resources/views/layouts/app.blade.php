<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#202321">
    <title>NexoFlow</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="industrial-theme font-sans antialiased">
    <x-notificacoes />
    <div class="min-h-screen md:flex">
        <aside class="industrial-sidebar w-full md:w-64 md:min-h-screen" x-data="{ menuAberto: false }" :class="{ 'is-menu-open': menuAberto }" @click.outside="menuAberto = false" @keydown.escape="if (menuAberto) { menuAberto = false; $refs.botaoMenu.focus() }">
            <div class="industrial-sidebar-top">
            <a href="{{ route('dashboard') }}" class="industrial-brand">
                <span class="industrial-mark" aria-hidden="true">N</span>
                <span><strong>NexoFlow</strong><small>Gestão de produção</small></span>
            </a>
            <button type="button" class="industrial-menu-toggle" x-ref="botaoMenu" @click="menuAberto = !menuAberto" aria-controls="menu-principal" aria-expanded="false" :aria-expanded="menuAberto.toString()" :aria-label="menuAberto ? 'Fechar menu principal' : 'Abrir menu principal'">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" /></svg>
                <span x-text="menuAberto ? 'Fechar' : 'Menu'">Menu</span>
            </button>
            </div>
            <nav id="menu-principal" class="industrial-nav" aria-label="Menu principal" @click="if ($event.target.closest('a')) menuAberto = false">
                <a href="{{ route('dashboard') }}" @class(['industrial-nav-link', 'is-active' => request()->routeIs('dashboard')]) @if(request()->routeIs('dashboard')) aria-current="page" @endif>Painel inicial</a>
                <p class="industrial-nav-label">Operações</p>
                @if(Auth::user()->podeRegistrarInjetora())
                    <a href="{{ route(auth()->user()->perfil === 'lider' ? 'injetora.create' : 'injetora.index') }}" @class(['industrial-nav-link', 'is-active' => request()->routeIs('injetora.*')]) @if(request()->routeIs('injetora.*')) aria-current="page" @endif>Produção da injetora</a>
                @endif
                @can('viewAny', \App\Models\Producao::class)
                    <a href="{{ route('producoes.index') }}" @class(['industrial-nav-link', 'is-active' => request()->routeIs('producoes.*')]) @if(request()->routeIs('producoes.*')) aria-current="page" @endif>Produção do acabamento</a>
                @endcan
                @can('create', \App\Models\Perda::class)
                    <a href="{{ route(auth()->user()->perfil === 'gerente' ? 'perdas.index' : 'perdas.create') }}" @class(['industrial-nav-link', 'is-active' => request()->routeIs('perdas.*')]) @if(request()->routeIs('perdas.*')) aria-current="page" @endif>Perdas</a>
                @endcan
                @if (Auth::user()->perfil === 'gerente' && Auth::user()->ativo)
                    <p class="industrial-nav-label">Cadastros</p>
                    @foreach (['colaboradores' => 'Colaboradores', 'produtos' => 'Produtos', 'setores' => 'Setores', 'gerentes' => 'Contas gerenciais'] as $recurso => $rotulo)
                        <a href="{{ route($recurso . '.index') }}" @class(['industrial-nav-link', 'is-active' => request()->routeIs($recurso . '.*')]) @if(request()->routeIs($recurso . '.*')) aria-current="page" @endif>{{ $rotulo }}</a>
                    @endforeach
                @endif
                @if(auth()->user()->can('gerenciar-desempenho') || auth()->user()->can('consultar-relatorios'))
                <p class="industrial-nav-label">Gestão</p>
                @endif
                @can('gerenciar-desempenho')
                    @foreach(['metas' => 'Metas e prêmios', 'ranking' => 'Ranking mensal'] as $recurso => $rotulo)
                        <a href="{{ route($recurso.'.index') }}" @class(['industrial-nav-link', 'is-active' => request()->routeIs($recurso.'.*') || ($recurso === 'metas' && request()->routeIs('premiacao.*', 'avaliacoes.*', 'criterios.*'))])>{{ $rotulo }}</a>
                    @endforeach
                @endcan
                @can('consultar-relatorios')
                    <a href="{{ route('relatorios.index') }}" @class(['industrial-nav-link', 'is-active' => request()->routeIs('relatorios.*')])>Relatórios</a>
                @endcan
            </nav>
            <div class="industrial-sidebar-footer">NEXOFLOW / CONTROLE OPERACIONAL</div>
        </aside>
        <div class="flex-1 min-w-0">
            <header class="industrial-header {{ request()->routeIs('injetora.create') ? 'injetora-cabecalho' : '' }}">
                <div class="font-semibold text-gray-800">{{ $header ?? 'NexoFlow' }}</div>
                <div class="flex items-center gap-4">
                    <span class="text-sm text-gray-600">{{ Auth::user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="industrial-logout">Sair</button>
                    </form>
                </div>
            </header>
            <main class="industrial-main">{{ $slot }}</main>
        </div>
    </div>
</body>
</html>
