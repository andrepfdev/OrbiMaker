<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;

class AuditLogController extends BaseController
{
    /**
     * Lista logs de auditoria com filtros e paginação.
     *
     * Query params aceitos:
     *  - page        (int)   Número da página (default: 1)
     *  - per_page    (int)   Itens por página (default: 20, máx: 100)
     *  - usuario_id  (int)   Filtrar por usuário específico
     *  - acao        (string) Filtrar por ação: create|update|delete
     *  - entidade    (string) Filtrar por entidade: banners, jornadas, etc.
     *  - data_inicio (string) Data inicial (Y-m-d)
     *  - data_fim    (string) Data final (Y-m-d)
     *  - busca       (string) Busca por nome do usuário
     */
    public function index(): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! in_array($role, ['admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $model     = new AuditLogModel();
        $userModel = new UserModel();

        // ── Filtros ──────────────────────────────────────
        $usuarioId  = $this->request->getGet('usuario_id');
        $acao       = $this->request->getGet('acao');
        $entidade   = $this->request->getGet('entidade');
        $dataInicio = $this->request->getGet('data_inicio');
        $dataFim    = $this->request->getGet('data_fim');
        $busca      = $this->request->getGet('busca');

        $query = $model->select('audit_logs.*, users.name as usuario_nome, users.email as usuario_email')
            ->join('users', 'users.id = audit_logs.usuario_id', 'left')
            ->orderBy('audit_logs.created_at', 'DESC');

        if ($usuarioId) {
            $query->where('audit_logs.usuario_id', (int) $usuarioId);
        }

        if ($acao) {
            $query->where('audit_logs.acao', $acao);
        }

        if ($entidade) {
            $query->where('audit_logs.entidade', $entidade);
        }

        if ($dataInicio) {
            $query->where('DATE(audit_logs.created_at) >=', $dataInicio);
        }

        if ($dataFim) {
            $query->where('DATE(audit_logs.created_at) <=', $dataFim);
        }

        if ($busca) {
            $query->groupStart()
                ->like('users.name', $busca)
                ->orLike('users.email', $busca)
                ->groupEnd();
        }

        // ── Paginação ───────────────────────────────────
        $perPage = min((int) $this->request->getGet('per_page') ?: 20, 100);
        $page    = max((int) $this->request->getGet('page') ?: 1, 1);

        $total       = $query->countAllResults(false);
        $logs        = $query->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();
        $totalPaginas = (int) ceil($total / $perPage);

        // ── Decodificar campos JSON ──────────────────────
        foreach ($logs as &$log) {
            if ($log['dados_antes'] !== null) {
                $log['dados_antes'] = json_decode($log['dados_antes'], true);
            }
            if ($log['dados_depois'] !== null) {
                $log['dados_depois'] = json_decode($log['dados_depois'], true);
            }
        }

        // ── Lista de usuários para filtro (admin vê todos) ──
        $usuarios = $userModel->select('id, name, email')
            ->orderBy('name')
            ->findAll();

        return $this->response->setJSON([
            'data'   => $logs,
            'pager'  => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $total,
                'total_pages' => $totalPaginas,
            ],
            'usuarios' => $usuarios,
        ]);
    }

    /**
     * Retorna os detalhes de um log específico.
     */
    public function show(string $hash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! in_array($role, ['admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $model = new AuditLogModel();
        $log   = $model->select('audit_logs.*, users.name as usuario_nome, users.email as usuario_email')
            ->join('users', 'users.id = audit_logs.usuario_id', 'left')
            ->where('audit_logs.hash', $hash)
            ->first();

        if (! $log) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Log não encontrado.']);
        }

        if ($log['dados_antes'] !== null) {
            $log['dados_antes'] = json_decode($log['dados_antes'], true);
        }
        if ($log['dados_depois'] !== null) {
            $log['dados_depois'] = json_decode($log['dados_depois'], true);
        }

        return $this->response->setJSON($log);
    }
}
