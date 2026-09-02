<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('titulo', 'Acesso') - {{ config('app.name', 'MobGestor') }}</title>

    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Nunito" rel="stylesheet">

    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body>
    <div class="acesso">
        <div class="acesso__cartao">
            <div class="acesso__marca">
                <span class="acesso__marca-icone">@include('layouts.partials.icone', ['nome' => 'materiais'])</span>
                <span class="acesso__marca-texto">
                    <strong>MobGestor</strong>
                    <small>Gestão para marcenarias</small>
                </span>
            </div>

            @yield('conteudo')
        </div>
    </div>
</body>
</html>
