<?php

namespace App\Database\Factories;

use App\Models\BannerModel;

class BannerFactory extends BaseFactory
{
    protected string $model = BannerModel::class;

    protected function definition(): array
    {
        $faker = $this->faker();

        return [
            'badge'            => $faker->words(2, true),
            'titulo_linha1'    => $faker->words(2, true),
            'titulo_destaque'  => $faker->word(),
            'titulo_linha3'    => $faker->words(2, true),
            'descricao'        => $faker->sentence(15),
            'imagem'           => null,
            'gradient_overlay' => 'from-black/95 to-black/35',
            'ctas'             => json_encode([]),
            'ordem'            => $faker->numberBetween(1, 10),
            'ativo'            => 1,
        ];
    }
}
