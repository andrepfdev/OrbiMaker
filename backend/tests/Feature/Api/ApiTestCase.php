<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Tests\Support\Database\Seeds\TestSeeder;

abstract class ApiTestCase extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $seed    = TestSeeder::class;
    protected $migrate = false;
    protected $namespace = 'App';

    protected function setUp(): void
    {
        parent::setUp();
        // CI4 FeatureTestTrait only populates $_POST for POST requests; PUT/PATCH/DELETE
        // params are lost unless the body is formatted as JSON.
        $this->withBodyFormat('json');
    }

    protected function getApiToken(array $user = ['id' => 1, 'role' => 'admin']): string
    {
        $config = new \Config\JWT();
        $payload = [
            'iss'  => base_url(),
            'iat'  => time(),
            'exp'  => time() + $config->ttl,
            'sub'  => $user['id'],
            'role' => $user['role'],
        ];

        // Claim opcional de e-mail (usado por endpoints que enviam e-mail ao usuário logado)
        if (isset($user['email'])) {
            $payload['email'] = $user['email'];
        }

        return \Firebase\JWT\JWT::encode($payload, $config->secret, 'HS256');
    }

    protected function withAuth(array $user = ['id' => 1, 'role' => 'admin']): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->getApiToken($user),
        ];
    }

    protected function jsonDecode($response): array
    {
        return json_decode($response->getJSON(), true) ?? [];
    }
}
