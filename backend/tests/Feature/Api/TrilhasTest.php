<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class TrilhasTest extends ApiTestCase
{
    use FeatureTestTrait;

    // ── Listagem pública ────────────────────────────────────────────────────

    public function testListaTrilhasPublicasRetorna200(): void
    {
        $response = $this->get('api/trilhas');
        $response->assertStatus(200);
        $this->assertIsArray($this->jsonDecode($response));
    }

    public function testListaTrilhasPublicasContemCamposContagem(): void
    {
        $response = $this->get('api/trilhas');
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertNotEmpty($data);
        $primeiro = $data[0];
        $this->assertArrayHasKey('totalModulos', $primeiro);
        $this->assertArrayHasKey('totalAulas', $primeiro);
        $this->assertIsInt($primeiro['totalModulos']);
        $this->assertIsInt($primeiro['totalAulas']);
        $this->assertGreaterThanOrEqual(0, $primeiro['totalModulos']);
        $this->assertGreaterThanOrEqual(0, $primeiro['totalAulas']);
    }

    public function testListaTrilhasPublicasContemCampoProgresso(): void
    {
        $response = $this->get('api/trilhas');
        $data = $this->jsonDecode($response);
        $this->assertNotEmpty($data);
        $this->assertArrayHasKey('progresso', $data[0]);
    }

    public function testListaAdminTrilhasSemAutenticacaoRetorna401(): void
    {
        $response = $this->get('api/admin/trilhas');
        $response->assertStatus(401);
    }

    public function testListaAdminTrilhasComAutenticacao(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/admin/trilhas');
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertIsArray($data);
        $this->assertGreaterThan(0, count($data));
    }

    public function testBuscaTrilhaAdminRetornaHashesDeAreaEtapaECriador(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/admin/trilhas/trilha_hash_1');
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('areaHash', $data);
        $this->assertArrayHasKey('etapaHash', $data);
        $this->assertArrayHasKey('criadoHash', $data);
    }

    public function testBuscaTrilhaPorId(): void
    {
        $response = $this->get('api/trilhas/trilha_hash_1');
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('hash', $data);
        $this->assertArrayHasKey('modulos', $data);
    }

    public function testBuscaTrilhaInexistenteRetorna404(): void
    {
        $response = $this->get('api/trilhas/9999');
        $response->assertStatus(404);
        $response->assertJSONFragment(['error' => 'Trilha não encontrada.']);
    }

    // ── CRUD Trilhas ────────────────────────────────────────────────────────

    public function testCriaTrilhaComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/trilhas', [
            'titulo'               => 'Nova Trilha de Formação',
            'descricao'            => 'Descrição completa da trilha',
            'area_conhecimento_id' => 1,
            'etapa_ensino_id'      => 1,
            'status'               => 'ativo',
            'publicada'            => false,
        ]);

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);
        $this->assertEquals('Nova Trilha de Formação', $data['titulo']);
        $this->assertNotEmpty($data['slug']);
    }

    public function testCriaTrilhaSemTituloRetorna422(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/trilhas', [
            'area_conhecimento_id' => 1,
            'etapa_ensino_id'      => 1,
            'status'               => 'ativo',
        ]);

        $response->assertStatus(422);
        $this->assertArrayHasKey('errors', $this->jsonDecode($response));
    }

    public function testCriaTrilhaSemAutenticacaoRetorna401(): void
    {
        $response = $this->post('api/trilhas', [
            'titulo'               => 'Trilha Sem Auth',
            'area_conhecimento_id' => 1,
            'etapa_ensino_id'      => 1,
            'status'               => 'ativo',
        ]);

        $response->assertStatus(401);
    }

    public function testAtualizaTrilhaComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/trilhas/trilha_hash_1', [
            'titulo'               => 'Trilha Atualizada',
            'descricao'            => 'Nova descrição',
            'area_conhecimento_id' => 1,
            'etapa_ensino_id'      => 2,
            'status'               => 'ativo',
            'publicada'            => true,
        ]);

        $response->assertStatus(200);
        $response->assertJSONFragment(['titulo' => 'Trilha Atualizada']);
    }

    public function testAtualizaTrilhaInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/trilhas/9999', [
            'titulo'               => 'Inexistente',
            'area_conhecimento_id' => 1,
            'etapa_ensino_id'      => 1,
            'status'               => 'ativo',
        ]);

        $response->assertStatus(404);
        $response->assertJSONFragment(['error' => 'Trilha não encontrada.']);
    }

    public function testRemoveTrilhaComSucesso(): void
    {
        $createResponse = $this->withHeaders($this->withAuth())->post('api/trilhas', [
            'titulo'               => 'Para Remover',
            'area_conhecimento_id' => 1,
            'etapa_ensino_id'      => 1,
            'status'               => 'ativo',
        ]);

        $hash = $this->jsonDecode($createResponse)['hash'];

        $deleteResponse = $this->withHeaders($this->withAuth())->delete("api/trilhas/{$hash}");
        $deleteResponse->assertStatus(200);
        $deleteResponse->assertJSONFragment(['message' => 'Trilha removida com sucesso.']);
    }

    public function testRemoveTrilhaInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/trilhas/9999');
        $response->assertStatus(404);
        $response->assertJSONFragment(['error' => 'Trilha não encontrada.']);
    }

    // ── Minhas trilhas (formador) ────────────────────────────────────────────

    public function testMinhasTrilhasSemAutenticacaoRetorna401(): void
    {
        $response = $this->get('api/minhas-trilhas');
        $response->assertStatus(401);
    }

    public function testMinhasTrilhasComAutenticacaoRetornaArray(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/minhas-trilhas');
        $response->assertStatus(200);
        $this->assertIsArray($this->jsonDecode($response));
    }

    public function testMinhasTrilhasContemCamposContagem(): void
    {
        // Garante ao menos uma trilha criada pelo usuário autenticado
        $this->withHeaders($this->withAuth())->post('api/trilhas', [
            'titulo'               => 'Trilha do Formador',
            'area_conhecimento_id' => 1,
            'etapa_ensino_id'      => 1,
            'status'               => 'ativo',
        ]);

        $response = $this->withHeaders($this->withAuth())->get('api/minhas-trilhas');
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertNotEmpty($data);
        $primeiro = $data[0];
        $this->assertArrayHasKey('totalModulos', $primeiro);
        $this->assertArrayHasKey('totalAulas', $primeiro);
        $this->assertIsInt($primeiro['totalModulos']);
        $this->assertIsInt($primeiro['totalAulas']);
    }

    // ── Filtros server-side: per_page / etapa / termo (PR #31) ────────────────

    /** Insere N trilhas publicadas extras para validar o limite */
    private function inserirTrilhasPublicadas(int $quantidade): void
    {
        $db    = \Config\Database::connect();
        $agora = date('Y-m-d H:i:s');
        $linhas = [];
        for ($i = 1; $i <= $quantidade; $i++) {
            $linhas[] = [
                'titulo'               => "Trilha Extra {$i}",
                'descricao'            => "Descrição extra {$i}",
                'area_conhecimento_id' => 1,
                'etapa_ensino_id'      => 2,
                'status'               => 'ativo',
                'criado_por'           => 1,
                'slug'                 => "trilha-extra-{$i}",
                'area_color'           => 'blue',
                'publicada'            => true,
                'restrita'             => false,
                'duracao'              => '1h',
                'created_at'           => $agora,
                'updated_at'           => $agora,
            ];
        }
        $db->table('trilhas')->insertBatch($linhas);
    }

    public function testListaTrilhasPerPageLimitaResultado(): void
    {
        $response = $this->get('api/trilhas?per_page=1');
        $response->assertStatus(200);
        $this->assertLessThanOrEqual(1, count($this->jsonDecode($response)));
    }

    public function testListaTrilhasPerPageAplicaCapReal(): void
    {
        $this->inserirTrilhasPublicadas(2); // total = 3 publicadas

        $todas = $this->jsonDecode($this->get('api/trilhas'));
        $this->assertCount(3, $todas);

        $limitadas = $this->jsonDecode($this->get('api/trilhas?per_page=2'));
        $this->assertCount(2, $limitadas);
    }

    public function testListaTrilhasFiltraPorEtapa(): void
    {
        // A trilha seedada (id=1) está em "Educação Infantil"
        $infantil = $this->jsonDecode($this->get('api/trilhas?etapa=' . rawurlencode('Educação Infantil')));
        $hashes = array_column($infantil, 'hash');
        $this->assertContains('trilha_hash_1', $hashes);

        $medio = $this->jsonDecode($this->get('api/trilhas?etapa=' . rawurlencode('Ensino Médio')));
        $this->assertEmpty($medio);
    }

    public function testListaTrilhasFiltraPorTermo(): void
    {
        $casa = $this->jsonDecode($this->get('api/trilhas?termo=Teste'));
        $this->assertNotEmpty($casa);

        $vazio = $this->jsonDecode($this->get('api/trilhas?termo=zzzznaoexiste'));
        $this->assertEmpty($vazio);
    }
}
