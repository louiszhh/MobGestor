<?php

namespace App\Http\Controllers;

use App\Models\Funcionario;
use App\Models\ItemChecklist;
use App\Models\Material;
use App\Models\Projeto;
use App\Services\MovimentacaoDeEstoque;
use App\Support\LimitesValidacao;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

// Checklist digital de produção (RF30 a RF33). A conclusão parcial ou total de
// um item ligado a material dá baixa automática de estoque (RF32), reaproveitando
// o serviço de saída de estoque.
class ChecklistController extends Controller
{
    // Lista de projetos com o andamento do checklist (protótipo 06).
    public function index()
    {
        $projetos = Projeto::query()
            ->with(['cliente', 'itensChecklist'])
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('producao.index', ['projetos' => $projetos]);
    }

    public function show(Projeto $projeto)
    {
        $projeto->load([
            'itensChecklist.material',
            'itensChecklist.ambiente',
            'itensChecklist.responsavel',
            'ambientes',
            'materiais',
        ]);

        $itens = $projeto->itensChecklist;

        return view('producao.show', [
            'projeto' => $projeto,
            // Só materiais de fato vinculados ao projeto (RF22), não o catálogo inteiro.
            'materiaisDisponiveis' => $projeto->materiais->unique('id')->sortBy('nome')->values(),
            'resumo' => [
                'total' => $itens->count(),
                'concluidos' => $itens->where('status', 'concluido')->count(),
                'em_andamento' => $itens->where('status', 'em_andamento')->count(),
                'pendentes' => $itens->where('status', 'pendente')->count(),
                'percentual' => $projeto->progressoChecklist(),
            ],
        ]);
    }

    public function storeItem(Request $request, Projeto $projeto)
    {
        $dados = $request->validate([
            'descricao' => ['required', 'string', 'max:'.LimitesValidacao::TEXTO],
            'ambiente_id' => [
                'bail', 'nullable', 'integer',
                Rule::exists('ambientes', 'id')->where('projeto_id', $projeto->id),
            ],
            'material_id' => [
                'bail', 'nullable', 'integer',
                Rule::exists('projeto_material', 'material_id')->where('projeto_id', $projeto->id),
            ],
            'quantidade_total' => ['nullable', 'min:0.001', ...LimitesValidacao::quantidade()],
        ]);

        $projeto->itensChecklist()->create([
            'descricao' => $dados['descricao'],
            'ambiente_id' => $dados['ambiente_id'] ?? null,
            'material_id' => $dados['material_id'] ?? null,
            'quantidade_total' => $dados['quantidade_total'] ?? null,
            'quantidade_concluida' => 0,
            'status' => 'pendente',
        ]);

        return back()->with('status', 'Item adicionado ao checklist.');
    }

    // Marcação parcial ou total (RF31). Sem quantidade informada, conclui o item.
    public function marcar(Request $request, Projeto $projeto, ItemChecklist $item)
    {
        abort_unless($item->projeto_id === $projeto->id, 404);

        // RF33: quem confirma um item precisa ter um cadastro de funcionário
        // vinculado ao usuário logado. Sem vínculo, a ação é bloqueada e nada é
        // salvo (vale para funcionário e administrador).
        $responsavel = Funcionario::where('user_id', $request->user()->id)->first();

        if ($responsavel === null) {
            throw ValidationException::withMessages([
                'funcionario' => 'Sua conta não está vinculada a um cadastro de funcionário, procure um administrador antes de confirmar itens do checklist.',
            ]);
        }

        $dados = $request->validate([
            'quantidade_concluida' => ['nullable', 'min:0', ...LimitesValidacao::quantidade()],
            'concluido' => ['nullable', 'boolean'],
        ]);

        $anterior = (float) $item->quantidade_concluida;

        if ($item->temQuantidade()) {
            $total = (float) $item->quantidade_total;
            $nova = array_key_exists('quantidade_concluida', $dados) && $dados['quantidade_concluida'] !== null
                ? min((float) $dados['quantidade_concluida'], $total)
                : $total;

            if ($nova < $anterior) {
                throw ValidationException::withMessages([
                    'quantidade_concluida' => 'Não é possível reduzir a quantidade já concluída, o estoque correspondente já teve baixa.',
                ]);
            }
        } else {
            // Item de etapa: booleano simples de concluído.
            $nova = ($dados['concluido'] ?? true) ? 1.0 : 0.0;
        }

        $delta = $nova - $anterior;
        $novoStatus = $item->statusDerivado($nova);

        DB::transaction(function () use ($item, $nova, $delta, $request, $responsavel, $novoStatus) {
            // RF32 + RNF14: baixa de estoque do material usado, pela diferença.
            if ($delta > 0 && $item->material_id && $item->temQuantidade()) {
                MovimentacaoDeEstoque::registrarSaida(
                    Material::findOrFail($item->material_id),
                    $delta,
                    $request->user()->id,
                    'quantidade_concluida',
                );
            }

            $registrouProgresso = $novoStatus !== 'pendente';

            $item->update([
                'quantidade_concluida' => $item->temQuantidade() ? $nova : 0,
                'status' => $novoStatus,
                // RF33: quem confirmou e quando, enquanto o item tem progresso.
                'responsavel_id' => $registrouProgresso ? $responsavel->id : null,
                'confirmado_em' => $registrouProgresso ? now() : null,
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
