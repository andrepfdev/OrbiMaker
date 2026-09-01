<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class EventosTest extends ApiTestCase
{
    use FeatureTestTrait;

    // ------------------------------------------------------------------ index

    public function testListaEventosPublicadosRetorna200(): void
    {
        $response = $this->get('api/eventos');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertArrayHasKey('data', $data);
        $this->assertArrayHasKey('meta', $data);
        $this->assertIsArray($data['data']);
        // Apenas o evento publicado (evento_hash_1) deve aparecer
        $this->assertCount(1, $data['data']);
        $this->assertArrayHasKey('hash', $data['data'][0]);
    }

    public function testListaEventosPublicosInclueContadorInscritos(): void
    {
        $response = $this->get('api/eventos');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertArrayHasKey('inscritos', $data['data'][0]);
        $this->assertArrayHasKey('inscrito', $data['data'][0]);
        $this->assertArrayHasKey('inscricao_id', $data['data'][0]);
    }

    public function testFiltraEventosPorModalidade(): void
    {
        $response = $this->get('api/eventos?modalidade=presencial');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        foreach ($data['data'] as $evento) {
            $this->assertEquals('presencial', $evento['modalidade']);
        }
    }

    // ------------------------------------------------------------------ indexAdmin

    public function testAdminListaTodosEventosIncluindoRascunhos(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/admin/eventos');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertArrayHasKey('data', $data);
        $this->assertGreaterThanOrEqual(2, count($data['data']));
    }

    public function testAdminListaEventosSemAutenticacaoRetorna401(): void
    {
        $response = $this->get('api/admin/eventos');
        $response->assertStatus(401);
    }

    // ------------------------------------------------------------------ show

    public function testBuscaEventoPublicadoPorId(): void
    {
        $response = $this->get('api/eventos/evento_hash_1');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertArrayHasKey('hash', $data);
        $this->assertEquals('Seminário de Formação Continuada', $data['titulo']);
        $this->assertArrayHasKey('inscritos', $data);
        $this->assertArrayHasKey('inscrito', $data);
    }

    public function testBuscaEventoInexistenteRetorna404(): void
    {
        $response = $this->get('api/eventos/9999');
        $response->assertStatus(404);
        $response->assertJSONFragment(['error' => 'Evento não encontrado.']);
    }

    // ------------------------------------------------------------------ store

    public function testAdminCriaEventoComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/eventos', [
            'titulo'        => 'Novo Evento de Teste',
            'descricao'     => 'Descrição do novo evento.',
            'local'         => 'Sala de Reuniões',
            'modalidade'    => 'presencial',
            'data_inicio'   => date('Y-m-d H:i:s', strtotime('+10 days')),
            'data_fim'      => date('Y-m-d H:i:s', strtotime('+10 days +4 hours')),
            'vagas'         => 30,
            'carga_horaria' => 4,
            'status'        => 'rascunho',
            'certificado'   => 0,
        ]);

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);

        $this->assertArrayHasKey('evento', $data);
        $this->assertEquals('Novo Evento de Teste', $data['evento']['titulo']);
    }

    public function testCriaEventoSemAutenticacaoRetorna401(): void
    {
        $response = $this->post('api/eventos', ['titulo' => 'Teste']);
        $response->assertStatus(401);
    }

    public function testCriaEventoSemTituloRetorna422(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/eventos', [
            'descricao' => 'Sem título',
        ]);

        $response->assertStatus(422);
        $data = $this->jsonDecode($response);

        $this->assertArrayHasKey('errors', $data);
        $this->assertArrayHasKey('titulo', $data['errors']);
    }

    public function testCriaEventoComModalidadeInvalidaRetorna422(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/eventos', [
            'titulo'     => 'Evento Inválido',
            'modalidade' => 'invalida',
        ]);

        $response->assertStatus(422);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('modalidade', $data['errors']);
    }

    // ------------------------------------------------------------------ update

    public function testAdminAtualizaEventoComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/eventos/evento_hash_1', [
            'titulo'  => 'Título Atualizado',
            'status'  => 'publicado',
        ]);

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertEquals('Título Atualizado', $data['evento']['titulo']);
    }

    public function testAtualizaEventoInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/eventos/9999', [
            'titulo' => 'Qualquer',
        ]);

        $response->assertStatus(404);
    }

    public function testAdminAtualizaEventoComCertificadoBooleano(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/eventos/evento_hash_1', [
            'titulo'      => 'Título Atualizado',
            'certificado' => true,
        ]);

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertEquals('Título Atualizado', $data['evento']['titulo']);
        $this->assertEquals(1, $data['evento']['certificado']);
    }

    // ------------------------------------------------------------------ destroy

    public function testAdminDeletaEventoComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/eventos/evento_hash_2');

        $response->assertStatus(200);
        $response->assertJSONFragment(['message' => 'Evento removido com sucesso.']);
    }

    public function testDeletaEventoInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/eventos/9999');
        $response->assertStatus(404);
    }

    // ------------------------------------------------------------------ inscrever

    public function testProfessorSeInscreverNoEventoComSucesso(): void
    {
        $professor = ['id' => 2, 'role' => 'professor'];

        $response = $this->withHeaders($this->withAuth($professor))
            ->post('api/eventos/evento_hash_1/inscrever');

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);

        $this->assertArrayHasKey('inscricao', $data);
        $this->assertEquals(1, $data['inscricao']['evento_id']);
        $this->assertEquals(2, $data['inscricao']['usuario_id']);
    }

    public function testInscricaoSemAutenticacaoRetorna401(): void
    {
        $response = $this->post('api/eventos/evento_hash_1/inscrever');
        $response->assertStatus(401);
    }

    public function testInscricaoDuplicadaRetorna409(): void
    {
        $professor = ['id' => 2, 'role' => 'professor'];

        // Primeira inscrição
        $this->withHeaders($this->withAuth($professor))->post('api/eventos/evento_hash_1/inscrever');

        // Segunda tentativa
        $response = $this->withHeaders($this->withAuth($professor))
            ->post('api/eventos/evento_hash_1/inscrever');

        $response->assertStatus(409);
        $response->assertJSONFragment(['error' => 'Você já está inscrito neste evento.']);
    }

    public function testInscricaoEmEventoRascunhoRetorna404(): void
    {
        $professor = ['id' => 2, 'role' => 'professor'];

        // Evento id=2 é rascunho
        $response = $this->withHeaders($this->withAuth($professor))
            ->post('api/eventos/evento_hash_2/inscrever');

        $response->assertStatus(404);
    }

    public function testInscricaoComVagasEsgotadasRetorna400(): void
    {
        // Evento id=2 tem vagas=1, mas está rascunho — precisamos de um evento publicado com 1 vaga
        // Criamos via API e depois tentamos inscrever 2 usuários
        $admin = ['id' => 1, 'role' => 'admin'];

        $this->withHeaders($this->withAuth($admin))->post('api/eventos', [
            'titulo'      => 'Evento Lotado',
            'vagas'       => 1,
            'status'      => 'publicado',
            'data_inicio' => date('Y-m-d H:i:s', strtotime('+5 days')),
        ]);

        // Busca o ID do evento recém-criado
        $db       = \Config\Database::connect();
        $evento   = $db->table('eventos')->where('titulo', 'Evento Lotado')->get()->getRowArray();
        $eventoId = $evento['hash'];

        // Primeiro professor se inscreve
        $prof1 = ['id' => 2, 'role' => 'professor'];
        $this->withHeaders($this->withAuth($prof1))->post("api/eventos/{$eventoId}/inscrever");

        // Admin tenta se inscrever — vagas esgotadas
        $response = $this->withHeaders($this->withAuth($admin))
            ->post("api/eventos/{$eventoId}/inscrever");

        $response->assertStatus(400);
        $response->assertJSONFragment(['error' => 'Vagas esgotadas para este evento.']);
    }

    // ------------------------------------------------------------------ cancelarInscricao

    public function testProfessorCancelaInscricaoComSucesso(): void
    {
        $professor = ['id' => 2, 'role' => 'professor'];

        // Inscreve primeiro
        $this->withHeaders($this->withAuth($professor))->post('api/eventos/evento_hash_1/inscrever');

        // Cancela
        $response = $this->withHeaders($this->withAuth($professor))
            ->delete('api/eventos/evento_hash_1/cancelar');

        $response->assertStatus(200);
        $response->assertJSONFragment(['message' => 'Inscrição cancelada com sucesso.']);
    }

    public function testCancelarInscricaoInexistenteRetorna404(): void
    {
        $professor = ['id' => 2, 'role' => 'professor'];

        $response = $this->withHeaders($this->withAuth($professor))
            ->delete('api/eventos/evento_hash_1/cancelar');

        $response->assertStatus(404);
    }

    // ------------------------------------------------------------------ listarInscritos

    public function testAdminListaInscritosDoEvento(): void
    {
        $professor = ['id' => 2, 'role' => 'professor'];
        $this->withHeaders($this->withAuth($professor))->post('api/eventos/evento_hash_1/inscrever');

        $response = $this->withHeaders($this->withAuth())->get('api/eventos/evento_hash_1/inscritos');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertArrayHasKey('inscritos', $data);
        $this->assertArrayHasKey('total', $data);
        $this->assertEquals(1, $data['total']);
    }

    // ------------------------------------------------------------------ marcarPresenca

    public function testAdminMarcaPresencaComSucesso(): void
    {
        $professor = ['id' => 2, 'role' => 'professor'];
        $inscricaoResp = $this->withHeaders($this->withAuth($professor))->post('api/eventos/evento_hash_1/inscrever');

        $inscricaoData = $this->jsonDecode($inscricaoResp);
        $inscricaoId   = $inscricaoData['inscricao']['hash'];

        $response = $this->withHeaders($this->withAuth())->put("api/inscritos/{$inscricaoId}/presenca");

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertTrue($data['presente']);
    }

    // ------------------------------------------------------------------ minhasInscricoes

    public function testProfessorListaMinhasInscricoesDeEventos(): void
    {
        $professor = ['id' => 2, 'role' => 'professor'];
        $this->withHeaders($this->withAuth($professor))->post('api/eventos/evento_hash_1/inscrever');

        $response = $this->withHeaders($this->withAuth($professor))
            ->get('api/minhas-inscricoes-eventos');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertIsArray($data);
        $this->assertCount(1, $data);
        $this->assertEquals('Seminário de Formação Continuada', $data[0]['titulo']);
    }

    public function testMinhasInscricoesSemAutenticacaoRetorna401(): void
    {
        $response = $this->get('api/minhas-inscricoes-eventos');
        $response->assertStatus(401);
    }

    public function testMinhasInscricoesRetornaCapaUrlPublica(): void
    {
        $professor = ['id' => 2, 'role' => 'professor'];
        $this->withHeaders($this->withAuth($professor))->post('api/eventos/evento_hash_1/inscrever');

        $response = $this->withHeaders($this->withAuth($professor))
            ->get('api/minhas-inscricoes-eventos');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertCount(1, $data);
        $this->assertArrayHasKey('capa_url_publica', $data[0]);
    }

    public function testMinhasInscricoesRetornaArrayVazioSemInscricoes(): void
    {
        $professor = ['id' => 2, 'role' => 'professor'];

        $response = $this->withHeaders($this->withAuth($professor))
            ->get('api/minhas-inscricoes-eventos');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertIsArray($data);
        $this->assertCount(0, $data);
    }

    public function testMinhasInscricoesNaoExpoeDadosDeOutroUsuario(): void
    {
        $admin = ['id' => 1, 'role' => 'admin'];
        $professor = ['id' => 2, 'role' => 'professor'];

        $this->withHeaders($this->withAuth($admin))->post('api/eventos/evento_hash_1/inscrever');

        $response = $this->withHeaders($this->withAuth($professor))
            ->get('api/minhas-inscricoes-eventos');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertCount(0, $data);
    }
}
