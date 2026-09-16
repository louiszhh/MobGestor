@php
    // Valor negativo sai como -R$ 1.600,00, não R$ -1.600,00.
    $moeda = fn (float $valor) => ($valor < 0 ? '-' : '').'R$ '.number_format(abs($valor), 2, ',', '.');
    $numero = fn (float $valor) => rtrim(rtrim(number_format($valor, 3, ',', '.'), '0'), ',');
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Relatório do projeto {{ $projeto->nome }}</title>
    {{-- Folha isolada do painel: carrega só a fonte, sem o CSS da aplicação,
         que traria sidebar, grade e componentes que não existem aqui. --}}
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=poppins:400,500,600">
    <style>
        :root {
            --tinta: #1e293b;
            --tinta-fraca: #64748b;
            --borda: #cbd5e1;
            --fundo-suave: #f1f5f9;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 32px;
            background: #f8fafc;
            color: var(--tinta);
            font-family: 'Poppins', sans-serif;
            font-size: 12px;
            line-height: 1.5;
        }

        .folha {
            max-width: 820px;
            margin: 0 auto;
            padding: 40px;
            background: #fff;
            border: 1px solid var(--borda);
            border-radius: 8px;
        }

        .acoes {
            max-width: 820px;
            margin: 0 auto 16px;
            display: flex;
            gap: 8px;
        }

        .acoes button,
        .acoes a {
            padding: 8px 16px;
            border: 1px solid var(--borda);
            border-radius: 6px;
            background: #fff;
            color: var(--tinta);
            font-family: inherit;
            font-size: 12px;
            text-decoration: none;
            cursor: pointer;
        }

        .acoes button {
            background: #2563eb;
            border-color: #2563eb;
            color: #fff;
        }

        .cabecalho {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 24px;
            padding-bottom: 16px;
            margin-bottom: 20px;
            border-bottom: 2px solid var(--tinta);
        }

        .cabecalho__marca {
            font-size: 18px;
            font-weight: 600;
        }

        .cabecalho__marca small {
            display: block;
            color: var(--tinta-fraca);
            font-size: 11px;
            font-weight: 400;
        }

        .cabecalho__emissao {
            text-align: right;
            color: var(--tinta-fraca);
            font-size: 11px;
        }

        h1 {
            margin: 0 0 4px;
            font-size: 16px;
            font-weight: 600;
        }

        h2 {
            margin: 24px 0 8px;
            padding-bottom: 4px;
            border-bottom: 1px solid var(--borda);
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .dados {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px 24px;
            margin: 0;
        }

        .dados dt {
            color: var(--tinta-fraca);
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .dados dd {
            margin: 0;
            font-weight: 500;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 7px 8px;
            border-bottom: 1px solid var(--borda);
            text-align: left;
        }

        th {
            background: var(--fundo-suave);
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        tbody tr:nth-child(even) { background: #f8fafc; }

        /* Cabecalho do bloco de ambiente dentro da tabela de materiais. */
        .grupo td {
            background: var(--fundo-suave);
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .numerico { text-align: right; }

        tfoot td {
            border-top: 2px solid var(--tinta);
            border-bottom: 0;
            font-weight: 600;
        }

        .lista-simples {
            margin: 0;
            padding-left: 18px;
        }

        .vazio {
            margin: 0;
            padding: 10px 0;
            color: var(--tinta-fraca);
        }

        .resumo {
            margin-top: 12px;
            padding: 18px 20px;
            background: var(--fundo-suave);
            border: 1px solid var(--borda);
            border-left: 4px solid #2563eb;
            border-radius: 6px;
        }

        .resumo__linha {
            display: flex;
            justify-content: space-between;
            gap: 24px;
            padding: 7px 0;
        }

        .resumo__linha + .resumo__linha { border-top: 1px solid var(--borda); }

        .resumo__linha--destaque {
            margin-top: 4px;
            padding-top: 12px;
            border-top: 2px solid var(--tinta);
            font-size: 15px;
            font-weight: 600;
        }

        .resumo__rotulo { color: var(--tinta-fraca); }
        .resumo__linha--destaque .resumo__rotulo { color: var(--tinta); }
        .resumo__valor { font-weight: 500; }
        .resumo__linha--destaque .resumo__valor { font-weight: 600; }

        .prejuizo { color: #b91c1c; }

        .aviso-prejuizo {
            margin: 10px 0 0;
            padding: 8px 12px;
            background: #fee2e2;
            border-radius: 6px;
            color: #b91c1c;
            font-weight: 500;
        }

        .indefinido { color: var(--tinta-fraca); font-weight: 400; }

        .rodape {
            margin-top: 28px;
            padding-top: 12px;
            border-top: 1px solid var(--borda);
            color: var(--tinta-fraca);
            font-size: 10px;
            text-align: center;
        }

        @media print {
            @page { margin: 14mm; }

            /* Botões e fundo de tela não vão para o papel. */
            body { padding: 0; background: #fff; font-size: 11px; }
            .acoes { display: none; }
            .folha { max-width: none; margin: 0; padding: 0; border: 0; border-radius: 0; }

            /* Nenhuma linha de tabela nem bloco do resumo pode ser cortado ao
               virar a página, e o cabeçalho da tabela repete em cada folha. */
            table { page-break-inside: auto; }
            thead { display: table-header-group; }
            /* Sem isto o navegador repete o tfoot em toda folha e a linha de
               total aparece de novo no meio do relatorio. */
            tfoot { display: table-row-group; }
            tr, .resumo, .aviso-prejuizo { page-break-inside: avoid; }
            /* Nome do ambiente nunca fica sozinho no pé da folha. */
            h2, .grupo { page-break-after: avoid; }
            tbody tr:nth-child(even) { background: transparent; }
            th, .grupo td, .resumo { background: #f1f5f9 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="acoes">
        <button type="button" onclick="window.print()">Imprimir</button>
        <a href="{{ route('projetos.show', $projeto) }}">Voltar ao projeto</a>
    </div>

    <div class="folha">
        <header class="cabecalho">
            <div class="cabecalho__marca">
                MobGestor
                <small>Marcenaria</small>
            </div>
            <div class="cabecalho__emissao">
                Relatório do projeto<br>
                Emitido em {{ $emitidoEm->format('d/m/Y \à\s H:i') }}
            </div>
        </header>

        <h1>{{ $projeto->nome }}</h1>

        <h2>Dados do projeto</h2>
        <dl class="dados">
            <div>
                <dt>Cliente</dt>
                <dd>{{ $projeto->cliente->nome }}</dd>
            </div>
            <div>
                <dt>Tipo de imóvel</dt>
                <dd>{{ $projeto->tipo_imovel }}</dd>
            </div>
            <div>
                <dt>Situação</dt>
                <dd>{{ $projeto->rotuloStatus() }}</dd>
            </div>
            <div>
                <dt>Início</dt>
                <dd>{{ $projeto->data_inicio?->format('d/m/Y') ?? 'Não informado' }}</dd>
            </div>
            <div>
                <dt>Previsão de entrega</dt>
                <dd>{{ $projeto->previsao_entrega?->format('d/m/Y') ?? 'Não informada' }}</dd>
            </div>
            <div>
                <dt>Ambientes</dt>
                <dd>{{ $projeto->ambientes->count() }}</dd>
            </div>
        </dl>

        <h2>Ambientes</h2>
        @if ($projeto->ambientes->isEmpty())
            <p class="vazio">Nenhum ambiente cadastrado.</p>
        @else
            <ul class="lista-simples">
                @foreach ($projeto->ambientes as $ambiente)
                    <li>{{ $ambiente->nome }}</li>
                @endforeach
            </ul>
        @endif

        <h2>Materiais</h2>
        @if ($projeto->materiais->isEmpty())
            <p class="vazio">Nenhum material vinculado ao projeto.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Material</th>
                        <th>Categoria</th>
                        <th class="numerico">Qtd. prevista</th>
                        <th>Unidade</th>
                        <th class="numerico">Custo unitário</th>
                        <th class="numerico">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($projeto->materiaisPorAmbiente() as $bloco)
                        <tr class="grupo">
                            <td colspan="6">{{ $bloco['nome'] }}</td>
                        </tr>
                        @foreach ($bloco['materiais'] as $material)
                            @php
                                $prevista = (float) $material->pivot->quantidade_prevista;
                                $subtotal = $prevista * (float) $material->custo_unitario;
                            @endphp
                            <tr>
                                <td>{{ $material->nome }}</td>
                                <td>{{ $material->categoria }}</td>
                                <td class="numerico">{{ $numero($prevista) }}</td>
                                <td>{{ $material->unidade }}</td>
                                <td class="numerico">{{ $moeda((float) $material->custo_unitario) }}</td>
                                <td class="numerico">{{ $moeda($subtotal) }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5">Total de materiais</td>
                        <td class="numerico">{{ $moeda($custos['materiais']) }}</td>
                    </tr>
                </tfoot>
            </table>
        @endif

        <h2>Mão de obra</h2>
        <dl class="dados">
            <div>
                <dt>Horas trabalhadas</dt>
                <dd>{{ $numero($totalHoras) }} h</dd>
            </div>
            <div>
                <dt>Custo de mão de obra</dt>
                <dd>{{ $moeda($custos['mao_de_obra']) }}</dd>
            </div>
        </dl>

        <h2>Despesas</h2>
        @if ($projeto->despesas->isEmpty())
            <p class="vazio">Nenhuma despesa registrada.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Tipo</th>
                        <th>Descrição</th>
                        <th class="numerico">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($projeto->despesas as $despesa)
                        <tr>
                            <td>{{ $despesa->rotuloTipo() }}</td>
                            <td>{{ $despesa->descricao ?: '-' }}</td>
                            <td class="numerico">{{ $moeda((float) $despesa->valor) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2">Total de despesas</td>
                        <td class="numerico">{{ $moeda($custos['despesas']) }}</td>
                    </tr>
                </tfoot>
            </table>
        @endif
        <dl class="dados">
            <div>
                <dt>Total de deslocamento</dt>
                <dd>{{ $moeda($custos['deslocamento']) }}</dd>
            </div>
        </dl>

        <h2>Resumo financeiro</h2>
        <div class="resumo">
            <div class="resumo__linha">
                <span class="resumo__rotulo">Valor bruto (orçamento aprovado)</span>
                <span class="resumo__valor">
                    @if ($valorBruto === null)
                        <span class="indefinido">Não definido</span>
                    @else
                        {{ $moeda($valorBruto) }}
                    @endif
                </span>
            </div>
            <div class="resumo__linha">
                <span class="resumo__rotulo">Custo total do projeto</span>
                <span class="resumo__valor">{{ $moeda($custos['total']) }}</span>
            </div>
            <div class="resumo__linha resumo__linha--destaque">
                <span class="resumo__rotulo">Valor líquido</span>
                <span @class(['resumo__valor', 'prejuizo' => $valorLiquido !== null && $valorLiquido < 0])>
                    @if ($valorLiquido === null)
                        <span class="indefinido">Não definido</span>
                    @else
                        {{ $moeda($valorLiquido) }}
                    @endif
                </span>
            </div>
            @if ($valorLiquido !== null && $valorLiquido < 0)
                <p class="aviso-prejuizo">
                    Projeto no prejuízo: o custo total passou o valor aprovado em {{ $moeda(abs($valorLiquido)) }}.
                </p>
            @endif
        </div>

        <p class="rodape">
            MobGestor &middot; Relatório gerado em {{ $emitidoEm->format('d/m/Y H:i') }}
        </p>
    </div>
</body>
</html>
