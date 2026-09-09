<?php

namespace Database\Factories;

use App\Models\Funcionario;
use App\Models\User;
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
            'foto_url' => null,
            'user_id' => null,
        ];
    }

    // Funcionário com login no sistema (habilita RF28, RF29).
    public function comAcesso(?User $user = null): static
    {
        return $this->state(fn (array $atributos) => [
            'user_id' => $user?->id ?? User::factory(),
        ]);
    }
}
