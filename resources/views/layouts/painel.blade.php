<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('titulo', 'Painel') - {{ config('app.name', 'MobGestor') }}</title>

    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Nunito" rel="stylesheet">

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
