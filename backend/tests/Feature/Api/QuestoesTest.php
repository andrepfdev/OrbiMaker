<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class QuestoesTest extends ApiTestCase
{
    use FeatureTestTrait;

    private int    $avaliacaoId;
    private string $avaliacaoHash = 'q_test_aval_h1';
    private int    $questaoId;
    private string $questaoHash   = 'q_test_q_h1';
    private int    $altCorretaId;
    private int    $altErradaId;

    protected function setUp(): void
    {
        parent::setUp();
        $db    = \Config\Database::connect();
        $agora = date('Y-m-d H:i:s');

        $db->table('avaliacoes')->insert([
            'hash'           => $this->avaliacaoHash,
            'modulo_id'      => 1,
            'titulo'         => 'Avaliação para Questões',
            'nota_minima'    => 6.0,
            'tentativas_max' => 2,
            'tipo'           => 'quiz',
            'created_at'     => $agora,
            'updated_at'     => $agora,
        ]);
        $this->avaliacaoId = (int) $db->insertID();

        $db->table('questoes')->insert([
            'hash'           => $this->questaoHash,
            'avaliacao_id'   => $this->avaliacaoId,
            'enunciado'      => 'Questão inicial de teste',
            'tipo'           => 'multipla_escolha',
            'ordem_exibicao' => 1,
            'created_at'     => $agora,
            'updated_at'     => $agora,
        ]);
        $this->questaoId = (int) $db->insertID();

        $db->table('alternativas')->insert(['questao_id' => $this->questaoId, 'texto' => 'Correta', 'correta' => 1, 'ordem_exibicao' => 1]);
        $this->altCorretaId = (int) $db->insertID();
        $db->table('alternativas')->insert(['questao_id' => $this->questaoId, 'texto' => 'Errada', 'correta' => 0, 'ordem_exibicao' => 2]);
        $this->altErradaId = (int) $db->insertID();
    }

    // ── store ──────────────────────────────────────────────────────────────

    public function testCriaQuestaoComAlternativas(): void
    {
        $response = $this->withHeaders($this->withAuth())->post("api/avaliacoes/{$this->avaliacaoHash}/questoes", [
            'enunciado'    => 'Nova questão de múltipla escolha',
            'tipo'         => 'multipla_escolha',
            'alternativas' => [
                ['texto' => 'Opção A', 'correta' => true],
                ['texto' => 'Opção B', 'correta' => false],
                ['texto' => 'Opção C', 'correta' => false],
            ],
        ]);

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('questao', $data);
        $this->assertEquals('Nova questão de múltipla escolha', $data['questao']['enunciado']);
        $this->assertCount(3, $data['questao']['alternativas']);
    }

    public function testCriaQuestaoVerdadeiroFalso(): void
    {
        $response = $this->withHeaders($this->withAuth())->post("api/avaliacoes/{$this->avaliacaoHash}/questoes", [
            'enunciado'    => 'A Terra é plana?',
            'tipo'         => 'verdadeiro_falso',
            'alternativas' => [
                ['texto' => 'Verdadeiro', 'correta' => false],
                ['texto' => 'Falso', 'correta' => true],
            ],
        ]);

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);
        $this->assertEquals('verdadeiro_falso', $data['questao']['tipo']);
    }

    public function testCriaQuestaoOrdemExibicaoAutoincrementa(): void
    {
        // Já existe questão com ordem 1; nova deve ficar em 2
        $response = $this->withHeaders($this->withAuth())->post("api/avaliacoes/{$this->avaliacaoHash}/questoes", [
            'enunciado'    => 'Segunda questão',
            'tipo'         => 'multipla_escolha',
            'alternativas' => [['texto' => 'A', 'correta' => true]],
        ]);

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);
        $this->assertEquals(2, $data['questao']['ordem_exibicao']);
    }

    public function testCriaQuestaoSemAutenticacaoRetorna401(): void
    {
        $response = $this->post("api/avaliacoes/{$this->avaliacaoHash}/questoes", [
            'enunciado' => 'Questão sem auth',
            'tipo'      => 'multipla_escolha',
        ]);

        $response->assertStatus(401);
    }

    public function testCriaQuestaoAvaliacaoInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/avaliacoes/9999/questoes', [
            'enunciado'    => 'Questão em avaliação inexistente',
            'tipo'         => 'multipla_escolha',
            'alternativas' => [['texto' => 'A', 'correta' => true]],
        ]);

        $response->assertStatus(404);
    }

    public function testCriaQuestaoSemEnunciadoRetorna422(): void
    {
        $response = $this->withHeaders($this->withAuth())->post("api/avaliacoes/{$this->avaliacaoHash}/questoes", [
            'tipo' => 'multipla_escolha',
        ]);

        $response->assertStatus(422);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('errors', $data);
    }

    public function testCriaQuestaoTipoInvalidoRetorna422(): void
    {
        $response = $this->withHeaders($this->withAuth())->post("api/avaliacoes/{$this->avaliacaoHash}/questoes", [
            'enunciado' => 'Questão com tipo inválido',
            'tipo'      => 'dissertativa',
        ]);

        $response->assertStatus(422);
    }

    // ── update ─────────────────────────────────────────────────────────────

    public function testAtualizaEnunciadoComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->put("api/questoes/{$this->questaoHash}", [
            'enunciado' => 'Enunciado atualizado',
        ]);

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertTrue($data['ok']);
    }

    public function testAtualizaOrdemExibicao(): void
    {
        $response = $this->withHeaders($this->withAuth())->put("api/questoes/{$this->questaoHash}", [
            'ordem_exibicao' => 5,
        ]);

        $response->assertStatus(200);
    }

    public function testAtualizaQuestaoSemAutenticacaoRetorna401(): void
    {
        $response = $this->put("api/questoes/{$this->questaoHash}", ['enunciado' => 'X']);
        $response->assertStatus(401);
    }

    public function testAtualizaQuestaoInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/questoes/9999', ['enunciado' => 'X']);
        $response->assertStatus(404);
    }

    public function testAtualizaQuestaoSemCamposRetorna422(): void
    {
        $response = $this->withHeaders($this->withAuth())->put("api/questoes/{$this->questaoHash}", []);
        $response->assertStatus(422);
    }

    // ── destroy ────────────────────────────────────────────────────────────

    public function testRemoveQuestaoComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete("api/questoes/{$this->questaoHash}");
        $response->assertStatus(204);

        // Confirma que foi soft-deleted (não aparece na listagem da avaliação)
        $db = \Config\Database::connect();
        $q  = $db->table('questoes')
            ->where('id', $this->questaoId)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();
        $this->assertNull($q);
    }

    public function testRemoveQuestaoSemAutenticacaoRetorna401(): void
    {
        $response = $this->delete("api/questoes/{$this->questaoHash}");
        $response->assertStatus(401);
    }

    public function testRemoveQuestaoInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/questoes/9999');
        $response->assertStatus(404);
    }
}
