@extends('layouts.painel')

@section('titulo', 'Dashboard')

@section('conteudo')
    <h1 class="h3 mb-1">Dashboard</h1>
    <p class="text-muted">Bem-vindo ao MobGestor.</p>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="alert alert-info mt-3 mb-0">
        Layout base ativo. As telas dos módulos serão construídas nas próximas sprints.
    </div>
@endsection
