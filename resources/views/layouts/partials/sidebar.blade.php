@php
    // 'perfis' limita o item a certos perfis; ausente = visível para todos.
    $itensMenu = [
        ['rota' => 'home', 'padrao' => 'home', 'label' => 'Dashboard', 'icone' => 'dashboard'],
        ['rota' => 'projetos.index', 'padrao' => 'projetos.*', 'label' => 'Projetos', 'icone' => 'projetos'],
        ['rota' => 'orcamentos.index', 'padrao' => 'orcamentos.*', 'label' => 'Orçamentos', 'icone' => 'orcamentos'],
        ['rota' => 'clientes.index', 'padrao' => 'clientes.*', 'label' => 'Clientes', 'icone' => 'clientes'],
        ['rota' => 'materiais.index', 'padrao' => 'materiais.*', 'label' => 'Materiais', 'icone' => 'materiais'],
        ['rota' => 'estoque.index', 'padrao' => 'estoque.*', 'label' => 'Estoque', 'icone' => 'estoque'],
        ['rota' => 'funcionarios.index', 'padrao' => ['funcionarios.*', 'horas-extras.*'], 'label' => 'Funcionários', 'icone' => 'funcionarios'],
        ['rota' => 'meus-projetos.index', 'padrao' => 'meus-projetos.*', 'label' => 'Meus projetos', 'icone' => 'projetos', 'perfis' => ['funcionario', 'administrador']],
        ['rota' => 'producao.index', 'padrao' => 'producao.*', 'label' => 'Produção / Checklist', 'icone' => 'producao'],
        ['rota' => 'relatorios.index', 'padrao' => 'relatorios.*', 'label' => 'Relatórios', 'icone' => 'relatorios'],
        ['rota' => 'configuracoes.index', 'padrao' => 'configuracoes.*', 'label' => 'Configurações', 'icone' => 'configuracoes'],
    ];

    $perfilAtual = auth()->user()?->perfil;
@endphp
<aside class="painel__sidebar">
    <div class="painel__marca">
        <span class="painel__marca-icone">@include('layouts.partials.icone', ['nome' => 'materiais'])</span>
        <span class="painel__marca-texto">
            <strong>MobGestor</strong>
            <small>Marcenaria</small>
        </span>
    </div>

    <nav class="painel__menu">
        @foreach ($itensMenu as $item)
            @continue(isset($item['perfis']) && ! in_array($perfilAtual, $item['perfis'], true))
            @php
                $url = \Illuminate\Support\Facades\Route::has($item['rota']) ? route($item['rota']) : '#';
                $ativo = request()->routeIs(...(array) $item['padrao']);
            @endphp
            <a href="{{ $url }}" @class(['painel__menu-item', 'painel__menu-item--ativo' => $ativo])>
                <span class="painel__menu-icone">@include('layouts.partials.icone', ['nome' => $item['icone']])</span>
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="painel__sidebar-rodape">
        <small>MobGestor</small>
        <small class="painel__versao">versão 1.0.0</small>
    </div>
</aside>
