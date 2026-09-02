<?php

namespace Database\Factories;

use App\Models\CalculoFita;
use App\Models\Projeto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CalculoFita>
 */
class CalculoFitaFactory extends Factory
{
    protected $model = CalculoFita::class;

    public function definition(): array
    {
        $comprimento = fake()->numberBetween(300, 2750);
        $largura = fake()->numberBetween(200, 600);
        $pecas = fake()->numberBetween(1, 12);
        $lados = fake()->numberBetween(1, 4);

        return [
            'projeto_id' => Projeto::factory(),
            'descricao' => fake()->randomElement(['Prateleiras', 'Portas', 'Laterais', 'Tampo']),
            'comprimento_mm' => $comprimento,
            'largura_mm' => $largura,
            'quantidade_pecas' => $pecas,
            'lados_com_fita' => $lados,
            'metragem_calculada' => CalculoFita::calcularMetragem($comprimento, $largura, $pecas, $lados),
        ];
    }
}
