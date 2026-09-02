<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Projeto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Smoke tests do Módulo 5 (Dashboard e Relatórios, RF42, RF43).
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_exige_autenticacao(): void
    {
        $this->get(route('home'))->assertRedirect(route('login'));
    }

    public function test_dashboard_mostra_indicadores_e_area_dos_graficos(): void
    {
        Projeto::factory()->emAndamento()->create();
        Projeto::factory()->create(['status' => 'orcamento']);
        Material::factory()->create(['estoque_atual' => 2, 'estoque_minimo' => 10]);

        $resposta = $this->actingAs(User::factory()->create())->get(route('home'));

        $resposta->assertOk();
        $resposta->assertSee('Projetos em andamento');
        $resposta->assertSee('Orçamentos pendentes');
        $resposta->assertSee('Materiais em estoque baixo');
        $resposta->assertSee('grafico-faturamento', false);
        $resposta->assertSee('grafico-custos', false);
        $resposta->assertSee('dados-dashboard', false);
    }

    public function test_indicador_de_projetos_em_andamento_conta_pelo_status(): void
    {
        Projeto::factory()->count(3)->emAndamento()->create();
        Projeto::factory()->count(2)->create(['status' => 'concluido']);

        $resposta = $this->actingAs(User::factory()->create())->get(route('home'));

        $resposta->assertViewHas('indicadores', fn ($indicadores) => $indicadores['projetos_andamento'] === 3);
    }

    public function test_pagina_de_relatorios_carrega(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('relatorios.index'))
            ->assertOk()
            ->assertSee('Faturamento nos últimos 6 meses')
            ->assertSee('Top 5 materiais mais utilizados');
    }
}
