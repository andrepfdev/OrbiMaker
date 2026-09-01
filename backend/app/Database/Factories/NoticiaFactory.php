<?php

namespace App\Database\Factories;

use App\Models\NoticiaModel;

class NoticiaFactory extends BaseFactory
{
    protected string $model = NoticiaModel::class;

    protected function definition(): array
    {
        $faker = $this->faker();

        return [
            'tipo'            => $faker->randomElement(['Evento', 'Material novo', 'Webinar gravado', 'Aviso', 'Resultado']),
            'titulo'          => $faker->sentence(6),
            'descricao'       => $faker->sentence(15),
            'corpo'           => '<p>' . $faker->paragraph(4) . '</p>',
            'capa_url'        => null,
            'publicada'       => true,
            'destaque'        => false,
            'data_publicacao' => $faker->dateTimeBetween('-60 days', 'now')->format('Y-m-d'),
            'criado_por'      => null,
        ];
    }
}
