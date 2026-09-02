<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class InscricoesTest extends ApiTestCase
{
    use FeatureTestTrait;

    private int    $jornadaId;
    private string $jornadaHash   = 'insc_jornada_h1';
    private int    $missao1Id;
    private string $missao1Hash  = 'insc_mod1_h1';
    private int    $missao2Id;
    private string $missao2Hash  = 'insc_mod2_h1';
    private int    $material1Id;
    private string $material1Hash = 'insc_mat1_h1';
    private int    $material2Id;
    private string $material2Hash = 'insc_mat2_h1';
    private int    $material3Id;
    private string $material3Hash = 'insc_mat3_h1';

    protected function setUp(): void
    {
        parent::setUp();
        $db    = \Config\Database::connect();
        $agora = date('Y-m-d H:i:s');

        // Jornada com 2 missões e 3 materiais (2 na missão 1, 1 na missão 2)
        $db->table('jornadas')->insert([
            'hash'                 => $this->jornadaHash,
            'titulo'               => 'Jornada de Inscricoes',
            'descricao'            => 'Jornada para testar inscrições e progresso',
            'area_conhecimento_id' => 1,
            'etapa_ensino_id'      => 1,
            'status'               => 'ativo',
            'criado_por'           => 1,
            'slug'                 => 'jornada-inscricoes',
            'publicada'            => true,
            'created_at'           => $agora,
            'updated_at'           => $agora,
        ]);
        $this->jornadaId = (int) $db->insertID();

        $db->table('missoes')->insert([
            'hash'           => $this->missao1Hash,
            'jornada_id'      => $this->jornadaId,
            'titulo'         => 'Missão A',
            'descricao'      => 'Primeiro missão',
            'ordem_exibicao' => 1,
            'status'         => 'ativo',
            'created_at'     => $agora,
            'updated_at'     => $agora,
        ]);
        $this->missao1Id = (int) $db->insertID();

        $db->table('missoes')->insert([
            'hash'           => $this->missao2Hash,
            'jornada_id'      => $this->jornadaId,
            'titulo'         => 'Missão B',
            'descricao'      => 'Segunda missão',
            'ordem_exibicao' => 2,
            'status'         => 'ativo',
            'created_at'     => $agora,
            'updated_at'     => $agora,
        ]);
        $this->missao2Id = (int) $db->insertID();

        $db->table('materiais')->insert([
            'hash'           => $this->material1Hash,
            'missao_id'      => $this->missao1Id,
            'titulo'         => 'Aula 1',
            'tipo'           => 'video',
            'url'            => 'https://example.com/video1',
            'ordem_exibicao' => 1,
            'created_at'     => $agora,
            'updated_at'     => $agora,
        ]);
        $this->material1Id = (int) $db->insertID();

        $db->table('materiais')->insert([
            'hash'           => $this->material2Hash,
            'missao_id'      => $this->missao1Id,
            'titulo'         => 'Aula 2',
            'tipo'           => 'video',
            'url'            => 'https://example.com/video2',
            'ordem_exibicao' => 2,
            'created_at'     => $agora,
            'updated_at'     => $agora,
        ]);
        $this->material2Id = (int) $db->insertID();

        $db->table('materiais')->insert([
            'hash'           => $this->material3Hash,
            'missao_id'      => $this->missao2Id,
            'titulo'         => 'Aula 3',
            'tipo'           => 'texto',
            'conteudo_html'  => '<p>Conteúdo</p>',
            'ordem_exibicao' => 1,
            'created_at'     => $agora,
            'updated_at'     => $agora,
        ]);
        $this->material3Id = (int) $db->insertID();
    }

    // ── ingressar ──────────────────────────────────────────────────────────

    public function testIngressarJornadaCriaInscricao(): void
    {
        $response = $this->withHeaders($this->withAuth())
            ->post("api/jornadas/{$this->jornadaHash}/ingressar");

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);

        $this->assertEquals(1, (int) $data['usuario_id']);
        $this->assertEquals($this->jornadaId, (int) $data['jornada_id']);
        $this->assertEquals(0, (int) $data['percentual_conclusao']);
    }

    public function testIngressarJornadaIdempotente(): void
    {
        // Primeira inscrição
        $this->withHeaders($this->withAuth())
            ->post("api/jornadas/{$this->jornadaHash}/ingressar");

        // Segunda tentativa — deve retornar a mesma inscrição sem criar duplicata
        $response = $this->withHeaders($this->withAuth())
            ->post("api/jornadas/{$this->jornadaHash}/ingressar");

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $db = \Config\Database::connect();
        $total = $db->table('inscricoes')
            ->where('usuario_id', 1)
            ->where('jornada_id', $this->jornadaId)
            ->countAllResults();

        $this->assertEquals(1, $total);
    }

    public function testIngressarSemAutenticacaoRetorna401(): void
    {
        $response = $this->post("api/jornadas/{$this->jornadaHash}/ingressar");
        $response->assertStatus(401);
    }

    public function testIngressarJornadaInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())
            ->post('api/jornadas/hash_inexistente/ingressar');

        $response->assertStatus(404);
    }

    // ── concluirMissao ─────────────────────────────────────────────────────

    public function testConcluirMissaoAtualizaProgresso(): void
    {
        // Garante inscrição
        $this->withHeaders($this->withAuth())
            ->post("api/jornadas/{$this->jornadaHash}/ingressar");

        $response = $this->withHeaders($this->withAuth())
            ->post("api/missoes/{$this->missao1Hash}/concluir");

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        // 2 missões no total, 1 concluído = 50%
        $this->assertEquals(50, (int) $data['percentual_conclusao']);
        $this->assertEquals(1, (int) $data['missoes_concluidos']);
        $this->assertEquals(2, (int) $data['total_missoes']);
    }

    public function testConcluirMissaoCriaInscricaoSeNaoExiste(): void
    {
        // Sem inscrição prévia — o controller deve criar automaticamente
        $response = $this->withHeaders($this->withAuth())
            ->post("api/missoes/{$this->missao1Hash}/concluir");

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertArrayHasKey('percentual_conclusao', $data);

        // Confirma que a inscrição foi criada
        $db = \Config\Database::connect();
        $inscricao = $db->table('inscricoes')
            ->where('usuario_id', 1)
            ->where('jornada_id', $this->jornadaId)
            ->get()->getRowArray();

        $this->assertNotNull($inscricao);
    }

    public function testConcluirMissaoIdempotente(): void
    {
        $this->withHeaders($this->withAuth())
            ->post("api/jornadas/{$this->jornadaHash}/ingressar");

        // Concluir duas vezes
        $this->withHeaders($this->withAuth())
            ->post("api/missoes/{$this->missao1Hash}/concluir");

        $response = $this->withHeaders($this->withAuth())
            ->post("api/missoes/{$this->missao1Hash}/concluir");

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        // Ainda deve ser 50% (não duplica)
        $this->assertEquals(50, (int) $data['percentual_conclusao']);
        $this->assertEquals(1, (int) $data['missoes_concluidos']);
    }

    public function testConcluirTodosMissoesResultaEm100Porcento(): void
    {
        $this->withHeaders($this->withAuth())
            ->post("api/jornadas/{$this->jornadaHash}/ingressar");

        $this->withHeaders($this->withAuth())
            ->post("api/missoes/{$this->missao1Hash}/concluir");

        $response = $this->withHeaders($this->withAuth())
            ->post("api/missoes/{$this->missao2Hash}/concluir");

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertEquals(100, (int) $data['percentual_conclusao']);
        $this->assertEquals(2, (int) $data['missoes_concluidos']);
        $this->assertEquals(2, (int) $data['total_missoes']);
    }

    public function testConcluirMissaoSemAutenticacaoRetorna401(): void
    {
        $response = $this->post("api/missoes/{$this->missao1Hash}/concluir");
        $response->assertStatus(401);
    }

    public function testConcluirMissaoInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())
            ->post('api/missoes/9999/concluir');

        $response->assertStatus(404);
        $response->assertJSONFragment(['error' => 'Missão não encontrada.']);
    }

    // ── concluirAula ───────────────────────────────────────────────────────

    public function testConcluirAulaAtualizaProgresso(): void
    {
        $this->withHeaders($this->withAuth())
            ->post("api/jornadas/{$this->jornadaHash}/ingressar");

        $response = $this->withHeaders($this->withAuth())
            ->post("api/aulas/{$this->material1Hash}/concluir");

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        // 3 aulas no total, 1 concluída = 33%
        $this->assertTrue($data['ok']);
        $this->assertEquals(33, (int) $data['percentual_conclusao']);
    }

    public function testConcluirAulaCriaInscricaoSeNaoExiste(): void
    {
        $response = $this->withHeaders($this->withAuth())
            ->post("api/aulas/{$this->material1Hash}/concluir");

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertTrue($data['ok']);

        $db = \Config\Database::connect();
        $inscricao = $db->table('inscricoes')
            ->where('usuario_id', 1)
            ->where('jornada_id', $this->jornadaId)
            ->get()->getRowArray();

        $this->assertNotNull($inscricao);
    }

    public function testConcluirAulaIdempotente(): void
    {
        $this->withHeaders($this->withAuth())
            ->post("api/jornadas/{$this->jornadaHash}/ingressar");

        $this->withHeaders($this->withAuth())
            ->post("api/aulas/{$this->material1Hash}/concluir");

        $response = $this->withHeaders($this->withAuth())
            ->post("api/aulas/{$this->material1Hash}/concluir");

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        // Ainda 33% (não duplica)
        $this->assertEquals(33, (int) $data['percentual_conclusao']);
    }

    public function testConcluirTodasAulasResultaEm100Porcento(): void
    {
        $this->withHeaders($this->withAuth())
            ->post("api/jornadas/{$this->jornadaHash}/ingressar");

        $this->withHeaders($this->withAuth())
            ->post("api/aulas/{$this->material1Hash}/concluir");

        $this->withHeaders($this->withAuth())
            ->post("api/aulas/{$this->material2Hash}/concluir");

        $response = $this->withHeaders($this->withAuth())
            ->post("api/aulas/{$this->material3Hash}/concluir");

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertEquals(100, (int) $data['percentual_conclusao']);
    }

    public function testConcluirAulaSemAutenticacaoRetorna401(): void
    {
        $response = $this->post("api/aulas/{$this->material1Hash}/concluir");
        $response->assertStatus(401);
    }

    public function testConcluirAulaInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())
            ->post('api/aulas/9999/concluir');

        $response->assertStatus(404);
        $response->assertJSONFragment(['error' => 'Aula não encontrada.']);
    }

    // ── Integração: missões + aulas ────────────────────────────────────────

    public function testProgressoMissaoEProgressoAulaSaoIndependentes(): void
    {
        $this->withHeaders($this->withAuth())
            ->post("api/jornadas/{$this->jornadaHash}/ingressar");

        // Concluir 1 missão (50% por missão)
        $this->withHeaders($this->withAuth())
            ->post("api/missoes/{$this->missao1Hash}/concluir");

        // Concluir 1 aula (33% por aula)
        $this->withHeaders($this->withAuth())
            ->post("api/aulas/{$this->material1Hash}/concluir");

        $db = \Config\Database::connect();

        // Verifica progresso_missoes
        $pm = $db->table('progresso_missoes')
            ->where('missao_id', $this->missao1Id)
            ->where('concluido', 1)
            ->countAllResults();
        $this->assertEquals(1, $pm);

        // Verifica progresso_aulas
        $pa = $db->table('progresso_aulas')
            ->where('aula_id', $this->material1Id)
            ->where('concluida', 1)
            ->countAllResults();
        $this->assertEquals(1, $pa);

        // A inscrição deve refletir o último cálculo (aulas = 33%)
        $inscricao = $db->table('inscricoes')
            ->where('usuario_id', 1)
            ->where('jornada_id', $this->jornadaId)
            ->get()->getRowArray();

        // O último update foi por aula (33%)
        $this->assertEquals(33, (int) $inscricao['percentual_conclusao']);
    }
}
