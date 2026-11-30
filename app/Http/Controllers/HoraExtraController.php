<?php

namespace App\Http\Controllers;

use App\Models\Configuracao;
use App\Models\Funcionario;
use App\Models\HoraExtra;
use App\Support\LimitesValidacao;
use Illuminate\Http\Request;

// Registro de horas extras mensais (RF26) com cálculo automático do valor (RF27).
class HoraExtraController extends Controller
{
    public function index(Request $request)
    {
        $funcionarioId = $request->validate([
            'funcionario_id' => ['nullable', 'integer'],
        ])['funcionario_id'] ?? null;

        $horasExtras = HoraExtra::query()
            ->with('funcionario')
            ->when($funcionarioId, fn ($q) => $q->where('funcionario_id', $funcionarioId))
            ->orderByDesc('data')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('horas-extras.index', [
            'horasExtras' => $horasExtras,
            'funcionarios' => Funcionario::orderBy('nome')->get(),
            'funcionarioSelecionado' => $funcionarioId,
            'valorHora' => Configuracao::valorHora(),
            'totalMes' => (float) HoraExtra::whereBetween('data', [now()->startOfMonth(), now()->endOfMonth()])
                ->sum('valor_calculado'),
        ]);
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'funcionario_id' => ['bail', 'required', 'integer', 'exists:funcionarios,id'],
            'data' => ['required', ...LimitesValidacao::data()],
            'quantidade_horas' => ['required', 'numeric', 'min:0.25', 'max:744', 'decimal:0,2'],
        ]);

        // RF27: valor calculado na gravação, a partir do valor da hora vigente.
        $dados['valor_calculado'] = HoraExtra::calcularValor((float) $dados['quantidade_horas']);

        HoraExtra::create($dados);

        return back()->with('status', 'Horas extras registradas.');
    }

    public function destroy(HoraExtra $horaExtra)
    {
        $horaExtra->delete();

        return back()->with('status', 'Registro removido.');
    }
}
