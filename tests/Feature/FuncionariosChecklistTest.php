<?php

namespace Tests\Feature;

use App\Models\ApontamentoHora;
use App\Models\Configuracao;
use App\Models\Funcionario;
use App\Models\ItemChecklist;
use App\Models\Material;
use App\Models\Projeto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Smoke tests do Módulo 3 (Funcionários e Checklist, RF25 a RF33).
class FuncionariosChecklistTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(): User
    {
        return User::factory()->create();
    }

    public function test_listagem_de_funcionarios_exige_autenticacao(): void
    {
        $this->get(route('funcionarios.index'))->assertRedirect(route('login'));
    }

    public function test_cadastra_funcionario(): void
    {
        $resposta = $this->actingAs($this->usuario())->post(route('funcionarios.store'), [
            'nome' => 'Lucas Almeida',
            'funcao' => 'Marceneiro',
            'ativo' => '1',
        ]);

        $resposta->assertRedirect(route('funcionarios.index'));
        $this->assertDatabaseHas('funcionarios', ['nome' => 'Lucas Almeida', 'ativo' => true]);
    }

    public function test_apontamento_de_hora_extra_e_registrado(): void
    {
        $funcionario = Funcionario::factory()->create();

        $this->actingAs($this->usuario())->post(route('apontamentos.store'), [
            'funcionario_id' => $funcionario->id,
            'data' => now()->format('Y-m-d'),
            'quantidade_horas' => 3,
            'tipo' => 'extra',
        ])->assertRedirect();

        $this->assertDatabaseHas('apontamentos_hora', [
            'funcionario_id' => $funcionario->id,
            'tipo' => 'extra',
            'projeto_id' => null,
            'quantidade_horas' => 3,
        ]);
    }

    public function test_valor_do_apontamento_usa_o_valor_da_hora_configurado(): void
    {
        Configuracao::definir('valor_hora', '80');
        $apontamento = ApontamentoHora::factory()->create(['quantidade_horas' => 2.5]);

        $this->assertEquals(200.0, $apontamento->valor());
    }

    public function test_configuracoes_atualiza_o_valor_da_hora(): void
    {
        $this->actingAs($this->usuario())->put(route('configuracoes.update'), ['valor_hora' => 65.50])
            ->assertRedirect(route('configuracoes.index'));

        $this->assertEquals(65.5, Configuracao::valorHora());
    }

    public function test_pagina_de_checklist_do_projeto_carrega(): void
    {
        $projeto = Projeto::factory()->create();

        $this->actingAs($this->usuario())
            ->get(route('projetos.checklist', $projeto))
            ->assertOk()
            ->assertSee('Produção / Checklist');
    }

    public function test_concluir_item_com_material_da_baixa_no_estoque(): void
    {
        $projeto = Projeto::factory()->create();
        $material = Material::factory()->create(['unidade' => 'un', 'estoque_atual' => 50, 'quantidade_reservada' => 20]);
        $item = ItemChecklist::factory()->create([
            'projeto_id' => $projeto->id,
            'material_id' => $material->id,
            'quantidade_total' => 8,
            'quantidade_concluida' => 0,
            'status' => 'pendente',
        ]);
        $usuario = $this->usuario();

        $this->actingAs($usuario)
            ->post(route('projetos.checklist.itens.marcar', [$projeto, $item]), ['quantidade_concluida' => 8])
            ->assertRedirect();

        $item->refresh();
        $this->assertSame('concluido', $item->status);
        $this->assertEquals($usuario->id, $item->confirmado_por);
        $this->assertNotNull($item->confirmado_em);
        $this->assertEquals(42.0, (float) $material->fresh()->estoque_atual);
        $this->assertEquals(12.0, (float) $material->fresh()->quantidade_reservada);
        $this->assertDatabaseHas('movimentacoes_estoque', [
            'material_id' => $material->id,
            'tipo' => 'saida',
            'quantidade' => 8,
        ]);
    }

    public function test_marcacao_parcial_deixa_item_em_andamento(): void
    {
        $projeto = Projeto::factory()->create();
        $item = ItemChecklist::factory()->create([
            'projeto_id' => $projeto->id,
            'material_id' => null,
            'quantidade_total' => 10,
            'quantidade_concluida' => 0,
        ]);

        $this->actingAs($this->usuario())
            ->post(route('projetos.checklist.itens.marcar', [$projeto, $item]), ['quantidade_concluida' => 4]);

        $item->refresh();
        $this->assertSame('em_andamento', $item->status);
        $this->assertEquals(4.0, (float) $item->quantidade_concluida);
        $this->assertNull($item->confirmado_por);
    }

    public function test_conclusao_e_bloqueada_quando_estoque_insuficiente(): void
    {
        $projeto = Projeto::factory()->create();
        $material = Material::factory()->create(['unidade' => 'un', 'estoque_atual' => 3]);
        $item = ItemChecklist::factory()->create([
            'projeto_id' => $projeto->id,
            'material_id' => $material->id,
            'quantidade_total' => 10,
            'quantidade_concluida' => 0,
        ]);

        $this->actingAs($this->usuario())
            ->post(route('projetos.checklist.itens.marcar', [$projeto, $item]), ['quantidade_concluida' => 10])
            ->assertSessionHasErrors('quantidade_concluida');

        $this->assertEquals(3.0, (float) $material->fresh()->estoque_atual);
        $this->assertSame('pendente', $item->fresh()->status);
    }
}
