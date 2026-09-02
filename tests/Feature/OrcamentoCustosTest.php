<?php

namespace Tests\Feature;

use App\Models\ApontamentoHora;
use App\Models\CalculoFita;
use App\Models\Configuracao;
use App\Models\Funcionario;
use App\Models\Material;
use App\Models\Projeto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Smoke tests do Módulo 4 (Orçamento e Custos, RF34 a RF41).
class OrcamentoCustosTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(): User
    {
        return User::factory()->create();
    }

    public function test_listagem_de_orcamentos_exige_autenticacao(): void
    {
        $this->get(route('orcamentos.index'))->assertRedirect(route('login'));
    }

    public function test_pagina_de_custos_do_projeto_carrega(): void
    {
        $projeto = Projeto::factory()->create();

        $this->actingAs($this->usuario())
            ->get(route('projetos.custos', $projeto))
            ->assertOk()
            ->assertSee('Custo total do projeto');
    }

    public function test_registra_despesa_no_projeto(): void
    {
        $projeto = Projeto::factory()->create();

        $this->actingAs($this->usuario())
            ->post(route('projetos.despesas.store', $projeto), [
                'tipo' => 'frete',
                'descricao' => 'Transporte de materiais',
                'valor' => 180,
                'data' => now()->format('Y-m-d'),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('despesas_projeto', [
            'projeto_id' => $projeto->id,
            'tipo' => 'frete',
            'valor' => 180,
        ]);
    }

    public function test_custo_total_soma_materiais_mao_de_obra_e_despesas(): void
    {
        Configuracao::definir('valor_hora', '50');

        $projeto = Projeto::factory()->create();
        $material = Material::factory()->create(['custo_unitario' => 10]);
        $projeto->materiais()->attach($material->id, ['quantidade_prevista' => 4, 'quantidade_reservada' => 4]); // 40

        $funcionario = Funcionario::factory()->create();
        ApontamentoHora::factory()->create([
            'funcionario_id' => $funcionario->id,
            'projeto_id' => $projeto->id,
            'quantidade_horas' => 3, // 3 x 50 = 150
            'tipo' => 'projeto',
        ]);

        $projeto->despesas()->create(['tipo' => 'outros', 'descricao' => 'Consumíveis', 'valor' => 25]);

        $projeto->refresh()->load(['materiais', 'apontamentos', 'despesas']);

        $this->assertEqualsWithDelta(40.0, $projeto->custoMateriais(), 0.01);
        $this->assertEqualsWithDelta(150.0, $projeto->custoMaoDeObra(), 0.01);
        $this->assertEqualsWithDelta(25.0, $projeto->custoDespesas(), 0.01);
        $this->assertEqualsWithDelta(215.0, $projeto->custoTotal(), 0.01);
    }

    public function test_saldo_do_orcamento_compara_valor_aprovado_com_custo(): void
    {
        $projeto = Projeto::factory()->create(['valor_orcamento' => 1000]);
        $material = Material::factory()->create(['custo_unitario' => 100]);
        $projeto->materiais()->attach($material->id, ['quantidade_prevista' => 3, 'quantidade_reservada' => 0]); // 300

        $projeto->refresh()->load(['materiais', 'apontamentos', 'despesas']);

        $this->assertEqualsWithDelta(700.0, $projeto->saldoOrcamento(), 0.01);
    }

    public function test_calculo_de_fita_de_borda_usa_a_formula_simplificada(): void
    {
        // 4 lados: 2 x comprimento + 2 x largura = 2x1000 + 2x500 = 3000 mm = 3 m por peça, x2 peças = 6 m.
        $this->assertEqualsWithDelta(6.0, CalculoFita::calcularMetragem(1000, 500, 2, 4), 0.001);
        // 1 lado: só o comprimento = 1000 mm = 1 m por peça, x3 = 3 m.
        $this->assertEqualsWithDelta(3.0, CalculoFita::calcularMetragem(1000, 500, 3, 1), 0.001);
    }

    public function test_salva_calculo_de_fita_no_projeto(): void
    {
        $projeto = Projeto::factory()->create();

        $this->actingAs($this->usuario())
            ->post(route('projetos.fita.store', $projeto), [
                'descricao' => 'Prateleiras',
                'comprimento_mm' => 1000,
                'largura_mm' => 400,
                'quantidade_pecas' => 5,
                'lados_com_fita' => 2,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('calculos_fita', [
            'projeto_id' => $projeto->id,
            'descricao' => 'Prateleiras',
            'lados_com_fita' => 2,
        ]);
    }
}
