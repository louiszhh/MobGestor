@php
    // Itens agrupados por area do sistema. 'perfis' limita o item a certos
    // perfis; ausente = visível para todos.
    $gruposMenu = [
        'Operação' => [
            ['rota' => 'home', 'padrao' => 'home', 'label' => 'Início', 'icone' => 'dashboard'],
            ['rota' => 'projetos.index', 'padrao' => 'projetos.*', 'label' => 'Projetos', 'icone' => 'projetos'],
            ['rota' => 'orcamentos.index', 'padrao' => 'orcamentos.*', 'label' => 'Orçamentos', 'icone' => 'orcamentos'],
        ],
        'Cadastros' => [
            ['rota' => 'clientes.index', 'padrao' => 'clientes.*', 'label' => 'Clientes', 'icone' => 'clientes'],
            ['rota' => 'funcionarios.index', 'padrao' => ['funcionarios.*', 'horas-extras.*'], 'label' => 'Funcionários', 'icone' => 'funcionarios'],
        ],
        // A tela de materiais é a própria tela de estoque desde o Sprint 1:
        // mostra estoque atual, mínimo e situação de cada item.
        'Estoque' => [
            // Entrada e saída continuam destacando "Materiais", só o histórico
            // tem item próprio em Movimentações.
            ['rota' => 'materiais.index', 'padrao' => ['materiais.index', 'materiais.create', 'materiais.edit', 'materiais.entrada.*', 'materiais.saida.*'], 'label' => 'Materiais', 'icone' => 'materiais'],
            ['rota' => 'materiais.movimentacoes.index', 'padrao' => 'materiais.movimentacoes.*', 'label' => 'Movimentações', 'icone' => 'movimentacoes'],
        ],
        'Produção' => [
            ['rota' => 'meus-projetos.index', 'padrao' => 'meus-projetos.*', 'label' => 'Meus projetos', 'icone' => 'projetos', 'perfis' => ['funcionario', 'administrador']],
            ['rota' => 'producao.index', 'padrao' => 'producao.*', 'label' => 'Produção / Checklist', 'icone' => 'producao'],
        ],
        'Gestão' => [
            ['rota' => 'relatorios.index', 'padrao' => 'relatorios.*', 'label' => 'Relatórios', 'icone' => 'relatorios'],
            ['rota' => 'configuracoes.index', 'padrao' => 'configuracoes.*', 'label' => 'Configurações', 'icone' => 'configuracoes'],
        ],
    ];

    $perfilAtual = auth()->user()?->perfil;

    // Um grupo sem nenhum item visível para o perfil atual não deve deixar
    // título e divisor órfãos na tela.
    $gruposVisiveis = collect($gruposMenu)
        ->map(fn (array $itens) => array_filter(
            $itens,
            fn (array $item) => ! isset($item['perfis']) || in_array($perfilAtual, $item['perfis'], true),
        ))
        ->filter(fn (array $itens) => $itens !== []);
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
        @foreach ($gruposVisiveis as $titulo => $itens)
            <div class="painel__menu-grupo">
                <span class="painel__menu-titulo">{{ $titulo }}</span>
                @foreach ($itens as $item)
                    @php
                        $url = \Illuminate\Support\Facades\Route::has($item['rota']) ? route($item['rota']) : '#';
                        $ativo = request()->routeIs(...(array) $item['padrao']);
                    @endphp
                    <a href="{{ $url }}" @class(['painel__menu-item', 'painel__menu-item--ativo' => $ativo])>
                        <span class="painel__menu-icone">@include('layouts.partials.icone', ['nome' => $item['icone']])</span>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>

    <div class="painel__sidebar-rodape">
        <small>MobGestor</small>
        <small class="painel__versao">versão 1.0.0</small>
    </div>
</aside>
