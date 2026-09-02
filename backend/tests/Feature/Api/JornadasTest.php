<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class JornadasTest extends ApiTestCase
{
    use FeatureTestTrait;

    // ── Listagem pública ────────────────────────────────────────────────────

    public function testListaJornadasPublicasRetorna200(): void
    {
        $response = $this->get('api/jornadas');
        $response->assertStatus(200);
        $this->assertIsArray($this->jsonDecode($response));
    }

    public function testListaJornadasPublicasContemCamposContagem(): void
    {
        $response = $this->get('api/jornadas');
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertNotEmpty($data);
        $primeiro = $data[0];
        $this->assertArrayHasKey('totalMissoes', $primeiro);
        $this->assertArrayHasKey('totalAulas', $primeiro);
        $this->assertIsInt($primeiro['totalMissoes']);
        $this->assertIsInt($primeiro['totalAulas']);
        $this->assertGreaterThanOrEqual(0, $primeiro['totalMissoes']);
        $this->assertGreaterThanOrEqual(0, $primeiro['totalAulas']);
    }

    public function testListaJornadasPublicasContemCampoProgresso(): void
    {
        $response = $this->get('api/jornadas');
        $data = $this->jsonDecode($response);
        $this->assertNotEmpty($data);
        $this->assertArrayHasKey('progresso', $data[0]);
    }

    public function testListaAdminJornadasSemAutenticacaoRetorna401(): void
    {
        $response = $this->get('api/admin/jornadas');
        $response->assertStatus(401);
    }

    public function testListaAdminJornadasComAutenticacao(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/admin/jornadas');
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertIsArray($data);
        $this->assertGreaterThan(0, count($data));
    }

    public function testBuscaJornadaAdminRetornaHashesDeAreaEtapaECriador(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/admin/jornadas/jornada_hash_1');
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('areaHash', $data);
        $this->assertArrayHasKey('etapaHash', $data);
        $this->assertArrayHasKey('criadoHash', $data);
    }

    public function testBuscaJornadaPorId(): void
    {
        $response = $this->get('api/jornadas/jornada_hash_1');
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('hash', $data);
        $this->assertArrayHasKey('missoes', $data);
    }

    public function testBuscaJornadaInexistenteRetorna404(): void
    {
        $response = $this->get('api/jornadas/9999');
        $response->assertStatus(404);
        $response->assertJSONFragment(['error' => 'Jornada não encontrada.']);
    }

    // ── CRUD Jornadas ────────────────────────────────────────────────────────

    public function testCriaJornadaComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/jornadas', [
            'titulo'               => 'Nova Jornada de Formação',
            'descricao'            => 'Descrição completa da jornada',
            'area_conhecimento_id' => 1,
            'etapa_ensino_id'      => 1,
            'status'               => 'ativo',
            'publicada'            => false,
        ]);

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);
        $this->assertEquals('Nova Jornada de Formação', $data['titulo']);
        $this->assertNotEmpty($data['slug']);
    }

    public function testCriaJornadaSemTituloRetorna422(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/jornadas', [
            'area_conhecimento_id' => 1,
            'etapa_ensino_id'      => 1,
            'status'               => 'ativo',
        ]);

        $response->assertStatus(422);
        $this->assertArrayHasKey('errors', $this->jsonDecode($response));
    }

    public function testCriaJornadaSemAutenticacaoRetorna401(): void
    {
        $response = $this->post('api/jornadas', [
            'titulo'               => 'Jornada Sem Auth',
            'area_conhecimento_id' => 1,
            'etapa_ensino_id'      => 1,
            'status'               => 'ativo',
        ]);

        $response->assertStatus(401);
    }

    public function testAtualizaJornadaComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/jornadas/jornada_hash_1', [
            'titulo'               => 'Jornada Atualizada',
            'descricao'            => 'Nova descrição',
            'area_conhecimento_id' => 1,
            'etapa_ensino_id'      => 2,
            'status'               => 'ativo',
            'publicada'            => true,
        ]);

        $response->assertStatus(200);
        $response->assertJSONFragment(['titulo' => 'Jornada Atualizada']);
    }

    public function testAtualizaJornadaInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/jornadas/9999', [
            'titulo'               => 'Inexistente',
            'area_conhecimento_id' => 1,
            'etapa_ensino_id'      => 1,
            'status'               => 'ativo',
        ]);

        $response->assertStatus(404);
        $response->assertJSONFragment(['error' => 'Jornada não encontrada.']);
    }

    public function testRemoveJornadaComSucesso(): void
    {
        $createResponse = $this->withHeaders($this->withAuth())->post('api/jornadas', [
            'titulo'               => 'Para Remover',
            'area_conhecimento_id' => 1,
            'etapa_ensino_id'      => 1,
            'status'               => 'ativo',
        ]);

        $hash = $this->jsonDecode($createResponse)['hash'];

        $deleteResponse = $this->withHeaders($this->withAuth())->delete("api/jornadas/{$hash}");
        $deleteResponse->assertStatus(200);
        $deleteResponse->assertJSONFragment(['message' => 'Jornada removida com sucesso.']);
    }

    public function testRemoveJornadaInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/jornadas/9999');
        $response->assertStatus(404);
        $response->assertJSONFragment(['error' => 'Jornada não encontrada.']);
    }

    // ── Minhas jornadas (formador) ────────────────────────────────────────────

    public function testMinhasJornadasSemAutenticacaoRetorna401(): void
    {
        $response = $this->get('api/minhas-jornadas');
        $response->assertStatus(401);
    }

    public function testMinhasJornadasComAutenticacaoRetornaArray(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/minhas-jornadas');
        $response->assertStatus(200);
        $this->assertIsArray($this->jsonDecode($response));
    }

    public function testMinhasJornadasContemCamposContagem(): void
    {
        // Garante ao menos uma jornada criada pelo usuário autenticado
        $this->withHeaders($this->withAuth())->post('api/jornadas', [
            'titulo'               => 'Jornada do Formador',
            'area_conhecimento_id' => 1,
            'etapa_ensino_id'      => 1,
            'status'               => 'ativo',
        ]);

        $response = $this->withHeaders($this->withAuth())->get('api/minhas-jornadas');
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertNotEmpty($data);
        $primeiro = $data[0];
        $this->assertArrayHasKey('totalMissoes', $primeiro);
        $this->assertArrayHasKey('totalAulas', $primeiro);
        $this->assertIsInt($primeiro['totalMissoes']);
        $this->assertIsInt($primeiro['totalAulas']);
    }

    // ── Filtros server-side: per_page / etapa / termo (PR #31) ────────────────

    /** Insere N jornadas publicadas extras para validar o limite */
    private function inserirJornadasPublicadas(int $quantidade): void
    {
        $db    = \Config\Database::connect();
        $agora = date('Y-m-d H:i:s');
        $linhas = [];
        for ($i = 1; $i <= $quantidade; $i++) {
            $linhas[] = [
                'titulo'               => "Jornada Extra {$i}",
                'descricao'            => "Descrição extra {$i}",
                'area_conhecimento_id' => 1,
                'etapa_ensino_id'      => 2,
                'status'               => 'ativo',
                'criado_por'           => 1,
                'slug'                 => "jornada-extra-{$i}",
                'area_color'           => 'blue',
                'publicada'            => true,
                'restrita'             => false,
                'duracao'              => '1h',
                'created_at'           => $agora,
                'updated_at'           => $agora,
            ];
        }
        $db->table('jornadas')->insertBatch($linhas);
    }

    public function testListaJornadasPerPageLimitaResultado(): void
    {
        $response = $this->get('api/jornadas?per_page=1');
        $response->assertStatus(200);
        $this->assertLessThanOrEqual(1, count($this->jsonDecode($response)));
    }

    public function testListaJornadasPerPageAplicaCapReal(): void
    {
        $this->inserirJornadasPublicadas(2); // total = 3 publicadas

        $todas = $this->jsonDecode($this->get('api/jornadas'));
        $this->assertCount(3, $todas);

        $limitadas = $this->jsonDecode($this->get('api/jornadas?per_page=2'));
        $this->assertCount(2, $limitadas);
    }

    public function testListaJornadasFiltraPorEtapa(): void
    {
        // A jornada seedada (id=1) está em "Educação Infantil"
        $infantil = $this->jsonDecode($this->get('api/jornadas?etapa=' . rawurlencode('Educação Infantil')));
        $hashes = array_column($infantil, 'hash');
        $this->assertContains('jornada_hash_1', $hashes);

        $medio = $this->jsonDecode($this->get('api/jornadas?etapa=' . rawurlencode('Ensino Médio')));
        $this->assertEmpty($medio);
    }

    public function testListaJornadasFiltraPorTermo(): void
    {
        $casa = $this->jsonDecode($this->get('api/jornadas?termo=Teste'));
        $this->assertNotEmpty($casa);

        $vazio = $this->jsonDecode($this->get('api/jornadas?termo=zzzznaoexiste'));
        $this->assertEmpty($vazio);
    }
}
