<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: listagem de materiais e filtro por categoria (RF01 a RF10).
class MateriaisListagemTest extends TestCase
{
    use RefreshDatabase;

    public function test_listagem_exige_autenticacao(): void
    {
        $this->get(route('materiais.index'))->assertRedirect(route('login'));
    }

    public function test_listagem_mostra_os_materiais_cadastrados(): void
    {
        Material::factory()->create(['nome' => 'Chapa MDF 18mm Branco']);

        $this->actingAs(User::factory()->create())
            ->get(route('materiais.index'))
            ->assertOk()
            ->assertSee('Chapa MDF 18mm Branco');
    }

    public function test_filtro_por_categoria_retorna_apenas_a_categoria_escolhida(): void
    {
        Material::factory()->create(['nome' => 'Chapa Carvalho', 'categoria' => 'Chapas']);
        Material::factory()->create(['nome' => 'Parafuso 3,5x16', 'categoria' => 'Parafusos']);

        $this->actingAs(User::factory()->create())
            ->get(route('materiais.index', ['categoria' => 'Chapas']))
            ->assertOk()
            ->assertSee('Chapa Carvalho')
            ->assertDontSee('Parafuso 3,5x16');
    }

    public function test_busca_por_nome_filtra_a_lista(): void
    {
        Material::factory()->create(['nome' => 'Puxador Alumínio 192mm']);
        Material::factory()->create(['nome' => 'Cola de Contato 195g']);

        $this->actingAs(User::factory()->create())
            ->get(route('materiais.index', ['busca' => 'puxador']))
            ->assertOk()
            ->assertSee('Puxador Alumínio 192mm')
            ->assertDontSee('Cola de Contato 195g');
    }

    public function test_listagem_mostra_o_badge_de_situacao_correto_por_material(): void
    {
        // RF17: alerta de estoque minimo, comparando estoque_atual com estoque_minimo.
        Material::factory()->create(['nome' => 'Material Disponível', 'estoque_atual' => 50, 'estoque_minimo' => 10]);
        Material::factory()->estoqueBaixo()->create(['nome' => 'Material Estoque Baixo']);
        Material::factory()->semEstoque()->create(['nome' => 'Material Sem Estoque']);

        $resposta = $this->actingAs(User::factory()->create())->get(route('materiais.index'));

        $resposta->assertOk();
        $resposta->assertSeeInOrder(['Material Disponível', 'badge-situacao--disponivel', 'Disponível'], false);
        $resposta->assertSeeInOrder(['Material Estoque Baixo', 'badge-situacao--baixo', 'Estoque baixo'], false);
        $resposta->assertSeeInOrder(['Material Sem Estoque', 'badge-situacao--sem_estoque', 'Sem estoque'], false);
    }

    public function test_cards_de_indicador_contam_por_situacao_de_estoque(): void
    {
        Material::factory()->create(['estoque_atual' => 50, 'estoque_minimo' => 10]);
        Material::factory()->estoqueBaixo()->create();
        Material::factory()->semEstoque()->create();

        $resposta = $this->actingAs(User::factory()->create())
            ->get(route('materiais.index'));

        $resposta->assertOk();
        $resposta->assertViewHas('totais', function (array $totais) {
            return $totais['total'] === 3
                && $totais['disponiveis'] === 1
                && $totais['baixo'] === 1
                && $totais['sem_estoque'] === 1;
        });
    }
}
