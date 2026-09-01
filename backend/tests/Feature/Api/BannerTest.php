<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class BannerTest extends ApiTestCase
{
    use FeatureTestTrait;

    public function testListaBannersPublicos(): void
    {
        $response = $this->get('api/banners');
        $response->assertStatus(200);
        $this->assertIsArray($this->jsonDecode($response));
    }

    public function testListaTodosBannersProtegido(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/banners/todos');
        $response->assertStatus(200);
        $this->assertIsArray($this->jsonDecode($response));
    }

    public function testListaTodosBannersSemAutenticacaoRetorna401(): void
    {
        $response = $this->get('api/banners/todos');
        $response->assertStatus(401);
    }

    public function testBuscaBannerPorId(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/banners', [
            'titulo_linha1' => 'Título 1',
            'titulo_destaque' => 'Destaque',
            'titulo_linha3' => 'Título 3',
            'descricao' => 'Descrição do banner',
            'ativo' => true,
            'ordem' => 1,
        ]);

        $bannerId = $this->jsonDecode($response)['hash'];

        $getResponse = $this->withHeaders($this->withAuth())->get("api/banners/{$bannerId}");
        $getResponse->assertStatus(200);
        $getResponse->assertJSONFragment([
            'hash' => $bannerId,
            'titulo_linha1' => 'Título 1',
        ]);
    }

    public function testBuscaBannerInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/banners/9999');
        $response->assertStatus(404);
        $response->assertJSONFragment([
            'error' => 'Banner não encontrado.',
        ]);
    }

    public function testCriaBannerComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/banners', [
            'titulo_linha1' => 'Título Linha 1',
            'titulo_destaque' => 'Título Destaque',
            'titulo_linha3' => 'Título Linha 3',
            'descricao' => 'Descrição completa do banner',
            'badge' => 'Novo',
            'ativo' => true,
            'ordem' => 1,
        ]);

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);
        $this->assertEquals('Título Linha 1', $data['titulo_linha1']);
        $this->assertEquals('Título Destaque', $data['titulo_destaque']);
        $this->assertEquals('Título Linha 3', $data['titulo_linha3']);
    }

    public function testCriaBannerSemTituloRetornaErro(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/banners', [
            'descricao' => 'Descrição sem títulos',
        ]);

        $response->assertStatus(422);
        $this->assertArrayHasKey('errors', $this->jsonDecode($response));
    }

    public function testCriaBannerSemTituloLinha1RetornaErro(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/banners', [
            'titulo_destaque' => 'Destaque',
            'titulo_linha3' => 'Linha 3',
        ]);

        $response->assertStatus(422);
        $this->assertArrayHasKey('errors', $this->jsonDecode($response));
    }

    public function testAtualizaBannerComSucesso(): void
    {
        $createResponse = $this->withHeaders($this->withAuth())->post('api/banners', [
            'titulo_linha1' => 'Original 1',
            'titulo_destaque' => 'Original Destaque',
            'titulo_linha3' => 'Original 3',
        ]);

        $bannerId = $this->jsonDecode($createResponse)['hash'];

        $updateResponse = $this->withHeaders($this->withAuth())->put("api/banners/{$bannerId}", [
            'titulo_linha1' => 'Atualizado 1',
            'titulo_destaque' => 'Atualizado Destaque',
            'titulo_linha3' => 'Atualizado 3',
            'ativo' => false,
        ]);

        $updateResponse->assertStatus(200);
        $updateResponse->assertJSONFragment([
            'titulo_linha1' => 'Atualizado 1',
            'ativo' => false,
        ]);
    }

    public function testAtualizaBannerInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/banners/9999', [
            'titulo_linha1' => 'Título',
            'titulo_destaque' => 'Destaque',
            'titulo_linha3' => 'Título 3',
        ]);

        $response->assertStatus(404);
        $response->assertJSONFragment([
            'error' => 'Banner não encontrado.',
        ]);
    }

    public function testRemoveBannerComSucesso(): void
    {
        $createResponse = $this->withHeaders($this->withAuth())->post('api/banners', [
            'titulo_linha1' => 'Para Remover 1',
            'titulo_destaque' => 'Destaque',
            'titulo_linha3' => 'Linha 3',
        ]);

        $bannerId = $this->jsonDecode($createResponse)['hash'];

        $deleteResponse = $this->withHeaders($this->withAuth())->delete("api/banners/{$bannerId}");

        $deleteResponse->assertStatus(200);
        $deleteResponse->assertJSONFragment([
            'message' => 'Banner removido com sucesso.',
        ]);
    }

    public function testRemoveBannerInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/banners/9999');

        $response->assertStatus(404);
        $response->assertJSONFragment([
            'error' => 'Banner não encontrado.',
        ]);
    }

    public function testRemoveImagemDoBanner(): void
    {
        $createResponse = $this->withHeaders($this->withAuth())->post('api/banners', [
            'titulo_linha1' => 'Banner com Imagem 1',
            'titulo_destaque' => 'Destaque',
            'titulo_linha3' => 'Linha 3',
            'imagem' => 'teste-imagem.jpg',
        ]);

        $bannerId = $this->jsonDecode($createResponse)['hash'];

        $deleteResponse = $this->withHeaders($this->withAuth())->delete("api/banners/{$bannerId}/imagem");

        $deleteResponse->assertStatus(200);
        $deleteResponse->assertJSONFragment([
            'message' => 'Imagem removida com sucesso.',
        ]);
    }

    public function testRemoveImagemDeBannerSemImagemRetornaErro(): void
    {
        $createResponse = $this->withHeaders($this->withAuth())->post('api/banners', [
            'titulo_linha1' => 'Banner sem Imagem 1',
            'titulo_destaque' => 'Destaque',
            'titulo_linha3' => 'Linha 3',
        ]);

        $bannerId = $this->jsonDecode($createResponse)['hash'];

        $deleteResponse = $this->withHeaders($this->withAuth())->delete("api/banners/{$bannerId}/imagem");

        $deleteResponse->assertStatus(422);
        $deleteResponse->assertJSONFragment([
            'error' => 'Banner não possui imagem.',
        ]);
    }
}
