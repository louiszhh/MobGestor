<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\MovimentacaoEstoque;
use App\Models\Projeto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: tela de relatórios (RF43) — gráficos reaproveitados, status
// dos projetos e top 5 materiais mais utilizados.
class RelatoriosTest extends TestCase
{
    use RefreshDatabase;

    public function test_relatorios_exige_autenticacao(): void
    {
        $this->get(route('relatorios.index'))->assertRedirect(route('login'));
    }

    public function test_relatorios_traz_os_dois_graficos_e_carrega_o_script(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('relatorios.index'))
            ->assertOk()
            ->assertSee('grafico-faturamento', false)
            ->assertSee('grafico-custos', false)
            ->assertSee('assets/dashboard-', false)
            ->assertViewHas('graficoFaturamento', fn ($g) => count($g['rotulos']) === 6)
            ->assertViewHas('graficoCustos', fn ($g) => $g['rotulos'] === ['Materiais', 'Mão de obra', 'Despesas']);
    }

    public function test_status_dos_projetos_conta_por_situacao(): void
    {
        Projeto::factory()->comStatus('orcamento')->count(3)->create();
        Projeto::factory()->comStatus('producao')->count(2)->create();
        Projeto::factory()->comStatus('concluido')->create();

        $this->actingAs(User::factory()->create())
            ->get(route('relatorios.index'))
            ->assertOk()
            ->assertViewHas('statusProjetos', function ($linhas) {
                $mapa = collect($linhas)->pluck('total', 'rotulo');

                return $mapa['Orçamento'] === 3
                    && $mapa['Produção'] === 2
                    && $mapa['Concluído'] === 1
                    && $mapa['Montagem'] === 0;
            });
    }

    public function test_top_materiais_ordena_pela_quantidade_em_saidas(): void
    {
        $usuario = User::factory()->create();
        $chapa = Material::factory()->create(['nome' => 'Chapa Muito Usada', 'unidade' => 'un']);
        $parafuso = Material::factory()->create(['nome' => 'Parafuso Pouco Usado', 'unidade' => 'un']);
        $semSaida = Material::factory()->create(['nome' => 'Material Sem Saida']);

        $this->registrarSaida($chapa, 40, $usuario);
        $this->registrarSaida($chapa, 20, $usuario); // total 60
        $this->registrarSaida($parafuso, 15, $usuario);
        // entrada não conta
        MovimentacaoEstoque::create([
            'material_id' => $parafuso->id,
            'tipo' => MovimentacaoEstoque::TIPO_ENTRADA,
            'quantidade' => 500,
            'usuario_id' => $usuario->id,
        ]);

        $this->actingAs($usuario)
            ->get(route('relatorios.index'))
            ->assertOk()
            ->assertViewHas('topMateriais', function ($materiais) use ($chapa, $parafuso, $semSaida) {
                $ids = collect($materiais)->pluck('id');

                return $materiais->first()->id === $chapa->id
                    && (float) $materiais->first()->quantidade_saida === 60.0
                    && $ids->contains($parafuso->id)
                    && ! $ids->contains($semSaida->id);
            });
    }

    private function registrarSaida(Material $material, float $quantidade, User $usuario): void
    {
        MovimentacaoEstoque::create([
            'material_id' => $material->id,
            'tipo' => MovimentacaoEstoque::TIPO_SAIDA,
            'quantidade' => $quantidade,
            'usuario_id' => $usuario->id,
        ]);
    }
}
