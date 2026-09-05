<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class ConfiguracoesTest extends ApiTestCase
{
    use FeatureTestTrait;

    private const MASCARA = '••••••••';

    private function authAdmin(): array
    {
        return $this->withAuth(['id' => 1, 'role' => 'admin', 'email' => 'admin@orbimaker.com.br']);
    }

    private function authProfessor(): array
    {
        return $this->withAuth(['id' => 2, 'role' => 'professor']);
    }

    // ── GET /api/configuracoes — público ──────────────────────────────────────

    public function testIndexPublicoRetornaMunicipio(): void
    {
        $response = $this->get('api/configuracoes');
        $response->assertStatus(200);

        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('municipio_nome', $data);
        $this->assertArrayHasKey('municipio_uf', $data);
        $this->assertEquals('Grajaú', $data['municipio_nome']);
        $this->assertEquals('MA', $data['municipio_uf']);
    }

    public function testIndexPublicoNaoExpoeCamposSensiveis(): void
    {
        $response = $this->get('api/configuracoes');
        $data = $this->jsonDecode($response);

        $this->assertArrayNotHasKey('smtp_host', $data);
        $this->assertArrayNotHasKey('smtp_senha', $data);
        $this->assertArrayNotHasKey('whatsapp_api_key', $data);
    }

    // ── GET /api/admin/configuracoes ──────────────────────────────────────────

    public function testShowSemAutenticacaoRetorna401(): void
    {
        $response = $this->get('api/admin/configuracoes');
        $response->assertStatus(401);
    }

    public function testShowComoProfessorRetorna403(): void
    {
        $response = $this->withHeaders($this->authProfessor())->get('api/admin/configuracoes');
        $response->assertStatus(403);
    }

    public function testShowComoAdminRetornaTodasAsChaves(): void
    {
        $response = $this->withHeaders($this->authAdmin())->get('api/admin/configuracoes');
        $response->assertStatus(200);

        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('smtp_host', $data);
        $this->assertArrayHasKey('smtp_criptografia', $data);
        $this->assertArrayHasKey('whatsapp_api_url', $data);
    }

    public function testShowMascaraCamposSensiveis(): void
    {
        $response = $this->withHeaders($this->authAdmin())->get('api/admin/configuracoes');
        $data = $this->jsonDecode($response);

        // Sensível vem vazio + flag _configurada
        $this->assertSame('', $data['smtp_senha']);
        $this->assertArrayHasKey('smtp_senha_configurada', $data);
        $this->assertFalse($data['smtp_senha_configurada']);

        $this->assertSame('', $data['whatsapp_api_key']);
        $this->assertArrayHasKey('whatsapp_api_key_configurada', $data);
        $this->assertArrayHasKey('whatsapp_admin_token_configurada', $data);
    }

    // ── PUT /api/admin/configuracoes ──────────────────────────────────────────

    public function testUpdateSemAutenticacaoRetorna401(): void
    {
        $response = $this->put('api/admin/configuracoes', ['municipio_nome' => 'X']);
        $response->assertStatus(401);
    }

    public function testUpdateComoProfessorRetorna403(): void
    {
        $response = $this->withHeaders($this->authProfessor())
            ->put('api/admin/configuracoes', ['municipio_nome' => 'X']);
        $response->assertStatus(403);
    }

    public function testUpdateBodyVazioRetorna400(): void
    {
        $response = $this->withHeaders($this->authAdmin())->put('api/admin/configuracoes', []);
        $response->assertStatus(400);
    }

    public function testUpdateMunicipioPersisteERefleteNoPublico(): void
    {
        $response = $this->withHeaders($this->authAdmin())
            ->put('api/admin/configuracoes', ['municipio_nome' => 'Imperatriz', 'municipio_uf' => 'MA']);
        $response->assertStatus(200);
        $this->assertArrayHasKey('message', $this->jsonDecode($response));

        $publico = $this->jsonDecode($this->get('api/configuracoes'));
        $this->assertEquals('Imperatriz', $publico['municipio_nome']);
    }

    public function testUpdateIgnoraChaveNaoPermitida(): void
    {
        $this->withHeaders($this->authAdmin())
            ->put('api/admin/configuracoes', ['foo_invalida' => 'bar'])
            ->assertStatus(200);

        $data = $this->jsonDecode($this->withHeaders($this->authAdmin())->get('api/admin/configuracoes'));
        $this->assertArrayNotHasKey('foo_invalida', $data);
    }

    public function testUpdateSenhaSensivelPersisteEMascaraNaoSobrescreve(): void
    {
        // 1) Define a senha real
        $this->withHeaders($this->authAdmin())
            ->put('api/admin/configuracoes', ['smtp_senha' => 'segredo123'])
            ->assertStatus(200);

        $data = $this->jsonDecode($this->withHeaders($this->authAdmin())->get('api/admin/configuracoes'));
        $this->assertTrue($data['smtp_senha_configurada']);

        // 2) Enviar a máscara não deve sobrescrever o valor real
        $this->withHeaders($this->authAdmin())
            ->put('api/admin/configuracoes', ['smtp_senha' => self::MASCARA])
            ->assertStatus(200);

        $db  = \Config\Database::connect();
        $row = $db->table('configuracoes')->where('chave', 'smtp_senha')->get()->getRowArray();
        $this->assertEquals('segredo123', $row['valor']);
    }

    // ── GET /api/admin/configuracoes/whatsapp/status ──────────────────────────

    public function testWhatsappStatusSemAutenticacaoRetorna401(): void
    {
        $response = $this->get('api/admin/configuracoes/whatsapp/status');
        $response->assertStatus(401);
    }

    public function testWhatsappStatusNaoConfigurado(): void
    {
        $response = $this->withHeaders($this->authAdmin())->get('api/admin/configuracoes/whatsapp/status');
        $response->assertStatus(200);
        $this->assertEquals('nao_configurado', $this->jsonDecode($response)['status']);
    }

    // ── POST /api/admin/configuracoes/email/teste ─────────────────────────────

    public function testEmailTesteSemAutenticacaoRetorna401(): void
    {
        $response = $this->post('api/admin/configuracoes/email/teste');
        $response->assertStatus(401);
    }

    public function testEmailTesteComoProfessorRetorna403(): void
    {
        $response = $this->withHeaders($this->authProfessor())->post('api/admin/configuracoes/email/teste');
        $response->assertStatus(403);
    }

    public function testEmailTesteSmtpNaoConfigurado(): void
    {
        $response = $this->withHeaders($this->authAdmin())->post('api/admin/configuracoes/email/teste');
        $response->assertStatus(200);
        $this->assertEquals('nao_configurado', $this->jsonDecode($response)['status']);
    }
}
