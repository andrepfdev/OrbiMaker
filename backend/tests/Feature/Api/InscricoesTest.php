<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class InscricoesTest extends ApiTestCase
{
    use FeatureTestTrait;

    private int    $trilhaId;
    private string $trilhaHash   = 'insc_trilha_h1';
    private int    $modulo1Id;
    private string $modulo1Hash  = 'insc_mod1_h1';
    private int    $modulo2Id;
    private string $modulo2Hash  = 'insc_mod2_h1';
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

        // Trilha com 2 módulos e 3 materiais (2 no módulo 1, 1 no módulo 2)
        $db->table('trilhas')->insert([
            'hash'                 => $this->trilhaHash,
            'titulo'               => 'Trilha de Inscricoes',
            'descricao'            => 'Trilha para testar inscrições e progresso',
            'area_conhecimento_id' => 1,
            'etapa_ensino_id'      => 1,
            'status'               => 'ativo',
            'criado_por'           => 1,
            'slug'                 => 'trilha-inscricoes',
            'publicada'            => true,
            'created_at'           => $agora,
            'updated_at'           => $agora,
        ]);
        $this->trilhaId = (int) $db->insertID();

        $db->table('modulos')->insert([
            'hash'           => $this->modulo1Hash,
            'trilha_id'      => $this->trilhaId,
            'titulo'         => 'Módulo A',
            'descricao'      => 'Primeiro módulo',
            'ordem_exibicao' => 1,
            'status'         => 'ativo',
            'created_at'     => $agora,
            'updated_at'     => $agora,
        ]);
        $this->modulo1Id = (int) $db->insertID();

        $db->table('modulos')->insert([
            'hash'           => $this->modulo2Hash,
            'trilha_id'      => $this->trilhaId,
            'titulo'         => 'Módulo B',
            'descricao'      => 'Segundo módulo',
            'ordem_exibicao' => 2,
            'status'         => 'ativo',
            'created_at'     => $agora,
            'updated_at'     => $agora,
        ]);
        $this->modulo2Id = (int) $db->insertID();

        $db->table('materiais')->insert([
            'hash'           => $this->material1Hash,
            'modulo_id'      => $this->modulo1Id,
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
            'modulo_id'      => $this->modulo1Id,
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
            'modulo_id'      => $this->modulo2Id,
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

    public function testIngressarTrilhaCriaInscricao(): void
    {
        $response = $this->withHeaders($this->withAuth())
            ->post("api/trilhas/{$this->trilhaHash}/ingressar");

        $response->assertStatus(201);
        $data = $this->jsonDecode($response);

        $this->assertEquals(1, (int) $data['usuario_id']);
        $this->assertEquals($this->trilhaId, (int) $data['trilha_id']);
        $this->assertEquals(0, (int) $data['percentual_conclusao']);
    }

    public function testIngressarTrilhaIdempotente(): void
    {
        // Primeira inscrição
        $this->withHeaders($this->withAuth())
            ->post("api/trilhas/{$this->trilhaHash}/ingressar");

        // Segunda tentativa — deve retornar a mesma inscrição sem criar duplicata
        $response = $this->withHeaders($this->withAuth())
            ->post("api/trilhas/{$this->trilhaHash}/ingressar");

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $db = \Config\Database::connect();
        $total = $db->table('inscricoes')
            ->where('usuario_id', 1)
            ->where('trilha_id', $this->trilhaId)
            ->countAllResults();

        $this->assertEquals(1, $total);
    }

    public function testIngressarSemAutenticacaoRetorna401(): void
    {
        $response = $this->post("api/trilhas/{$this->trilhaHash}/ingressar");
        $response->assertStatus(401);
    }

    public function testIngressarTrilhaInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())
            ->post('api/trilhas/hash_inexistente/ingressar');

        $response->assertStatus(404);
    }

    // ── concluirModulo ─────────────────────────────────────────────────────

    public function testConcluirModuloAtualizaProgresso(): void
    {
        // Garante inscrição
        $this->withHeaders($this->withAuth())
            ->post("api/trilhas/{$this->trilhaHash}/ingressar");

        $response = $this->withHeaders($this->withAuth())
            ->post("api/modulos/{$this->modulo1Hash}/concluir");

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        // 2 módulos no total, 1 concluído = 50%
        $this->assertEquals(50, (int) $data['percentual_conclusao']);
        $this->assertEquals(1, (int) $data['modulos_concluidos']);
        $this->assertEquals(2, (int) $data['total_modulos']);
    }

    public function testConcluirModuloCriaInscricaoSeNaoExiste(): void
    {
        // Sem inscrição prévia — o controller deve criar automaticamente
        $response = $this->withHeaders($this->withAuth())
            ->post("api/modulos/{$this->modulo1Hash}/concluir");

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertArrayHasKey('percentual_conclusao', $data);

        // Confirma que a inscrição foi criada
        $db = \Config\Database::connect();
        $inscricao = $db->table('inscricoes')
            ->where('usuario_id', 1)
            ->where('trilha_id', $this->trilhaId)
            ->get()->getRowArray();

        $this->assertNotNull($inscricao);
    }

    public function testConcluirModuloIdempotente(): void
    {
        $this->withHeaders($this->withAuth())
            ->post("api/trilhas/{$this->trilhaHash}/ingressar");

        // Concluir duas vezes
        $this->withHeaders($this->withAuth())
            ->post("api/modulos/{$this->modulo1Hash}/concluir");

        $response = $this->withHeaders($this->withAuth())
            ->post("api/modulos/{$this->modulo1Hash}/concluir");

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        // Ainda deve ser 50% (não duplica)
        $this->assertEquals(50, (int) $data['percentual_conclusao']);
        $this->assertEquals(1, (int) $data['modulos_concluidos']);
    }

    public function testConcluirTodosModulosResultaEm100Porcento(): void
    {
        $this->withHeaders($this->withAuth())
            ->post("api/trilhas/{$this->trilhaHash}/ingressar");

        $this->withHeaders($this->withAuth())
            ->post("api/modulos/{$this->modulo1Hash}/concluir");

        $response = $this->withHeaders($this->withAuth())
            ->post("api/modulos/{$this->modulo2Hash}/concluir");

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);

        $this->assertEquals(100, (int) $data['percentual_conclusao']);
        $this->assertEquals(2, (int) $data['modulos_concluidos']);
        $this->assertEquals(2, (int) $data['total_modulos']);
    }

    public function testConcluirModuloSemAutenticacaoRetorna401(): void
    {
        $response = $this->post("api/modulos/{$this->modulo1Hash}/concluir");
        $response->assertStatus(401);
    }

    public function testConcluirModuloInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())
            ->post('api/modulos/9999/concluir');

        $response->assertStatus(404);
        $response->assertJSONFragment(['error' => 'Módulo não encontrado.']);
    }

    // ── concluirAula ───────────────────────────────────────────────────────

    public function testConcluirAulaAtualizaProgresso(): void
    {
        $this->withHeaders($this->withAuth())
            ->post("api/trilhas/{$this->trilhaHash}/ingressar");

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
            ->where('trilha_id', $this->trilhaId)
            ->get()->getRowArray();

        $this->assertNotNull($inscricao);
    }

    public function testConcluirAulaIdempotente(): void
    {
        $this->withHeaders($this->withAuth())
            ->post("api/trilhas/{$this->trilhaHash}/ingressar");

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
            ->post("api/trilhas/{$this->trilhaHash}/ingressar");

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

    // ── Integração: módulos + aulas ────────────────────────────────────────

    public function testProgressoModuloEProgressoAulaSaoIndependentes(): void
    {
        $this->withHeaders($this->withAuth())
            ->post("api/trilhas/{$this->trilhaHash}/ingressar");

        // Concluir 1 módulo (50% por módulo)
        $this->withHeaders($this->withAuth())
            ->post("api/modulos/{$this->modulo1Hash}/concluir");

        // Concluir 1 aula (33% por aula)
        $this->withHeaders($this->withAuth())
            ->post("api/aulas/{$this->material1Hash}/concluir");

        $db = \Config\Database::connect();

        // Verifica progresso_modulos
        $pm = $db->table('progresso_modulos')
            ->where('modulo_id', $this->modulo1Id)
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
            ->where('trilha_id', $this->trilhaId)
            ->get()->getRowArray();

        // O último update foi por aula (33%)
        $this->assertEquals(33, (int) $inscricao['percentual_conclusao']);
    }
}
