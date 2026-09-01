<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class EtapaEnsinoTest extends ApiTestCase
{
    use FeatureTestTrait;

    public function testListaEtapasEnsino(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/etapas-ensino');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        
        $this->assertIsArray($data);
        $this->assertGreaterThan(0, count($data));
    }

    public function testListaEtapasSemAutenticacaoRetorna200(): void
    {
        $response = $this->get('api/etapas-ensino');
        $response->assertStatus(200);
    }

    public function testCriaEtapaEnsinoComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/etapas-ensino', [
            'etapa' => 'Educação de Jovens e Adultos',
            'status' => 'active',
        ]);

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);
        $this->assertEquals('Educação de Jovens e Adultos', $data['etapa']);
    }

    public function testCriaEtapaEnsinoSemNomeRetornaErro(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/etapas-ensino', []);

        $response->assertStatus(422);
        $this->assertArrayHasKey('errors', $this->jsonDecode($response));
    }

    public function testAtualizaEtapaEnsinoComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/etapas-ensino/etapa_hash_1', [
            'etapa' => 'Educação Infantil Atualizada',
            'status' => 'inactive',
        ]);

        $response->assertStatus(200);
        $response->assertJSONFragment([
            'etapa' => 'Educação Infantil Atualizada',
        ]);
    }

    public function testAtualizaEtapaInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/etapas-ensino/9999', [
            'etapa' => 'Etapa Inexistente',
        ]);

        $response->assertStatus(404);
        $response->assertJSONFragment([
            'error' => 'Etapa de ensino não encontrada.',
        ]);
    }

    public function testRemoveEtapaEnsinoComSucesso(): void
    {
        $createResponse = $this->withHeaders($this->withAuth())->post('api/etapas-ensino', [
            'etapa' => 'Para Remover',
            'status' => 'active',
        ]);

        $etapaId = $this->jsonDecode($createResponse)['hash'];

        $deleteResponse = $this->withHeaders($this->withAuth())->delete("api/etapas-ensino/{$etapaId}");

        $deleteResponse->assertStatus(200);
        $deleteResponse->assertJSONFragment([
            'message' => 'Etapa removida com sucesso.',
        ]);
    }

    public function testRemoveEtapaInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/etapas-ensino/9999');

        $response->assertStatus(404);
        $response->assertJSONFragment([
            'error' => 'Etapa de ensino não encontrada.',
        ]);
    }
}
