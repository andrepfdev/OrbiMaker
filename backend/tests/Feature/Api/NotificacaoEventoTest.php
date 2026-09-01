<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class NotificacaoEventoTest extends ApiTestCase
{
    use FeatureTestTrait;

    // ------------------------------------------------------------------ helpers

    /** Configura smtp_host no banco para simular SMTP disponível */
    private function configurarSmtp(): void
    {
        \Config\Database::connect()
            ->table('configuracoes')
            ->where('chave', 'smtp_host')
            ->update(['valor' => 'smtp.test.local']);
    }

    /** Configura UAZAPI no banco para simular WhatsApp disponível */
    private function configurarWhatsApp(): void
    {
        $db = \Config\Database::connect();
        $db->table('configuracoes')->where('chave', 'whatsapp_api_url')->update(['valor' => 'https://api.test.local']);
        $db->table('configuracoes')->where('chave', 'whatsapp_instancia_id')->update(['valor' => 'inst-test']);
    }

    // ------------------------------------------------------------------ autenticação e autorização

    public function testNotificarSemAutenticacaoRetorna401(): void
    {
        $response = $this->post('api/eventos/evento_hash_1/notificar', [
            'canal'         => 'email',
            'destinatarios' => 'todos',
        ]);

        $response->assertStatus(401);
    }

    public function testNotificarComRoleProfessorRetorna403(): void
    {
        $response = $this->withHeaders($this->withAuth(['id' => 2, 'role' => 'professor']))
            ->post('api/eventos/evento_hash_1/notificar', [
                'canal'         => 'email',
                'destinatarios' => 'todos',
            ]);

        $response->assertStatus(403);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('error', $data);
    }

    public function testNotificarComRoleGestorRetorna403(): void
    {
        $response = $this->withHeaders($this->withAuth(['id' => 1, 'role' => 'gestor']))
            ->post('api/eventos/evento_hash_1/notificar', [
                'canal'         => 'email',
                'destinatarios' => 'todos',
            ]);

        $response->assertStatus(403);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('error', $data);
    }

    // ------------------------------------------------------------------ validação de entrada

    public function testNotificarCanalInvalidoRetorna422(): void
    {
        $response = $this->withHeaders($this->withAuth())
            ->post('api/eventos/evento_hash_1/notificar', [
                'canal'         => 'sms',
                'destinatarios' => 'todos',
            ]);

        $response->assertStatus(422);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('error', $data);
        $this->assertStringContainsString('Canal inválido', $data['error']);
    }

    public function testNotificarDestinatariosInvalidoRetorna422(): void
    {
        $response = $this->withHeaders($this->withAuth())
            ->post('api/eventos/evento_hash_1/notificar', [
                'canal'         => 'email',
                'destinatarios' => 'alunos',
            ]);

        $response->assertStatus(422);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('error', $data);
        $this->assertStringContainsString('Destinatários inválido', $data['error']);
    }

    // ------------------------------------------------------------------ validações de negócio

    public function testNotificarEventoInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())
            ->post('api/eventos/9999/notificar', [
                'canal'         => 'email',
                'destinatarios' => 'todos',
            ]);

        $response->assertStatus(404);
    }

    public function testNotificarEventoNaoPublicadoRetorna422(): void
    {
        // Evento id=2 tem status=rascunho no TestSeeder
        $response = $this->withHeaders($this->withAuth())
            ->post('api/eventos/evento_hash_2/notificar', [
                'canal'         => 'email',
                'destinatarios' => 'todos',
            ]);

        $response->assertStatus(422);
        $data = $this->jsonDecode($response);
        $this->assertStringContainsString('publicado', $data['error']);
    }

    public function testNotificarSemSmtpConfiguradoRetorna422(): void
    {
        // smtp_host='' por padrão no TestSeeder
        $response = $this->withHeaders($this->withAuth())
            ->post('api/eventos/evento_hash_1/notificar', [
                'canal'         => 'email',
                'destinatarios' => 'todos',
            ]);

        $response->assertStatus(422);
        $data = $this->jsonDecode($response);
        $this->assertStringContainsString('SMTP não configurado', $data['error']);
    }

    public function testNotificarSemWhatsappConfiguradoRetorna422(): void
    {
        // whatsapp_api_url='' por padrão no TestSeeder
        $response = $this->withHeaders($this->withAuth())
            ->post('api/eventos/evento_hash_1/notificar', [
                'canal'         => 'whatsapp',
                'destinatarios' => 'todos',
            ]);

        $response->assertStatus(422);
        $data = $this->jsonDecode($response);
        $this->assertStringContainsString('WhatsApp não configurado', $data['error']);
    }

    public function testNotificarCanalAmbosSemSmtpRetorna422(): void
    {
        // Com canal=ambos, SMTP é verificado primeiro — smtp_host='' falha antes do WhatsApp
        $response = $this->withHeaders($this->withAuth())
            ->post('api/eventos/evento_hash_1/notificar', [
                'canal'         => 'ambos',
                'destinatarios' => 'todos',
            ]);

        $response->assertStatus(422);
        $data = $this->jsonDecode($response);
        $this->assertStringContainsString('SMTP não configurado', $data['error']);
    }

    // ------------------------------------------------------------------ caminho de sucesso

    public function testNotificarDisparaERetornaResultado(): void
    {
        $this->configurarSmtp();

        // Evento id=1 está publicado; seeder tem 1 professor (id=2) ativo
        $response = $this->withHeaders($this->withAuth())
            ->post('api/eventos/evento_hash_1/notificar', [
                'canal'         => 'email',
                'destinatarios' => 'todos',
            ]);

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertArrayHasKey('resultado', $data);
        $resultado = $data['resultado'];

        $this->assertArrayHasKey('total', $resultado);
        $this->assertArrayHasKey('enviados', $resultado);
        $this->assertArrayHasKey('falhas', $resultado);
        $this->assertArrayHasKey('log_id', $resultado);

        // Deve ter encontrado ao menos 1 professor
        $this->assertGreaterThanOrEqual(1, $resultado['total']);
        // log_id deve ser um inteiro positivo
        $this->assertGreaterThan(0, $resultado['log_id']);
        // total = enviados + falhas
        $this->assertEquals($resultado['total'], $resultado['enviados'] + $resultado['falhas']);
    }

    public function testNotificarInscritosSemInscritosRetornaZero(): void
    {
        $this->configurarSmtp();

        // Evento id=1 não tem nenhum professor inscrito no TestSeeder
        $response = $this->withHeaders($this->withAuth())
            ->post('api/eventos/evento_hash_1/notificar', [
                'canal'         => 'email',
                'destinatarios' => 'inscritos',
            ]);

        $response->assertStatus(200);
        $data     = $this->jsonDecode($response);
        $resultado = $data['resultado'];

        $this->assertEquals(0, $resultado['total']);
        $this->assertEquals(0, $resultado['enviados']);
        $this->assertEquals(0, $resultado['falhas']);
    }
}
