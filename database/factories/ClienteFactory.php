<?php

namespace Database\Factories;

use App\Models\Cliente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cliente>
 */
class ClienteFactory extends Factory
{
    protected $model = Cliente::class;

    public function definition(): array
    {
        return [
            'nome' => fake()->name(),
            'telefone' => fake()->numerify('(11) 9####-####'),
            'email' => fake()->unique()->safeEmail(),
            'tipo' => fake()->randomElement(['residencial', 'comercial']),
            'cidade' => fake()->randomElement(['São Paulo - SP', 'Guarulhos - SP', 'Santos - SP', 'Osasco - SP']),
        ];
    }

    public function comercial(): static
    {
        return $this->state(fn (array $atributos) => ['tipo' => 'comercial']);
    }

    public function residencial(): static
    {
        return $this->state(fn (array $atributos) => ['tipo' => 'residencial']);
    }
}
