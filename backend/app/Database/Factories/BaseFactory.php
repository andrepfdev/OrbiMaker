<?php

namespace App\Database\Factories;

use Faker\Factory as FakerFactory;
use Faker\Generator;

/**
 * Base para fabricação de dados fake (equivalente às factories do Laravel).
 *
 * Depende de fakerphp/faker, instalado apenas como dependência de dev — por
 * isso factories só devem ser usadas por seeders de demonstração (dev) e
 * pelo TestSeeder, nunca em código que rode em produção.
 */
abstract class BaseFactory
{
    protected string $model;

    private static ?Generator $faker = null;

    protected function faker(): Generator
    {
        return self::$faker ??= FakerFactory::create('pt_BR');
    }

    /**
     * Definição padrão dos campos fake do registro.
     */
    abstract protected function definition(): array;

    /**
     * Ajusta o array antes de um insert cru (fora do Model), ex.: hashear senha.
     * Por padrão não faz nada além de devolver os dados como estão.
     */
    protected function prepareForRawInsert(array $data): array
    {
        return $data;
    }

    public function make(array $overrides = []): array
    {
        return array_merge($this->definition(), $overrides);
    }

    public function makeMany(int $count, array $overrides = []): array
    {
        return array_map(fn () => $this->make($overrides), range(1, $count));
    }

    /**
     * Array pronto para insert direto via Query Builder (respeita IDs/hashes
     * explícitos passados em $overrides).
     */
    public function raw(array $overrides = []): array
    {
        return $this->prepareForRawInsert($this->make($overrides));
    }

    /**
     * Persiste via Model (aplica hooks como hash de senha e geração de hash
     * público) e retorna o registro criado.
     */
    public function create(array $overrides = [])
    {
        $model = new $this->model();
        // Dados fabricados são internos e confiáveis; pula a validação de
        // regras pensadas para entrada de usuário via API.
        $id = $model->skipValidation(true)->insert($this->make($overrides));

        return $model->find($id);
    }

    public function createMany(int $count, array $overrides = []): array
    {
        return array_map(fn () => $this->create($overrides), range(1, $count));
    }
}
