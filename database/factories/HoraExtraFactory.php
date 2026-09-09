<?php

namespace Database\Factories;

use App\Models\Funcionario;
use App\Models\HoraExtra;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HoraExtra>
 */
class HoraExtraFactory extends Factory
{
    protected $model = HoraExtra::class;

    public function definition(): array
    {
        $horas = fake()->randomFloat(2, 1, 20);

        return [
            'funcionario_id' => Funcionario::factory(),
            'data' => fake()->dateTimeBetween('-2 months', 'now'),
            'quantidade_horas' => $horas,
            'valor_calculado' => HoraExtra::calcularValor($horas),
        ];
    }
}
