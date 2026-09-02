<?php

namespace App\Http\Controllers;

use App\Models\Projeto;
use Illuminate\Http\Request;

// Visão geral de orçamentos: valor aprovado x custo total de cada projeto (RF40, RF41).
class OrcamentoController extends Controller
{
    public function index(Request $request)
    {
        $busca = $request->query('busca');

        $projetos = Projeto::query()
            ->with(['cliente', 'materiais', 'apontamentos', 'despesas'])
            ->when($busca, fn ($q) => $q->where('nome', 'ilike', '%'.$busca.'%'))
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        $valorAprovadoTotal = (float) Projeto::sum('valor_orcamento');
        $custoTotalGeral = Projeto::with(['materiais', 'apontamentos', 'despesas'])->get()
            ->sum(fn (Projeto $p) => $p->custoTotal());

        return view('orcamentos.index', [
            'projetos' => $projetos,
            'busca' => $busca,
            'totais' => [
                'valor_aprovado' => $valorAprovadoTotal,
                'custo_total' => $custoTotalGeral,
                'pendentes' => Projeto::where('status', 'orcamento')->count(),
            ],
        ]);
    }
}
