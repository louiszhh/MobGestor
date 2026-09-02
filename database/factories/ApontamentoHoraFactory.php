<?php

namespace Database\Factories;

use App\Models\ApontamentoHora;
use App\Models\Funcionario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApontamentoHora>
 */
class ApontamentoHoraFactory extends Factory
{
    protected $model = ApontamentoHora::class;

    public function definition(): array
    {
        return [
            'funcionario_id' => Funcionario::factory(),
            'projeto_id' => null,
            'data' => fake()->dateTimeBetween('-1 month', 'now'),
            'quantidade_horas' => fake()->randomFloat(2, 1, 8),
            'tipo' => 'extra',
            'observacao' => null,
        ];
    }
}
