<header class="painel__topo">
    <button type="button" class="painel__botao-menu" id="painel-alterna-menu" aria-label="Alternar menu">
        @include('layouts.partials.icone', ['nome' => 'menu'])
    </button>

    <form class="painel__busca" role="search" action="#" onsubmit="return false;">
        <span class="painel__busca-icone">@include('layouts.partials.icone', ['nome' => 'busca'])</span>
        <input type="search" class="painel__busca-campo" placeholder="Buscar no sistema..." aria-label="Buscar no sistema">
    </form>

    <div class="painel__topo-acoes">
        {{-- Mostra a lua no tema claro e o sol no escuro (ver resources/js/tema.js). --}}
        <button type="button" class="painel__icone-acao" id="alterna-tema" aria-label="Alternar tema claro/escuro" title="Alternar tema">
            <span class="tema-icone-lua">@include('layouts.partials.icone', ['nome' => 'lua'])</span>
            <span class="tema-icone-sol">@include('layouts.partials.icone', ['nome' => 'sol'])</span>
        </button>
        <button type="button" class="painel__icone-acao" aria-label="Notificações">
            @include('layouts.partials.icone', ['nome' => 'sino'])
        </button>
        <button type="button" class="painel__icone-acao" aria-label="Ajuda">
            @include('layouts.partials.icone', ['nome' => 'ajuda'])
        </button>

        <div class="dropdown">
            <button class="painel__usuario" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="painel__usuario-avatar">
                    {{ strtoupper(mb_substr(auth()->user()->name ?? '?', 0, 1)) }}
                </span>
                <span class="painel__usuario-info">
                    <strong>{{ auth()->user()->name ?? 'Visitante' }}</strong>
                    <small>{{ ucfirst(auth()->user()->perfil ?? '') }}</small>
                </span>
                @include('layouts.partials.icone', ['nome' => 'seta-baixo'])
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="#">Meu perfil</a></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a class="dropdown-item" href="{{ route('logout') }}"
                       onclick="event.preventDefault(); document.getElementById('form-logout').submit();">
                        Sair
                    </a>
                </li>
            </ul>
            <form id="form-logout" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
        </div>
    </div>
</header>
