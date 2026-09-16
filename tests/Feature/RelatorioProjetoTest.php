<?php

namespace Tests\Feature;

use App\Models\Ambiente;
use App\Models\Configuracao;
use App\Models\Despesa;
use App\Models\HoraTrabalhada;
use App\Models\Material;
use App\Models\Projeto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: relatório do projeto em folha de impressão. Mostra custo e
// margem, por isso o acesso é restrito a administrador e projetista.
class RelatorioProjetoTest extends TestCase
{
    use RefreshDatabase;

    // Projeto com material, horas e despesas, para conferir os totais do
    // relatório contra os métodos de custo do model.
    private function projetoCompleto(array $sobrescreve = []): Projeto
    {
        Configuracao::definir('valor_hora', '50.00');

        $projeto = Projeto::factory()->comStatus('producao')->create($sobrescreve);
        $material = Material::factory()->create([
            'nome' => 'Chapa MDF 18mm',
            'unidade' => 'un',
            'estoque_atual' => 100,
            'custo_unitario' => 200,
        ]);
        $projeto->materiais()->attach($material->id, [
            'quantidade_prevista' => 10,
            'quantidade_reservada' => 10,
        ]);
        HoraTrabalhada::factory()->create(['projeto_id' => $projeto->id, 'quantidade_horas' => 8]);
        Despesa::factory()->create(['projeto_id' => $projeto->id, 'tipo' => 'frete', 'valor' => 150]);
        Despesa::factory()->create(['projeto_id' => $projeto->id, 'tipo' => 'outros', 'valor' => 50]);

        return $projeto->fresh();
    }

    public function test_relatorio_exige_autenticacao(): void
    {
        $projeto = Projeto::factory()->create();

        $this->get(route('projetos.relatorio', $projeto))->assertRedirect(route('login'));
    }

    public function test_funcionario_nao_acessa_o_relatorio(): void
    {
        $projeto = Projeto::factory()->create();

        // Perfil padrão é funcionário: não pode ver custo nem margem.
        $this->actingAs(User::factory()->create())
            ->get(route('projetos.relatorio', $projeto))
            ->assertForbidden();
    }

    public function test_administrador_e_projetista_acessam_o_relatorio(): void
    {
        $projeto = Projeto::factory()->create(['nome' => 'Cozinha Planejada']);

        foreach ([User::factory()->administrador(), User::factory()->projetista()] as $fabrica) {
            $this->actingAs($fabrica->create())
                ->get(route('projetos.relatorio', $projeto))
                ->assertOk()
                ->assertSee('Cozinha Planejada');
        }
    }

    public function test_relatorio_traz_os_totais_dos_metodos_do_model(): void
    {
        $projeto = $this->projetoCompleto(['valor_orcamento' => 5000]);

        $resposta = $this->actingAs(User::factory()->administrador()->create())
            ->get(route('projetos.relatorio', $projeto));

        // 10 x 200 = 2.000 de materiais, 8 h x 50 = 400 de mão de obra,
        // 150 + 50 = 200 de despesas, total 2.600.
        $this->assertSame(2000.0, $projeto->custoMateriais());
        $this->assertSame(400.0, $projeto->custoMaoDeObra());
        $this->assertSame(200.0, $projeto->custoDespesas());
        $this->assertSame(2600.0, $projeto->custoTotal());

        $resposta->assertOk()
            ->assertSee('R$ 2.000,00')
            ->assertSee('R$ 400,00')
            ->assertSee('R$ 200,00')
            ->assertSee('R$ 2.600,00')
            // Deslocamento (só o frete) destacado à parte.
            ->assertSee('R$ 150,00')
            // Líquido: 5.000 aprovados menos 2.600 de custo.
            ->assertSee('R$ 2.400,00');
    }

    public function test_subtotal_de_material_aparece_na_tabela(): void
    {
        $projeto = Projeto::factory()->create();
        $material = Material::factory()->create([
            'nome' => 'Puxador Alumínio',
            'custo_unitario' => 12.50,
            'estoque_atual' => 100,
        ]);
        $projeto->materiais()->attach($material->id, [
            'quantidade_prevista' => 8,
            'quantidade_reservada' => 8,
        ]);

        $this->actingAs(User::factory()->administrador()->create())
            ->get(route('projetos.relatorio', $projeto))
            ->assertOk()
            ->assertSee('Puxador Alumínio')
            // 8 x 12,50 = 100,00.
            ->assertSee('R$ 100,00');
    }

