<?php

namespace App\Database\Factories;

use App\Models\MissaoModel;

class MissaoFactory extends BaseFactory
{
    protected string $model = MissaoModel::class;

    protected function definition(): array
    {
        $faker = $this->faker();

        return [
            'jornada_id'      => null,
            'titulo'         => $faker->sentence(3),
            'descricao'      => $faker->sentence(10),
            'ordem_exibicao' => 1,
            'status'         => 'ativo',
        ];
    }
}
