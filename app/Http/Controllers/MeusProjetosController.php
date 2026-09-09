<?php

namespace App\Http\Controllers;

use App\Models\Projeto;

// Visão do funcionário: projetos em produção ou montagem (RF28) e os materiais
// vinculados a cada projeto, em modo leitura (RF29).
class MeusProjetosController extends Controller
{
    // Status de projeto que representam trabalho em andamento na marcenaria.
    private const STATUS_ATIVOS = ['producao', 'montagem'];

    public function index()
    {
        $projetos = Projeto::query()
            ->with('cliente')
            ->withCount([
                'itensChecklist as itens_total',
                'itensChecklist as itens_concluidos' => fn ($q) => $q->where('status', 'concluido'),
            ])
            ->whereIn('status', self::STATUS_ATIVOS)
            ->orderBy('previsao_entrega')
            ->paginate(12);

        return view('meus-projetos.index', ['projetos' => $projetos]);
    }

    public function show(Projeto $projeto)
    {
        abort_unless(in_array($projeto->status, self::STATUS_ATIVOS, true), 404);

        $projeto->load(['cliente', 'ambientes', 'materiais']);

        return view('meus-projetos.show', ['projeto' => $projeto]);
    }
}
