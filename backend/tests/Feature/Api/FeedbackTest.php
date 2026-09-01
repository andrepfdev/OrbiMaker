<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class FeedbackTest extends ApiTestCase
{
    use FeatureTestTrait;

    private function payload(array $override = []): array
    {
        return array_merge([
            'mensagem'    => 'Esta é uma mensagem de feedback válida.',
            'tipo'        => 'sugestao',
            'aceite_lgpd' => 1,
        ], $override);
    }

    public function testEnviaFeedbackComSucesso(): void
    {
        $response = $this->withHeaders(['Content-Type' => 'application/json'])
            ->post('api/feedback', $this->payload());

        $response->assertStatus(201);
        $response->assertJSONFragment([
            'message' => 'Feedback registrado com sucesso. Obrigado pela sua contribuição!',
        ]);
    }

    public function testEnviaFeedbackComNomeEEmailOpcionais(): void
    {
        $response = $this->withHeaders(['Content-Type' => 'application/json'])
            ->post('api/feedback', $this->payload([
                'nome'  => 'Maria Silva',
                'email' => 'maria@escola.gov.br',
            ]));

        $response->assertStatus(201);
    }

    public function testEndpointNaoExigeAutenticacao(): void
    {
        // Sem withAuth() — rota pública
        $response = $this->withHeaders(['Content-Type' => 'application/json'])
            ->post('api/feedback', $this->payload());

        $response->assertStatus(201);
    }

    public function testSemAceiteLgpdRetorna422(): void
    {
        $response = $this->withHeaders(['Content-Type' => 'application/json'])
            ->post('api/feedback', $this->payload(['aceite_lgpd' => null]));

        $response->assertStatus(422);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('errors', $data);
        $this->assertArrayHasKey('aceite_lgpd', $data['errors']);
    }

    public function testAceiteLgpdZeroRetorna422(): void
    {
        $response = $this->withHeaders(['Content-Type' => 'application/json'])
            ->post('api/feedback', $this->payload(['aceite_lgpd' => 0]));

        $response->assertStatus(422);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('errors', $data);
    }

    public function testSemMensagemRetorna422(): void
    {
        $response = $this->withHeaders(['Content-Type' => 'application/json'])
            ->post('api/feedback', $this->payload(['mensagem' => '']));

        $response->assertStatus(422);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('mensagem', $data['errors']);
    }

    public function testMensagemCurtaRetorna422(): void
    {
        $response = $this->withHeaders(['Content-Type' => 'application/json'])
            ->post('api/feedback', $this->payload(['mensagem' => 'Curta']));

        $response->assertStatus(422);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('mensagem', $data['errors']);
    }

    public function testTipoInvalidoRetorna422(): void
    {
        $response = $this->withHeaders(['Content-Type' => 'application/json'])
            ->post('api/feedback', $this->payload(['tipo' => 'reclamacao']));

        $response->assertStatus(422);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('tipo', $data['errors']);
    }

    public function testEmailInvalidoRetorna422(): void
    {
        $response = $this->withHeaders(['Content-Type' => 'application/json'])
            ->post('api/feedback', $this->payload(['email' => 'nao-e-email']));

        $response->assertStatus(422);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('email', $data['errors']);
    }

    /**
     * @dataProvider tiposValidos
     */
    public function testTodosOsTiposValidosSaoAceitos(string $tipo): void
    {
        $response = $this->withHeaders(['Content-Type' => 'application/json'])
            ->post('api/feedback', $this->payload(['tipo' => $tipo]));

        $response->assertStatus(201);
    }

    public static function tiposValidos(): array
    {
        return [
            'sugestao' => ['sugestao'],
            'elogio'   => ['elogio'],
            'critica'  => ['critica'],
            'outro'    => ['outro'],
        ];
    }
}
