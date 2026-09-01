<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class AreaConhecimentoTest extends ApiTestCase
{
    use FeatureTestTrait;

    public function testListaAreasConhecimento(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/areas-conhecimento');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        
        $this->assertIsArray($data);
        $this->assertGreaterThan(0, count($data));
    }

    public function testListaAreasSemAutenticacaoRetorna401(): void
    {
        $response = $this->get('api/areas-conhecimento');
        $response->assertStatus(401);
    }

    public function testCriaAreaConhecimentoComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/areas-conhecimento', [
            'area' => 'Ciências Humanas',
            'cor' => '#3B82F6',
            'status' => 'active',
        ]);

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);
        $this->assertEquals('Ciências Humanas', $data['area']);
        $this->assertEquals('#3B82F6', $data['cor']);
    }

    public function testCriaAreaConhecimentoSemNomeRetornaErro(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/areas-conhecimento', [
            'cor' => '#3B82F6',
        ]);

        $response->assertStatus(422);
        $this->assertArrayHasKey('errors', $this->jsonDecode($response));
    }

    public function testAtualizaAreaConhecimentoComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/areas-conhecimento/area_hash_1', [
            'area' => 'Linguagens Atualizado',
            'cor' => '#EF4444',
        ]);

        $response->assertStatus(200);
        $response->assertJSONFragment([
            'area' => 'Linguagens Atualizado',
            'cor' => '#EF4444',
        ]);
    }

    public function testAtualizaAreaInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/areas-conhecimento/9999', [
            'area' => 'Área Inexistente',
        ]);

        $response->assertStatus(404);
        $response->assertJSONFragment([
            'error' => 'Área de conhecimento não encontrada.',
        ]);
    }

    public function testRemoveAreaConhecimentoComSucesso(): void
    {
        $createResponse = $this->withHeaders($this->withAuth())->post('api/areas-conhecimento', [
            'area' => 'Para Remover',
            'status' => 'active',
        ]);

        $areaId = $this->jsonDecode($createResponse)['hash'];

        $deleteResponse = $this->withHeaders($this->withAuth())->delete("api/areas-conhecimento/{$areaId}");

        $deleteResponse->assertStatus(200);
        $deleteResponse->assertJSONFragment([
            'message' => 'Área removida com sucesso.',
        ]);
    }

    public function testRemoveAreaInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/areas-conhecimento/9999');

        $response->assertStatus(404);
        $response->assertJSONFragment([
            'error' => 'Área de conhecimento não encontrada.',
        ]);
    }
}
