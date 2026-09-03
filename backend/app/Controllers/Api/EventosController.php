<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\EventoModel;
use App\Models\InscricaoEventoModel;
use App\Services\AuditService;
use App\Services\ImageUploadService;
use App\Services\NotificacaoEventoService;
use CodeIgniter\HTTP\ResponseInterface;

class EventosController extends BaseController
{
    protected EventoModel $model;
    protected InscricaoEventoModel $inscricaoModel;

    public function __construct()
    {
        $this->model          = new EventoModel();
        $this->inscricaoModel = new InscricaoEventoModel();
    }

    /**
     * GET /api/eventos
     * Público — lista eventos publicados com paginação e filtros.
     */
    public function index(): ResponseInterface
    {
        $page       = (int) ($this->request->getGet('page') ?: 1);
        $limit      = (int) ($this->request->getGet('per_page') ?: 12);
        $busca      = $this->request->getGet('busca');
        $modalidade = $this->request->getGet('modalidade');
        $periodo    = $this->request->getGet('periodo'); // proximos, passados, todos

        $builder = $this->model->where('status', 'publicado');

        if ($busca) {
            $builder = $builder->like('titulo', $busca);
        }
        if ($modalidade) {
            $builder = $builder->where('modalidade', $modalidade);
        }
        if ($periodo === 'proximos') {
            $builder = $builder->where('data_inicio >=', date('Y-m-d H:i:s'));
        } elseif ($periodo === 'passados') {
            $builder = $builder->where('data_fim <', date('Y-m-d H:i:s'));
        }

        $eventos = $builder->orderBy('data_inicio', 'ASC')->paginate($limit, 'default', $page);
        $pager   = $this->model->pager;

        $db     = \Config\Database::connect();
        $userId = $this->getAuthUserId();

        // Contagem de inscritos + inscrição do próprio usuário em 2 queries (elimina N+1).
        $ids                = array_column($eventos, 'id');
        $inscritosPorEvento = [];
        $minhaInscricao     = [];
        if ($ids) {
            foreach (
                $db->table('inscricoes_eventos')
                    ->select('evento_id, COUNT(*) AS n')
                    ->whereIn('evento_id', $ids)
                    ->where('deleted_at IS NULL', null, false)
                    ->groupBy('evento_id')
                    ->get()->getResultArray() as $r
            ) {
                $inscritosPorEvento[(int) $r['evento_id']] = (int) $r['n'];
            }

            if ($userId) {
                foreach (
                    $db->table('inscricoes_eventos')
                        ->select('evento_id, hash, presente')
                        ->whereIn('evento_id', $ids)
                        ->where('usuario_id', $userId)
                        ->where('deleted_at IS NULL', null, false)
                        ->get()->getResultArray() as $r
                ) {
                    $minhaInscricao[(int) $r['evento_id']] = $r;
                }
            }
        }

        foreach ($eventos as &$evento) {
            $eventoId = (int) $evento['id'];
            unset($evento['id']);
            $evento['capa_url_publica'] = $evento['capa_url']
                ? '/uploads/eventos/' . $evento['capa_url']
                : null;

            $evento['inscritos'] = $inscritosPorEvento[$eventoId] ?? 0;

            $ins = $minhaInscricao[$eventoId] ?? null;
            $evento['inscrito']     = (bool) $ins;
            $evento['inscricao_id'] = $ins['hash'] ?? null;
            $evento['presente']     = $ins ? (bool) $ins['presente'] : false;
        }
        unset($evento);

        return $this->response->setJSON([
            'data' => $eventos,
            'meta' => [
                'current_page' => $pager->getCurrentPage(),
                'per_page'     => $pager->getPerPage(),
                'total'        => $pager->getTotal(),
                'last_page'    => $pager->getLastPage(),
            ],
        ]);
    }

