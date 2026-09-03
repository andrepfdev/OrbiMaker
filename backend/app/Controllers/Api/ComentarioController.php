<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\HashGenerator;
use App\Models\ComentarioAulaModel;
use App\Models\NotificacaoModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Comentários nas aulas das missões.
 *
 *  - Comentário de topo: só aluno (rota com filtro role:aluno).
 *  - Resposta: só professor/formador/admin (filtro role:professor,formador,admin).
 *  - Leitura da thread: qualquer autenticado (jornadas são conteúdo global,
 *    sem filtro de tenant).
 *  - Painel do professor: escopado à escola do professor; formador/admin veem tudo.
 */
class ComentarioController extends BaseController
{
    private const JANELA_EDICAO_MIN = 15;
    private const STAFF = ['professor', 'formador', 'admin'];

    private ComentarioAulaModel $model;

    public function __construct()
    {
        $this->model = new ComentarioAulaModel();
    }

    // ───────────────────────── Thread da aula ─────────────────────────

    /** GET /api/aulas/:hash/comentarios */
    public function index(string $aulaHash): ResponseInterface
    {
        $aula = $this->resolverAula($aulaHash);
        if (! $aula) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Aula não encontrada.']);
        }

        $uid  = $this->getAuthUserId();
        $role = $this->getTokenRole();

        $page    = max(1, (int) $this->request->getGet('page'));
        $perPage = min(50, max(5, (int) ($this->request->getGet('per_page') ?: 20)));
        $ordenar = $this->request->getGet('ordenar') === 'nao_respondidos' ? 'nao_respondidos' : 'recentes';

        $sub = '(SELECT COUNT(*) FROM comentarios_aulas r WHERE r.parent_id = comentarios_aulas.id AND r.deleted_at IS NULL)';

        $builder = $this->model->where('aula_id', $aula['id'])->where('parent_id', null);
        if ($ordenar === 'nao_respondidos') {
            // Traz os sem resposta primeiro; o front filtra/ordena o restante.
            $builder->orderBy($sub, 'ASC', false);
        }
        $builder->orderBy('created_at', 'DESC');

        $roots = $builder->paginate($perPage, 'default', $page);
        $pager = $this->model->pager;

        $ids = array_column($roots, 'id');
        $respostasPorPai = [];
        $autorIds = array_map(static fn ($r) => (int) $r['usuario_id'], $roots);

        if ($ids) {
            $reps = $this->model->whereIn('parent_id', $ids)->orderBy('created_at', 'ASC')->findAll();
            foreach ($reps as $r) {
                $respostasPorPai[$r['parent_id']][] = $r;
                $autorIds[] = (int) $r['usuario_id'];
            }
        }

        $autores = $this->carregarAutores($autorIds);
        $data    = array_map(
            fn ($c) => $this->montarItem($c, $respostasPorPai[$c['id']] ?? [], $uid, $role, $autores),
            $roots
        );

