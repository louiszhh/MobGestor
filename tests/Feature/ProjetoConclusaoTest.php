<?php

namespace Tests\Feature;

use App\Models\ItemChecklist;
use App\Models\Material;
use App\Models\Projeto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: concluido_em é preenchido ao concluir o projeto e limpo se o
// status voltar para outro valor (base do faturamento por mês, RF43).
class ProjetoConclusaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_concluir_o_projeto_preenche_concluido_em(): void
    {
        $projeto = Projeto::factory()->comStatus('producao')->create();
        $this->assertNull($projeto->concluido_em);

        $projeto->update(['status' => 'concluido']);

        $this->assertNotNull($projeto->fresh()->concluido_em);
    }

    public function test_tirar_o_projeto_de_concluido_limpa_concluido_em(): void
    {
        $projeto = Projeto::factory()->comStatus('concluido')->create();
        $this->assertNotNull($projeto->concluido_em);

        $projeto->update(['status' => 'montagem']);

        $this->assertNull($projeto->fresh()->concluido_em);
    }

    public function test_projeto_criado_ja_concluido_ganha_concluido_em(): void
    {
        $projeto = Projeto::factory()->comStatus('concluido')->create();

        $this->assertNotNull($projeto->concluido_em);
    }

    public function test_reeditar_projeto_concluido_sem_mudar_status_mantem_a_data_original(): void
    {
        $data = now()->subMonths(2)->startOfDay();
        $projeto = Projeto::factory()->comStatus('concluido')->create(['concluido_em' => $data]);

        $projeto->update(['nome' => 'Nome Novo']);

        $this->assertTrue($projeto->fresh()->concluido_em->equalTo($data));
    }

    public function test_concluir_projeto_ja_com_data_nao_sobrescreve(): void
    {
        $data = now()->subMonth()->startOfDay();
        $projeto = Projeto::factory()->comStatus('producao')->create();
        // Simula um valor já definido antes de concluir.
        $projeto->forceFill(['concluido_em' => $data]);
        $projeto->save();

        $projeto->update(['status' => 'concluido']);

        $this->assertTrue($projeto->fresh()->concluido_em->equalTo($data));
    }

    public function test_concluir_projeto_sem_checklist_desconta_estoque_e_libera_reserva(): void
    {
        $material = Material::factory()->create(['estoque_atual' => 100]);
        $projeto = Projeto::factory()->comStatus('producao')->create();
        $projeto->materiais()->attach($material->id, [
            'quantidade_prevista' => 30,
            'quantidade_reservada' => 30,
        ]);

        $this->actingAs(User::factory()->create());
        $projeto->update(['status' => 'concluido']);

        // Nada passou pelo checklist: a diferença inteira (30) é descontada agora.
        $this->assertDatabaseHas('materiais', ['id' => $material->id, 'estoque_atual' => 70]);
        $this->assertDatabaseHas('projeto_material', [
            'projeto_id' => $projeto->id,
            'material_id' => $material->id,
            'quantidade_reservada' => 0,
        ]);
        $this->assertDatabaseHas('movimentacoes_estoque', [
            'material_id' => $material->id,
            'tipo' => 'saida',
            'quantidade' => 30,
        ]);
    }

    public function test_concluir_projeto_com_checklist_parcial_desconta_so_a_diferenca(): void
    {
        $material = Material::factory()->create(['estoque_atual' => 100]);
        $projeto = Projeto::factory()->comStatus('producao')->create();
        $projeto->materiais()->attach($material->id, [
            'quantidade_prevista' => 30,
            'quantidade_reservada' => 30,
        ]);
        // 12 dessas 30 já foram baixadas via checklist (RF32), antes da conclusão.
        ItemChecklist::factory()->create([
            'projeto_id' => $projeto->id,
            'material_id' => $material->id,
            'quantidade_total' => 12,
            'quantidade_concluida' => 12,
            'status' => 'concluido',
        ]);
        $material->decrement('estoque_atual', 12);

        $this->actingAs(User::factory()->create());
        $projeto->update(['status' => 'concluido']);

        // Só a diferença (30 - 12 = 18) é descontada na conclusão, não os 30 inteiros.
        $this->assertDatabaseHas('materiais', ['id' => $material->id, 'estoque_atual' => 70]);
        $this->assertDatabaseHas('projeto_material', [
            'projeto_id' => $projeto->id,
            'material_id' => $material->id,
            'quantidade_reservada' => 0,
        ]);
        $this->assertDatabaseHas('movimentacoes_estoque', [
            'material_id' => $material->id,
            'tipo' => 'saida',
            'quantidade' => 18,
        ]);
    }
    // Material vinculado em dois ambientes do mesmo projeto: a conclusão
    // compara o total previsto das duas linhas com o que o checklist já baixou,
    // e não cada linha separadamente.
    public function test_concluir_projeto_soma_as_linhas_do_mesmo_material_antes_da_baixa(): void
    {
        $material = Material::factory()->create(['estoque_atual' => 100]);
        $projeto = Projeto::factory()->comStatus('producao')->create();
        $projeto->materiais()->attach($material->id, [
            'quantidade_prevista' => 20,
            'quantidade_reservada' => 20,
        ]);
        $projeto->materiais()->attach($material->id, [
            'quantidade_prevista' => 15,
            'quantidade_reservada' => 15,
        ]);
        // 12 dos 35 previstos já saíram pelo checklist antes da conclusão.
        ItemChecklist::factory()->create([
            'projeto_id' => $projeto->id,
            'material_id' => $material->id,
            'quantidade_total' => 12,
            'quantidade_concluida' => 12,
            'status' => 'concluido',
        ]);
        $material->decrement('estoque_atual', 12);

        $this->actingAs(User::factory()->create());
        $projeto->update(['status' => 'concluido']);

        // 20 + 15 - 12 = 23 descontados agora, numa única saída.
        $this->assertDatabaseHas('materiais', ['id' => $material->id, 'estoque_atual' => 65]);
        $this->assertDatabaseHas('movimentacoes_estoque', [
            'material_id' => $material->id,
            'tipo' => 'saida',
            'quantidade' => 23,
        ]);
        $this->assertSame(0.0, (float) $material->fresh()->quantidadeReservadaEmProjetosAtivos());
    }
}
