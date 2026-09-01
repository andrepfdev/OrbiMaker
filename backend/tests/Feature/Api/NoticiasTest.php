<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class NoticiasTest extends ApiTestCase
{
    use FeatureTestTrait;

    // ------------------------------------------------------------------ index (público)

    public function testListaNoticiasPublicadasRetorna200(): void
    {
        $response = $this->get('api/noticias');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertArrayHasKey('data', $data);
        $this->assertArrayHasKey('meta', $data);
        $this->assertIsArray($data['data']);
    }

    public function testListaNoticiasNaoRetornaRascunhos(): void
    {
        $response = $this->get('api/noticias');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        // Seed tem 2 publicadas e 1 rascunho (id=3)
        $this->assertCount(2, $data['data']);

        $hashes = array_column($data['data'], 'hash');
        $this->assertNotContains('noticia_hash_3', $hashes);
    }

    public function testListaNoticiasRetornaCapaUrlPublica(): void
    {
        $response = $this->get('api/noticias');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertArrayHasKey('capa_url_publica', $data['data'][0]);
    }

    // ------------------------------------------------------------------ show (público)

    public function testBuscaNoticiaPublicadaPorId(): void
    {
        $response = $this->get('api/noticias/noticia_hash_1');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertArrayHasKey('hash', $data);
        $this->assertArrayHasKey('anterior', $data);
        $this->assertArrayHasKey('proximo', $data);
        $this->assertArrayHasKey('capa_url_publica', $data);
    }

    public function testBuscaRascunhoRetorna404(): void
    {
        $response = $this->get('api/noticias/noticia_hash_3');
        $response->assertStatus(404);
    }

    public function testBuscaNoticiaInexistenteRetorna404(): void
    {
        $response = $this->get('api/noticias/9999');
        $response->assertStatus(404);
    }

    // ------------------------------------------------------------------ indexAdmin (protegido)

    public function testAdminListaTodasNoticias(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/admin/noticias');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertArrayHasKey('data', $data);
        // Seed tem 3 notícias (2 publicadas + 1 rascunho)
        $this->assertCount(3, $data['data']);
    }

    public function testAdminListaSemAutenticacaoRetorna401(): void
    {
        $response = $this->get('api/admin/noticias');
        $response->assertStatus(401);
    }

    // ------------------------------------------------------------------ store (protegido)

    public function testAdminCriaNoticiaComSucesso(): void
    {
        $payload = [
            'tipo'            => 'Aviso',
            'titulo'          => 'Nova notícia de teste',
            'descricao'       => 'Descrição da notícia.',
            'publicada'       => 1,
            'data_publicacao' => date('Y-m-d'),
        ];

        $response = $this->withHeaders($this->withAuth())->post('api/noticias', $payload);

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);

        $this->assertArrayHasKey('noticia', $data);
        $this->assertEquals('Nova notícia de teste', $data['noticia']['titulo']);
    }

    public function testCriaNoticiaSemAutenticacaoRetorna401(): void
    {
        $response = $this->post('api/noticias', ['titulo' => 'Teste', 'tipo' => 'Aviso']);
        $response->assertStatus(401);
    }

    public function testCriaNoticiaSemTituloRetorna422(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/noticias', [
            'tipo' => 'Aviso',
        ]);

        $response->assertStatus(422);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('errors', $data);
    }

    public function testCriaNoticiaComTipoInvalidoRetorna422(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/noticias', [
            'titulo' => 'Teste',
            'tipo'   => 'TipoInvalido',
        ]);

        $response->assertStatus(422);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('errors', $data);
    }

    // ------------------------------------------------------------------ update (protegido)

    public function testAdminAtualizaNoticiaComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/noticias/noticia_hash_1', [
            'titulo' => 'Título atualizado',
        ]);

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertEquals('Título atualizado', $data['noticia']['titulo']);
    }

    public function testAtualizaNoticiaInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/noticias/9999', [
            'titulo' => 'Qualquer',
        ]);

        $response->assertStatus(404);
    }

    // ------------------------------------------------------------------ destroy (protegido)

    public function testAdminDeletaNoticiaComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/noticias/noticia_hash_2');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('message', $data);
    }

    public function testDeletaNoticiaInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/noticias/9999');
        $response->assertStatus(404);
    }

    // ------------------------------------------------------------------ definirDestaque (protegido)

    public function testDefinirDestaqueComSucesso(): void
    {
        // Seed: noticia 1 é destaque, noticia 2 não é
        $response = $this->withHeaders($this->withAuth())->put('api/noticias/noticia_hash_2/destaque', []);

        $response->assertStatus(200);

        // Noticia 2 agora deve ser destaque
        $show = $this->get('api/noticias/noticia_hash_2');
        $data = $this->jsonDecode($show);
        $this->assertEquals(1, $data['destaque']);

        // Noticia 1 não deve mais ser destaque
        $show1 = $this->get('api/noticias/noticia_hash_1');
        $data1 = $this->jsonDecode($show1);
        $this->assertEquals(0, $data1['destaque']);
    }

    public function testDefinirDestaqueEmNoticiaInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/noticias/9999/destaque', []);
        $response->assertStatus(404);
    }

    // ------------------------------------------------------------------ tipos de dados (cast)

    public function testRetornaIdComoInteiro(): void
    {
        $response = $this->get('api/noticias/noticia_hash_1');
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertIsInt($data['criado_por']);
    }

    public function testRetornaPublicadaEDestaqueComoBooleano(): void
    {
        $response = $this->get('api/noticias/noticia_hash_1');
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertIsBool($data['publicada']);
        $this->assertIsBool($data['destaque']);
    }

    public function testRetornaPublicadaEDestaqueComoBooleanoNaListagem(): void
    {
        $response = $this->get('api/noticias');
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertNotEmpty($data['data']);
        $primeiro = $data['data'][0];
        $this->assertIsBool($primeiro['publicada']);
        $this->assertIsBool($primeiro['destaque']);
    }

    // ------------------------------------------------------------------ filtragem por tipo

    public function testFiltraNoticiaPorTipo(): void
    {
        $response = $this->get('api/noticias?tipo=Evento');
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        foreach ($data['data'] as $noticia) {
            $this->assertEquals('Evento', $noticia['tipo']);
        }
    }

    public function testAdminListaNoticiasIncluiRascunhoComIdInteiro(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/admin/noticias');
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertCount(3, $data['data']);
        $this->assertArrayHasKey('hash', $data['data'][0]);
        $this->assertIsBool($data['data'][0]['publicada']);
    }

    public function testRascunhoNaoAcessivelPublicamente(): void
    {
        // Notícia 3 do seed é rascunho (publicada=false)
        $response = $this->get('api/noticias/noticia_hash_3');
        $response->assertStatus(404);
    }

    // ------------------------------------------------------------------ capa

    public function testRemoverCapaDeNoticiaSemCapaRetorna422(): void
    {
        // Notícia 1 não tem capa no seed
        $response = $this->withHeaders($this->withAuth())->delete('api/noticias/noticia_hash_1/capa');
        $response->assertStatus(422);
    }
}
