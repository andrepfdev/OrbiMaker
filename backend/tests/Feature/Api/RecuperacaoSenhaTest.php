<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class RecuperacaoSenhaTest extends ApiTestCase
{
    use FeatureTestTrait;

    // --- recuperarSenha ---

    public function testRecuperarSenhaComEmailValido(): void
    {
        $response = $this->withHeaders([
            'Content-Type' => 'application/json',
        ])->post('api/auth/recuperar-senha', [
            'email' => 'admin@orbimaker.com.br',
        ]);

        $response->assertStatus(200);
        $response->assertJSONFragment([
            'message' => 'Se o e-mail estiver cadastrado, você receberá as instruções de recuperação.',
        ]);
    }

    public function testRecuperarSenhaComEmailInexistente(): void
    {
        // Por segurança retorna 200 mesmo sem encontrar o usuário
        $response = $this->withHeaders([
            'Content-Type' => 'application/json',
        ])->post('api/auth/recuperar-senha', [
            'email' => 'nao-existe@orbimaker.com.br',
        ]);

        $response->assertStatus(200);
        $response->assertJSONFragment([
            'message' => 'Se o e-mail estiver cadastrado, você receberá as instruções de recuperação.',
        ]);
    }

    public function testRecuperarSenhaSemEmailRetorna422(): void
    {
        $response = $this->withHeaders([
            'Content-Type' => 'application/json',
        ])->post('api/auth/recuperar-senha', []);

        $response->assertStatus(422);
        $this->assertArrayHasKey('errors', $this->jsonDecode($response));
    }

    public function testRecuperarSenhaComEmailInvalidoRetorna422(): void
    {
        $response = $this->withHeaders([
            'Content-Type' => 'application/json',
        ])->post('api/auth/recuperar-senha', [
            'email' => 'email-invalido',
        ]);

        $response->assertStatus(422);
        $response->assertJSONFragment([
            'errors' => [
                'email' => 'O campo email deve conter um endereço válido.',
            ],
        ]);
    }

    // --- validarToken ---

    public function testValidarTokenSemTokenRetorna422(): void
    {
        $response = $this->withHeaders([
            'Content-Type' => 'application/json',
        ])->post('api/auth/validar-token', []);

        $response->assertStatus(422);
        $response->assertJSONFragment([
            'error' => 'O token é obrigatório.',
        ]);
    }

    public function testValidarTokenInvalidoRetorna404(): void
    {
        $response = $this->withHeaders([
            'Content-Type' => 'application/json',
        ])->post('api/auth/validar-token', [
            'token' => '000000',
        ]);

        $response->assertStatus(404);
        $response->assertJSONFragment([
            'error' => 'Token inválido.',
        ]);
    }

    // --- redefinirSenha ---

    public function testRedefinirSenhaSemCamposRetorna422(): void
    {
        $response = $this->withHeaders([
            'Content-Type' => 'application/json',
        ])->put('api/auth/redefinir-senha', []);

        $response->assertStatus(422);
        $response->assertJSONFragment([
            'error' => 'Token e nova senha são obrigatórios.',
        ]);
    }

    public function testRedefinirSenhaComSenhaCurtaRetorna422(): void
    {
        $response = $this->withHeaders([
            'Content-Type' => 'application/json',
        ])->put('api/auth/redefinir-senha', [
            'token'    => '123456',
            'password' => '1234567', // 7 chars — mínimo é 8
        ]);

        $response->assertStatus(422);
        $response->assertJSONFragment([
            'error' => 'A senha deve ter pelo menos 8 caracteres.',
        ]);
    }

    public function testRedefinirSenhaComTokenInvalidoRetorna404(): void
    {
        $response = $this->withHeaders([
            'Content-Type' => 'application/json',
        ])->put('api/auth/redefinir-senha', [
            'token'    => '000000',
            'password' => 'NovaSenha@123',
        ]);

        $response->assertStatus(404);
        $response->assertJSONFragment([
            'error' => 'Token inválido.',
        ]);
    }
}
