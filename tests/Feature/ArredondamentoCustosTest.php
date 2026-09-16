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

// Teste funcional: material vendido por metro gera subtotal com fração de
// centavo. O documento que vai para o cliente precisa fechar, então cada linha
// é arredondada antes de entrar no total (RF40, RF41).
class ArredondamentoCustosTest extends TestCase
{
    use RefreshDatabase;

    // Fita de borda a R$ 2,30 o metro em dois ambientes: 16,25 m dão R$ 37,375
    // e 3,75 m dão R$ 8,625. Somando os valores cheios o total seria R$ 46,00,
    // mas as linhas impressas mostram R$ 37,38 e R$ 8,63, que somam R$ 46,01.
    private function projetoComFitaEmDoisAmbientes(): Projeto
    {
        $projeto = Projeto::factory()->comStatus('producao')->create(['nome' => 'Projeto Teste']);
        $cozinha = Ambiente::factory()->create(['projeto_id' => $projeto->id, 'nome' => 'Cozinha']);
        $lavanderia = Ambiente::factory()->create(['projeto_id' => $projeto->id, 'nome' => 'Lavanderia']);

        $fita = Material::factory()->create([
            'nome' => 'Fita de Borda Branca 22mm',
            'categoria' => 'Fita de Borda',
            'unidade' => 'm',
            'estoque_atual' => 500,
            'custo_unitario' => 2.30,
        ]);

        $projeto->materiais()->attach($fita->id, [
            'ambiente_id' => $cozinha->id,
            'quantidade_prevista' => 16.25,
            'quantidade_reservada' => 16.25,
        ]);
        $projeto->materiais()->attach($fita->id, [
            'ambiente_id' => $lavanderia->id,
            'quantidade_prevista' => 3.75,
            'quantidade_reservada' => 3.75,
        ]);

        return $projeto->fresh();
    }

    public function test_subtotal_da_linha_fecha_no_centavo(): void
    {
        $projeto = $this->projetoComFitaEmDoisAmbientes();

        $subtotais = $projeto->materiais
            ->map(fn (Material $material) => $material->subtotalPrevistoNoProjeto())
            ->all();

        $this->assertSame([37.38, 8.63], $subtotais);
    }

    public function test_total_de_materiais_e_a_soma_das_linhas_arredondadas(): void
    {
        $projeto = $this->projetoComFitaEmDoisAmbientes();

        // Somando os valores cheios daria 46,00, que não bate com as linhas.
        $this->assertSame(46.01, $projeto->custoMateriais());
    }

    public function test_relatorio_imprime_total_igual_a_soma_das_linhas(): void
    {
        $projeto = $this->projetoComFitaEmDoisAmbientes();

        $this->actingAs(User::factory()->administrador()->create())
            ->get(route('projetos.relatorio', $projeto))
            ->assertOk()
            ->assertSeeInOrder(['R$ 37,38', 'R$ 8,63', 'R$ 46,01'])
            ->assertDontSee('R$ 46,00');
    }

    public function test_tela_de_custos_mostra_o_mesmo_total_do_relatorio(): void
    {
        $projeto = $this->projetoComFitaEmDoisAmbientes();

        $this->actingAs(User::factory()->administrador()->create())
            ->get(route('projetos.custos.show', $projeto))
            ->assertOk()
            ->assertSee('R$ 46,01')
            ->assertDontSee('R$ 46,00');
    }

    // Mão de obra é o outro componente que pode gerar fração de centavo, quando
    // o valor da hora é quebrado. Despesas não correm esse risco, o valor já é
    // gravado com duas casas.
    public function test_custo_total_soma_componentes_ja_arredondados(): void
    {
        Configuracao::definir('valor_hora', '33.33');

        $projeto = $this->projetoComFitaEmDoisAmbientes();
        HoraTrabalhada::factory()->create([
            'projeto_id' => $projeto->id,
            'quantidade_horas' => 7.5,
        ]);
        Despesa::factory()->create([
            'projeto_id' => $projeto->id,
            'tipo' => 'outros',
            'valor' => 120,
        ]);

        $projeto = $projeto->fresh();

        // 7,5 h x 33,33 = 249,975, que fecha em 249,98.
        $this->assertSame(249.98, $projeto->custoMaoDeObra());
        $this->assertSame(120.0, $projeto->custoDespesas());

        // 46,01 + 249,98 + 120,00, sem sobra de fração no meio do caminho.
        $this->assertSame(415.99, $projeto->custoTotal());
    }
}
