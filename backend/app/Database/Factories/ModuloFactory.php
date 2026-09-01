<?php

namespace App\Database\Factories;

use App\Models\ModuloModel;

class ModuloFactory extends BaseFactory
{
    protected string $model = ModuloModel::class;

    protected function definition(): array
    {
        $faker = $this->faker();

        return [
            'trilha_id'      => null,
            'titulo'         => $faker->sentence(3),
            'descricao'      => $faker->sentence(10),
            'ordem_exibicao' => 1,
            'status'         => 'ativo',
        ];
    }
}
