<?php

namespace Tests\Unit;

use App\Models\Material;
use PHPUnit\Framework\TestCase;

// Teste unitario: regra de situacao de estoque do model, sem banco.
class MaterialTest extends TestCase
{
    public function test_sem_estoque_quando_quantidade_atual_e_zero(): void
    {
        $material = new Material(['estoque_atual' => 0, 'estoque_minimo' => 10]);

        $this->assertSame('sem_estoque', $material->situacaoEstoque());
        $this->assertSame('Sem estoque', $material->rotuloSituacaoEstoque());
    }

    public function test_estoque_baixo_quando_atual_menor_ou_igual_ao_minimo(): void
    {
        $material = new Material(['estoque_atual' => 10, 'estoque_minimo' => 10]);

        $this->assertSame('baixo', $material->situacaoEstoque());
        $this->assertSame('Estoque baixo', $material->rotuloSituacaoEstoque());
    }

    public function test_disponivel_quando_atual_acima_do_minimo(): void
    {
        $material = new Material(['estoque_atual' => 50, 'estoque_minimo' => 10]);

        $this->assertSame('disponivel', $material->situacaoEstoque());
        $this->assertSame('Disponível', $material->rotuloSituacaoEstoque());
    }

    public function test_nivel_de_estoque_usa_tres_vezes_o_minimo_como_barra_cheia(): void
    {
        $nivel = fn (float $atual, float $minimo) => (new Material(['estoque_atual' => $atual, 'estoque_minimo' => $minimo]))
            ->percentualNivelEstoque();

        $this->assertSame(100, $nivel(30, 10));
        $this->assertSame(100, $nivel(500, 10));
        $this->assertSame(33, $nivel(10, 10));
        $this->assertSame(50, $nivel(15, 10));
        $this->assertSame(100, $nivel(5, 0));
        $this->assertSame(6, $nivel(0, 10));
        $this->assertSame(6, $nivel(0.1, 10));
    }

    public function test_existem_oito_categorias(): void
    {
        $this->assertCount(8, Material::CATEGORIAS);
        $this->assertContains('Chapas', Material::CATEGORIAS);
        $this->assertContains('Perfis para Portas', Material::CATEGORIAS);
    }
}
