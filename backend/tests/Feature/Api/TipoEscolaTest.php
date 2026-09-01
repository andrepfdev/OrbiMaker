<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class TipoEscolaTest extends ApiTestCase
{
    use FeatureTestTrait;

    public function testListaTiposEscola(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/tipo-escolas');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        
        $this->assertIsArray($data);
        $this->assertGreaterThan(0, count($data));
    }

    public function testListaTiposSemAutenticacaoRetorna401(): void
    {
        $response = $this->get('api/tipo-escolas');
        $response->assertStatus(401);
    }

    public function testCriaTipoEscolaComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/tipo-escolas', [
            'tipo' => 'Escola de Educação Especial',
            'status' => 'active',
        ]);

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);
        $this->assertEquals('Escola de Educação Especial', $data['tipo']);
    }

    public function testCriaTipoEscolaSemNomeRetornaErro(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/tipo-escolas', [
            'status' => 'active',
        ]);

        $response->assertStatus(422);
        $this->assertArrayHasKey('errors', $this->jsonDecode($response));
    }

    public function testAtualizaTipoEscolaComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/tipo-escolas/tipo_hash_1', [
            'tipo' => 'Escola Municipal Atualizada',
            'status' => 'inactive',
        ]);

        $response->assertStatus(200);
        $response->assertJSONFragment([
            'tipo' => 'Escola Municipal Atualizada',
        ]);
    }

    public function testAtualizaTipoInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/tipo-escolas/9999', [
            'tipo' => 'Tipo Inexistente',
        ]);

        $response->assertStatus(404);
        $response->assertJSONFragment([
            'error' => 'Tipo de escola não encontrado.',
        ]);
    }

    public function testRemoveTipoEscolaComSucesso(): void
    {
        $createResponse = $this->withHeaders($this->withAuth())->post('api/tipo-escolas', [
            'tipo' => 'Para Remover',
            'status' => 'active',
        ]);

        $tipoId = $this->jsonDecode($createResponse)['hash'];

        $deleteResponse = $this->withHeaders($this->withAuth())->delete("api/tipo-escolas/{$tipoId}");

        $deleteResponse->assertStatus(200);
        $deleteResponse->assertJSONFragment([
            'message' => 'Tipo de escola removido com sucesso.',
        ]);
    }

    public function testRemoveTipoInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/tipo-escolas/9999');

        $response->assertStatus(404);
        $response->assertJSONFragment([
            'error' => 'Tipo de escola não encontrado.',
        ]);
    }
}
