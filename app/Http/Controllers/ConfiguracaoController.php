<?php

namespace App\Http\Controllers;

use App\Models\Configuracao;
use App\Support\LimitesValidacao;
use Illuminate\Http\Request;

// Configurações gerais do sistema. Por ora, apenas o valor da hora de trabalho,
// que alimenta o cálculo de horas extras (RF27) sem precisar mexer no código.
class ConfiguracaoController extends Controller
{
    public function index()
    {
        return view('configuracoes.index', [
            'valorHora' => Configuracao::valorHora(),
        ]);
    }

    public function update(Request $request)
    {
        $dados = $request->validate([
            'valor_hora' => ['required', ...LimitesValidacao::valor(LimitesValidacao::VALOR_HORA)],
        ]);

        Configuracao::definir('valor_hora', number_format((float) $dados['valor_hora'], 2, '.', ''));

        return redirect()
            ->route('configuracoes.index')
            ->with('status', 'Configurações salvas.');
    }
}
