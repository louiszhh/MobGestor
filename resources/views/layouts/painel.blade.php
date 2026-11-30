<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('titulo', 'Painel') - {{ config('app.name', 'MobGestor') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400..700&family=JetBrains+Mono:wght@400..600&display=swap" rel="stylesheet">

    {{-- Aplica o tema antes do CSS para a pagina nao piscar clara no modo escuro.
         Escolha salva tem prioridade; sem escolha, segue o sistema. --}}
    <script>
        (function () {
            var tema = null;
            try { tema = localStorage.getItem('mg-tema'); } catch (e) {}
            if (tema !== 'light' && tema !== 'dark') {
                tema = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.setAttribute('data-bs-theme', tema);
        })();
    </script>

    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body>
    <div class="painel" id="painel">
        @include('layouts.partials.sidebar')

        <div class="painel__area">
            @include('layouts.partials.topo')

            <main class="painel__conteudo">
                @yield('conteudo')
            </main>
        </div>
    </div>

    <script>
        // Mostra/esconde a sidebar (usado no botao da barra superior e em telas menores).
        document.getElementById('painel-alterna-menu')?.addEventListener('click', function () {
            document.getElementById('painel').classList.toggle('painel--menu-alternado');
        });
    </script>

    @stack('scripts')
</body>
</html>
