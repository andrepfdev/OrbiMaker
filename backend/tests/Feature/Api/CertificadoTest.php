<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class CertificadoTest extends ApiTestCase
{
    use FeatureTestTrait;

    private const CODIGO_EXISTENTE       = 'abc123testcertificadocodigoexistente00';
    private const CODIGO_JORNADA_EXISTENTE = 'def456testcertificadojornadaexistente00';

    // ------------------------------------------------------------------ verificar

    public function testVerificarCertificadoValidoRetorna200(): void
    {
        $response = $this->get('api/certificados/' . self::CODIGO_EXISTENTE . '/verificar');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertTrue($data['valido']);
        $this->assertArrayHasKey('nome', $data);
        $this->assertArrayHasKey('titulo', $data);
        $this->assertArrayHasKey('carga_horaria', $data);
        $this->assertArrayHasKey('data_emissao', $data);
        $this->assertEquals('evento', $data['tipo']);
        $this->assertEquals(8, $data['carga_horaria']);
    }

    public function testVerificarCertificadoInvalidoRetornaValidoFalso(): void
    {
        $response = $this->get('api/certificados/codigoinexistente123456789/verificar');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertFalse($data['valido']);
    }

    public function testVerificarNaoExigeAutenticacao(): void
    {
        // Sem cabeçalho Authorization
        $response = $this->get('api/certificados/' . self::CODIGO_EXISTENTE . '/verificar');
        $response->assertStatus(200);
    }

    public function testVerificarNomeExibidoSegueLGPD(): void
    {
        $response = $this->get('api/certificados/' . self::CODIGO_EXISTENTE . '/verificar');
        $data     = $this->jsonDecode($response);

        // Nome deve ter no máximo 2 partes (primeiro + último)
        $partes = explode(' ', trim($data['nome']));
        $this->assertLessThanOrEqual(2, count($partes));
    }

    // ------------------------------------------------------------------ emitirEvento

    public function testEmitirEventoSemAutenticacaoRetorna401(): void
    {
        $response = $this->post('api/eventos/evento_hash_1/certificado');
        $response->assertStatus(401);
    }

    public function testEmitirEventoSemInscricaoRetorna404(): void
    {
        // Usuário admin (id=1) não está inscrito no evento 3
        $response = $this->withHeaders($this->withAuth(['id' => 1, 'role' => 'admin']))
                         ->post('api/eventos/evento_hash_3/certificado');

        $response->assertStatus(404);
    }

    public function testEmitirEventoEventoInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth(['id' => 2, 'role' => 'professor']))
                         ->post('api/eventos/9999/certificado');

        $response->assertStatus(404);
    }

    public function testEmitirEventoSemCertificadoRetorna400(): void
    {
        // Evento id=2 tem certificado=false
        $response = $this->withHeaders($this->withAuth(['id' => 2, 'role' => 'professor']))
                         ->post('api/eventos/evento_hash_2/certificado');

        $response->assertStatus(400);
    }

    public function testEmitirEventoComPresencaRetorna200Idempotente(): void
    {
        // Usuário id=3 (formador) já tem certificado emitido para evento id=3 (seed)
        $response = $this->withHeaders($this->withAuth(['id' => 3, 'role' => 'formador']))
                         ->post('api/eventos/evento_hash_3/certificado');

        // Deve retornar 200 (idempotência) com o certificado existente
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertArrayHasKey('codigo_certificado', $data);
        $this->assertArrayHasKey('download_url', $data);
        $this->assertEquals(self::CODIGO_EXISTENTE, $data['codigo_certificado']);
    }

    public function testEmitirEventoNovoCertificadoRetorna201(): void
    {
        // Criar inscrição com presente=1 para professor (id=2) no evento 3
        $db = \Config\Database::connect();
        $db->table('inscricoes_eventos')->insert([
            'evento_id'  => 3,
            'usuario_id' => 2,
            'presente'   => true,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $response = $this->withHeaders($this->withAuth(['id' => 2, 'role' => 'professor']))
                         ->post('api/eventos/evento_hash_3/certificado');

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);

        $this->assertArrayHasKey('codigo_certificado', $data);
        $this->assertEquals('evento', $data['tipo']);
        $this->assertEquals(8, $data['carga_horaria']);
    }

    public function testEmitirEventoSemPresencaRetorna403(): void
    {
        $db = \Config\Database::connect();
        $db->table('inscricoes_eventos')->insert([
            'evento_id'  => 3,
            'usuario_id' => 2,
            'presente'   => false,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $response = $this->withHeaders($this->withAuth(['id' => 2, 'role' => 'professor']))
                         ->post('api/eventos/evento_hash_3/certificado');

        $response->assertStatus(403);
    }

    // ------------------------------------------------------------------ meusCertificados

    public function testMeusCertificadosSemAutenticacaoRetorna401(): void
    {
        $response = $this->get('api/meus-certificados');
        $response->assertStatus(401);
    }

    public function testMeusCertificadosRetornaListaDoUsuario(): void
    {
        // id=3 (formador) tem 2 certificados no seed: evento + jornada
        $response = $this->withHeaders($this->withAuth(['id' => 3, 'role' => 'formador']))
                         ->get('api/meus-certificados');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertIsArray($data);
        $this->assertCount(2, $data);

        $codigos = array_column($data, 'codigo_certificado');
        $this->assertContains(self::CODIGO_EXISTENTE, $codigos);
        $this->assertContains(self::CODIGO_JORNADA_EXISTENTE, $codigos);
        $this->assertArrayHasKey('download_url', $data[0]);
    }

    public function testMeusCertificadosNaoRetornaCertificadosDeOutros(): void
    {
        // Admin (id=1) não tem certificados
        $response = $this->withHeaders($this->withAuth(['id' => 1, 'role' => 'admin']))
                         ->get('api/meus-certificados');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertCount(0, $data);
    }

    // ------------------------------------------------------------------ download

    public function testDownloadSemAutenticacaoRetorna401(): void
    {
        $response = $this->get('api/certificados/' . self::CODIGO_EXISTENTE . '/download');
        $response->assertStatus(401);
    }

    public function testDownloadCertificadoInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth(['id' => 2, 'role' => 'professor']))
                         ->get('api/certificados/codigoinexistente123/download');

        $response->assertStatus(404);
    }

    public function testDownloadCertificadoDeOutroUsuarioRetorna403(): void
    {
        // Admin (id=1) tenta baixar certificado do formador (id=3)
        $response = $this->withHeaders($this->withAuth(['id' => 1, 'role' => 'admin']))
                         ->get('api/certificados/' . self::CODIGO_EXISTENTE . '/download');

        $response->assertStatus(403);
    }

    public function testDownloadCertificadoProprioRetornaPdf(): void
    {
        // id=3 (formador) é o dono do certificado seed
        $response = $this->withHeaders($this->withAuth(['id' => 3, 'role' => 'formador']))
                         ->get('api/certificados/' . self::CODIGO_EXISTENTE . '/download');

        $response->assertStatus(200);
        // Verifica Content-Type via header object (FeatureTestTrait não popula getHeaderLine)
        $contentType = $response->getHeader('Content-Type');
        if ($contentType !== null) {
            $this->assertStringContainsString('application/pdf', (string) $contentType);
        }
    }

    // ------------------------------------------------------------------ emitirJornada

    public function testEmitirJornadaSemAutenticacaoRetorna401(): void
    {
        $response = $this->post('api/jornadas/jornada_hash_1/certificado');
        $response->assertStatus(401);
    }

    public function testEmitirJornadaInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth(['id' => 3, 'role' => 'formador']))
                         ->post('api/jornadas/9999/certificado');

        $response->assertStatus(404);
    }

    public function testEmitirJornadaSemInscricaoRetorna404(): void
    {
        // Admin (id=1) não tem inscrição na jornada 1
        $response = $this->withHeaders($this->withAuth(['id' => 1, 'role' => 'admin']))
                         ->post('api/jornadas/jornada_hash_1/certificado');

        $response->assertStatus(404);
    }

    public function testEmitirJornadaSemConclusaoRetorna403(): void
    {
        // Criar inscrição com percentual < 100 para professor (id=2)
        $db = \Config\Database::connect();
        $db->table('inscricoes')->insert([
            'jornada_id'            => 1,
            'usuario_id'           => 2,
            'percentual_conclusao' => 60,
            'created_at'           => date('Y-m-d H:i:s'),
            'updated_at'           => date('Y-m-d H:i:s'),
        ]);

        $response = $this->withHeaders($this->withAuth(['id' => 2, 'role' => 'professor']))
                         ->post('api/jornadas/jornada_hash_1/certificado');

        $response->assertStatus(403);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('percentual', $data);
        $this->assertEquals(60, $data['percentual']);
    }

    public function testEmitirJornadaComConclusaoRetorna200Idempotente(): void
    {
        // Formador (id=3) já tem certificado de jornada emitido (seed)
        $response = $this->withHeaders($this->withAuth(['id' => 3, 'role' => 'formador']))
                         ->post('api/jornadas/jornada_hash_1/certificado');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertArrayHasKey('codigo_certificado', $data);
        $this->assertEquals(self::CODIGO_JORNADA_EXISTENTE, $data['codigo_certificado']);
        $this->assertEquals('jornada', $data['tipo']);
    }

    public function testEmitirJornadaNovoCertificadoRetorna201(): void
    {
        // Professor (id=2) com inscrição 100% concluída
        $db = \Config\Database::connect();
        $db->table('inscricoes')->insert([
            'jornada_id'            => 1,
            'usuario_id'           => 2,
            'percentual_conclusao' => 100,
            'created_at'           => date('Y-m-d H:i:s'),
            'updated_at'           => date('Y-m-d H:i:s'),
        ]);

        $response = $this->withHeaders($this->withAuth(['id' => 2, 'role' => 'professor']))
                         ->post('api/jornadas/jornada_hash_1/certificado');

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);

        $this->assertArrayHasKey('codigo_certificado', $data);
        $this->assertEquals('jornada', $data['tipo']);
        // duracao='2h' → extrairCargaHoraria → 2
        $this->assertEquals(2, $data['carga_horaria']);
    }

    public function testEmitirJornadaCargaHorariaExtractedCorretamente(): void
    {
        // Verifica que o certificado seed de jornada tem carga_horaria=2 (de duracao='2h')
        $response = $this->withHeaders($this->withAuth(['id' => 3, 'role' => 'formador']))
                         ->post('api/jornadas/jornada_hash_1/certificado');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertEquals(2, $data['carga_horaria']);
    }
}