    /**
     * GET /api/admin/eventos
     * Protegido — lista todos os eventos (incluindo rascunhos) para o dashboard.
     */
    public function indexAdmin(): ResponseInterface
    {
        $page       = (int) ($this->request->getGet('page') ?: 1);
        $limit      = (int) ($this->request->getGet('per_page') ?: 20);
        $busca      = $this->request->getGet('busca');
        $status     = $this->request->getGet('status');
        $modalidade = $this->request->getGet('modalidade');

        $builder = $this->model;

        if ($busca) {
            $builder = $builder->like('titulo', $busca);
        }
        if ($status) {
            $builder = $builder->where('status', $status);
        }
        if ($modalidade) {
            $builder = $builder->where('modalidade', $modalidade);
        }

        $eventos = $builder->orderBy('created_at', 'DESC')->paginate($limit, 'default', $page);
        $pager   = $this->model->pager;

        $db = \Config\Database::connect();

        // Contagem de inscritos por evento numa query (elimina N+1).
        $ids                = array_column($eventos, 'id');
        $inscritosPorEvento = [];
        if ($ids) {
            foreach (
                $db->table('inscricoes_eventos')
                    ->select('evento_id, COUNT(*) AS n')
                    ->whereIn('evento_id', $ids)
                    ->where('deleted_at IS NULL', null, false)
                    ->groupBy('evento_id')
                    ->get()->getResultArray() as $r
            ) {
                $inscritosPorEvento[(int) $r['evento_id']] = (int) $r['n'];
            }
        }

        foreach ($eventos as &$evento) {
            $eventoId = (int) $evento['id'];
            unset($evento['id']);
            $evento['capa_url_publica'] = $evento['capa_url']
                ? '/uploads/eventos/' . $evento['capa_url']
                : null;

            $evento['inscritos'] = $inscritosPorEvento[$eventoId] ?? 0;
        }
        unset($evento);

        return $this->response->setJSON([
            'data' => $eventos,
            'meta' => [
                'current_page' => $pager->getCurrentPage(),
                'per_page'     => $pager->getPerPage(),
                'total'        => $pager->getTotal(),
                'last_page'    => $pager->getLastPage(),
            ],
        ]);
    }

    /**
     * GET /api/eventos/:id
     * Público — detalhe do evento com contagem de inscritos.
     */
    public function show(string $hash): ResponseInterface
    {
        $evento = $this->model->where('hash', $hash)->first();

        if (! $evento) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Evento não encontrado.']);
        }

        $db     = \Config\Database::connect();
        $userId = $this->getAuthUserId();

        $evento['inscritos'] = $db->table('inscricoes_eventos')
            ->where('evento_id', $evento['id'])
            ->where('deleted_at IS NULL', null, false)
            ->countAllResults();

        if ($userId) {
            $inscricao = $db->table('inscricoes_eventos')
                ->where('evento_id', $evento['id'])
                ->where('usuario_id', $userId)
                ->where('deleted_at IS NULL', null, false)
                ->get()->getRowArray();

            $evento['inscrito']     = (bool) $inscricao;
            $evento['inscricao_id'] = $inscricao ? ($inscricao['hash'] ?? null) : null;
            $evento['presente']     = $inscricao ? (bool) $inscricao['presente'] : false;
        } else {
            $evento['inscrito']     = false;
            $evento['inscricao_id'] = null;
            $evento['presente']     = false;
        }

        $evento['capa_url_publica'] = $evento['capa_url']
            ? '/uploads/eventos/' . $evento['capa_url']
            : null;

