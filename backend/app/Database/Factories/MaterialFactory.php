<?php

namespace App\Database\Factories;

use App\Models\MaterialModel;

class MaterialFactory extends BaseFactory
{
    protected string $model = MaterialModel::class;

    protected function definition(): array
    {
        $faker = $this->faker();
        $tipo  = $faker->randomElement(['video', 'texto', 'arquivo']);

        return [
            'missao_id'      => null,
            'titulo'         => $faker->sentence(4),
            'descricao'      => $faker->sentence(8),
            'tipo'           => $tipo,
            'url'            => $tipo === 'video' ? 'https://www.youtube.com/embed/dQw4w9WgXcQ' : '#',
            'ordem_exibicao' => 1,
            'conteudo_html'  => $tipo === 'texto' ? '<p>' . $faker->paragraph(5) . '</p>' : null,
            'duracao'        => $faker->numberBetween(5, 30) . 'min',
        ];
    }
}
