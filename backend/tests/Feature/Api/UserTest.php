<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class UserTest extends ApiTestCase
{
    use FeatureTestTrait;

    public function testListaUsuariosPaginado(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/users');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        
        $this->assertArrayHasKey('data', $data);
        $this->assertArrayHasKey('meta', $data);
        $this->assertIsArray($data['data']);
        $this->assertGreaterThan(0, count($data['data']));
    }

    public function testListaUsuariosSemAutenticacaoRetorna401(): void
    {
        $response = $this->get('api/users');
        $response->assertStatus(401);
    }

    public function testBuscaUsuarioPorId(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/users/admin_hash_1');

        $response->assertStatus(200);
        $response->assertJSONFragment([
            'email' => 'admin@orbimaker.com.br',
            'name'  => 'Admin Teste',
            'hash'  => 'admin_hash_1',
        ]);
    }

    public function testBuscaUsuarioInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/users/9999');
        $response->assertStatus(404);
        $response->assertJSONFragment([
            'error' => 'Usuário não encontrado.',
        ]);
    }

    public function testCriaUsuarioComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/users', [
            'name' => 'Novo Usuário',
            'email' => 'novo@orbimaker.com.br',
            'password' => '12345678',
            'status' => 'active',
        ]);

        $response->assertStatus(201);
        $response->assertJSONFragment([
            'message' => 'Usuário criado com sucesso.',
        ]);
        
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('user', $data);
        $this->assertEquals('Novo Usuário', $data['user']['name']);
        $this->assertEquals('novo@orbimaker.com.br', $data['user']['email']);
    }

    public function testCriaUsuarioComEmailRepetidoRetornaErro(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/users', [
            'name' => 'Usuário Duplicado',
            'email' => 'admin@orbimaker.com.br',
            'password' => '12345678',
            'status' => 'active',
        ]);

        $response->assertStatus(422);
        $this->assertArrayHasKey('errors', $this->jsonDecode($response));
    }

    public function testCriaUsuarioSemNomeRetornaErro(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/users', [
            'email' => 'sem-nome@orbimaker.com.br',
            'password' => '12345678',
        ]);

        $response->assertStatus(422);
        $this->assertArrayHasKey('errors', $this->jsonDecode($response));
    }

    public function testCriaUsuarioSemEmailRetornaErro(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/users', [
            'name' => 'Sem Email',
            'password' => '12345678',
        ]);

        $response->assertStatus(422);
        $this->assertArrayHasKey('errors', $this->jsonDecode($response));
    }

    public function testCriaUsuarioSemSenhaRetornaErro(): void
    {
        $response = $this->withHeaders($this->withAuth())->post('api/users', [
            'name' => 'Sem Senha',
            'email' => 'sem-senha@orbimaker.com.br',
        ]);

        $response->assertStatus(422);
        $this->assertArrayHasKey('errors', $this->jsonDecode($response));
    }

    public function testAtualizaUsuarioComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/users/admin_hash_1', [
            'name' => 'Nome Atualizado',
            'matricula' => '99999',
        ]);

        $response->assertStatus(200);
        $response->assertJSONFragment([
            'message' => 'Usuário atualizado com sucesso.',
            'user' => [
                'name' => 'Nome Atualizado',
            ],
        ]);
    }

    public function testAtualizaUsuarioInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/users/9999', [
            'name' => 'Nome Inexistente',
        ]);

        $response->assertStatus(404);
        $response->assertJSONFragment([
            'error' => 'Usuário não encontrado.',
        ]);
    }

    public function testAtualizaSenhaDoUsuario(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/users/admin_hash_1/password', [
            'current_password' => '12345678',
            'new_password' => '87654321',
        ]);

        $response->assertStatus(200);
        $response->assertJSONFragment([
            'message' => 'Senha alterada com sucesso.',
        ]);
    }

    public function testAtualizaSenhaComSenhaAtualIncorreta(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/users/admin_hash_1/password', [
            'current_password' => 'senha-errada',
            'new_password' => '87654321',
        ]);

        $response->assertStatus(401);
        $response->assertJSONFragment([
            'error' => 'A senha atual está incorreta.',
        ]);
    }

    public function testAtualizaSenhaComNovaSenhaCurta(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/users/admin_hash_1/password', [
            'current_password' => '12345678',
            'new_password' => '123',
        ]);

        $response->assertStatus(422);
        $response->assertJSONFragment([
            'error' => 'A nova senha deve ter pelo menos 8 caracteres.',
        ]);
    }

    public function testRemoveUsuarioComSucesso(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/users/professor_hash_2');

        $response->assertStatus(200);
        $response->assertJSONFragment([
            'message' => 'Usuário removido com sucesso.',
        ]);
    }

    public function testRemoveUsuarioDesativaRoleEmRolesUsers(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/users/professor_hash_2');
        $response->assertStatus(200);

        $db = \Config\Database::connect();
        $ativos = $db->table('roles_users')->where('user_id', 2)->where('status', 'active')->countAllResults();
        $this->assertEquals(0, $ativos);
    }

    public function testRemoveUsuarioInexistenteRetorna404(): void
    {
        $response = $this->withHeaders($this->withAuth())->delete('api/users/9999');

        $response->assertStatus(404);
        $response->assertJSONFragment([
            'error' => 'Usuário não encontrado.',
        ]);
    }

    public function testRegistroPublicoDeUsuario(): void
    {
        $response = $this->withHeaders([
            'Content-Type' => 'application/json',
        ])->post('api/register', [
            'name' => 'Usuário Público',
            'email' => 'publico@orbimaker.com.br',
            'password' => '12345678',
        ]);

        $response->assertStatus(201);
        $response->assertJSONFragment([
            'message' => 'Cadastro realizado com sucesso. Aguarde a aprovação da equipe Orbi Maker.',
        ]);
    }

    public function testRegistroPublicoComEmailRepetido(): void
    {
        $response = $this->withHeaders([
            'Content-Type' => 'application/json',
        ])->post('api/register', [
            'name' => 'Usuário Duplicado',
            'email' => 'admin@orbimaker.com.br',
            'password' => '12345678',
        ]);

        $response->assertStatus(422);
        $this->assertArrayHasKey('errors', $this->jsonDecode($response));
    }

    public function testBuscaUsuarioPorIdRetornaRole(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/users/admin_hash_1');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('role', $data);
        $this->assertEquals('admin', $data['role']);
    }

    public function testAtualizaUsuarioRetornaRoleNaResposta(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/users/professor_hash_2', [
            'name' => 'Professor Atualizado',
        ]);

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('role', $data['user']);
        $this->assertEquals('professor', $data['user']['role']);
    }

    public function testAtualizaRoleDoUsuario(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/users/professor_hash_2', [
            'name'  => 'Professor Teste',
            'email' => 'professor@orbimaker.com.br',
            'role'  => 'gestor',
        ]);

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertEquals('gestor', $data['user']['role']);

        // Confirma persistência: show() também deve refletir o novo role
        $show = $this->withHeaders($this->withAuth())->get('api/users/professor_hash_2');
        $this->assertEquals('gestor', $this->jsonDecode($show)['role']);
    }

    public function testAtualizaRoleDoUsuarioNaoDuplicaRegistroEmRolesUsers(): void
    {
        $db = \Config\Database::connect();

        $totalAntes = $db->table('roles_users')->where('user_id', 2)->countAllResults();

        // Troca a role do usuário professor (id 2) algumas vezes: professor -> gestor -> admin -> professor
        $payloadBase = ['name' => 'Professor Teste', 'email' => 'professor@orbimaker.com.br'];
        $this->withHeaders($this->withAuth())->put('api/users/professor_hash_2', $payloadBase + ['role' => 'gestor']);
        $this->withHeaders($this->withAuth())->put('api/users/professor_hash_2', $payloadBase + ['role' => 'admin']);
        $response = $this->withHeaders($this->withAuth())->put('api/users/professor_hash_2', $payloadBase + ['role' => 'professor']);

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertEquals('professor', $data['user']['role']);

        $totalDepois = $db->table('roles_users')->where('user_id', 2)->countAllResults();

        // Como já existiam registros para admin/gestor/professor após as trocas, não deve haver novas linhas
        $this->assertEquals($totalAntes + 2, $totalDepois);

        $ativos = $db->table('roles_users')->where('user_id', 2)->where('status', 'active')->countAllResults();
        $this->assertEquals(1, $ativos);
    }

    public function testAtualizaWhatsAppDoUsuario(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/users/admin_hash_1', [
            'name'      => 'Admin Teste',
            'whatsapp'  => '(98) 99999-0000',
        ]);

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertEquals('(98) 99999-0000', $data['user']['whatsapp']);
    }

    public function testLimpaWhatsAppDoUsuario(): void
    {
        // Primeiro define um número
        $this->withHeaders($this->withAuth())->put('api/users/admin_hash_1', [
            'name'     => 'Admin Teste',
            'whatsapp' => '(98) 99999-0000',
        ]);

        // Depois limpa
        $response = $this->withHeaders($this->withAuth())->put('api/users/admin_hash_1', [
            'name'     => 'Admin Teste',
            'whatsapp' => null,
        ]);

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertNull($data['user']['whatsapp']);
    }

    public function testWhatsAppMuitoLongoRetorna422(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/users/admin_hash_1', [
            'name'     => 'Admin Teste',
            'whatsapp' => str_repeat('9', 21),
        ]);

        $response->assertStatus(422);
        $this->assertArrayHasKey('errors', $this->jsonDecode($response));
    }

    public function testBuscaUsuarioPorIdRetornaCampoWhatsApp(): void
    {
        $response = $this->withHeaders($this->withAuth())->get('api/users/admin_hash_1');

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertArrayHasKey('whatsapp', $data);
    }

    public function testAdminNaoPodeDesativarProprioAcessoSendoUnicoAdminAtivo(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/users/admin_hash_1', [
            'name'   => 'Admin Teste',
            'status' => 'inactive',
        ]);

        $response->assertStatus(422);
        $response->assertJSONFragment([
            'error' => 'Você é o único administrador ativo. Não é possível desativar a própria conta.',
        ]);

        $show = $this->withHeaders($this->withAuth())->get('api/users/admin_hash_1');
        $this->assertEquals('active', $this->jsonDecode($show)['status']);
    }

    public function testAdminPodeDesativarProprioAcessoHavendoOutroAdminAtivo(): void
    {
        // Promove o professor a admin, criando um segundo admin ativo
        $this->withHeaders($this->withAuth())->put('api/users/professor_hash_2', [
            'name'  => 'Professor Teste',
            'email' => 'professor@orbimaker.com.br',
            'role'  => 'admin',
        ]);

        $response = $this->withHeaders($this->withAuth())->put('api/users/admin_hash_1', [
            'name'   => 'Admin Teste',
            'status' => 'inactive',
        ]);

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertEquals('inactive', $data['user']['status']);
    }

    public function testAdminUnicoPodeDesativarOutroUsuario(): void
    {
        $response = $this->withHeaders($this->withAuth())->put('api/users/professor_hash_2', [
            'name'   => 'Professor Teste',
            'status' => 'inactive',
        ]);

        $response->assertStatus(200);
        $data = $this->jsonDecode($response);
        $this->assertEquals('inactive', $data['user']['status']);
    }
}
