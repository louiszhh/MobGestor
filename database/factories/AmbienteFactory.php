<?php

namespace Database\Factories;

use App\Models\Ambiente;
use App\Models\Projeto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ambiente>
 */
class AmbienteFactory extends Factory
{
    protected $model = Ambiente::class;

    public function definition(): array
    {
        return [
            'projeto_id' => Projeto::factory(),
            'nome' => fake()->randomElement(['Cozinha', 'Lavanderia', 'Sala de Estar', 'Closet', 'Banheiro', 'Dormitório']),
            'descricao' => fake()->optional()->sentence(4),
        ];
    }
}
