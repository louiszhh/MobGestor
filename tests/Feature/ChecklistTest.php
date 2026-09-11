<?php

namespace Tests\Feature;

use App\Models\Ambiente;
use App\Models\Funcionario;
use App\Models\ItemChecklist;
use App\Models\Material;
use App\Models\Projeto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: checklist digital de produção (RF30), marcação parcial ou
// total (RF31), baixa automática de estoque (RF32) e registro do responsável
// pela confirmação (RF33).
class ChecklistTest extends TestCase
{
    use RefreshDatabase;

    // Usuário logado que tem um cadastro de funcionário vinculado, exigido para
    // confirmar itens do checklist (RF33).
    private function usuarioComFuncionario(): User
    {
        $usuario = User::factory()->create();
        Funcionario::factory()->comAcesso($usuario)->create();

        return $usuario;
    }

    public function test_lista_de_producao_exige_autenticacao(): void
    {
        $this->get(route('producao.index'))->assertRedirect(route('login'));
    }

    public function test_lista_de_producao_mostra_progresso_do_checklist(): void
    {
        $projeto = Projeto::factory()->create(['nome' => 'Cozinha Planejada']);
        ItemChecklist::factory()->create(['projeto_id' => $projeto->id, 'status' => 'concluido']);
        ItemChecklist::factory()->create(['projeto_id' => $projeto->id, 'status' => 'pendente']);

        $this->actingAs(User::factory()->create())
            ->get(route('producao.index'))
            ->assertOk()
            ->assertSee('Cozinha Planejada')
            ->assertSee('50%');
    }

    public function test_tela_do_checklist_lista_os_itens(): void
    {
        $projeto = Projeto::factory()->create();
        ItemChecklist::factory()->create(['projeto_id' => $projeto->id, 'descricao' => 'Corte das chapas']);

        $this->actingAs(User::factory()->create())
            ->get(route('producao.show', $projeto))
            ->assertOk()
            ->assertSee('Corte das chapas');
    }

    public function test_adiciona_item_ao_checklist(): void
    {
        $projeto = Projeto::factory()->create();

        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('producao.itens.store', $projeto), [
                'descricao' => 'Montagem dos módulos',
                'quantidade_total' => 8,
            ]);

