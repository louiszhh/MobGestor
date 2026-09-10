<?php

namespace Database\Factories;

use App\Models\Funcionario;
use App\Models\HoraTrabalhada;
use App\Models\Projeto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HoraTrabalhada>
 */
class HoraTrabalhadaFactory extends Factory
{
    protected $model = HoraTrabalhada::class;

    public function definition(): array
    {
        return [
            'funcionario_id' => Funcionario::factory(),
            'projeto_id' => Projeto::factory(),
            'data' => fake()->dateTimeBetween('-1 month', 'now'),
            'quantidade_horas' => fake()->randomFloat(2, 1, 8),
        ];
    }
}
