<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class ModulosTest extends ApiTestCase
{
    use FeatureTestTrait;

    // ── store ───────────────────────────────────────────────────────────────

    public function testCriaModuloComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/trilhas/trilha_hash_1/modulos', [
            'titulo'   => 'Novo Módulo de Teste',
            'descricao' => 'Descrição do módulo',
            'status'   => 'ativo',
        ]);

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('hash', $data);
        $this->assertArrayNotHasKey('id', $data);
        $this->assertSame('Novo Módulo de Teste', $data['titulo']);
    }

    public function testCriaModuloSemAutenticacaoRetorna401(): void
    {
        $response = $this->post('api/trilhas/trilha_hash_1/modulos', [
            'titulo' => 'Módulo sem auth',
        ]);
        $response->assertStatus(401);
    }

    public function testCriaModuloEmTrilhaInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/trilhas/hash_inexistente/modulos', [
            'titulo' => 'Módulo órfão',
        ]);
        $response->assertStatus(404);
    }

    public function testCriaModuloSemTituloRetorna422(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/trilhas/trilha_hash_1/modulos', [
            'descricao' => 'Sem título',
        ]);
        $response->assertStatus(422);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('errors', $data);
    }

    public function testCriaModuloCalculaOrdemAutomaticamente(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/trilhas/trilha_hash_1/modulos', [
            'titulo' => 'Segundo Módulo',
        ]);

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);
        // TestSeeder já tem 1 módulo na trilha, então o próximo deve ser 2
        $this->assertSame(2, $data['ordem_exibicao']);
    }

    // ── update ──────────────────────────────────────────────────────────────

    public function testAtualizaModuloComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/modulos/modulo_hash_1', [
            'titulo' => 'Módulo Atualizado',
        ]);

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('hash', $data);
        $this->assertArrayNotHasKey('id', $data);
        $this->assertSame('Módulo Atualizado', $data['titulo']);
    }

    public function testAtualizaModuloSemAutenticacaoRetorna401(): void
    {
        $response = $this->put('api/modulos/modulo_hash_1', [
            'titulo' => 'Sem auth',
        ]);
        $response->assertStatus(401);
    }

    public function testAtualizaModuloInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/modulos/hash_inexistente', [
            'titulo' => 'Não existe',
        ]);
        $response->assertStatus(404);
        $response->assertJSONFragment(['error' => 'Módulo não encontrado.']);
    }

    // ── destroy ─────────────────────────────────────────────────────────────

    public function testRemoveModuloComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/modulos/modulo_hash_1');

        $response->assertStatus(200);
        $response->assertJSONFragment(['message' => 'Módulo removido com sucesso.']);
    }

    public function testRemoveModuloSemAutenticacaoRetorna401(): void
    {
        $response = $this->delete('api/modulos/modulo_hash_1');
        $response->assertStatus(401);
    }

    public function testRemoveModuloInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/modulos/hash_inexistente');
        $response->assertStatus(404);
        $response->assertJSONFragment(['error' => 'Módulo não encontrado.']);
    }
}
