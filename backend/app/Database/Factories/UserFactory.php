<?php

namespace App\Database\Factories;

use App\Models\UserModel;

class UserFactory extends BaseFactory
{
    protected string $model = UserModel::class;

    protected function definition(): array
    {
        $faker = $this->faker();

        return [
            'name'      => $faker->name(),
            'email'     => $faker->unique()->safeEmail(),
            'matricula' => $faker->unique()->numerify('######'),
            'whatsapp'  => $faker->numerify('(##) 9####-####'),
            'password'  => 'OrbiMaker@2026',
            'school_id' => null,
            'status'    => 'active',
        ];
    }

    protected function prepareForRawInsert(array $data): array
    {
        $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);

        return $data;
    }
}