        $resposta->assertRedirect();
        $this->assertDatabaseHas('checklist_itens', [
            'projeto_id' => $projeto->id,
            'descricao' => 'Montagem dos módulos',
            'quantidade_total' => 8,
            'status' => 'pendente',
        ]);
    }

    public function test_adicionar_item_valida_descricao(): void
    {
        $projeto = Projeto::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('producao.itens.store', $projeto), ['descricao' => ''])
            ->assertSessionHasErrors('descricao');

        $this->assertDatabaseCount('checklist_itens', 0);
    }

    public function test_tela_do_checklist_so_oferece_materiais_vinculados_ao_projeto(): void
    {
        $projeto = Projeto::factory()->create();
        $vinculado1 = Material::factory()->create(['nome' => 'Chapa Vinculada']);
        $vinculado2 = Material::factory()->create(['nome' => 'Dobradiça Vinculada']);
        $foraDoProjeto = Material::factory()->create(['nome' => 'Puxador Fora Do Projeto']);
        $projeto->materiais()->attach([
            $vinculado1->id => ['quantidade_prevista' => 10, 'quantidade_reservada' => 10],
            $vinculado2->id => ['quantidade_prevista' => 5, 'quantidade_reservada' => 5],
        ]);

        $resposta = $this->actingAs(User::factory()->create())
            ->get(route('producao.show', $projeto));

        $resposta->assertOk()
            ->assertSee('Chapa Vinculada')
            ->assertSee('Dobradiça Vinculada')
            ->assertDontSee('Puxador Fora Do Projeto');
    }

    public function test_adicionar_item_rejeita_material_nao_vinculado_ao_projeto(): void
    {
        $projeto = Projeto::factory()->create();
        $foraDoProjeto = Material::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('producao.itens.store', $projeto), [
                'descricao' => 'Item qualquer',
                'material_id' => $foraDoProjeto->id,
            ])
            ->assertSessionHasErrors('material_id');

        $this->assertDatabaseCount('checklist_itens', 0);
    }

    public function test_adicionar_item_rejeita_ambiente_de_outro_projeto(): void
    {
        $projeto = Projeto::factory()->create();
        $ambienteDeOutro = Ambiente::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('producao.itens.store', $projeto), [
                'descricao' => 'Item qualquer',
                'ambiente_id' => $ambienteDeOutro->id,
            ])
            ->assertSessionHasErrors('ambiente_id');
    }

    public function test_marcacao_parcial_deixa_o_item_em_andamento(): void
    {
        $projeto = Projeto::factory()->create();
        $item = ItemChecklist::factory()->create([
            'projeto_id' => $projeto->id,
            'quantidade_total' => 10,
            'quantidade_concluida' => 0,
            'status' => 'pendente',
        ]);

        $this->actingAs($this->usuarioComFuncionario())
            ->patch(route('producao.itens.marcar', [$projeto, $item]), ['quantidade_concluida' => 4]);

        $this->assertDatabaseHas('checklist_itens', [
            'id' => $item->id,
            'quantidade_concluida' => 4,
            'status' => 'em_andamento',
        ]);
    }

    public function test_marcacao_total_conclui_o_item(): void
    {
        $projeto = Projeto::factory()->create();
        $item = ItemChecklist::factory()->create([
            'projeto_id' => $projeto->id,
            'quantidade_total' => 10,
            'quantidade_concluida' => 0,
        ]);

        // Sem quantidade informada, conclui o item inteiro.
        $this->actingAs($this->usuarioComFuncionario())
            ->patch(route('producao.itens.marcar', [$projeto, $item]), []);

        $this->assertDatabaseHas('checklist_itens', [
            'id' => $item->id,
            'quantidade_concluida' => 10,
            'status' => 'concluido',
        ]);
    }

    public function test_conclusao_de_item_com_material_da_baixa_no_estoque(): void
    {
        $projeto = Projeto::factory()->create();
        $material = Material::factory()->create(['unidade' => 'un', 'estoque_atual' => 50]);
        $item = ItemChecklist::factory()->create([
            'projeto_id' => $projeto->id,
            'material_id' => $material->id,
            'quantidade_total' => 20,
            'quantidade_concluida' => 5,
            'status' => 'em_andamento',
        ]);
        $usuario = $this->usuarioComFuncionario();

        $this->actingAs($usuario)
            ->patch(route('producao.itens.marcar', [$projeto, $item]), ['quantidade_concluida' => 20]);

        // RF32: baixa pela diferença (20 - 5 = 15). 50 - 15 = 35.
        $this->assertDatabaseHas('materiais', ['id' => $material->id, 'estoque_atual' => 35]);

        // Reaproveita o registro de movimentação de saída do Módulo 1.
        $this->assertDatabaseHas('movimentacoes_estoque', [
            'material_id' => $material->id,
            'tipo' => 'saida',
            'quantidade' => 15,
            'usuario_id' => $usuario->id,
        ]);
    }

    public function test_baixa_de_checklist_respeita_rnf14_e_nao_deixa_estoque_negativo(): void
    {
        $projeto = Projeto::factory()->create();
        $material = Material::factory()->create(['unidade' => 'un', 'estoque_atual' => 10]);
        $item = ItemChecklist::factory()->create([
            'projeto_id' => $projeto->id,
            'material_id' => $material->id,
            'quantidade_total' => 30,
            'quantidade_concluida' => 0,
            'status' => 'pendente',
        ]);

        $this->actingAs($this->usuarioComFuncionario())
            ->patch(route('producao.itens.marcar', [$projeto, $item]), ['quantidade_concluida' => 30])
            ->assertSessionHasErrors('quantidade_concluida');

        $this->assertDatabaseHas('materiais', ['id' => $material->id, 'estoque_atual' => 10]);
        $this->assertDatabaseHas('checklist_itens', ['id' => $item->id, 'quantidade_concluida' => 0, 'status' => 'pendente']);
        $this->assertDatabaseCount('movimentacoes_estoque', 0);
    }

    public function test_nao_permite_reduzir_a_quantidade_ja_concluida(): void
    {
        $projeto = Projeto::factory()->create();
        $item = ItemChecklist::factory()->create([
            'projeto_id' => $projeto->id,
            'quantidade_total' => 10,
            'quantidade_concluida' => 6,
            'status' => 'em_andamento',
        ]);

        $this->actingAs($this->usuarioComFuncionario())
            ->patch(route('producao.itens.marcar', [$projeto, $item]), ['quantidade_concluida' => 3])
            ->assertSessionHasErrors('quantidade_concluida');

        $this->assertDatabaseHas('checklist_itens', ['id' => $item->id, 'quantidade_concluida' => 6]);
    }

    public function test_marcar_registra_funcionario_responsavel_e_data(): void
    {
        $usuario = User::factory()->create();
        $funcionario = Funcionario::factory()->comAcesso($usuario)->create();
        $projeto = Projeto::factory()->create();
        $item = ItemChecklist::factory()->create([
            'projeto_id' => $projeto->id,
            'quantidade_total' => 5,
            'quantidade_concluida' => 0,
        ]);

        $this->actingAs($usuario)
            ->patch(route('producao.itens.marcar', [$projeto, $item]), ['quantidade_concluida' => 5]);

        $item->refresh();
        $this->assertSame($funcionario->id, $item->responsavel_id);
        $this->assertNotNull($item->confirmado_em);
    }

    public function test_marcar_bloqueia_usuario_sem_funcionario_vinculado(): void
    {
        $projeto = Projeto::factory()->create();
        $material = Material::factory()->create(['unidade' => 'un', 'estoque_atual' => 50]);
        $item = ItemChecklist::factory()->create([
            'projeto_id' => $projeto->id,
            'material_id' => $material->id,
            'quantidade_total' => 10,
            'quantidade_concluida' => 0,
            'status' => 'pendente',
        ]);

        // Usuário sem cadastro de funcionário vinculado (RF33).
        $this->actingAs(User::factory()->create())
            ->patch(route('producao.itens.marcar', [$projeto, $item]), ['quantidade_concluida' => 4])
            ->assertSessionHasErrors('funcionario');

        // Nada foi salvo: item intacto, estoque intacto, sem movimentação.
        $this->assertDatabaseHas('checklist_itens', [
            'id' => $item->id,
            'quantidade_concluida' => 0,
            'status' => 'pendente',
            'responsavel_id' => null,
        ]);
        $this->assertDatabaseHas('materiais', ['id' => $material->id, 'estoque_atual' => 50]);
        $this->assertDatabaseCount('movimentacoes_estoque', 0);
    }

    public function test_item_de_etapa_sem_quantidade_funciona_como_booleano(): void
    {
        $projeto = Projeto::factory()->create();
        $item = ItemChecklist::factory()->etapa()->create([
            'projeto_id' => $projeto->id,
            'descricao' => 'Montagem final',
            'status' => 'pendente',
        ]);

        $this->actingAs($this->usuarioComFuncionario())
            ->patch(route('producao.itens.marcar', [$projeto, $item]), []);

        $this->assertDatabaseHas('checklist_itens', ['id' => $item->id, 'status' => 'concluido']);
        $this->assertDatabaseCount('movimentacoes_estoque', 0);

        // Reabrir volta para pendente.
        $this->actingAs($this->usuarioComFuncionario())
            ->patch(route('producao.itens.marcar', [$projeto, $item]), ['concluido' => 0]);

        $this->assertDatabaseHas('checklist_itens', ['id' => $item->id, 'status' => 'pendente', 'responsavel_id' => null]);
    }

    public function test_nao_marca_item_de_outro_projeto(): void
    {
        $projeto = Projeto::factory()->create();
        $outro = Projeto::factory()->create();
        $item = ItemChecklist::factory()->create(['projeto_id' => $outro->id]);

        $this->actingAs(User::factory()->create())
            ->patch(route('producao.itens.marcar', [$projeto, $item]), [])
            ->assertNotFound();
    }

    public function test_remove_item_do_checklist(): void
    {
        $projeto = Projeto::factory()->create();
        $item = ItemChecklist::factory()->create(['projeto_id' => $projeto->id]);

        $this->actingAs(User::factory()->create())
            ->delete(route('producao.itens.destroy', [$projeto, $item]))
            ->assertRedirect();

        $this->assertDatabaseMissing('checklist_itens', ['id' => $item->id]);
    }
}
