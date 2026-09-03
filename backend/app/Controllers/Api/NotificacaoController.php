<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\NotificacaoModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Sino de notificações do AVA. Cada usuário só vê e mexe nas próprias.
 */
class NotificacaoController extends BaseController
{
    private NotificacaoModel $model;

    public function __construct()
    {
        $this->model = new NotificacaoModel();
    }

    /** GET /api/notificacoes?page=&per_page=&apenas_nao_lidas=1 */
    public function index(): ResponseInterface
    {
        $uid = $this->getAuthUserId();

        $page    = max(1, (int) $this->request->getGet('page'));
        $perPage = min(50, max(5, (int) ($this->request->getGet('per_page') ?: 20)));
        $apenasNaoLidas = (string) $this->request->getGet('apenas_nao_lidas') === '1';

        $builder = $this->model->where('usuario_id', $uid);
        if ($apenasNaoLidas) {
            $builder->where('lida', 0);
        }

        $itens = $builder->orderBy('created_at', 'DESC')->paginate($perPage, 'default', $page);
        $pager = $this->model->pager;

        $data = array_map(static function ($n) {
            unset($n['id'], $n['usuario_id'], $n['updated_at'], $n['deleted_at']);
            $n['lida'] = (bool) $n['lida'];
            return $n;
        }, $itens);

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

    /** GET /api/notificacoes/nao-lidas/contagem */
    public function contagemNaoLidas(): ResponseInterface
    {
        $uid = $this->getAuthUserId();
        $contagem = $this->model
            ->where('usuario_id', $uid)
            ->where('lida', 0)
            ->countAllResults();

        return $this->response->setJSON(['contagem' => $contagem]);
    }

    /** PUT /api/notificacoes/lidas — marca todas as não lidas do usuário */
    public function marcarTodasLidas(): ResponseInterface
    {
        $uid = $this->getAuthUserId();

        $db = \Config\Database::connect();
        $db->query(
            'UPDATE notificacoes SET lida = 1, lida_em = NOW(), updated_at = NOW()
             WHERE usuario_id = ? AND lida = 0 AND deleted_at IS NULL',
            [$uid]
        );

        return $this->response->setJSON([
            'message' => 'Tudo marcado como lido.',
            'total'   => $db->affectedRows(),
        ]);
    }

    /** PUT /api/notificacoes/:hash/lida */
    public function marcarLida(string $hash): ResponseInterface
    {
        $uid = $this->getAuthUserId();
        $n   = $this->model->where('hash', $hash)->first();

        if (! $n || (int) $n['usuario_id'] !== $uid) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Notificação não encontrada.']);
        }

        if (! $n['lida']) {
            $this->model->update($n['id'], ['lida' => 1, 'lida_em' => date('Y-m-d H:i:s')]);
        }

        return $this->response->setJSON(['message' => 'Notificação marcada como lida.']);
    }
}