    public function test_sem_orcamento_aprovado_o_relatorio_nao_mostra_zero(): void
    {
        $projeto = $this->projetoCompleto(['valor_orcamento' => null]);

        $this->actingAs(User::factory()->administrador()->create())
            ->get(route('projetos.relatorio', $projeto))
            ->assertOk()
            ->assertSee('Não definido')
            ->assertDontSee('no prejuízo');
    }

    public function test_custo_acima_do_orcamento_e_sinalizado_como_prejuizo(): void
    {
        // Custo total de 2.600 contra 1.000 aprovados.
        $projeto = $this->projetoCompleto(['valor_orcamento' => 1000]);

        $this->actingAs(User::factory()->administrador()->create())
            ->get(route('projetos.relatorio', $projeto))
            ->assertOk()
            ->assertSee('no prejuízo')
            ->assertSee('-R$ 1.600,00');
    }

    public function test_relatorio_lista_os_ambientes_do_projeto(): void
    {
        $projeto = Projeto::factory()->create();
        Ambiente::factory()->create(['projeto_id' => $projeto->id, 'nome' => 'Cozinha']);
        Ambiente::factory()->create(['projeto_id' => $projeto->id, 'nome' => 'Dormitório']);

        $this->actingAs(User::factory()->administrador()->create())
            ->get(route('projetos.relatorio', $projeto))
            ->assertOk()
            ->assertSee('Cozinha')
            ->assertSee('Dormitório');
    }

    public function test_botao_do_relatorio_so_aparece_para_quem_pode_abrir(): void
    {
        $projeto = Projeto::factory()->create();
        $url = route('projetos.relatorio', $projeto);

        $this->actingAs(User::factory()->administrador()->create())
            ->get(route('projetos.show', $projeto))
            ->assertSee($url);

        $this->actingAs(User::factory()->create())
            ->get(route('projetos.show', $projeto))
            ->assertDontSee($url);
    }
    public function test_relatorio_agrupa_os_materiais_por_ambiente(): void
    {
        $projeto = Projeto::factory()->comStatus('producao')->create(['nome' => 'Projeto Teste']);
        $cozinha = Ambiente::factory()->create(['projeto_id' => $projeto->id, 'nome' => 'Cozinha']);
        $lavanderia = Ambiente::factory()->create(['projeto_id' => $projeto->id, 'nome' => 'Lavanderia']);
        $material = Material::factory()->create([
            'nome' => 'Chapa Branca',
            'unidade' => 'un',
            'estoque_atual' => 100,
            'custo_unitario' => 10,
        ]);

        $projeto->materiais()->attach($material->id, [
            'ambiente_id' => $cozinha->id,
            'quantidade_prevista' => 5,
            'quantidade_reservada' => 5,
        ]);
        $projeto->materiais()->attach($material->id, [
            'ambiente_id' => $lavanderia->id,
            'quantidade_prevista' => 3,
            'quantidade_reservada' => 3,
        ]);
        // Sem ambiente: sai no bloco "Geral", depois dos ambientes.
        $cola = Material::factory()->create([
            'nome' => 'Cola Rapida',
            'unidade' => 'un',
            'estoque_atual' => 100,
            'custo_unitario' => 4,
        ]);
        $projeto->materiais()->attach($cola->id, [
            'ambiente_id' => null,
            'quantidade_prevista' => 2,
            'quantidade_reservada' => 2,
        ]);

        $resposta = $this->actingAs(User::factory()->administrador()->create())
            ->get(route('projetos.relatorio', $projeto));

        $resposta->assertOk()
            // Mesmo material em dois blocos, com a quantidade e o subtotal de
            // cada ambiente, e o bloco geral no fim.
            ->assertSeeInOrder([
                'Cozinha',
                'Chapa Branca',
                'R$ 50,00',
                'Lavanderia',
                'Chapa Branca',
                'R$ 30,00',
                'Geral',
                'Cola Rapida',
                'R$ 8,00',
            ]);

        // Total de materiais soma as três linhas: 50 + 30 + 8.
        $this->assertSame(88.0, $projeto->fresh()->custoMateriais());
        $resposta->assertSee('R$ 88,00');
    }
}
