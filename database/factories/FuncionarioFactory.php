<?php

namespace Database\Factories;

use App\Models\Funcionario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Funcionario>
 */
class FuncionarioFactory extends Factory
{
    protected $model = Funcionario::class;

    public function definition(): array
    {
        return [
            'nome' => fake()->name(),
            'funcao' => fake()->randomElement(['Marceneiro', 'Montador', 'Auxiliar', 'Projetista']),
            'foto' => null,
            'ativo' => true,
        ];
    }

    public function inativo(): static
    {
        return $this->state(fn (array $atributos) => ['ativo' => false]);
    }
}
