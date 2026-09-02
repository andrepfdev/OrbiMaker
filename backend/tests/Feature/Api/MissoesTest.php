<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class MissoesTest extends ApiTestCase
{
    use FeatureTestTrait;

    // ── store ───────────────────────────────────────────────────────────────

    public function testCriaMissaoComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/jornadas/jornada_hash_1/missoes', [
            'titulo'   => 'Novo Missão de Teste',
            'descricao' => 'Descrição da missão',
            'status'   => 'ativo',
        ]);

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('hash', $data);
        $this->assertArrayNotHasKey('id', $data);
        $this->assertSame('Novo Missão de Teste', $data['titulo']);
    }

    public function testCriaMissaoSemAutenticacaoRetorna401(): void
    {
        $response = $this->post('api/jornadas/jornada_hash_1/missoes', [
            'titulo' => 'Missão sem auth',
        ]);
        $response->assertStatus(401);
    }

    public function testCriaMissaoEmJornadaInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/jornadas/hash_inexistente/missoes', [
            'titulo' => 'Missão órfão',
        ]);
        $response->assertStatus(404);
    }

    public function testCriaMissaoSemTituloRetorna422(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/jornadas/jornada_hash_1/missoes', [
            'descricao' => 'Sem título',
        ]);
        $response->assertStatus(422);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('errors', $data);
    }

    public function testCriaMissaoCalculaOrdemAutomaticamente(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/jornadas/jornada_hash_1/missoes', [
            'titulo' => 'Segundo Missão',
        ]);

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);
        // TestSeeder já tem 1 missão na jornada, então o próximo deve ser 2
        $this->assertSame(2, $data['ordem_exibicao']);
    }

    // ── update ──────────────────────────────────────────────────────────────

    public function testAtualizaMissaoComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/missoes/missao_hash_1', [
            'titulo' => 'Missão Atualizado',
        ]);

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('hash', $data);
        $this->assertArrayNotHasKey('id', $data);
        $this->assertSame('Missão Atualizado', $data['titulo']);
    }

    public function testAtualizaMissaoSemAutenticacaoRetorna401(): void
    {
        $response = $this->put('api/missoes/missao_hash_1', [
            'titulo' => 'Sem auth',
        ]);
        $response->assertStatus(401);
    }

    public function testAtualizaMissaoInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/missoes/hash_inexistente', [
            'titulo' => 'Não existe',
        ]);
        $response->assertStatus(404);
        $response->assertJSONFragment(['error' => 'Missão não encontrada.']);
    }

    // ── destroy ─────────────────────────────────────────────────────────────

    public function testRemoveMissaoComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/missoes/missao_hash_1');

        $response->assertStatus(200);
        $response->assertJSONFragment(['message' => 'Missão removida com sucesso.']);
    }

    public function testRemoveMissaoSemAutenticacaoRetorna401(): void
    {
        $response = $this->delete('api/missoes/missao_hash_1');
        $response->assertStatus(401);
    }

    public function testRemoveMissaoInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/missoes/hash_inexistente');
        $response->assertStatus(404);
        $response->assertJSONFragment(['error' => 'Missão não encontrada.']);
    }
}
