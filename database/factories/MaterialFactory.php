<?php

namespace Database\Factories;

use App\Models\Material;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Material>
 */
class MaterialFactory extends Factory
{
    protected $model = Material::class;

    public function definition(): array
    {
        $estoqueAtual = fake()->numberBetween(0, 500);

        return [
            'nome' => fake()->words(2, true),
            'categoria' => fake()->randomElement(Material::CATEGORIAS),
            'especificacao' => fake()->randomElement(['2750x1850', '22mm', '3,5x16mm', '450mm', null]),
            'codigo' => null,
            'unidade' => fake()->randomElement(['un', 'm', 'par']),
            'estoque_atual' => $estoqueAtual,
            'estoque_minimo' => fake()->numberBetween(5, 100),
            'custo_unitario' => fake()->randomFloat(2, 1, 900),
            'localizacao' => fake()->randomElement(['Depósito A', 'Depósito B', 'Depósito C', null]),
        ];
    }

    // Material sem nenhuma unidade em estoque.
    public function semEstoque(): static
    {
        return $this->state(fn (array $atributos) => ['estoque_atual' => 0]);
    }

    // Material com estoque atual igual ou abaixo do minimo.
    public function estoqueBaixo(): static
    {
        return $this->state(fn (array $atributos) => [
            'estoque_atual' => 3,
            'estoque_minimo' => 10,
        ]);
    }
}