        return $this->response->setJSON([
            'data' => $data,
            'meta' => [
                'current_page' => $pager->getCurrentPage(),
                'per_page'     => $pager->getPerPage(),
                'total'        => $pager->getTotal(),
                'last_page'    => $pager->getLastPage(),
            ],
        ]);
    }

    /** POST /api/aulas/:hash/comentarios  (role:aluno) */
    public function store(string $aulaHash): ResponseInterface
    {
        $uid  = $this->getAuthUserId();
        $aula = $this->resolverAula($aulaHash);
        if (! $aula) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Aula não encontrada.']);
        }

        $data  = $this->getRequestData();
        $corpo = trim((string) ($data['corpo'] ?? ''));

        if (! $this->model->insert([
            'aula_id'     => $aula['id'],
            'usuario_id'  => $uid,
            'parent_id'   => null,
            'papel_autor' => 'aluno',
            'corpo'       => $corpo,
        ])) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->model->errors()]);
        }

        $novo = $this->model->find($this->model->getInsertID());
        try {
            $this->notificarNovoComentario($uid, $aula, $novo);
        } catch (\Throwable $e) {
            log_message('error', 'Falha ao notificar novo comentário: ' . $e->getMessage());
        }

        $autores = $this->carregarAutores([$uid]);

        return $this->response->setStatusCode(201)->setJSON([
            'message'    => 'Comentário publicado.',
            'comentario' => $this->montarItem($novo, [], $uid, 'aluno', $autores),
        ]);
    }

    /** POST /api/comentarios/:hash/respostas  (role:professor,formador,admin) */
    public function responder(string $comentarioHash): ResponseInterface
    {
        $uid  = $this->getAuthUserId();
        $role = $this->getTokenRole() ?: 'professor';

        $pai = $this->model->where('hash', $comentarioHash)->first();
        if (! $pai) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Comentário não encontrado.']);
        }
        if ($pai['parent_id'] !== null) {
            return $this->response->setStatusCode(409)->setJSON(['error' => 'Não é possível responder a uma resposta.']);
        }

        $data  = $this->getRequestData();
        $corpo = trim((string) ($data['corpo'] ?? ''));

        if (! $this->model->insert([
            'aula_id'     => $pai['aula_id'],
            'usuario_id'  => $uid,
            'parent_id'   => $pai['id'],
            'papel_autor' => $role,
            'corpo'       => $corpo,
        ])) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->model->errors()]);
        }

        $nova = $this->model->find($this->model->getInsertID());
        if ((int) $pai['usuario_id'] !== $uid) {
            try {
                $this->notificarResposta($uid, $pai, $nova);
            } catch (\Throwable $e) {
                log_message('error', 'Falha ao notificar resposta: ' . $e->getMessage());
            }
        }

        $autores = $this->carregarAutores([$uid]);

        return $this->response->setStatusCode(201)->setJSON([
            'message'  => 'Resposta enviada.',
            'resposta' => $this->montarResposta($nova, $uid, $role, $autores),
        ]);
    }

    /** PUT /api/comentarios/:hash */
    public function update(string $hash): ResponseInterface
    {
        $uid = $this->getAuthUserId();
        $c   = $this->model->where('hash', $hash)->first();
        if (! $c) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Comentário não encontrado.']);
        }
        if ((int) $c['usuario_id'] !== $uid || $c['parent_id'] !== null) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Você não pode editar este comentário.']);
        }
        if (time() - strtotime($c['created_at']) > self::JANELA_EDICAO_MIN * 60) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'O prazo para editar (15 min) expirou.']);
        }

        $data  = $this->getRequestData();
        $corpo = trim((string) ($data['corpo'] ?? ''));

        if (! $this->model->update($c['id'], ['corpo' => $corpo, 'editado_em' => date('Y-m-d H:i:s')])) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->model->errors()]);
        }

        $atual     = $this->model->find($c['id']);
        $respostas = $this->model->where('parent_id', $c['id'])->orderBy('created_at', 'ASC')->findAll();
        $autorIds  = array_merge([(int) $atual['usuario_id']], array_map(static fn ($r) => (int) $r['usuario_id'], $respostas));
        $autores   = $this->carregarAutores($autorIds);

        return $this->response->setJSON([
            'message'    => 'Comentário atualizado.',
            'comentario' => $this->montarItem($atual, $respostas, $uid, $this->getTokenRole(), $autores),
        ]);
    }

    /** DELETE /api/comentarios/:hash */
    public function destroy(string $hash): ResponseInterface
    {
        $uid  = $this->getAuthUserId();
        $role = $this->getTokenRole();
        $c    = $this->model->where('hash', $hash)->first();
        if (! $c) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Comentário não encontrado.']);
        }

        $ehStaff = in_array($role, self::STAFF, true);
        $ehAutorNaJanela = (int) $c['usuario_id'] === $uid
            && $c['parent_id'] === null
            && (time() - strtotime($c['created_at'])) <= self::JANELA_EDICAO_MIN * 60;

        if (! $ehStaff && ! $ehAutorNaJanela) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Sem permissão para excluir.']);
        }

        $this->model->delete($c['id']);

        if ($c['parent_id'] === null) {
            \Config\Database::connect()->query(
                'UPDATE comentarios_aulas SET deleted_at = NOW(), updated_at = NOW() WHERE parent_id = ? AND deleted_at IS NULL',
                [$c['id']]
            );
        }

        return $this->response->setJSON(['message' => 'Comentário removido.']);
    }

    // ───────────────────────── Painel do professor ─────────────────────────

    /** GET /api/comentarios  (role:professor,formador,admin) */
    public function painel(): ResponseInterface
    {
        $uid  = $this->getAuthUserId();
        $role = $this->getTokenRole();
        $db   = \Config\Database::connect();

        $page    = max(1, (int) $this->request->getGet('page'));
        $perPage = min(50, max(5, (int) ($this->request->getGet('per_page') ?: 20)));
        $subCount = '(SELECT COUNT(*) FROM comentarios_aulas r WHERE r.parent_id = c.id AND r.deleted_at IS NULL)';

        $b = $db->table('comentarios_aulas c')
            ->join('users u', 'u.id = c.usuario_id', 'inner')
            ->join('escolas e', 'e.id = u.school_id', 'left')
            ->join('materiais m', 'm.id = c.aula_id', 'inner')
            ->join('missoes mo', 'mo.id = m.missao_id AND mo.deleted_at IS NULL', 'inner')
            ->join('jornadas j', 'j.id = mo.jornada_id', 'inner')
            ->where('c.parent_id', null)
            ->where('c.deleted_at', null);

        if ($role === 'professor') {
            $me = $db->table('users')->select('school_id')->where('id', $uid)->get()->getRowArray();
            if (empty($me['school_id'])) {
                return $this->response->setJSON([
                    'data' => [],
                    'meta' => ['current_page' => 1, 'per_page' => $perPage, 'total' => 0, 'last_page' => 1],
                ]);
            }
            $b->where('u.school_id', $me['school_id']);
        } elseif ($escola = $this->request->getGet('escola')) {
            $b->where('e.hash', $escola);
        }

        if ($jornada = $this->request->getGet('jornada')) {
            $b->where('j.hash', $jornada);
        }
        if ($missao = $this->request->getGet('missao')) {
            $b->where('mo.hash', $missao);
        }
        if ($ano = $this->request->getGet('ano')) {
            $b->where('u.ano_escolar', $ano);
        }
        if ($aluno = $this->request->getGet('aluno')) {
            $b->where('u.hash', $aluno);
        }
        if ($de = $this->request->getGet('de')) {
            $b->where('DATE(c.created_at) >=', $de);
        }
        if ($ate = $this->request->getGet('ate')) {
            $b->where('DATE(c.created_at) <=', $ate);
        }

        $status = $this->request->getGet('status');
        if ($status === 'pendente') {
            $b->where("{$subCount} = 0", null, false);
        } elseif ($status === 'respondido') {
            $b->where("{$subCount} > 0", null, false);
        }

        $total = $b->countAllResults(false);

        $rows = $b->select("c.hash, c.corpo, c.created_at AS criado_em,
                u.hash AS aluno_hash, u.name AS aluno_nome, u.ano_escolar AS aluno_ano,
                e.nome AS escola_nome,
                m.hash AS aula_hash, m.titulo AS aula_titulo,
                mo.hash AS missao_hash, mo.titulo AS missao_titulo,
                j.hash AS jornada_hash, j.titulo AS jornada_titulo,
                {$subCount} AS total_respostas,
                (SELECT MAX(r2.created_at) FROM comentarios_aulas r2 WHERE r2.parent_id = c.id AND r2.deleted_at IS NULL) AS ultima_resposta_em", false)
            ->orderBy("{$subCount}", 'ASC', false)
            ->orderBy('c.created_at', 'DESC')
            ->limit($perPage, ($page - 1) * $perPage)
            ->get()->getResultArray();

        return $this->response->setJSON([
            'data' => array_map(fn ($r) => $this->montarLinhaPainel($r), $rows),
            'meta' => [
                'current_page' => $page,
                'per_page'     => $perPage,
                'total'        => $total,
                'last_page'    => max(1, (int) ceil($total / $perPage)),
            ],
        ]);
    }

    /** GET /api/comentarios/:hash  (role:professor,formador,admin) — drawer do painel */
    public function show(string $hash): ResponseInterface
    {
        $uid  = $this->getAuthUserId();
        $role = $this->getTokenRole();
        $db   = \Config\Database::connect();

        $c = $db->table('comentarios_aulas c')
            ->select('c.id, c.hash, c.corpo, c.papel_autor, c.created_at, c.editado_em, c.usuario_id,
                u.hash AS aluno_hash, u.name AS aluno_nome, u.ano_escolar AS aluno_ano,
                e.nome AS escola_nome,
                m.hash AS aula_hash, m.titulo AS aula_titulo,
                mo.hash AS missao_hash, mo.titulo AS missao_titulo,
                j.hash AS jornada_hash, j.titulo AS jornada_titulo')
            ->join('users u', 'u.id = c.usuario_id', 'inner')
            ->join('escolas e', 'e.id = u.school_id', 'left')
            ->join('materiais m', 'm.id = c.aula_id', 'inner')
            ->join('missoes mo', 'mo.id = m.missao_id', 'inner')
            ->join('jornadas j', 'j.id = mo.jornada_id', 'inner')
            ->where('c.hash', $hash)
            ->where('c.parent_id', null)
            ->where('c.deleted_at', null)
            ->get()->getRowArray();

        if (! $c) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Comentário não encontrado.']);
        }

        $respostas = $this->model->where('parent_id', $c['id'])->orderBy('created_at', 'ASC')->findAll();
        $autorIds  = array_merge([(int) $c['usuario_id']], array_map(static fn ($r) => (int) $r['usuario_id'], $respostas));
        $autores   = $this->carregarAutores($autorIds);

        $item = $this->montarItem($c, $respostas, $uid, $role, $autores);
        $item['aluno']   = ['hash' => $c['aluno_hash'], 'nome' => $c['aluno_nome'], 'ano_escolar' => $c['aluno_ano'], 'escola_nome' => $c['escola_nome']];
        $item['aula']    = ['hash' => $c['aula_hash'], 'titulo' => $c['aula_titulo']];
        $item['missao']  = ['hash' => $c['missao_hash'], 'titulo' => $c['missao_titulo']];
        $item['jornada'] = ['hash' => $c['jornada_hash'], 'titulo' => $c['jornada_titulo']];

        return $this->response->setJSON(['comentario' => $item]);
    }

    // ───────────────────────── Helpers ─────────────────────────

    private function resolverAula(string $hash): ?array
    {
        return \Config\Database::connect()->table('materiais m')
            ->select('m.id, m.hash, m.titulo, m.missao_id, mo.jornada_id, j.hash AS jornada_hash')
            ->join('missoes mo', 'mo.id = m.missao_id', 'inner')
            ->join('jornadas j', 'j.id = mo.jornada_id', 'inner')
            ->where('m.hash', $hash)
            ->where('mo.deleted_at', null)
            ->get()->getRowArray() ?: null;
    }

    /** @param array<int> $ids  @return array<int,array{hash:?string,nome:string,personagem:?string}> */
    private function carregarAutores(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (! $ids) {
            return [];
        }
        $rows = \Config\Database::connect()->table('users')
            ->select('id, hash, name, avatar_preset')
            ->whereIn('id', $ids)
            ->get()->getResultArray();

        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['id']] = [
                'hash'       => $r['hash'],
                'nome'       => $r['name'],
                'personagem' => $r['avatar_preset'] ?: null,
            ];
        }

        return $map;
    }

    private function montarItem(array $row, array $respostas, ?int $uid, string $role, array $autores): array
    {
        $staff    = in_array($role, self::STAFF, true);
        $naJanela = $uid !== null
            && (int) $row['usuario_id'] === $uid
            && $row['parent_id'] === null
            && (time() - strtotime($row['created_at'])) <= self::JANELA_EDICAO_MIN * 60;

        return [
            'hash'            => $row['hash'],
            'corpo'           => $row['corpo'],
            'papel_autor'     => $row['papel_autor'],
            'criado_em'       => $row['created_at'],
            'editado_em'      => $row['editado_em'] ?? null,
            'respondido'      => count($respostas) > 0,
            'total_respostas' => count($respostas),
            'autor'           => $autores[(int) $row['usuario_id']] ?? ['hash' => null, 'nome' => 'Usuário', 'personagem' => null],
            'pode_editar'     => $naJanela,
            'pode_excluir'    => $naJanela || $staff,
            'pode_responder'  => $staff,
            'respostas'       => array_map(fn ($r) => $this->montarResposta($r, $uid, $role, $autores), $respostas),
        ];
    }

    private function montarResposta(array $row, ?int $uid, string $role, array $autores): array
    {
        $staff = in_array($role, self::STAFF, true);

        return [
            'hash'         => $row['hash'],
            'corpo'        => $row['corpo'],
            'papel_autor'  => $row['papel_autor'],
            'criado_em'    => $row['created_at'],
            'autor'        => $autores[(int) $row['usuario_id']] ?? ['hash' => null, 'nome' => 'Usuário', 'personagem' => null],
            'pode_excluir' => $staff || ($uid !== null && (int) $row['usuario_id'] === $uid),
        ];
    }

    private function montarLinhaPainel(array $r): array
    {
        return [
            'hash'               => $r['hash'],
            'corpo'              => $r['corpo'],
            'criado_em'          => $r['criado_em'],
            'respondido'         => (int) $r['total_respostas'] > 0,
            'total_respostas'    => (int) $r['total_respostas'],
            'ultima_resposta_em' => $r['ultima_resposta_em'] ?? null,
            'aluno'              => ['hash' => $r['aluno_hash'], 'nome' => $r['aluno_nome'], 'ano_escolar' => $r['aluno_ano'], 'escola_nome' => $r['escola_nome']],
            'aula'               => ['hash' => $r['aula_hash'], 'titulo' => $r['aula_titulo']],
            'missao'             => ['hash' => $r['missao_hash'], 'titulo' => $r['missao_titulo']],
            'jornada'            => ['hash' => $r['jornada_hash'], 'titulo' => $r['jornada_titulo']],
        ];
    }

    private function notificarNovoComentario(int $autorId, array $aula, array $comentario): void
    {
        $db    = \Config\Database::connect();
        $aluno = $db->table('users')->select('name, school_id')->where('id', $autorId)->get()->getRowArray();
        if (empty($aluno['school_id'])) {
            return;
        }

        $profs = $db->table('users u')
            ->select('u.id')
            ->join('roles_users ru', "ru.user_id = u.id AND ru.status = 'active'", 'inner')
            ->join('roles r', 'r.id = ru.role_id', 'inner')
            ->where('r.name', 'professor')
            ->where('u.status', 'active')
            ->where('u.deleted_at', null)
            ->where('u.school_id', $aluno['school_id'])
            ->limit(200)
            ->get()->getResultArray();
        if (! $profs) {
            return;
        }

        $agora      = date('Y-m-d H:i:s');
        $tituloAula = mb_substr($aula['titulo'], 0, 120);
        $rows       = [];
        foreach ($profs as $p) {
            if ((int) $p['id'] === $autorId) {
                continue;
            }
            $rows[] = [
                'hash'       => HashGenerator::generate(),
                'usuario_id' => (int) $p['id'],
                'tipo'       => 'comentario',
                'titulo'     => 'Novo comentário de aluno',
                'mensagem'   => "{$aluno['name']} comentou na aula “{$tituloAula}”.",
                'link'       => "/ava/comentarios?aula={$aula['hash']}&comentario={$comentario['hash']}",
                'lida'       => 0,
                'created_at' => $agora,
                'updated_at' => $agora,
            ];
        }

        if ($rows) {
            $db->table('notificacoes')->insertBatch($rows);
        }
    }

    private function notificarResposta(int $staffId, array $pai, array $resposta): void
    {
        $db  = \Config\Database::connect();
        $ctx = $db->table('materiais m')
            ->select('m.hash AS aula_hash, m.titulo AS aula_titulo, j.hash AS jornada_hash')
            ->join('missoes mo', 'mo.id = m.missao_id', 'inner')
            ->join('jornadas j', 'j.id = mo.jornada_id', 'inner')
            ->where('m.id', $pai['aula_id'])
            ->get()->getRowArray();
        if (! $ctx) {
            return;
        }

        $staff      = $db->table('users')->select('name')->where('id', $staffId)->get()->getRowArray();
        $tituloAula = mb_substr($ctx['aula_titulo'], 0, 120);

        (new NotificacaoModel())->insert([
            'usuario_id' => (int) $pai['usuario_id'],
            'tipo'       => 'comentario',
            'titulo'     => 'Resposta do professor',
            'mensagem'   => "{$staff['name']} respondeu ao seu comentário na aula “{$tituloAula}”.",
            'link'       => "/ava/jornadas/{$ctx['jornada_hash']}/missoes?aula={$ctx['aula_hash']}&comentario={$resposta['hash']}",
            'lida'       => 0,
        ]);
    }
}
