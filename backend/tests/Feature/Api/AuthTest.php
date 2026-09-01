<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class AuthTest extends ApiTestCase
{
    use FeatureTestTrait;

    public function testLoginComSucesso(): void
    {
        $response = $this->withHeaders([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])->post('api/login', [
            'email' => 'admin@semed.gov.br',
            'password' => '12345678',
        ]);

        $response->assertStatus(200);
        $response->assertJSONFragment([
            'user' => [
                'email' => 'admin@semed.gov.br',
                'name' => 'Admin Teste',
            ],
        ]);
        $this->assertArrayHasKey('token', $this->jsonDecode($response));
    }

    public function testLoginComEmailInvalido(): void
    {
        $response = $this->withHeaders([
            'Content-Type' => 'application/json',
        ])->post('api/login', [
            'email' => 'email-invalido',
            'password' => '12345678',
        ]);

        $response->assertStatus(422);
        $response->assertJSONFragment([
            'errors' => [
                'email' => 'O campo email deve conter um endereço de email válido.',
            ],
        ]);
    }

    public function testLoginComEmailAusente(): void
    {
        $response = $this->withHeaders([
            'Content-Type' => 'application/json',
        ])->post('api/login', [
            'password' => '12345678',
        ]);

        $response->assertStatus(422);
        $this->assertArrayHasKey('errors', $this->jsonDecode($response));
    }

    public function testLoginComSenhaAusente(): void
    {
        $response = $this->withHeaders([
            'Content-Type' => 'application/json',
        ])->post('api/login', [
            'email' => 'admin@semed.gov.br',
        ]);

        $response->assertStatus(422);
        $this->assertArrayHasKey('errors', $this->jsonDecode($response));
    }

    public function testLoginComCredenciaisInvalidas(): void
    {
        $response = $this->withHeaders([
            'Content-Type' => 'application/json',
        ])->post('api/login', [
            'email' => 'admin@semed.gov.br',
            'password' => 'senha-errada',
        ]);

        $response->assertStatus(401);
        $response->assertJSONFragment([
            'error' => 'Credenciais inválidas.',
        ]);
    }

    public function testLoginComUsuarioInexistente(): void
    {
        $response = $this->withHeaders([
            'Content-Type' => 'application/json',
        ])->post('api/login', [
            'email' => 'nao-existe@semed.gov.br',
            'password' => '12345678',
        ]);

        $response->assertStatus(401);
        $response->assertJSONFragment([
            'error' => 'Credenciais inválidas.',
        ]);
    }

    public function testLoginRetornaRoleDoUsuario(): void
    {
        $response = $this->withHeaders([
            'Content-Type' => 'application/json',
        ])->post('api/login', [
            'email' => 'admin@semed.gov.br',
            'password' => '12345678',
        ]);

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertEquals('admin', $data['user']['role']);
    }

    public function testLoginProfessorRetornaRoleCorreta(): void
    {
        $response = $this->withHeaders([
            'Content-Type' => 'application/json',
        ])->post('api/login', [
            'email' => 'professor@semed.gov.br',
            'password' => '12345678',
        ]);

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertEquals('professor', $data['user']['role']);
    }

    public function testLoginNaoRetornaSenha(): void
    {
        $response = $this->withHeaders([
            'Content-Type' => 'application/json',
        ])->post('api/login', [
            'email' => 'admin@semed.gov.br',
            'password' => '12345678',
        ]);

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertArrayNotHasKey('password', $data['user']);
    }

    public function testLoginComUsuarioInativoRetorna403(): void
    {
        $db = \Config\Database::connect();
        $db->table('users')->where('id', 2)->update(['status' => 'inactive']);

        $response = $this->withHeaders([
            'Content-Type' => 'application/json',
        ])->post('api/login', [
            'email' => 'professor@semed.gov.br',
            'password' => '12345678',
        ]);

        $response->assertStatus(403);
        $response->assertJSONFragment([
            'error' => 'Usuário inativo. Entre em contato com o administrador.',
        ]);
    }
}
