<?php

namespace App\Http\Controllers;

use App\Models\Projeto;

// Visão geral dos orçamentos: valor aprovado x custo total por projeto (RF40).
class OrcamentoController extends Controller
{
    public function index()
    {
        $projetos = Projeto::query()
            ->with(['cliente', 'materiais', 'horasTrabalhadas', 'despesas'])
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('orcamentos.index', ['projetos' => $projetos]);
    }
}
