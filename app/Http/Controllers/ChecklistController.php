<?php

namespace App\Http\Controllers;

use App\Models\ItemChecklist;
use App\Models\Material;
use App\Models\MovimentacaoEstoque;
use App\Models\Projeto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Checklist digital de produção (RF30 a RF33). A conclusão de um item vinculado
// a material gera baixa automática de estoque (RF32).
class ChecklistController extends Controller
{
    // Lista geral de projetos com o andamento do checklist (protótipo 06).
    public function index()
    {
        $projetos = Projeto::query()
            ->with('cliente')
            ->withCount([
                'itensChecklist as itens_total',
                'itensChecklist as itens_concluidos' => fn ($q) => $q->where('status', 'concluido'),
            ])
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('producao.index', ['projetos' => $projetos]);
    }

    public function show(Projeto $projeto)
    {
        $projeto->load(['itensChecklist.material', 'itensChecklist.ambiente', 'itensChecklist.confirmadoPor', 'ambientes', 'materiais']);

        $total = $projeto->itensChecklist->count();
        $concluidos = $projeto->itensChecklist->where('status', 'concluido')->count();
        $emAndamento = $projeto->itensChecklist->where('status', 'em_andamento')->count();

        return view('producao.show', [
            'projeto' => $projeto,
            'resumo' => [
                'total' => $total,
                'concluidos' => $concluidos,
                'em_andamento' => $emAndamento,
                'pendentes' => $total - $concluidos - $emAndamento,
                'percentual' => $total > 0 ? (int) round($concluidos / $total * 100) : 0,
            ],
        ]);
    }

    public function storeItem(Request $request, Projeto $projeto)
    {
        $dados = $request->validate([
            'descricao' => ['required', 'string', 'max:255'],
            'ambiente_id' => ['nullable', 'exists:ambientes,id'],
            'material_id' => ['nullable', 'exists:materiais,id'],
            'quantidade_total' => ['nullable', 'numeric', 'min:0'],
        ]);

        $projeto->itensChecklist()->create([
            'descricao' => $dados['descricao'],
            'ambiente_id' => $dados['ambiente_id'] ?? null,
            'material_id' => $dados['material_id'] ?? null,
            'quantidade_total' => $dados['quantidade_total'] ?? 0,
            'quantidade_concluida' => 0,
            'status' => 'pendente',
        ]);

        return back()->with('status', 'Item adicionado ao checklist.');
    }

    // Marcacao parcial ou total (RF31). Sem quantidade informada, conclui o item inteiro.
    public function marcar(Request $request, Projeto $projeto, ItemChecklist $item)
    {
        abort_unless($item->projeto_id === $projeto->id, 404);

        $dados = $request->validate([
            'quantidade_concluida' => ['nullable', 'numeric', 'min:0'],
        ]);

        $total = (float) $item->quantidade_total;
        $anterior = (float) $item->quantidade_concluida;

        $nova = array_key_exists('quantidade_concluida', $dados) && $dados['quantidade_concluida'] !== null
            ? (float) $dados['quantidade_concluida']
            : max($total, $anterior > 0 ? $anterior : 1);

        if ($total > 0) {
            $nova = min($nova, $total);
        }

        if ($nova < $anterior) {
            return back()->withErrors(['quantidade_concluida' => 'Não é possível reduzir a quantidade já concluída.']);
        }

        $delta = $nova - $anterior;

        // RF32 + RNF14: baixa de estoque do material utilizado, sem estourar o disponível.
        if ($delta > 0 && $item->material_id) {
            $material = Material::findOrFail($item->material_id);

            if ($delta > (float) $material->estoque_atual) {
                return back()->withErrors([
                    'quantidade_concluida' => 'Estoque insuficiente de '.$material->nome.' para dar baixa de '.($delta + 0).' '.$material->unidade.'.',
                ]);
            }
        }

        DB::transaction(function () use ($item, $projeto, $nova, $total, $delta, $request) {
            if ($delta > 0 && $item->material_id) {
                $material = Material::findOrFail($item->material_id);
                $material->decrement('estoque_atual', $delta);

                $reservaAbatida = min($delta, (float) $material->quantidade_reservada);
                if ($reservaAbatida > 0) {
                    $material->decrement('quantidade_reservada', $reservaAbatida);
                }

                MovimentacaoEstoque::create([
                    'material_id' => $material->id,
                    'tipo' => MovimentacaoEstoque::TIPO_SAIDA,
                    'quantidade' => $delta,
                    'usuario_id' => $request->user()->id,
                ]);
            }

            $concluido = $total > 0 ? $nova >= $total : true;

            $item->update([
                'quantidade_concluida' => $nova,
                'status' => $concluido ? 'concluido' : 'em_andamento',
                'confirmado_por' => $concluido ? $request->user()->id : null,
                'confirmado_em' => $concluido ? now() : null,
            ]);
        });

        return back()->with('status', 'Checklist atualizado.');
    }

    public function destroyItem(Projeto $projeto, ItemChecklist $item)
    {
        abort_unless($item->projeto_id === $projeto->id, 404);

        $item->delete();

        return back()->with('status', 'Item removido do checklist.');
    }
}
