<?php

namespace Database\Factories;

use App\Models\Despesa;
use App\Models\Projeto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Despesa>
 */
class DespesaFactory extends Factory
{
    protected $model = Despesa::class;

    public function definition(): array
    {
        return [
            'projeto_id' => Projeto::factory(),
            'tipo' => fake()->randomElement(array_keys(Despesa::TIPOS)),
            'descricao' => fake()->optional()->sentence(3),
            'valor' => fake()->randomFloat(2, 20, 800),
        ];
    }

    public function frete(): static
    {
        return $this->state(fn (array $atributos) => ['tipo' => 'frete']);
    }
}
