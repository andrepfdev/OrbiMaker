<?php

namespace App\Database\Factories;

use App\Models\AlternativaModel;

class AlternativaFactory extends BaseFactory
{
    protected string $model = AlternativaModel::class;

    protected function definition(): array
    {
        $faker = $this->faker();

        return [
            'questao_id'     => null,
            'texto'          => $faker->sentence(6),
            'correta'        => false,
            'ordem_exibicao' => 1,
        ];
    }
}
