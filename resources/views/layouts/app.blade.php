<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#202321">
    <title>NexoFlow</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="industrial-theme font-sans antialiased">
    <div class="min-h-screen md:flex">
        <aside class="industrial-sidebar w-full md:w-64 md:min-h-screen">
            <a href="{{ route('dashboard') }}" class="industrial-brand">
                <span class="industrial-mark" aria-hidden="true">N</span>
                <span><strong>NexoFlow</strong><small>Gest├úo de produ├º├úo</small></span>
            </a>
            <nav class="industrial-nav" aria-label="Menu principal">
                <a href="{{ route('dashboard') }}" @class(['industrial-nav-link', 'is-active' => request()->routeIs('dashboard')]) @if(request()->routeIs('dashboard')) aria-current="page" @endif>Dashboard</a>
                <p class="industrial-nav-label">Opera├º├Áes</p>
                @if (Auth::user()->perfil === 'gerente' && Auth::user()->ativo)
                    <p class="industrial-nav-label">Cadastros</p>
                    @foreach (['colaboradores' => 'Colaboradores', 'produtos' => 'Produtos', 'setores' => 'Setores'] as $recurso => $rotulo)
                        <a href="{{ route($recurso . '.index') }}" @class(['industrial-nav-link', 'is-active' => request()->routeIs($recurso . '.*')]) @if(request()->routeIs($recurso . '.*')) aria-current="page" @endif>{{ $rotulo }}</a>
                    @endforeach
                @endif
            </nav>
            <div class="industrial-sidebar-footer">NEXOFLOW / CONTROLE OPERACIONAL</div>
        </aside>
        <div class="flex-1 min-w-0">
            <header class="industrial-header">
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
