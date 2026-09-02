<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class AvaliacaoTest extends ApiTestCase
{
    use FeatureTestTrait;

    // Dados de suporte criados no setUp
    private int    $avaliacaoId;
    private string $avaliacaoHash  = 'test_aval_hash_1';
    private int    $questao1Id;
    private string $questao1Hash   = 'test_q1_hash_1';
    private int    $questao2Id;
    private string $questao2Hash   = 'test_q2_hash_1';
    private string $altCorreta1Hash = 'test_alt_c1_h1';
    private string $altErrada1Hash  = 'test_alt_e1_h1';
    private string $altCorreta2Hash = 'test_alt_c2_h1';
    private string $altErrada2Hash  = 'test_alt_e2_h1';
    private int    $inscricaoId;

    protected function setUp(): void
    {
        parent::setUp();
        $db = \Config\Database::connect();

        // Cria inscrição do usuário admin (id=1) na jornada (id=1)
        $agora = date('Y-m-d H:i:s');
        $db->table('inscricoes')->insert([
            'usuario_id'           => 1,
            'jornada_id'            => 1,
            'percentual_conclusao' => 0,
            'data_inscricao'       => $agora,
            'ultimo_acesso'        => $agora,
            'created_at'           => $agora,
            'updated_at'           => $agora,
        ]);
        $this->inscricaoId = (int) $db->insertID();

        // Cria avaliação na missão 1
        $db->table('avaliacoes')->insert([
            'hash'           => $this->avaliacaoHash,
            'missao_id'      => 1,
            'titulo'         => 'Avaliação de Teste',
            'descricao'      => 'Avaliação para testes automatizados',
            'nota_minima'    => 6.0,
            'tentativas_max' => 2,
            'tipo'           => 'quiz',
            'created_at'     => $agora,
            'updated_at'     => $agora,
        ]);
        $this->avaliacaoId = (int) $db->insertID();

        // Cria questão 1
        $db->table('questoes')->insert([
            'hash'           => $this->questao1Hash,
            'avaliacao_id'   => $this->avaliacaoId,
            'enunciado'      => 'Qual é a capital do Brasil?',
            'tipo'           => 'multipla_escolha',
            'ordem_exibicao' => 1,
            'created_at'     => $agora,
            'updated_at'     => $agora,
        ]);
        $this->questao1Id = (int) $db->insertID();

        $db->table('alternativas')->insert(['hash' => $this->altCorreta1Hash, 'questao_id' => $this->questao1Id, 'texto' => 'Brasília',  'correta' => 1, 'ordem_exibicao' => 1]);
        $db->table('alternativas')->insert(['hash' => $this->altErrada1Hash,  'questao_id' => $this->questao1Id, 'texto' => 'São Paulo', 'correta' => 0, 'ordem_exibicao' => 2]);

        // Cria questão 2
        $db->table('questoes')->insert([
            'hash'           => $this->questao2Hash,
            'avaliacao_id'   => $this->avaliacaoId,
            'enunciado'      => 'O Sol é uma estrela?',
            'tipo'           => 'verdadeiro_falso',
            'ordem_exibicao' => 2,
            'created_at'     => $agora,
            'updated_at'     => $agora,
        ]);
        $this->questao2Id = (int) $db->insertID();

        $db->table('alternativas')->insert(['hash' => $this->altCorreta2Hash, 'questao_id' => $this->questao2Id, 'texto' => 'Verdadeiro', 'correta' => 1, 'ordem_exibicao' => 1]);
        $db->table('alternativas')->insert(['hash' => $this->altErrada2Hash,  'questao_id' => $this->questao2Id, 'texto' => 'Falso',      'correta' => 0, 'ordem_exibicao' => 2]);
    }

    // ── Listagem por missão ────────────────────────────────────────────────

    public function testBuscaAvaliacaoDoMissaoComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->get("api/missoes/missao_hash_1/avaliacoes");
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('avaliacao', $data);
        $this->assertArrayHasKey('hash', $data['avaliacao']);
        $this->assertArrayHasKey('questoes', $data['avaliacao']);
        $this->assertCount(2, $data['avaliacao']['questoes']);
    }

    public function testAvaliacaoNaoExpoResponstaCorretaParaAluno(): void
    {
        $response = $this->withHeaders($this->withAuth())->get("api/missoes/missao_hash_1/avaliacoes");
        $data     = $this->jsonDecode($response);
        $questoes = $data['avaliacao']['questoes'];
        foreach ($questoes as $q) {
            $this->assertArrayNotHasKey('resposta_correta', $q);
            foreach ($q['alternativas'] as $alt) {
                $this->assertArrayNotHasKey('correta', $alt);
            }
        }
    }

    public function testMissaoSemAvaliacaoRetornaNulo(): void
    {
        $response = $this->withHeaders($this->withAuth())->get("api/missoes/9999/avaliacoes");
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertNull($data['avaliacao']);
    }

    // ── Criação de avaliação ───────────────────────────────────────────────

    public function testCriaAvaliacaoComQuestoesEmLote(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/missoes/missao_hash_1/avaliacoes', [
            'titulo'         => 'Nova Avaliação',
            'nota_minima'    => 7.0,
            'tentativas_max' => 3,
            'tipo'           => 'prova',
            'questoes'       => [
                [
                    'enunciado' => 'Questão criada em lote',
                    'tipo'      => 'multipla_escolha',
                    'alternativas' => [
                        ['texto' => 'Opção A', 'correta' => true],
                        ['texto' => 'Opção B', 'correta' => false],
                    ],
                ],
            ],
        ]);
        $response->assertStatus(201);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('avaliacao', $data);
        $this->assertEquals('Nova Avaliação', $data['avaliacao']['titulo']);
    }

    public function testCriaAvaliacaoSemAutenticacaoRetorna401(): void
    {
        $response = $this->post('api/missoes/missao_hash_1/avaliacoes', ['titulo' => 'X', 'nota_minima' => 6, 'tentativas_max' => 1, 'tipo' => 'quiz']);
        $response->assertStatus(401);
    }

    // ── Iniciar tentativa ──────────────────────────────────────────────────

    public function testIniciarTentativaComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->post("api/avaliacoes/{$this->avaliacaoHash}/iniciar");
        $response->assertStatus(201);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('tentativa_hash', $data);
        $this->assertIsString($data['tentativa_hash']);
        $this->assertEquals(1, $data['tentativa_numero']);
    }

    public function testIniciarTentativaSemAutenticacaoRetorna401(): void
    {
        $response = $this->post("api/avaliacoes/{$this->avaliacaoHash}/iniciar");
        $response->assertStatus(401);
    }

    public function testIniciarTentativaSemInscricaoRetorna403(): void
    {
        // Usuário 2 (professor) não está inscrito na jornada
        $response = $this->withHeaders($this->withAuth(['id' => 2, 'role' => 'professor']))
            ->post("api/avaliacoes/{$this->avaliacaoHash}/iniciar");
        $response->assertStatus(403);
    }

    public function testIniciarMaisDeTentativasMaxRetorna422(): void
    {
        // Cria 2 tentativas (o máximo) manualmente
        $db    = \Config\Database::connect();
        $agora = date('Y-m-d H:i:s');
        $db->table('tentativas_avaliacoes')->insertBatch([
            ['hash' => 'tent_max_h1', 'inscricao_id' => $this->inscricaoId, 'avaliacao_id' => $this->avaliacaoId, 'tentativa_numero' => 1, 'data_inicio' => $agora, 'data_fim' => $agora],
            ['hash' => 'tent_max_h2', 'inscricao_id' => $this->inscricaoId, 'avaliacao_id' => $this->avaliacaoId, 'tentativa_numero' => 2, 'data_inicio' => $agora, 'data_fim' => $agora],
        ]);

        $response = $this->withHeaders($this->withAuth())->post("api/avaliacoes/{$this->avaliacaoHash}/iniciar");
        $response->assertStatus(422);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('tentativas_max', $data);
    }

    // ── Submeter respostas ─────────────────────────────────────────────────

    private function iniciarTentativa(): string
    {
        $model = new \App\Models\TentativaAvaliacaoModel();
        $id    = $model->insert([
            'inscricao_id'     => $this->inscricaoId,
            'avaliacao_id'     => $this->avaliacaoId,
            'tentativa_numero' => 1,
            'data_inicio'      => date('Y-m-d H:i:s'),
        ], true);
        return $model->find($id)['hash'];
    }

    public function testSubmeterRespostasCorretasRetornaAprovado(): void
    {
        $tentativaHash = $this->iniciarTentativa();

        $response = $this->withHeaders($this->withAuth())->post("api/avaliacoes/{$this->avaliacaoHash}/submeter", [
            'tentativa_hash' => $tentativaHash,
            'respostas'      => [
                ['questaoHash' => $this->questao1Hash, 'alternativaHash' => $this->altCorreta1Hash],
                ['questaoHash' => $this->questao2Hash, 'alternativaHash' => $this->altCorreta2Hash],
            ],
        ]);
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertEquals(10.0, $data['nota_obtida']);
        $this->assertTrue($data['aprovado']);
        $this->assertEquals(2, $data['acertos']);
        $this->assertEquals(2, $data['total']);
    }

    public function testSubmeterRespostasErradasRetornaReprovado(): void
    {
        $tentativaHash = $this->iniciarTentativa();

        $response = $this->withHeaders($this->withAuth())->post("api/avaliacoes/{$this->avaliacaoHash}/submeter", [
            'tentativa_hash' => $tentativaHash,
            'respostas'      => [
                ['questaoHash' => $this->questao1Hash, 'alternativaHash' => $this->altErrada1Hash],
                ['questaoHash' => $this->questao2Hash, 'alternativaHash' => $this->altErrada2Hash],
            ],
        ]);
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertEquals(0.0, $data['nota_obtida']);
        $this->assertFalse($data['aprovado']);
        $this->assertEquals(0, $data['acertos']);
    }

    public function testSubmeterTentativaJaFinalizadaRetorna404(): void
    {
        $model = new \App\Models\TentativaAvaliacaoModel();
        $agora = date('Y-m-d H:i:s');
        $id    = $model->insert([
            'inscricao_id'     => $this->inscricaoId,
            'avaliacao_id'     => $this->avaliacaoId,
            'tentativa_numero' => 1,
            'data_inicio'      => $agora,
        ], true);
        $tentativaHash = $model->find($id)['hash'];

        // Finaliza a tentativa diretamente no banco
        \Config\Database::connect()
            ->table('tentativas_avaliacoes')
            ->where('id', $id)
            ->update(['data_fim' => $agora]);

        $response = $this->withHeaders($this->withAuth())->post("api/avaliacoes/{$this->avaliacaoHash}/submeter", [
            'tentativa_hash' => $tentativaHash,
            'respostas'      => [
                ['questaoHash' => $this->questao1Hash, 'alternativaHash' => $this->altCorreta1Hash],
            ],
        ]);
        $response->assertStatus(404);
    }

    // ── Resultado ──────────────────────────────────────────────────────────

    public function testBuscaResultadoSemTentativasRetornaNulo(): void
    {
        $response = $this->withHeaders($this->withAuth())->get("api/avaliacoes/{$this->avaliacaoHash}/resultado");
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertNull($data['tentativa']);
    }

    public function testBuscaResultadoAposSubmissao(): void
    {
        $tentativaHash = $this->iniciarTentativa();

        $this->withHeaders($this->withAuth())->post("api/avaliacoes/{$this->avaliacaoHash}/submeter", [
            'tentativa_hash' => $tentativaHash,
            'respostas'      => [
                ['questaoHash' => $this->questao1Hash, 'alternativaHash' => $this->altCorreta1Hash],
                ['questaoHash' => $this->questao2Hash, 'alternativaHash' => $this->altCorreta2Hash],
            ],
        ]);

        $response = $this->withHeaders($this->withAuth())->get("api/avaliacoes/{$this->avaliacaoHash}/resultado");
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertNotNull($data['tentativa']);
        $this->assertEquals(10.0, (float) $data['tentativa']['nota_obtida']);
        $this->assertArrayHasKey('respostas', $data['tentativa']);
    }

    // ── JornadasController::show inclui avaliacao ───────────────────────────

    public function testBuscaJornadaInclueAvaliacaoNoMissao(): void
    {
        $response = $this->get('api/jornadas/jornada_hash_1');
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertArrayHasKey('missoes', $data);
        $this->assertNotEmpty($data['missoes']);
        $missao = $data['missoes'][0];
        $this->assertArrayHasKey('avaliacao', $missao);
        $this->assertNotNull($missao['avaliacao']);
        $this->assertArrayHasKey('hash', $missao['avaliacao']);
        $this->assertEquals(2, $missao['avaliacao']['total_questoes']);
    }

    // ── show (GET /api/avaliacoes/:id) ────────────────────────────────────

    public function testBuscaAvaliacaoComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->get("api/avaliacoes/{$this->avaliacaoHash}");
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertArrayHasKey('avaliacao', $data);
        $this->assertArrayHasKey('hash', $data['avaliacao']);
        $this->assertCount(2, $data['avaliacao']['questoes']);
    }

    public function testBuscaAvaliacaoNaoExpoRespostaCorreta(): void
    {
        $response = $this->withHeaders($this->withAuth())->get("api/avaliacoes/{$this->avaliacaoHash}");
        $data     = $this->jsonDecode($response);

        foreach ($data['avaliacao']['questoes'] as $q) {
            foreach ($q['alternativas'] as $alt) {
                $this->assertArrayNotHasKey('correta', $alt);
            }
        }
    }

    public function testBuscaAvaliacaoInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/avaliacoes/9999');
        $response->assertStatus(404);
    }

    // ── showParaEditar (GET /api/avaliacoes/:id/editar) ───────────────────

    public function testCarregaAvaliacaoParaEditarExpoRespostaCorreta(): void
    {
        $response = $this->withHeaders($this->withAuth())->get("api/avaliacoes/{$this->avaliacaoHash}/editar");
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertArrayHasKey('avaliacao', $data);
        $this->assertArrayHasKey('hash', $data['avaliacao']);

        // Ao contrário do endpoint público, o campo 'correta' deve estar presente
        $questoes = $data['avaliacao']['questoes'];
        $this->assertNotEmpty($questoes);
        foreach ($questoes as $q) {
            foreach ($q['alternativas'] as $alt) {
                $this->assertArrayHasKey('correta', $alt);
            }
        }
    }

    public function testCarregaAvaliacaoParaEditarCorretasMarcadasCorretamente(): void
    {
        $response = $this->withHeaders($this->withAuth())->get("api/avaliacoes/{$this->avaliacaoHash}/editar");
        $data     = $this->jsonDecode($response);

        $questoes = $data['avaliacao']['questoes'];
        // questão 1: altCorreta1 deve ter correta=1, altErrada1 deve ter correta=0
        $q1Arr = array_values(array_filter($questoes, fn($q) => $q['hash'] === $this->questao1Hash));
        $this->assertNotEmpty($q1Arr, 'Questão 1 não encontrada na resposta');
        // alts ordenadas por ordem_exibicao: [0]=Brasília(correta=1), [1]=São Paulo(correta=0)
        $alts = $q1Arr[0]['alternativas'];
        $altsByTexto = array_column($alts, 'correta', 'texto');
        $this->assertEquals(1, (int) $altsByTexto['Brasília']);
        $this->assertEquals(0, (int) $altsByTexto['São Paulo']);
    }

    public function testCarregaAvaliacaoParaEditarSemAutenticacaoRetorna401(): void
    {
        $response = $this->get("api/avaliacoes/{$this->avaliacaoHash}/editar");
        $response->assertStatus(401);
    }

    public function testCarregaAvaliacaoParaEditarInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/avaliacoes/9999/editar');
        $response->assertStatus(404);
    }

    // ── update (PUT /api/avaliacoes/:id) ──────────────────────────────────

    public function testAtualizaMetadadosComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->put("api/avaliacoes/{$this->avaliacaoHash}", [
            'titulo'         => 'Título atualizado',
            'nota_minima'    => 7.0,
            'tentativas_max' => 3,
        ]);
        $response->assertStatus(200);

        $db  = \Config\Database::connect();
        $row = $db->table('avaliacoes')->where('id', $this->avaliacaoId)->get()->getRowArray();
        $this->assertEquals('Título atualizado', $row['titulo']);
        $this->assertEquals(7.0, (float) $row['nota_minima']);
        $this->assertEquals(3, (int) $row['tentativas_max']);
    }

    public function testAtualizaAvaliacaoSemCamposRetorna422(): void
    {
        $response = $this->withHeaders($this->withAuth())->put("api/avaliacoes/{$this->avaliacaoHash}", []);
        $response->assertStatus(422);
    }

    public function testAtualizaAvaliacaoSemAutenticacaoRetorna401(): void
    {
        $response = $this->put("api/avaliacoes/{$this->avaliacaoHash}", ['titulo' => 'X']);
        $response->assertStatus(401);
    }

    public function testAtualizaAvaliacaoInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/avaliacoes/9999', ['titulo' => 'X']);
        $response->assertStatus(404);
    }

    // ── destroy (DELETE /api/avaliacoes/:id) ──────────────────────────────

    public function testExcluiAvaliacaoComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete("api/avaliacoes/{$this->avaliacaoHash}");
        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('message', $data);

        // Confirma soft-delete no banco
        $db  = \Config\Database::connect();
        $row = $db->table('avaliacoes')
            ->where('id', $this->avaliacaoId)
            ->where('deleted_at IS NULL', null, false)
            ->get()->getRowArray();
        $this->assertNull($row);
    }

    public function testExcluiAvaliacaoSemAutenticacaoRetorna401(): void
    {
        $response = $this->delete("api/avaliacoes/{$this->avaliacaoHash}");
        $response->assertStatus(401);
    }

    public function testExcluiAvaliacaoInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/avaliacoes/9999');
        $response->assertStatus(404);
    }
}
