@php($atual = $atual ?? 1)
@php($passos = ['Dados do projeto', 'Ambientes', 'Resumo'])

<ol class="fluxo-passos">
    @foreach ($passos as $indice => $rotulo)
        @php($numero = $indice + 1)
        <li @class([
            'fluxo-passos__item',
            'fluxo-passos__item--ativo' => $numero === $atual,
            'fluxo-passos__item--concluido' => $numero < $atual,
        ])>
            <span class="fluxo-passos__numero">
                @if ($numero < $atual)
                    @include('layouts.partials.icone', ['nome' => 'check'])
                @else
                    {{ $numero }}
                @endif
            </span>
            <span class="fluxo-passos__rotulo">{{ $rotulo }}</span>
        </li>
    @endforeach
</ol>
