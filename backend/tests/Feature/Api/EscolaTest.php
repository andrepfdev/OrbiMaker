<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class EscolaTest extends ApiTestCase
{
    use FeatureTestTrait;

    public function testListaEscolasPaginado(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/escolas');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        
        $this->assertArrayHasKey('data', $data);
        $this->assertArrayHasKey('meta', $data);
        $this->assertIsArray($data['data']);
        $this->assertGreaterThan(0, count($data['data']));
    }

    public function testListaEscolasSemAutenticacaoRetorna401(): void
    {
        $response = $this->get('api/escolas');
        $response->assertStatus(401);
    }

    public function testListaEscolasFiltrandoPorStatus(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/escolas?status=active');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        
        foreach ($data['data'] as $escola) {
            $this->assertEquals('active', $escola['status']);
        }
    }

    public function testBuscaEscolaPorId(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/escolas/escola_hash_1');

        $response->assertStatus(200);
        $response->assertJSONFragment([
            'hash' => 'escola_hash_1',
            'nome' => 'Escola Municipal Teste 1',
            'escola_code' => 'ESC001',
        ]);
    }

    public function testBuscaEscolaInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/escolas/9999');
        $response->assertStatus(404);
        $response->assertJSONFragment([
            'error' => 'Escola não encontrada.',
        ]);
    }

    public function testCriaEscolaComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/escolas', [
            'nome' => 'Nova Escola Teste',
            'codigo' => 'ESC003',
            'inep' => '11223344',
            'tipo_id' => 1,
            'totalAlunos' => 300,
            'ativo' => true,
            'endereco' => 'Rua Nova, 789',
            'bairro' => 'Sul',
            'telefone' => '(11) 9999-8888',
            'diretor' => 'José Oliveira',
        ]);

        $response->assertStatus(201);
        $response->assertJSONFragment([
            'message' => 'Escola criada com sucesso.',
        ]);
        
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('escola', $data);
        $this->assertEquals('Nova Escola Teste', $data['escola']['nome']);
    }

    public function testCriaEscolaSemNomeRetornaErro(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/escolas', [
            'codigo' => 'ESC004',
        ]);

        $response->assertStatus(422);
        $this->assertArrayHasKey('errors', $this->jsonDecode($response));
    }

    public function testAtualizaEscolaComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/escolas/escola_hash_1', [
            'nome' => 'Escola Atualizada',
            'totalAlunos' => 600,
        ]);

        $response->assertStatus(200);
        $response->assertJSONFragment([
            'message' => 'Escola atualizada com sucesso.',
            'escola' => [
                'nome' => 'Escola Atualizada',
            ],
        ]);
    }

    public function testAtualizaEscolaInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/escolas/9999', [
            'nome' => 'Escola Inexistente',
        ]);

        $response->assertStatus(404);
        $response->assertJSONFragment([
            'error' => 'Escola não encontrada.',
        ]);
    }

    public function testRemoveEscolaComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/escolas/escola_hash_1');

        $response->assertStatus(200);
        $response->assertJSONFragment([
            'message' => 'Escola excluída com sucesso.',
        ]);

        $getResponse = $this->withHeaders($this->withAuth())->get('api/escolas/escola_hash_1');
        $getResponse->assertStatus(404);
    }

    public function testRemoveEscolaDesvinculaUsuarios(): void
    {
        $db = \Config\Database::connect();
        $db->table('users')->where('id', 2)->update(['school_id' => 1]);

        $response = $this->withHeaders($this->withAuth())->delete('api/escolas/escola_hash_1');
        $response->assertStatus(200);

        $user = $db->table('users')->where('id', 2)->get()->getRowArray();
        $this->assertNull($user['school_id']);
    }

    public function testRemoveEscolaInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/escolas/9999');

        $response->assertStatus(404);
        $response->assertJSONFragment([
            'error' => 'Escola não encontrada.',
        ]);
    }

    public function testListaOpcoesEscolas(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/escolas/opcoes');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertIsArray($data);
        $this->assertGreaterThan(0, count($data));
        $this->assertArrayHasKey('hash', $data[0]);
        $this->assertArrayHasKey('nome', $data[0]);
        $this->assertArrayNotHasKey('status', $data[0]);
    }

    public function testListaOpcoesEscolasRetornaApenasAtivas(): void
    {
        $db = \Config\Database::connect();
        $db->table('escolas')->where('id', 2)->update(['status' => 'inactive']);

        $response = $this->withHeaders($this->withAuth())->get('api/escolas/opcoes');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $hashes = array_column($data, 'hash');
        $this->assertContains('escola_hash_1', $hashes);
        $this->assertNotContains('escola_hash_2', $hashes);
    }

    public function testListaOpcoesEscolasSemAutenticacaoRetorna401(): void
    {
        $response = $this->get('api/escolas/opcoes');
        $response->assertStatus(401);
    }

    public function testCriaEscolaNomeDuplicadoRetornaErro(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/escolas', [
            'nome'        => 'Escola Municipal Teste 1', // nome já existente no seeder
            'codigo'      => 'ESC-DUP-NOME',
            'tipo_id'     => 1,
            'totalAlunos' => 100,
            'ativo'       => true,
            'endereco'    => 'Rua Duplicada, 1',
            'bairro'      => 'Centro',
            'diretor'     => 'Diretor Teste',
        ]);

        $response->assertStatus(422);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('errors', $data);
        $this->assertArrayHasKey('nome', $data['errors']);
    }

    public function testCriaEscolaSemCodigoGeraCodigoAutomatico(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/escolas', [
            'nome'        => 'Escola Sem Código Informado',
            'tipo_id'     => 1,
            'totalAlunos' => 200,
            'ativo'       => true,
            'endereco'    => 'Rua Automática, 100',
            'bairro'      => 'Centro',
            'diretor'     => 'Diretor Auto',
        ]);

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('escola', $data);
        $this->assertNotEmpty($data['escola']['escola_code']);
        $this->assertMatchesRegularExpression('/^GRA-\d{3}$/', $data['escola']['escola_code']);
    }

    public function testCriaEscolaInepDuplicadoRetornaErro(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/escolas', [
            'nome'        => 'Escola Com INEP Duplicado',
            'codigo'      => 'ESC-DUP-INEP',
            'inep'        => '12345678', // INEP já existente no seeder
            'tipo_id'     => 1,
            'totalAlunos' => 100,
            'ativo'       => true,
            'endereco'    => 'Rua Duplicada, 2',
            'bairro'      => 'Centro',
            'diretor'     => 'Diretor Teste',
        ]);

        $response->assertStatus(422);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('errors', $data);
        $this->assertArrayHasKey('inep_code', $data['errors']);
    }

    public function testCriaEscolaSemInepRetornaSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/escolas', [
            'nome'        => 'Escola Sem INEP Informado',
            'tipo_id'     => 1,
            'totalAlunos' => 150,
            'ativo'       => true,
            'endereco'    => 'Rua Sem Inep, 10',
            'bairro'      => 'Centro',
            'diretor'     => 'Diretor Teste',
        ]);

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);
        $this->assertNull($data['escola']['inep_code']);
    }

    public function testListaEscolasRetornaTipoHashEEtapaHash(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/escolas');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $escola = current(array_filter($data['data'], fn ($e) => $e['hash'] === 'escola_hash_1'));
        $this->assertNotFalse($escola);
        $this->assertEquals('tipo_hash_1', $escola['tipoHash']);
        $this->assertEquals('etapa_hash_2', $escola['etapaHash']);
    }

    public function testBuscaEscolaPorIdRetornaEtapaHash(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/escolas/escola_hash_1');

        $response->assertStatus(200);
        $response->assertJSONFragment([
            'etapaHash' => 'etapa_hash_2',
            'etapa_nome' => 'Ensino Fundamental',
        ]);
    }

    public function testCriaEscolaComEtapaHash(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/escolas', [
            'nome' => 'Escola Com Etapa Teste',
            'tipo_id' => 1,
            'etapaHash' => 'etapa_hash_3',
            'totalAlunos' => 100,
            'ativo' => true,
            'endereco' => 'Rua Etapa, 1',
            'bairro' => 'Centro',
            'diretor' => 'Diretor Teste',
        ]);

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);
        $this->assertEquals('etapa_hash_3', $data['escola']['etapaHash']);
    }

    public function testAtualizaEscolaComEtapaHash(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/escolas/escola_hash_2', [
            'etapaHash' => 'etapa_hash_3',
        ]);

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertEquals('etapa_hash_3', $data['escola']['etapaHash']);
    }

    public function testAtualizaEscolaComEtapaHashInexistenteRetornaErro(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/escolas/escola_hash_1', [
            'etapaHash' => 'hash-que-nao-existe',
        ]);

        $response->assertStatus(422);
        $this->assertArrayHasKey('errors', $this->jsonDecode($response));
    }
}
