<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class AuditLogTest extends ApiTestCase
{
    use FeatureTestTrait;

    public function testListaLogsDeAuditoria(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/audit-logs');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        
        $this->assertArrayHasKey('data', $data);
        $this->assertArrayHasKey('pager', $data);
        $this->assertArrayHasKey('usuarios', $data);
        $this->assertIsArray($data['data']);
    }

    public function testListaLogsSemAutenticacaoRetorna401(): void
    {
        $response = $this->get('api/audit-logs');
        $response->assertStatus(401);
    }

    public function testListaLogsComPaginacao(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/audit-logs?page=1&per_page=10');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        
        $this->assertEquals(1, $data['pager']['page']);
        $this->assertEquals(10, $data['pager']['per_page']);
    }

    public function testListaLogsFiltrandoPorAcao(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/audit-logs?acao=create');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        
        foreach ($data['data'] as $log) {
            $this->assertEquals('create', $log['acao']);
        }
    }

    public function testListaLogsFiltrandoPorEntidade(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/audit-logs?entidade=users');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        
        foreach ($data['data'] as $log) {
            $this->assertEquals('users', $log['entidade']);
        }
    }

    public function testListaLogsFiltrandoPorUsuarioId(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/audit-logs?usuario_id=1');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        
        foreach ($data['data'] as $log) {
            $this->assertEquals(1, $log['usuario_id']);
        }
    }

    public function testBuscaLogPorId(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/audit-logs/audit_hash_1');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        
        $this->assertArrayHasKey('acao', $data);
        $this->assertArrayHasKey('acao', $data);
        $this->assertArrayHasKey('entidade', $data);
    }

    public function testBuscaLogInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/audit-logs/9999');

        $response->assertStatus(404);
        $response->assertJSONFragment([
            'error' => 'Log não encontrado.',
        ]);
    }

    public function testListaLogsRetornaDadosDecodificados(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/audit-logs');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        
        if (count($data['data']) > 0) {
            $log = $data['data'][0];
            if ($log['dados_antes'] !== null) {
                $this->assertIsArray($log['dados_antes']);
            }
            if ($log['dados_depois'] !== null) {
                $this->assertIsArray($log['dados_depois']);
            }
        }
    }

    public function testListaLogsRetornaUsuariosParaFiltro(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/audit-logs');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        
        $this->assertIsArray($data['usuarios']);
    }
}
