<?php

namespace Tests\Feature;

use App\Models\Ambiente;
use App\Models\Cliente;
use App\Models\Material;
use App\Models\Projeto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Smoke tests do Módulo 2 (Clientes e Projetos, RF18 a RF24).
class ClientesProjetosTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(): User
    {
        return User::factory()->create();
    }

    public function test_listagem_de_clientes_exige_autenticacao(): void
    {
        $this->get(route('clientes.index'))->assertRedirect(route('login'));
    }

    public function test_cadastra_cliente(): void
    {
        $resposta = $this->actingAs($this->usuario())->post(route('clientes.store'), [
            'nome' => 'João Silva',
            'telefone' => '(11) 98000-1111',
            'email' => 'joao@exemplo.com',
            'tipo' => 'residencial',
            'cidade' => 'São Paulo - SP',
        ]);

        $resposta->assertRedirect(route('clientes.index'));
        $this->assertDatabaseHas('clientes', ['nome' => 'João Silva', 'tipo' => 'residencial']);
    }

    public function test_listagem_de_clientes_mostra_registros_e_carrega_a_tela(): void
    {
        Cliente::factory()->create(['nome' => 'Comercial Prime']);

        $this->actingAs($this->usuario())
            ->get(route('clientes.index'))
            ->assertOk()
            ->assertSee('Comercial Prime');
    }

    public function test_cria_projeto_e_segue_para_a_etapa_de_ambientes(): void
    {
        $cliente = Cliente::factory()->create();

        $resposta = $this->actingAs($this->usuario())->post(route('projetos.store'), [
            'cliente_id' => $cliente->id,
            'nome' => 'Cozinha Planejada',
            'tipo_imovel' => 'Apartamento',
            'status' => 'orcamento',
        ]);

        $projeto = Projeto::firstWhere('nome', 'Cozinha Planejada');
        $this->assertNotNull($projeto);
        $resposta->assertRedirect(route('projetos.ambientes', $projeto));
    }

    public function test_adiciona_ambiente_ao_projeto(): void
    {
        $projeto = Projeto::factory()->create();

        $this->actingAs($this->usuario())
            ->post(route('projetos.ambientes.store', $projeto), [
                'nome' => 'Cozinha',
                'descricao' => 'Cozinha integrada',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('ambientes', ['projeto_id' => $projeto->id, 'nome' => 'Cozinha']);
    }

    public function test_vincular_material_reserva_estoque_disponivel(): void
    {
        $projeto = Projeto::factory()->create();
        $material = Material::factory()->create(['unidade' => 'un', 'estoque_atual' => 100, 'quantidade_reservada' => 0]);

        $this->actingAs($this->usuario())
            ->post(route('projetos.materiais.store', $projeto), [
                'material_id' => $material->id,
                'quantidade_prevista' => 30,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('projeto_material', [
            'projeto_id' => $projeto->id,
            'material_id' => $material->id,
            'quantidade_prevista' => 30,
            'quantidade_reservada' => 30,
        ]);
        $this->assertEquals(30.0, (float) $material->fresh()->quantidade_reservada);
    }

    public function test_vinculo_reserva_apenas_o_que_ha_disponivel_quando_estoque_insuficiente(): void
    {
        $projeto = Projeto::factory()->create();
        $material = Material::factory()->create(['unidade' => 'un', 'estoque_atual' => 10, 'quantidade_reservada' => 0]);

        $this->actingAs($this->usuario())
            ->post(route('projetos.materiais.store', $projeto), [
                'material_id' => $material->id,
                'quantidade_prevista' => 25,
            ]);

        $this->assertDatabaseHas('projeto_material', [
            'projeto_id' => $projeto->id,
            'material_id' => $material->id,
            'quantidade_prevista' => 25,
            'quantidade_reservada' => 10,
        ]);
        $this->assertEquals(10.0, (float) $material->fresh()->quantidade_reservada);
    }

    public function test_desvincular_material_libera_a_reserva(): void
    {
        $projeto = Projeto::factory()->create();
        $material = Material::factory()->create(['unidade' => 'un', 'estoque_atual' => 100]);
        $projeto->materiais()->attach($material->id, ['quantidade_prevista' => 40, 'quantidade_reservada' => 40]);
        $material->increment('quantidade_reservada', 40);

        $this->actingAs($this->usuario())
            ->delete(route('projetos.materiais.destroy', [$projeto, $material]))
            ->assertRedirect();

        $this->assertDatabaseMissing('projeto_material', ['projeto_id' => $projeto->id, 'material_id' => $material->id]);
        $this->assertEquals(0.0, (float) $material->fresh()->quantidade_reservada);
    }

    public function test_pagina_de_detalhe_do_projeto_carrega_as_abas(): void
    {
        $projeto = Projeto::factory()->create(['nome' => 'Closet Casal']);
        Ambiente::factory()->create(['projeto_id' => $projeto->id, 'nome' => 'Closet']);

        $resposta = $this->actingAs($this->usuario())->get(route('projetos.show', $projeto));

        $resposta->assertOk();
        $resposta->assertSee('Closet Casal');
        $resposta->assertSee('Resumo');
        $resposta->assertSee('Materiais');
    }
}
