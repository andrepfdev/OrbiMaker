<?php

namespace App\Database\Factories;

use App\Models\EscolaModel;

class EscolaFactory extends BaseFactory
{
    protected string $model = EscolaModel::class;

    protected function definition(): array
    {
        $faker = $this->faker();

        return [
            'nome'             => 'E.M. ' . $faker->lastName(),
            'escola_code'      => strtoupper($faker->bothify('ESC-###')),
            'inep_code'        => $faker->unique()->numerify('########'),
            'tipo_id'          => 1,
            'total_estudantes' => $faker->numberBetween(80, 600),
            'status'           => 'active',
            'endereco'         => $faker->streetAddress(),
            'regiao'           => $faker->city(),
            'telefone'         => $faker->numerify('(##) 3###-####'),
            'gestor'           => $faker->name(),
        ];
    }
}
