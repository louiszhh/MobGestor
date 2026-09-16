@php
    $editavel = $editavel ?? false;
    $colunas = $editavel ? 6 : 5;

    // Um bloco por ambiente, na ordem em que os ambientes foram cadastrados, e
    // os materiais sem ambiente num bloco "Geral" no fim.
    $porAmbiente = $projeto->materiais->groupBy(fn ($material) => $material->pivot->ambiente_id ?? 0);

    $blocos = $projeto->ambientes
        ->filter(fn ($ambiente) => $porAmbiente->has($ambiente->id))
        ->map(fn ($ambiente) => ['nome' => $ambiente->nome, 'materiais' => $porAmbiente[$ambiente->id]])
        ->values();

    if ($porAmbiente->has(0)) {
        $blocos->push(['nome' => 'Geral', 'materiais' => $porAmbiente[0]]);
    }
@endphp

{{-- Listagem de materiais vinculados ao projeto (RF22), agrupada pelo ambiente
     de cada vínculo (RF20). Reaproveitada em modo leitura na tela do
     funcionário (RF29). --}}
<div class="cartao mt-3">
    <div class="table-responsive">
        <table class="tabela">
            <thead>
                <tr>
                    <th>Material</th>
                    <th>Categoria</th>
                    <th>Qtd. prevista</th>
                    <th>Reservado</th>
                    <th>Custo previsto</th>
                    @if ($editavel)
                        <th class="text-end">Ações</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($blocos as $bloco)
                    <tr class="tabela__grupo">
                        <td colspan="{{ $colunas }}">{{ $bloco['nome'] }}</td>
                    </tr>
                    @foreach ($bloco['materiais'] as $material)
                        @php
                            $prevista = (float) $material->pivot->quantidade_prevista;
                            $reservada = (float) $material->pivot->quantidade_reservada;
                            $custo = $prevista * (float) $material->custo_unitario;
                        @endphp
                        <tr>
                            <td>
                                <span class="tabela__material">
                                    <span class="icone-miniatura">@include('layouts.partials.icone', ['nome' => 'materiais'])</span>
                                    {{ $material->nome }}
                                </span>
                            </td>
                            <td>{{ $material->categoria }}</td>
                            <td>{{ $prevista + 0 }} {{ $material->unidade }}</td>
                            <td>{{ $reservada + 0 }} {{ $material->unidade }}</td>
                            <td>R$ {{ number_format($custo, 2, ',', '.') }}</td>
                            @if ($editavel)
                                <td>
                                    <span class="tabela-acoes">
                                        <form method="POST" action="{{ route('projetos.materiais.destroy', [$projeto, $material->pivot->id]) }}"
                                              onsubmit="return confirm('Desvincular {{ $material->nome }} do projeto?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" aria-label="Desvincular material">
                                                @include('layouts.partials.icone', ['nome' => 'lixeira'])
                                            </button>
                                        </form>
                                    </span>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                @empty
                    <tr><td colspan="{{ $colunas }}" class="tabela-vazia">Nenhum material vinculado ainda.</td></tr>
                @endforelse
            </tbody>
            @if ($projeto->materiais->isNotEmpty())
                <tfoot>
                    <tr>
                        <td colspan="4" class="text-end fw-bold">Custo previsto de materiais</td>
                        <td @class(['fw-bold']) colspan="{{ $editavel ? 2 : 1 }}">
                            R$ {{ number_format($projeto->custoMateriais(), 2, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
