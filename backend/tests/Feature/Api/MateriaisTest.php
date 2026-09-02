<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class MateriaisTest extends ApiTestCase
{
    use FeatureTestTrait;

    // ── store ───────────────────────────────────────────────────────────────

    public function testCriaMaterialComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/missoes/missao_hash_1/materiais', [
            'titulo' => 'Nova Aula de Teste',
            'tipo'   => 'video',
            'url'    => 'https://www.youtube.com/watch?v=test123',
        ]);

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('hash', $data);
        $this->assertArrayNotHasKey('id', $data);
        $this->assertSame('Nova Aula de Teste', $data['titulo']);
        $this->assertSame('video', $data['tipo']);
    }

    public function testCriaMaterialSemAutenticacaoRetorna401(): void
    {
        $response = $this->post('api/missoes/missao_hash_1/materiais', [
            'titulo' => 'Sem auth',
            'tipo'   => 'video',
        ]);
        $response->assertStatus(401);
    }

    public function testCriaMaterialEmMissaoInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/missoes/hash_inexistente/materiais', [
            'titulo' => 'Material órfão',
            'tipo'   => 'video',
        ]);
        $response->assertStatus(404);
    }

    public function testCriaMaterialSemTituloRetorna422(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/missoes/missao_hash_1/materiais', [
            'tipo' => 'video',
            'url'  => 'https://www.youtube.com/watch?v=test',
        ]);
        $response->assertStatus(422);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('errors', $data);
    }

    public function testCriaMaterialSemTipoRetorna422(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/missoes/missao_hash_1/materiais', [
            'titulo' => 'Material sem tipo',
        ]);
        $response->assertStatus(422);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('errors', $data);
    }

    public function testCriaMaterialCalculaOrdemAutomaticamente(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/missoes/missao_hash_1/materiais', [
            'titulo' => 'Segunda Aula',
            'tipo'   => 'arquivo',
        ]);

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);
        // TestSeeder já tem 1 material no missão, então o próximo deve ser 2
        $this->assertSame(2, $data['ordem_exibicao']);
    }

    // ── update ──────────────────────────────────────────────────────────────

    public function testAtualizaMaterialComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/materiais/material_hash_1', [
            'titulo' => 'Aula Atualizada',
        ]);

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('hash', $data);
        $this->assertArrayNotHasKey('id', $data);
        $this->assertSame('Aula Atualizada', $data['titulo']);
    }

    public function testAtualizaMaterialSemAutenticacaoRetorna401(): void
    {
        $response = $this->put('api/materiais/material_hash_1', [
            'titulo' => 'Sem auth',
        ]);
        $response->assertStatus(401);
    }

    public function testAtualizaMaterialInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/materiais/hash_inexistente', [
            'titulo' => 'Não existe',
        ]);
        $response->assertStatus(404);
        $response->assertJSONFragment(['error' => 'Material não encontrado.']);
    }

    // ── destroy ─────────────────────────────────────────────────────────────

    public function testRemoveMaterialComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/materiais/material_hash_1');

        $response->assertStatus(200);
        $response->assertJSONFragment(['message' => 'Material removido com sucesso.']);
    }

    public function testRemoveMaterialSemAutenticacaoRetorna401(): void
    {
        $response = $this->delete('api/materiais/material_hash_1');
        $response->assertStatus(401);
    }

    public function testRemoveMaterialInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/materiais/hash_inexistente');
        $response->assertStatus(404);
        $response->assertJSONFragment(['error' => 'Material não encontrado.']);
    }
}
