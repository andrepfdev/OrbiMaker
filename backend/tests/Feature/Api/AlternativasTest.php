<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class AlternativasTest extends ApiTestCase
{
    use FeatureTestTrait;

    private int    $avaliacaoId;
    private string $questaoHash  = 'test_questao_h1';
    private int    $questaoId;
    private string $altCorretaHash = 'test_alt_c_h1';
    private int    $altCorretaId;
    private string $altErradaHash  = 'test_alt_e_h1';
    private int    $altErradaId;

    protected function setUp(): void
    {
        parent::setUp();
        $db    = \Config\Database::connect();
        $agora = date('Y-m-d H:i:s');

        $db->table('avaliacoes')->insert([
            'missao_id'      => 1,
            'titulo'         => 'Avaliação para Alternativas',
            'nota_minima'    => 6.0,
            'tentativas_max' => 1,
            'tipo'           => 'quiz',
            'created_at'     => $agora,
            'updated_at'     => $agora,
        ]);
        $this->avaliacaoId = (int) $db->insertID();

        $db->table('questoes')->insert([
            'hash'           => $this->questaoHash,
            'avaliacao_id'   => $this->avaliacaoId,
            'enunciado'      => 'Questão para testar alternativas',
            'tipo'           => 'multipla_escolha',
            'ordem_exibicao' => 1,
            'created_at'     => $agora,
            'updated_at'     => $agora,
        ]);
        $this->questaoId = (int) $db->insertID();

        $db->table('alternativas')->insert(['hash' => $this->altCorretaHash, 'questao_id' => $this->questaoId, 'texto' => 'Alt correta', 'correta' => 1, 'ordem_exibicao' => 1]);
        $this->altCorretaId = (int) $db->insertID();
        $db->table('alternativas')->insert(['hash' => $this->altErradaHash, 'questao_id' => $this->questaoId, 'texto' => 'Alt errada', 'correta' => 0, 'ordem_exibicao' => 2]);
        $this->altErradaId = (int) $db->insertID();
    }

    // ── store ──────────────────────────────────────────────────────────────

    public function testCriaAlternativaComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->post("api/questoes/{$this->questaoHash}/alternativas", [
            'texto'  => 'Nova alternativa',
            'correta' => false,
        ]);

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('alternativa', $data);
        $this->assertEquals('Nova alternativa', $data['alternativa']['texto']);
    }

    public function testCriaAlternativaOrdemAutoincrementa(): void
    {
        // Já existem 2 alternativas (ordens 1 e 2); nova deve ficar em 3
        $response = $this->withHeaders($this->withAuth())->post("api/questoes/{$this->questaoHash}/alternativas", [
            'texto'   => 'Terceira opção',
            'correta' => false,
        ]);

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);
        $this->assertEquals(3, $data['alternativa']['ordem_exibicao']);
    }

    public function testCriaAlternativaCorretaDesmarcaOutras(): void
    {
        // Cria nova alternativa marcada como correta
        $this->withHeaders($this->withAuth())->post("api/questoes/{$this->questaoHash}/alternativas", [
            'texto'   => 'Nova correta',
            'correta' => true,
        ]);

        // A alternativa original correta deve agora estar com correta=0
        $db  = \Config\Database::connect();
        $alt = $db->table('alternativas')->where('id', $this->altCorretaId)->get()->getRowArray();
        $this->assertEquals(0, (int) $alt['correta']);
    }

    public function testCriaAlternativaSemAutenticacaoRetorna401(): void
    {
        $response = $this->post("api/questoes/{$this->questaoHash}/alternativas", [
            'texto'   => 'Alt sem auth',
            'correta' => false,
        ]);

        $response->assertStatus(401);
    }

    public function testCriaAlternativaQuestaoInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/questoes/9999/alternativas', [
            'texto'   => 'Alt em questão inexistente',
            'correta' => false,
        ]);

        $response->assertStatus(404);
    }

    // ── update ─────────────────────────────────────────────────────────────

    public function testAtualizaTextoAlternativa(): void
    {
        $response = $this->withHeaders($this->withAuth())->put("api/alternativas/{$this->altErradaHash}", [
            'texto' => 'Texto atualizado',
        ]);

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertTrue($data['ok']);
    }

    public function testAtualizaAlternativaParaCorretaDesmarcaOutras(): void
    {
        // Marca a alternativa errada como correta
        $this->withHeaders($this->withAuth())->put("api/alternativas/{$this->altErradaHash}", [
            'correta' => true,
        ]);

        // A correta anterior deve ter sido desmarcada
        $db  = \Config\Database::connect();
        $alt = $db->table('alternativas')->where('id', $this->altCorretaId)->get()->getRowArray();
        $this->assertEquals(0, (int) $alt['correta']);

        // A nova correta deve estar marcada
        $altNova = $db->table('alternativas')->where('id', $this->altErradaId)->get()->getRowArray();
        $this->assertEquals(1, (int) $altNova['correta']);
    }

    public function testAtualizaOrdemExibicaoAlternativa(): void
    {
        $response = $this->withHeaders($this->withAuth())->put("api/alternativas/{$this->altErradaHash}", [
            'ordem_exibicao' => 10,
        ]);

        $response->assertStatus(200);
    }

    public function testAtualizaAlternativaSemAutenticacaoRetorna401(): void
    {
        $response = $this->put("api/alternativas/{$this->altErradaHash}", ['texto' => 'X']);
        $response->assertStatus(401);
    }

    public function testAtualizaAlternativaInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/alternativas/9999', ['texto' => 'X']);
        $response->assertStatus(404);
    }

    public function testAtualizaAlternativaSemCamposRetorna422(): void
    {
        $response = $this->withHeaders($this->withAuth())->put("api/alternativas/{$this->altErradaHash}", []);
        $response->assertStatus(422);
    }

    // ── destroy ────────────────────────────────────────────────────────────

    public function testRemoveAlternativaComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete("api/alternativas/{$this->altErradaHash}");
        $response->assertStatus(204);

        // Confirma soft-delete
        $db  = \Config\Database::connect();
        $alt = $db->table('alternativas')
            ->where('id', $this->altErradaId)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();
        $this->assertNull($alt);
    }

    public function testRemoveAlternativaSemAutenticacaoRetorna401(): void
    {
        $response = $this->delete("api/alternativas/{$this->altErradaHash}");
        $response->assertStatus(401);
    }

    public function testRemoveAlternativaInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/alternativas/9999');
        $response->assertStatus(404);
    }
}
