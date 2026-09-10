<?php

namespace Tests\Unit;

use App\Support\CalculadoraFitaBorda;
use PHPUnit\Framework\TestCase;

// Teste unitário: fórmula da metragem de fita de borda (RF38, RF39).
class CalculadoraFitaBordaTest extends TestCase
{
    public function test_soma_a_dimensao_de_cada_lado_selecionado(): void
    {
        // Peça 2,75 x 0,6 m, fita em 2 lados compridos e 1 curto.
        $metragem = CalculadoraFitaBorda::metragem(2.75, 0.6, 2, 1);

        $this->assertSame(6.1, $metragem);
    }

    public function test_multiplica_pelo_numero_de_pecas(): void
    {
        $metragem = CalculadoraFitaBorda::metragem(2.0, 0.5, 2, 2, 3);

        // Por peça: 2*2 + 2*0,5 = 5. Vezes 3 peças = 15.
        $this->assertSame(15.0, $metragem);
    }

    public function test_zero_lados_resulta_em_zero(): void
    {
        $this->assertSame(0.0, CalculadoraFitaBorda::metragem(2.0, 0.5, 0, 0));
    }

    public function test_limita_lados_entre_0_e_2_e_pecas_no_minimo_1(): void
    {
        // Lados acima de 2 são tratados como 2; peças abaixo de 1 viram 1.
        $this->assertSame(4.0, CalculadoraFitaBorda::metragem(2.0, 1.0, 5, 0, 0));
    }
}
