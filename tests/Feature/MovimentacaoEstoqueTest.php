<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\MovimentacaoEstoque;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: listagem do historico de movimentacoes de estoque (RF16).
class MovimentacaoEstoqueTest extends TestCase
{
    use RefreshDatabase;

    public function test_listagem_exige_autenticacao(): void
    {
        $this->get(route('materiais.movimentacoes.index'))->assertRedirect(route('login'));
    }

    public function test_listagem_mostra_as_movimentacoes_mais_recentes_primeiro(): void
    {
        $material = Material::factory()->create(['nome' => 'Chapa MDF 18mm Branco']);
        $usuario = User::factory()->create();

        $antiga = MovimentacaoEstoque::create([
            'material_id' => $material->id,
            'tipo' => 'entrada',
            'quantidade' => 10,
            'usuario_id' => $usuario->id,
        ]);
        // 'created_at' nao esta no $fillable (e definido automaticamente pelo
        // Eloquent), entao a data antiga precisa ser forcada depois do create.
        $antiga->forceFill(['created_at' => now()->subDay()])->save();

        $recente = MovimentacaoEstoque::create([
            'material_id' => $material->id,
            'tipo' => 'saida',
            'quantidade' => 4,
            'usuario_id' => $usuario->id,
        ]);

        $resposta = $this->actingAs($usuario)->get(route('materiais.movimentacoes.index'));

        $resposta->assertOk();

        $posicaoRecente = strpos($resposta->getContent(), 'Saída');
        $posicaoAntiga = strpos($resposta->getContent(), 'Entrada');

        $this->assertNotFalse($posicaoRecente);
        $this->assertNotFalse($posicaoAntiga);
        $this->assertLessThan($posicaoAntiga, $posicaoRecente);
    }

    public function test_listagem_filtra_por_material(): void
    {
        $materialA = Material::factory()->create(['nome' => 'Material A']);
        $materialB = Material::factory()->create(['nome' => 'Material B']);
        $usuario = User::factory()->create();

        MovimentacaoEstoque::create([
            'material_id' => $materialA->id,
            'tipo' => 'entrada',
            'quantidade' => 10,
            'usuario_id' => $usuario->id,
        ]);

        MovimentacaoEstoque::create([
            'material_id' => $materialB->id,
            'tipo' => 'entrada',
            'quantidade' => 20,
            'usuario_id' => $usuario->id,
        ]);

        $resposta = $this->actingAs($usuario)
            ->get(route('materiais.movimentacoes.index', ['material_id' => $materialA->id]));

        $resposta->assertOk();
        $resposta->assertViewHas('movimentacoes', function ($movimentacoes) use ($materialA) {
            return $movimentacoes->count() === 1
                && $movimentacoes->first()->material_id === $materialA->id;
        });
    }
}
