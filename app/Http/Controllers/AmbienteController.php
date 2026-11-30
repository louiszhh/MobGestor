<?php

namespace App\Http\Controllers;

use App\Models\Ambiente;
use App\Models\Projeto;
use App\Support\LimitesValidacao;
use Illuminate\Http\Request;

// Ambientes de um projeto (RF20). Sempre operados no contexto de um projeto,
// dentro da etapa 2 do fluxo de cadastro.
class AmbienteController extends Controller
{
    public function store(Request $request, Projeto $projeto)
    {
        $projeto->ambientes()->create($this->dadosValidados($request));

        return back()->with('status', 'Ambiente adicionado.');
    }

    public function update(Request $request, Projeto $projeto, Ambiente $ambiente)
    {
        abort_unless($ambiente->projeto_id === $projeto->id, 404);

        $ambiente->update($this->dadosValidados($request));

        return back()->with('status', 'Ambiente atualizado.');
    }

    public function destroy(Projeto $projeto, Ambiente $ambiente)
    {
        abort_unless($ambiente->projeto_id === $projeto->id, 404);

        $ambiente->delete();

        return back()->with('status', 'Ambiente removido.');
    }

    private function dadosValidados(Request $request): array
    {
        return $request->validate([
            'nome' => ['required', 'string', 'max:'.LimitesValidacao::TEXTO],
            'descricao' => ['nullable', 'string', 'max:'.LimitesValidacao::TEXTO],
        ]);
    }
}
