<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class FormadorPerfilTest extends ApiTestCase
{
    use FeatureTestTrait;

    // ──────────────────────────────────────────────────────────────────────
    // GET /api/formadores — listagem pública
    // ──────────────────────────────────────────────────────────────────────

    public function testListaFormadoresRetorna200SemAuth(): void
    {
        $response = $this->get('api/formadores');
        $response->assertStatus(200);
    }

    public function testListaFormadoresRetornaArray(): void
    {
        $response = $this->get('api/formadores');
        $data = $this->jsonDecode($response);
        $this->assertIsArray($data);
    }

    public function testListaFormadoresContemCamposEsperados(): void
    {
        $response = $this->get('api/formadores');
        $data = $this->jsonDecode($response);

        $this->assertNotEmpty($data);
        $primeiro = $data[0];

        foreach (['hash', 'nome', 'avatar', 'formacao', 'instituicao', 'bio', 'especialidades', 'totalJornadas', 'areas'] as $campo) {
            $this->assertArrayHasKey($campo, $primeiro, "Campo '{$campo}' ausente na resposta.");
        }
    }

    public function testListaFormadoresComPerfilPreenchido(): void
    {
        $response = $this->get('api/formadores');
        $data = $this->jsonDecode($response);

        $formador = array_values(array_filter($data, fn($f) => $f['hash'] === 'formador_hash_3'))[0] ?? null;

        $this->assertNotNull($formador, 'Formador formador_hash_3 não encontrado na listagem.');
        $this->assertEquals('Mestrado em Ciências da Educação', $formador['formacao']);
        $this->assertEquals('Universidade Federal do Maranhão', $formador['instituicao']);
        $this->assertEquals('Formador especializado em metodologias ativas.', $formador['bio']);
    }

    public function testListaFormadoresEspecialidadesEhArray(): void
    {
        $response = $this->get('api/formadores');
        $data = $this->jsonDecode($response);

        $formador = array_values(array_filter($data, fn($f) => $f['hash'] === 'formador_hash_3'))[0] ?? null;

        $this->assertNotNull($formador);
        $this->assertIsArray($formador['especialidades']);
        $this->assertContains('Pedagogia', $formador['especialidades']);
        $this->assertContains('Didática', $formador['especialidades']);
    }

    // ──────────────────────────────────────────────────────────────────────
    // PUT /api/formadores/perfil — formador edita o próprio perfil
    // ──────────────────────────────────────────────────────────────────────

    public function testAtualizaPerfilFormadorSemAuthRetorna401(): void
    {
        $response = $this->withHeaders(['Content-Type' => 'application/json'])
            ->put('api/formadores/perfil', [
                'formacao' => 'Licenciatura em Matemática',
            ]);
        $response->assertStatus(401);
    }

    public function testFormadorAtualizaProprioPerfilRetorna200(): void
    {
        $response = $this->withHeaders($this->withAuth(['id' => 3, 'role' => 'formador']))
            ->put('api/formadores/perfil', [
                'formacao'    => 'Especialização em EAD',
                'instituicao' => 'UFMA',
                'bio'         => 'Bio atualizada.',
            ]);
        $response->assertStatus(200);
        $this->assertArrayHasKey('message', $this->jsonDecode($response));
    }

    public function testFormadorAtualizaPerfilPersisteDados(): void
    {
        $this->withHeaders($this->withAuth(['id' => 3, 'role' => 'formador']))
            ->put('api/formadores/perfil', [
                'formacao'    => 'Doutorado em Educação',
                'instituicao' => 'USP',
                'bio'         => 'Bio persistida.',
            ]);

        $db = \Config\Database::connect();
        $perfil = $db->table('perfil_formadores')->where('user_id', 3)->get()->getRowArray();

        $this->assertEquals('Doutorado em Educação', $perfil['formacao']);
        $this->assertEquals('USP', $perfil['instituicao']);
        $this->assertEquals('Bio persistida.', $perfil['bio']);
    }

    public function testFormadorAtualizaEspecialidadesComoArray(): void
    {
        $this->withHeaders($this->withAuth(['id' => 3, 'role' => 'formador']))
            ->put('api/formadores/perfil', [
                'especialidades' => ['Matemática', 'Física'],
            ]);

        $db = \Config\Database::connect();
        $perfil = $db->table('perfil_formadores')->where('user_id', 3)->get()->getRowArray();
        $salvo = json_decode($perfil['especialidades'], true);

        $this->assertIsArray($salvo);
        $this->assertContains('Matemática', $salvo);
        $this->assertContains('Física', $salvo);
    }

    public function testFormadorSemPerfilCriaRegistroNoBanco(): void
    {
        // Usuário 2 (professor) não tem perfil_formadores — usamos ID 2 como se fosse formador
        $db = \Config\Database::connect();
        $db->table('perfil_formadores')->where('user_id', 2)->delete();

        $this->withHeaders($this->withAuth(['id' => 2, 'role' => 'formador']))
            ->put('api/formadores/perfil', [
                'formacao' => 'Licenciatura em Letras',
                'bio'      => 'Novo perfil criado.',
            ]);

        $perfil = $db->table('perfil_formadores')->where('user_id', 2)->get()->getRowArray();

        $this->assertNotEmpty($perfil, 'Perfil não foi criado no banco.');
        $this->assertEquals('Licenciatura em Letras', $perfil['formacao']);
        $this->assertEquals('Novo perfil criado.', $perfil['bio']);
    }

    // ──────────────────────────────────────────────────────────────────────
    // PUT /api/users/:id/perfil — admin edita perfil de qualquer formador
    // ──────────────────────────────────────────────────────────────────────

    public function testAdminAtualizaPerfilSemAuthRetorna401(): void
    {
        $response = $this->withHeaders(['Content-Type' => 'application/json'])
            ->put('api/users/formador_hash_3/perfil', [
                'formacao' => 'Qualquer coisa',
            ]);
        $response->assertStatus(401);
    }

    public function testAdminAtualizaPerfilFormadorPorIdRetorna200(): void
    {
        $response = $this->withHeaders($this->withAuth())
            ->put('api/users/formador_hash_3/perfil', [
                'formacao'    => 'MBA em Gestão Educacional',
                'instituicao' => 'FGV',
                'bio'         => 'Atualizado pelo admin.',
            ]);
        $response->assertStatus(200);
        $this->assertArrayHasKey('message', $this->jsonDecode($response));
    }

    public function testAdminAtualizaPerfilPersisteDados(): void
    {
        $this->withHeaders($this->withAuth())
            ->put('api/users/formador_hash_3/perfil', [
                'formacao'    => 'Pós em Neuroeducação',
                'instituicao' => 'PUC',
                'bio'         => 'Admin atualizou.',
            ]);

        $db = \Config\Database::connect();
        $perfil = $db->table('perfil_formadores')->where('user_id', 3)->get()->getRowArray();

        $this->assertEquals('Pós em Neuroeducação', $perfil['formacao']);
        $this->assertEquals('PUC', $perfil['instituicao']);
    }

    // ──────────────────────────────────────────────────────────────────────
    // GET /api/users/:id — retorna campos de perfil_formadores
    // ──────────────────────────────────────────────────────────────────────

    public function testBuscaUsuarioRetornaCamposDePerfilFormador(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/users/formador_hash_3');
        $response->assertStatus(200);

        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('formacao', $data);
        $this->assertArrayHasKey('instituicao', $data);
        $this->assertArrayHasKey('bio', $data);
        $this->assertArrayHasKey('especialidades', $data);
        $this->assertEquals('Mestrado em Ciências da Educação', $data['formacao']);
    }

    public function testBuscaUsuarioSemPerfilFormadorRetorna200(): void
    {
        // Usuário 1 (admin) não tem perfil_formadores
        $response = $this->withHeaders($this->withAuth())->get('api/users/admin_hash_1');
        $response->assertStatus(200);

        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('hash', $data);
        $this->assertEquals('admin_hash_1', $data['hash']);
        // Se existir a chave formacao, deve ser null
        if (array_key_exists('formacao', $data)) {
            $this->assertNull($data['formacao']);
        }
    }

    // ──────────────────────────────────────────────────────────────────────
    // GET /api/formadores?per_page=N — limite de resultados (PR #30)
    // ──────────────────────────────────────────────────────────────────────

    /** Cria um 2º formador (user ativo + vínculo de role) */
    private function inserirSegundoFormador(): void
    {
        $db    = \Config\Database::connect();
        $agora = date('Y-m-d H:i:s');

        $db->table('users')->insert([
            'id'         => 99,
            'name'       => 'Formador Dois',
            'email'      => 'formador2@orbimaker.com.br',
            'password'   => password_hash('12345678', PASSWORD_DEFAULT),
            'status'     => 'active',
            'created_at' => $agora,
            'updated_at' => $agora,
        ]);
        $db->table('roles_users')->insert([
            'user_id'     => 99,
            'role_id'     => 4, // formador
            'assigned_by' => 1,
            'status'      => 'active',
        ]);
    }

    public function testListaFormadoresPerPageLimitaResultado(): void
    {
        $response = $this->get('api/formadores?per_page=1');
        $response->assertStatus(200);
        $this->assertLessThanOrEqual(1, count($this->jsonDecode($response)));
    }

    public function testListaFormadoresPerPageAplicaCapReal(): void
    {
        $this->inserirSegundoFormador(); // total = 2 formadores ativos

        $todos = $this->jsonDecode($this->get('api/formadores'));
        $this->assertCount(2, $todos);

        $limitados = $this->jsonDecode($this->get('api/formadores?per_page=1'));
        $this->assertCount(1, $limitados);
    }
}
