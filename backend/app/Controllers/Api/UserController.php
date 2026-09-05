<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Services\AuditService;
use CodeIgniter\HTTP\ResponseInterface;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class UserController extends BaseController
{
    protected UserModel $model;

    public function __construct()
    {
        $this->model = new UserModel();
    }

    /**
     * POST /api/register - Registro público de usuário (cadastro)
     */
    public function register(): ResponseInterface
    {
        $data = $this->getRequestData();
        $db   = \Config\Database::connect();

        // Papel: só professor ou aluno no autocadastro
        $role = in_array($data['role'] ?? '', ['professor', 'aluno'], true) ? $data['role'] : 'professor';

        // Resolve município e escola (chegam como hash)
        $municipio = $db->table('municipios')->select('id')->where('hash', $data['municipio'] ?? '')->where('status', 'active')->get()->getRowArray();
        $escola    = $db->table('escolas')->select('id, municipio_id')->where('hash', $data['escola'] ?? '')->where('status', 'active')->get()->getRowArray();
        if (! $municipio || ! $escola) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => ['escola' => 'Selecione um município e uma escola válidos.']]);
        }

        $ano = $data['ano_escolar'] ?? null;
        if ($role === 'aluno' && ! \App\Config\AnosEscolares::isValid($ano)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => ['ano_escolar' => 'Selecione o ano escolar.']]);
        }

        $data['status']       = 'active';
        $data['municipio_id'] = (int) $municipio['id'];
        $data['school_id']    = (int) $escola['id'];
        $data['ano_escolar']  = $role === 'aluno' ? $ano : null;
        unset($data['municipio'], $data['escola'], $data['role']);

        // Validação pelo Model
        if (! $this->model->validate($data)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->model->errors()]);
        }

        try {
            $userId = $this->model->insert($data);

            if (! $userId) {
                return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro ao criar usuário.']);
            }

            $roleId = (int) ($db->table('roles')->select('id')->where('name', $role)->get()->getRowArray()['id'] ?? 2);
            $this->assignRole($userId, $roleId, $userId);

            $novoUser = $this->model->find($userId);
            unset($novoUser['id'], $novoUser['password'], $novoUser['recovery_token'], $novoUser['recovery_token_expires_at']);
            return $this->response->setStatusCode(201)->setJSON([
                'message' => 'Cadastro realizado com sucesso. Aguarde a aprovação da equipe Orbi Maker.',
                'user'    => $novoUser,
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Erro ao registrar usuário: {error}', ['error' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro interno ao processar cadastro.']);
        }
    }

    /**
     * GET /api/stats — Estatísticas públicas do portal
     */
    public function stats(): ResponseInterface
    {
        $db = \Config\Database::connect();

        $professores = $db->table('users u')
            ->join('roles_users ru', 'ru.user_id = u.id AND ru.status = "active"')
            ->join('roles r', 'r.id = ru.role_id')
            ->where('r.name', 'professor')
            ->where('u.status', 'active')
            ->where('u.deleted_at IS NULL', null, false)
            ->countAllResults();

        $formadores = $db->table('users u')
            ->join('roles_users ru', 'ru.user_id = u.id AND ru.status = "active"')
            ->join('roles r', 'r.id = ru.role_id')
            ->where('r.name', 'formador')
            ->where('u.status', 'active')
            ->where('u.deleted_at IS NULL', null, false)
            ->countAllResults();

        $jornadas          = $db->table('jornadas')->countAllResults();
        $jornadasPublicadas = $db->table('jornadas')->where('publicada', 1)->countAllResults();

        return $this->response->setJSON([
            'professores'       => $professores,
            'formadores'        => $formadores,
            'jornadas'           => $jornadas,
            'jornadasPublicadas' => $jornadasPublicadas,
        ]);
    }

    /**
     * GET /api/formadores — Lista pública de formadores ativos com perfil e áreas
     */
    public function formadores(): ResponseInterface
    {
        $db = \Config\Database::connect();

        $isMySQL = stripos($db->DBDriver, 'mysql') !== false;
        $groupConcatAreas = $isMySQL
            ? 'GROUP_CONCAT(DISTINCT ac.area SEPARATOR "||") AS areas'
            : 'GROUP_CONCAT(ac.area, "||") AS areas';

        $builder = $db->table('users u')
            ->select("u.id, u.hash, u.name, u.avatar,
                      pf.formacao, pf.instituicao, pf.bio, pf.especialidades,
                      COUNT(DISTINCT t.id) AS total_jornadas,
                      {$groupConcatAreas}")
            ->join('roles_users ru', 'ru.user_id = u.id')
            ->join('roles r', 'r.id = ru.role_id')
            ->join('perfil_formadores pf', 'pf.user_id = u.id', 'left')
            ->join('jornadas t', 't.criado_por = u.id AND t.publicada = 1', 'left')
            ->join('area_conhecimento ac', 'ac.id = t.area_conhecimento_id', 'left')
            ->where('r.name', 'formador')
            ->where('u.status', 'active')
            ->where('ru.status', 'active')
            ->where('u.deleted_at IS NULL', null, false)
            ->groupBy('u.id, u.name, u.avatar, pf.formacao, pf.instituicao, pf.bio, pf.especialidades')
            ->orderBy('u.name', 'ASC');

        $limit = (int) ($this->request->getGet('per_page') ?? 0);
        if ($limit > 0) {
            $builder->limit($limit);
        }

        $rows = $builder->get()->getResultArray();

        $result = array_map(function ($row) {
            $areas = $row['areas']
                ? array_values(array_filter(explode('||', $row['areas'])))
                : [];
            return [
                'hash'          => $row['hash'] ?? null,
                'nome'          => $row['name'],
                'avatar'        => $row['avatar'] ?: null,
                'formacao'      => $row['formacao'] ?: null,
                'instituicao'   => $row['instituicao'] ?: null,
                'bio'           => $row['bio'] ?: null,
                'especialidades'=> $row['especialidades']
                                    ? json_decode($row['especialidades'], true)
                                    : [],
                'totalJornadas'  => (int) $row['total_jornadas'],
                'areas'         => array_values(array_unique($areas)),
            ];
        }, $rows);

        return $this->response->setJSON($result);
    }

    /**
     * PUT /api/formadores/perfil — Formador autenticado atualiza seu próprio perfil
     */
    public function updatePerfilFormador(): ResponseInterface
    {
        $userId = $this->getCurrentUserId();
        $data   = $this->getRequestData();

        if (isset($data['especialidades']) && is_array($data['especialidades'])) {
            $data['especialidades'] = json_encode($data['especialidades']);
        }

        $perfilModel = new \App\Models\PerfilFormadorModel();
        $perfil = $perfilModel->where('user_id', $userId)->first();

        if ($perfil) {
            $perfilModel->update($perfil['id'], $data);
        } else {
            $data['user_id'] = $userId;
            $perfilModel->insert($data);
        }

        return $this->response->setJSON(['message' => 'Perfil atualizado com sucesso.']);
    }

    /**
     * PUT /api/users/:id/perfil — Admin atualiza perfil de qualquer formador
     */
    public function updatePerfilFormadorById(string $hash): ResponseInterface
    {
        $data = $this->getRequestData();

        if (isset($data['especialidades']) && is_array($data['especialidades'])) {
            $data['especialidades'] = json_encode($data['especialidades']);
        }

        $userModel = new \App\Models\UserModel();
        $user = $userModel->where('hash', $hash)->first();
        if (!$user) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Usuário não encontrado.']);
        }
        $id = $user['id'];

        $perfilModel = new \App\Models\PerfilFormadorModel();
        $perfil = $perfilModel->where('user_id', $id)->first();

        if ($perfil) {
            $perfilModel->update($perfil['id'], $data);
        } else {
            $data['user_id'] = $id;
            $perfilModel->insert($data);
        }

        return $this->response->setJSON(['message' => 'Perfil atualizado com sucesso.']);
    }

    /**
     * GET /api/users - Lista todos os usuários (paginado)
     */
    public function index(): ResponseInterface
    {
        $page  = (int) $this->request->getGet('page') ?: 1;
        $limit = (int) $this->request->getGet('per_page') ?: 20;

        $users = $this->model
            ->join('roles_users ru', 'ru.user_id = users.id AND ru.status = "active"')
            ->join('roles r', 'r.id = ru.role_id')
            ->select('users.hash, users.name, users.email, users.matricula, users.whatsapp, users.avatar, users.status, users.created_at, users.updated_at, r.name as role')
            ->paginate($limit, 'default', $page);
        $pager = $this->model->pager;
        
        return $this->response->setJSON([
            'data'  => $users,
            'meta'  => [
                'current_page' => $pager->getCurrentPage(),
                'per_page'     => $pager->getPerPage(),
                'total'        => $pager->getTotal(),
                'last_page'    => $pager->getLastPage(),
            ],
        ]);
    }

    /**
     * GET /api/users/:id - Busca usuário por hash
     */
    public function show(string $hash): ResponseInterface
    {
        $user = $this->model->where('hash', $hash)->first();

        if (! $user) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Usuário não encontrado.']);
        }

        // Anexa dados da escola se houver school_id
        $user['schoolHash'] = null;
        if (! empty($user['school_id'])) {
            $escolaModel = new \App\Models\EscolaModel();
            $escola = $escolaModel->find($user['school_id']);
            if ($escola) {
                $user['escola'] = $escola;
                $user['schoolHash'] = $escola['hash'];
            }
        }

        // Anexa hash do município se houver municipio_id
        $user['municipioHash'] = null;
        if (! empty($user['municipio_id'])) {
            $municipio = (new \App\Models\MunicipioModel())->find($user['municipio_id']);
            if ($municipio) {
                $user['municipioHash'] = $municipio['hash'];
            }
        }

        $user['role'] = $this->model->getRole($user['id']);

        // Anexa perfil de formador se existir
        $perfilModel = new \App\Models\PerfilFormadorModel();
        $perfil = $perfilModel->where('user_id', $user['id'])->first();
        if ($perfil) {
            $user['formacao']    = $perfil['formacao'];
            $user['instituicao'] = $perfil['instituicao'];
            $user['bio']         = $perfil['bio'];
            $user['especialidades'] = $perfil['especialidades'];
        }

        unset($user['id'], $user['password'], $user['recovery_token'], $user['recovery_token_expires_at']);
        return $this->response->setJSON($user);
    }

    /**
     * POST /api/users - Cria usuário (dashboard)
     */
    public function store(): ResponseInterface
    {
        $role = $this->getTokenRole();
        if ($role !== 'admin') {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $data = $this->getRequestData();

        if ($erro = $this->resolveHashToId($data, 'schoolHash', 'school_id', \App\Models\EscolaModel::class)) {
            return $erro;
        }

        if ($erro = $this->resolveHashToId($data, 'municipioHash', 'municipio_id', \App\Models\MunicipioModel::class)) {
            return $erro;
        }

        // Define role padrão se não informada
        if (empty($data['role'])) {
            $data['role'] = 'professor';
        }

        // Gera senha temporária se não informada
        $senhaTemporaria = null;
        if (empty($data['password'])) {
            $senhaTemporaria = bin2hex(random_bytes(4)); // 8 caracteres
            $data['password'] = $senhaTemporaria;
        }

        // Valida todos os campos obrigatórios (sem limpeza de regras)
        $this->model->cleanRules(false);
        if (! $this->model->validate($data)) {
            $this->model->cleanRules(true);
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->model->errors()]);
        }
        $this->model->cleanRules(true);

        try {
            $userId = $this->model->insert($data);

            if (! $userId) {
                return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro ao criar usuário.']);
            }

            // Vincula role ao usuário
            $roleId = $this->getRoleIdByName($data['role']);
            $this->assignRole($userId, $roleId, $this->getCurrentUserId());

            AuditService::logCreate('users', $userId, array_diff_key($data, ['password' => '']));

            // Envia e-mail de boas-vindas com senha temporária
            if ($senhaTemporaria) {
                $user = $this->model->find($userId);
                $emailService = new \App\Services\EmailService();
                $emailService->enviarBoasVindas($user['email'], $user['name'], $senhaTemporaria);
            }

            $novoUser = $this->model->find($userId);
            unset($novoUser['id'], $novoUser['password'], $novoUser['recovery_token'], $novoUser['recovery_token_expires_at']);
            return $this->response->setStatusCode(201)->setJSON([
                'message' => 'Usuário criado com sucesso.',
                'user'    => $novoUser,
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Erro ao criar usuário: {error}', ['error' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro interno ao processar criação.']);
        }
    }

    /**
     * PUT /api/users/:id - Atualiza usuário (dashboard)
     */
    public function update(string $hash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if ($role !== 'admin') {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $user = $this->model->where('hash', $hash)->first();

        if (! $user) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Usuário não encontrado.']);
        }

        $data = $this->getRequestData();

        // Não atualiza senha via este endpoint
        unset($data['password']);

        if ($erro = $this->resolveHashToId($data, 'schoolHash', 'school_id', \App\Models\EscolaModel::class)) {
            return $erro;
        }

        if ($erro = $this->resolveHashToId($data, 'municipioHash', 'municipio_id', \App\Models\MunicipioModel::class)) {
            return $erro;
        }

        // Inclui o id para o placeholder {id} funcionar em is_unique
        $data['id'] = $user['id'];

        // Validação pelo Model
        if (! $this->model->validate($data)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->model->errors()]);
        }

        // Impede que o admin desative a própria conta sendo o único admin ativo
        if (($data['status'] ?? null) === 'inactive'
            && $user['id'] === $this->getCurrentUserId()
            && $this->model->getRole($user['id']) === 'admin'
            && $this->model->countActiveAdmins() <= 1
        ) {
            return $this->response->setStatusCode(422)->setJSON([
                'error' => 'Você é o único administrador ativo. Não é possível desativar a própria conta.',
            ]);
        }

        try {
            // Se estiver atualizando o role, atualiza na tabela roles_users
            if (isset($data['role']) && $data['role'] !== $this->getUserRole($user['id'])) {
                $this->updateUserRole($user['id'], $data['role']);
                unset($data['role']); // Remove para não tentar salvar no users
            }

            $this->model->update($user['id'], $data);

            AuditService::logUpdate('users', $user['id'], array_diff_key($user, ['password' => '']), $data);

            $responseUser         = $this->model->find($user['id']);
            $responseUser['role'] = $this->model->getRole($user['id']);
            unset($responseUser['id'], $responseUser['password'], $responseUser['recovery_token'], $responseUser['recovery_token_expires_at']);

            return $this->response->setJSON([
                'message' => 'Usuário atualizado com sucesso.',
                'user'    => $responseUser,
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Erro ao atualizar usuário: {error}', ['error' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro interno ao processar atualização.']);
        }
    }

    /**
     * DELETE /api/users/:id - Remove usuário (soft delete)
     */
    public function destroy(string $hash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if ($role !== 'admin') {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $user = $this->model->where('hash', $hash)->first();

        if (! $user) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Usuário não encontrado.']);
        }

        try {
            $this->model->delete($user['id']);

            // Desativa roles ativas do usuário removido
            \Config\Database::connect()->table('roles_users')->where('user_id', $user['id'])->where('status', 'active')->update(['status' => 'inactive']);

            AuditService::logDelete('users', $user['id'], array_diff_key($user, ['password' => '']));

            return $this->response->setJSON([
                'message' => 'Usuário removido com sucesso.',
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Erro ao remover usuário: {error}', ['error' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro interno ao processar remoção.']);
        }
    }

    /**
     * PUT /api/users/:id/password - Altera a senha do usuário
     */
    public function updatePassword(string $hash): ResponseInterface
    {
        $user = $this->model->where('hash', $hash)->first();

        if (! $user) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Usuário não encontrado.']);
        }

        $data = $this->getRequestData();

        if (empty($data['current_password']) || empty($data['new_password'])) {
            return $this->response->setStatusCode(422)->setJSON([
                'error' => 'Os campos current_password e new_password são obrigatórios.',
            ]);
        }

        // Verifica senha atual
        if (! password_verify($data['current_password'], $user['password'])) {
            return $this->response->setStatusCode(401)->setJSON([
                'error' => 'A senha atual está incorreta.',
            ]);
        }

        // Valida nova senha
        if (strlen($data['new_password']) < 8) {
            return $this->response->setStatusCode(422)->setJSON([
                'error' => 'A nova senha deve ter pelo menos 8 caracteres.',
            ]);
        }

        try {
            $this->model->update($user['id'], [
                'password' => password_hash($data['new_password'], PASSWORD_DEFAULT),
            ]);

            AuditService::log('update', 'users', $user['id'], ['password' => '***'], ['password' => '***']);

            return $this->response->setJSON([
                'message' => 'Senha alterada com sucesso.',
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Erro ao alterar senha: {error}', ['error' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro interno ao processar alteração de senha.']);
        }
    }

    /**
     * GET /api/alunos - Lista alunos escopados pelo papel.
     * Professor: só alunos da sua escola. Admin: todos (filtro opcional ?escola=hash).
     * Filtro opcional ?ano=<code>. Cada aluno traz um resumo de progresso.
     */
    public function alunos(): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! in_array($role, ['professor', 'admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $db = \Config\Database::connect();

        $builder = $db->table('users u')
            ->select('u.id, u.hash, u.name, u.email, u.ano_escolar, u.xp, u.status, e.nome AS escola_nome')
            ->join('roles_users ru', 'ru.user_id = u.id AND ru.status = \'active\'', 'inner')
            ->join('roles r', 'r.id = ru.role_id', 'inner')
            ->join('escolas e', 'e.id = u.school_id', 'left')
            ->where('r.name', 'aluno')
            ->where('u.deleted_at', null);

        if ($role === 'professor') {
            $eu       = $this->model->find($this->getCurrentUserId());
            $schoolId = $eu['school_id'] ?? null;
            if (! $schoolId) {
                return $this->response->setJSON(['data' => []]);
            }
            $builder->where('u.school_id', $schoolId);
        } else {
            $escolaHash = $this->request->getGet('escola');
            if ($escolaHash) {
                $builder->where('e.hash', $escolaHash);
            }
        }

        $ano = $this->request->getGet('ano');
        if ($ano) {
            $builder->where('u.ano_escolar', $ano);
        }

        $alunos = $builder->orderBy('u.name', 'ASC')->get()->getResultArray();

        // Resumo de progresso de todos os alunos numa única query (evita N+1).
        $ids     = array_column($alunos, 'id');
        $resumos = [];
        if ($ids) {
            $linhas = $db->table('inscricoes')
                ->select('usuario_id, COUNT(*) AS total, AVG(percentual_conclusao) AS media, MAX(ultimo_acesso) AS ultimo_acesso, SUM(percentual_conclusao = 100) AS concluidas')
                ->whereIn('usuario_id', $ids)
                ->where('jornada_id IS NOT NULL', null, false)
                ->where('deleted_at', null)
                ->groupBy('usuario_id')
                ->get()->getResultArray();
            foreach ($linhas as $linha) {
                $resumos[(int) $linha['usuario_id']] = $linha;
            }
        }

        foreach ($alunos as &$aluno) {
            $resumo = $resumos[(int) $aluno['id']] ?? null;
            $aluno['jornadas_total']      = (int) ($resumo['total'] ?? 0);
            $aluno['jornadas_concluidas'] = (int) ($resumo['concluidas'] ?? 0);
            $aluno['percentual_medio']    = (int) round((float) ($resumo['media'] ?? 0));
            $aluno['ultimo_acesso']       = $resumo['ultimo_acesso'] ?? null;
            unset($aluno['id']);
        }
        unset($aluno);

        return $this->response->setJSON(['data' => $alunos]);
    }

    /**
     * GET /api/alunos/:hash/progresso - Progresso de um aluno por jornada.
     * Professor só enxerga alunos da própria escola; admin, qualquer um.
     */
    public function progressoAluno(string $hash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! in_array($role, ['professor', 'admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $aluno = $this->model->where('hash', $hash)->first();
        if (! $aluno || $this->model->getRole($aluno['id']) !== 'aluno') {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Aluno não encontrado.']);
        }

        if ($role === 'professor') {
            $eu = $this->model->find($this->getCurrentUserId());
            if (($eu['school_id'] ?? null) === null || (int) $aluno['school_id'] !== (int) $eu['school_id']) {
                return $this->response->setStatusCode(403)->setJSON(['error' => 'Este aluno não é da sua escola.']);
            }
        }

        $db = \Config\Database::connect();
        $linhas = $db->table('inscricoes i')
            ->select('j.titulo AS jornada, j.hash AS jornada_hash, i.percentual_conclusao, i.data_inscricao, i.ultimo_acesso')
            ->join('jornadas j', 'j.id = i.jornada_id', 'inner')
            ->where('i.usuario_id', $aluno['id'])
            ->where('i.deleted_at', null)
            ->orderBy('i.ultimo_acesso', 'DESC')
            ->get()->getResultArray();

        return $this->response->setJSON([
            'aluno' => [
                'hash'        => $aluno['hash'],
                'name'        => $aluno['name'],
                'email'       => $aluno['email'],
                'ano_escolar' => $aluno['ano_escolar'],
                'xp'          => (int) $aluno['xp'],
            ],
            'jornadas' => $linhas,
        ]);
    }

    /**
     * POST /api/alunos/importar - Criação em massa de alunos.
     * Professor: herda escola/município do próprio cadastro.
     * Admin: informa municipio + escola por hash no corpo.
     * Body: { alunos: [ { nome, email, ano_escolar } ], municipio?, escola? }
     */
    public function importarAlunos(): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! in_array($role, ['professor', 'admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $data  = $this->getRequestData();
        $lista = $data['alunos'] ?? [];
        if (! is_array($lista) || $lista === []) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => ['alunos' => 'Envie ao menos um aluno.']]);
        }

        $db = \Config\Database::connect();

        if ($role === 'professor') {
            $eu          = $this->model->find($this->getCurrentUserId());
            $schoolId    = $eu['school_id'] ?? null;
            $municipioId = $eu['municipio_id'] ?? null;
            if (! $schoolId || ! $municipioId) {
                return $this->response->setStatusCode(422)->setJSON(['errors' => ['escola' => 'Seu cadastro precisa ter escola e município para importar alunos.']]);
            }
        } else {
            $m = $db->table('municipios')->select('id')->where('hash', $data['municipio'] ?? '')->get()->getRowArray();
            $e = $db->table('escolas')->select('id')->where('hash', $data['escola'] ?? '')->get()->getRowArray();
            if (! $m || ! $e) {
                return $this->response->setStatusCode(422)->setJSON(['errors' => ['escola' => 'Selecione um município e uma escola válidos.']]);
            }
            $municipioId = (int) $m['id'];
            $schoolId    = (int) $e['id'];
        }

        $roleId    = $this->getRoleIdByName('aluno');
        $atuadoPor = $this->getCurrentUserId();
        $criados   = [];
        $ignorados = [];

        foreach ($lista as $item) {
            $nome  = trim((string) ($item['nome'] ?? ''));
            $email = strtolower(trim((string) ($item['email'] ?? '')));
            $ano   = (string) ($item['ano_escolar'] ?? '');

            if ($nome === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ! \App\Config\AnosEscolares::isValid($ano)) {
                $ignorados[] = ['email' => $email !== '' ? $email : '(sem e-mail)', 'motivo' => 'Dados incompletos ou inválidos.'];
                continue;
            }
            if ($this->model->where('email', $email)->first()) {
                $ignorados[] = ['email' => $email, 'motivo' => 'E-mail já cadastrado.'];
                continue;
            }

            $senha = bin2hex(random_bytes(4));
            $novo  = [
                'name'         => $nome,
                'email'        => $email,
                'password'     => $senha,
                'status'       => 'active',
                'school_id'    => $schoolId,
                'municipio_id' => $municipioId,
                'ano_escolar'  => $ano,
            ];

            $this->model->cleanRules(false);
            $valido = $this->model->validate($novo);
            $this->model->cleanRules(true);
            if (! $valido) {
                $ignorados[] = ['email' => $email, 'motivo' => implode(' ', $this->model->errors())];
                continue;
            }

            $novoId = $this->model->insert($novo);
            if (! $novoId) {
                $ignorados[] = ['email' => $email, 'motivo' => 'Falha ao inserir.'];
                continue;
            }
            $this->assignRole($novoId, $roleId, $atuadoPor);
            $criados[] = ['nome' => $nome, 'email' => $email, 'senha_temporaria' => $senha];
        }

        return $this->response->setStatusCode(201)->setJSON([
            'message'   => count($criados) . ' aluno(s) criado(s).',
            'criados'   => $criados,
            'ignorados' => $ignorados,
        ]);
    }

    // Método auxiliar para vincular usuário a uma role
    // $assignedBy: quem atribuiu (no auto-cadastro, é o próprio usuário)
    protected function assignRole(int $userId, int $roleId, int $assignedBy): void
    {
        $db = \Config\Database::connect();
        $db->table('roles_users')->insert([
            'user_id'     => $userId,
            'role_id'     => $roleId,
            'assigned_by' => $assignedBy,
            'status'      => 'active',
        ]);
    }

    // Atualiza role do usuário
    protected function updateUserRole(int $userId, string $roleName): void
    {
        $db = \Config\Database::connect();
        $roleId = $this->getRoleIdByName($roleName);
        $currentUserId = $this->getCurrentUserId();

        // Desativa roles ativas atuais do usuário
        $db->table('roles_users')->where('user_id', $userId)->where('status', 'active')->update(['status' => 'inactive']);

        // Reativa o registro existente para esta role, se houver; senão insere um novo
        $existing = $db->table('roles_users')->where('user_id', $userId)->where('role_id', $roleId)->get()->getRowArray();

        if ($existing) {
            $db->table('roles_users')->where('id', $existing['id'])->update([
                'assigned_by' => $currentUserId,
                'status'      => 'active',
            ]);
        } else {
            $db->table('roles_users')->insert([
                'user_id'     => $userId,
                'role_id'     => $roleId,
                'assigned_by' => $currentUserId,
                'status'      => 'active',
            ]);
        }

        AuditService::logUpdate('users', $userId, ['role' => $this->getUserRole($userId)], ['role' => $roleName]);
    }

    // Busca ID da role pelo nome
    protected function getRoleIdByName(string $roleName): int
    {
        $db = \Config\Database::connect();
        $role = $db->table('roles')->where('name', $roleName)->get()->getRowArray();
        return $role['id'] ?? 2; // Default: professor (ID 2)
    }

    // Retorna role atual do usuário
    protected function getUserRole(int $userId): string
    {
        return $this->model->getRole($userId);
    }

    // Retorna ID do usuário atual (do token JWT)
    protected function getCurrentUserId(): int
    {
        $token = $this->request->getHeaderLine('Authorization');
        if (preg_match('/Bearer\s+(.*)$/i', $token, $matches)) {
            $jwt = $matches[1];
            $config = new \Config\JWT();
            try {
                $decoded = JWT::decode($jwt, new Key($config->secret, 'HS256'));
                return $decoded->sub ?? 1;
            } catch (\Exception $e) {
                return 0; // token inválido — o Filter JWT já bloqueou antes de chegar aqui
            }
        }
        return 1;
    }
}