        unset($evento['id']);
        return $this->response->setJSON($evento);
    }

    /**
     * POST /api/eventos
     * Protegido — admin cria evento.
     */
    public function store(): ResponseInterface
    {
        $userId = $this->getAuthUserId();

        if (! $userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $data              = $this->getRequestData();
        $data['criado_por'] = $userId;

        if (! $this->model->validate($data)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->model->errors()]);
        }

        try {
            $id = $this->model->skipValidation(true)->insert($data);

            if (! $id) {
                return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro ao criar evento.']);
            }

            AuditService::logCreate('eventos', $id, $data);

            $novo = $this->model->find($id);
            unset($novo['id']);
            return $this->response->setStatusCode(201)->setJSON([
                'message' => 'Evento criado com sucesso.',
                'evento'  => $novo,
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Erro ao criar evento: {error}', ['error' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro interno ao processar criação.']);
        }
    }

    /**
     * PUT /api/eventos/:id
     * Protegido — admin atualiza evento.
     */
    public function update(string $hash): ResponseInterface
    {
        $userId = $this->getAuthUserId();

        if (! $userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $evento = $this->model->where('hash', $hash)->first();

        if (! $evento) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Evento não encontrado.']);
        }

        $data = $this->getRequestData();

        // Mescla com dados existentes para que campos required (titulo, criado_por) sempre passem
        $dataToValidate = array_merge($evento, $data);
        if (! $this->model->validate($dataToValidate)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->model->errors()]);
        }

        try {
            $this->model->skipValidation(true)->update($evento['id'], $data);

            AuditService::logUpdate('eventos', $evento['id'], $evento, $data);

            $atualizado = $this->model->find($evento['id']);
            unset($atualizado['id']);
            $atualizado['capa_url_publica'] = $atualizado['capa_url']
                ? '/uploads/eventos/' . $atualizado['capa_url']
                : null;
            return $this->response->setJSON([
                'message' => 'Evento atualizado com sucesso.',
                'evento'  => $atualizado,
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Erro ao atualizar evento: {error}', ['error' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro interno ao processar atualização.']);
        }
    }

    /**
     * DELETE /api/eventos/:id
     * Protegido — admin remove evento (soft delete).
     */
    public function destroy(string $hash): ResponseInterface
    {
        $userId = $this->getAuthUserId();

        if (! $userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $evento = $this->model->where('hash', $hash)->first();

        if (! $evento) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Evento não encontrado.']);
        }

        try {
            if ($evento['capa_url']) {
                ImageUploadService::remover($evento['capa_url'], 'eventos');
            }

            $this->model->delete($evento['id']);

            AuditService::logDelete('eventos', $evento['id'], $evento);

            return $this->response->setJSON(['message' => 'Evento removido com sucesso.']);
        } catch (\Exception $e) {
            log_message('error', 'Erro ao remover evento: {error}', ['error' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro interno ao processar remoção.']);
        }
    }

    /**
     * POST /api/eventos/:id/capa
     * Protegido — faz upload da imagem de capa do evento.
     */
    public function uploadCapa(string $hash): ResponseInterface
    {
        $userId = $this->getAuthUserId();

        if (! $userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $evento = $this->model->where('hash', $hash)->first();

        if (! $evento) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Evento não encontrado.']);
        }

        $arquivo = $this->request->getFile('capa');

        if (! $arquivo || ! $arquivo->isValid()) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'Nenhuma imagem enviada.']);
        }

        if ($evento['capa_url']) {
            ImageUploadService::remover($evento['capa_url'], 'eventos');
        }

        try {
            $nomeArquivo = ImageUploadService::salvar($arquivo, 'eventos', 1280);
        } catch (\InvalidArgumentException $e) {
            return $this->response->setStatusCode(422)->setJSON(['error' => $e->getMessage()]);
        } catch (\Exception $e) {
            log_message('error', 'Erro ao salvar capa do evento: {error}', ['error' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro ao processar imagem.']);
        }

        $this->model->skipValidation(true)->update($evento['id'], ['capa_url' => $nomeArquivo]);

        return $this->response->setJSON([
            'capa_url'        => $nomeArquivo,
            'capa_url_publica' => '/uploads/eventos/' . $nomeArquivo,
        ]);
    }

    /**
     * DELETE /api/eventos/:id/capa
     * Protegido — remove a imagem de capa do evento.
     */
    public function removerCapa(string $hash): ResponseInterface
    {
        $userId = $this->getAuthUserId();

        if (! $userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $evento = $this->model->where('hash', $hash)->first();

        if (! $evento) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Evento não encontrado.']);
        }

        if ($evento['capa_url']) {
            ImageUploadService::remover($evento['capa_url'], 'eventos');
            $this->model->skipValidation(true)->update($evento['id'], ['capa_url' => null]);
        }

        return $this->response->setJSON(['message' => 'Capa removida com sucesso.']);
    }

    /**
     * POST /api/eventos/:id/inscrever
     * Protegido — professor se inscreve no evento.
     */
    public function inscrever(string $hash): ResponseInterface
    {
        $userId = $this->getAuthUserId();

        if (! $userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $evento = $this->model->where('hash', $hash)->first();

        if (! $evento || $evento['status'] !== 'publicado') {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Evento não encontrado ou não disponível.']);
        }

        $db = \Config\Database::connect();

        // Verifica inscrição duplicada
        $inscricaoExistente = $db->table('inscricoes_eventos')
            ->where('evento_id', $evento['id'])
            ->where('usuario_id', $userId)
            ->where('deleted_at IS NULL', null, false)
            ->get()->getRowArray();

        if ($inscricaoExistente) {
            return $this->response->setStatusCode(409)->setJSON(['error' => 'Você já está inscrito neste evento.']);
        }

        // Verifica vagas disponíveis
        if ($evento['vagas'] !== null && (int) $evento['vagas'] > 0) {
            $inscritos = $db->table('inscricoes_eventos')
                ->where('evento_id', $evento['id'])
                ->where('deleted_at IS NULL', null, false)
                ->countAllResults();

            if ($inscritos >= (int) $evento['vagas']) {
                return $this->response->setStatusCode(400)->setJSON(['error' => 'Vagas esgotadas para este evento.']);
            }
        }

        $agora = date('Y-m-d H:i:s');
        $dados = [
            'evento_id'      => $evento['id'],
            'usuario_id'     => $userId,
            'data_inscricao' => $agora,
            'presente'       => 0,
        ];

        if (! $this->inscricaoModel->validate($dados)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->inscricaoModel->errors()]);
        }

        try {
            $novoId   = $this->inscricaoModel->skipValidation(true)->insert($dados);
            $inscricao = $this->inscricaoModel->find($novoId);

            return $this->response->setStatusCode(201)->setJSON([
                'message'   => 'Inscrição realizada com sucesso.',
                'inscricao' => $inscricao,
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Erro ao inscrever no evento: {error}', ['error' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro interno ao processar inscrição.']);
        }
    }

    /**
     * DELETE /api/eventos/:id/cancelar
     * Protegido — professor cancela inscrição.
     */
    public function cancelarInscricao(string $hash): ResponseInterface
    {
        $userId = $this->getAuthUserId();

        if (! $userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $evento = $this->model->where('hash', $hash)->first();
        if (! $evento) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Evento não encontrado.']);
        }

        $db = \Config\Database::connect();

        $inscricao = $db->table('inscricoes_eventos')
            ->where('evento_id', $evento['id'])
            ->where('usuario_id', $userId)
            ->where('deleted_at IS NULL', null, false)
            ->get()->getRowArray();

        if (! $inscricao) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Inscrição não encontrada.']);
        }

        try {
            $this->inscricaoModel->delete($inscricao['id']);

            return $this->response->setJSON(['message' => 'Inscrição cancelada com sucesso.']);
        } catch (\Exception $e) {
            log_message('error', 'Erro ao cancelar inscrição: {error}', ['error' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro interno ao processar cancelamento.']);
        }
    }

    /**
     * GET /api/eventos/:id/inscritos
     * Protegido — admin lista inscritos do evento.
     */
    public function listarInscritos(string $hash): ResponseInterface
    {
        $evento = $this->model->where('hash', $hash)->first();

        if (! $evento) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Evento não encontrado.']);
        }

        $db = \Config\Database::connect();

        $inscritos = $db->table('inscricoes_eventos ie')
            ->select('ie.hash, ie.data_inscricao, ie.presente, u.name AS nome, u.email, u.hash AS usuario_hash')
            ->join('users u', 'u.id = ie.usuario_id')
            ->where('ie.evento_id', $evento['id'])
            ->where('ie.deleted_at IS NULL', null, false)
            ->orderBy('ie.data_inscricao', 'ASC')
            ->get()
            ->getResultArray();

        $inscritos = array_map(function ($i) {
            $i['presente'] = (bool) $i['presente'];
            return $i;
        }, $inscritos);

        return $this->response->setJSON([
            'evento'    => $evento['titulo'],
            'inscritos' => $inscritos,
            'total'     => \count($inscritos),
        ]);
    }

    /**
     * PUT /api/inscritos/:id/presenca
     * Protegido — admin marca presença de inscrito.
     */
    public function marcarPresenca(string $hash): ResponseInterface
    {
        $userId = $this->getAuthUserId();

        if (! $userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $inscricao = $this->inscricaoModel->where('hash', $hash)->first();

        if (! $inscricao) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Inscrição não encontrada.']);
        }

        try {
            $novoValor = $inscricao['presente'] ? 0 : 1;
            $this->inscricaoModel->update($inscricao['id'], ['presente' => $novoValor]);

            return $this->response->setJSON([
                'message'  => $novoValor ? 'Presença registrada.' : 'Presença removida.',
                'presente' => (bool) $novoValor,
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Erro ao marcar presença: {error}', ['error' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro interno ao processar presença.']);
        }
    }

    /**
     * GET /api/minhas-inscricoes-eventos
     * Protegido — professor lista seus eventos inscritos.
     */
    public function minhasInscricoes(): ResponseInterface
    {
        $userId = $this->getAuthUserId();

        if (! $userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $db = \Config\Database::connect();

        $inscricoes = $db->table('inscricoes_eventos ie')
            ->select('ie.hash AS inscricao_hash, ie.data_inscricao, ie.presente, e.*')
            ->join('eventos e', 'e.id = ie.evento_id')
            ->where('ie.usuario_id', $userId)
            ->where('ie.deleted_at IS NULL', null, false)
            ->where('e.deleted_at IS NULL', null, false)
            ->orderBy('e.data_inicio', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($inscricoes as &$evento) {
            unset($evento['id']);
            $evento['capa_url_publica'] = $evento['capa_url']
                ? '/uploads/eventos/' . $evento['capa_url']
                : null;
        }

        return $this->response->setJSON($inscricoes);
    }

    /**
     * POST /api/eventos/:id/notificar
     * Body: { "canal": "email"|"whatsapp"|"ambos", "destinatarios": "todos"|"inscritos" }
     * Requer role admin.
     */
    public function notificar(string $hash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! in_array($role, ['admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $evento = $this->model->where('hash', $hash)->first();
        if (! $evento) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Evento não encontrado.']);
        }

        $data          = $this->getRequestData();
        $canal         = $data['canal']         ?? 'email';
        $destinatarios = $data['destinatarios'] ?? 'todos';

        if (! in_array($canal, ['email', 'whatsapp', 'ambos'], true)) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'Canal inválido. Use: email, whatsapp ou ambos.']);
        }

        if (! in_array($destinatarios, ['todos', 'inscritos'], true)) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'Destinatários inválido. Use: todos ou inscritos.']);
        }

        try {
            $service   = new NotificacaoEventoService();
            $resultado = $service->disparar($evento['id'], $canal, $destinatarios, $this->getCurrentUserId());

            return $this->response->setJSON([
                'message'  => "Disparo concluído: {$resultado['enviados']} enviados, {$resultado['falhas']} falhas.",
                'resultado' => $resultado,
            ]);
        } catch (\RuntimeException $e) {
            $code = $e->getCode() ?: 500;
            return $this->response->setStatusCode($code)->setJSON(['error' => $e->getMessage()]);
        } catch (\Exception $e) {
            log_message('error', 'Erro ao disparar notificações: {error}', ['error' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro interno ao processar disparo.']);
        }
    }


    /** Retorna o ID do usuário autenticado a partir do token JWT */
    private function getCurrentUserId(): int
    {
        $token = $this->request->getHeaderLine('Authorization');
        if (preg_match('/Bearer\s+(.*)$/i', $token, $matches)) {
            try {
                $config  = new \Config\JWT();
                $decoded = \Firebase\JWT\JWT::decode($matches[1], new \Firebase\JWT\Key($config->secret, 'HS256'));
                return (int) ($decoded->sub ?? 0);
            } catch (\Exception $e) {
                return 0;
            }
        }
        return 0;
    }
}
