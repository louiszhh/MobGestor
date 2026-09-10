<?php

namespace Tests\Feature;

use App\Models\Projeto;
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
}
