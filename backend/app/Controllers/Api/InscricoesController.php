<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class InscricoesController extends BaseController
{
    /**
     * POST /api/trilhas/:id/ingressar
     * Protegido — cria inscrição do usuário na trilha (idempotente).
     */
    public function ingressar(string $trilhaHash): ResponseInterface
    {
        $db     = \Config\Database::connect();
        $userId = $this->getAuthUserId();

        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $trilha = $db->table('trilhas')->where('hash', $trilhaHash)->get()->getRowArray();
        if (!$trilha) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Trilha não encontrada.']);
        }
        $trilhaId = (int) $trilha['id'];

        // Verifica se já existe inscrição ativa
        $inscricao = $db->table('inscricoes')
            ->where('usuario_id', $userId)
            ->where('trilha_id', $trilhaId)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if ($inscricao) {
            unset($inscricao['id']);
            return $this->response->setJSON($inscricao);
        }

        // Cria nova inscrição
        $agora         = date('Y-m-d H:i:s');
        $inscricaoModel = new \App\Models\InscricaoModel();
        $novaId        = $inscricaoModel->insert([
            'usuario_id'           => $userId,
            'trilha_id'            => $trilhaId,
            'percentual_conclusao' => 0,
            'data_inscricao'       => $agora,
            'ultimo_acesso'        => $agora,
        ], true);

        $inscricao = $db->table('inscricoes')->where('id', $novaId)->get()->getRowArray();
        unset($inscricao['id']);

        return $this->response->setStatusCode(201)->setJSON($inscricao);
    }

    /**
     * POST /api/modulos/:id/concluir
     * Protegido — registra módulo como concluído e atualiza percentual na inscrição.
     */
    public function concluirModulo(string $moduloHash): ResponseInterface
    {
        $db     = \Config\Database::connect();
        $userId = $this->getAuthUserId();

        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        // Busca o trilha_id do módulo
        $modulo = $db->table('modulos')
            ->select('id, trilha_id, xp')
            ->where('hash', $moduloHash)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (!$modulo) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Módulo não encontrado.']);
        }

        $trilhaId = (int) $modulo['trilha_id'];

        // Busca ou cria inscrição
        $agora     = date('Y-m-d H:i:s');
        $inscricao = $db->table('inscricoes')
            ->where('usuario_id', $userId)
            ->where('trilha_id', $trilhaId)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (!$inscricao) {
            $inscricaoModel = new \App\Models\InscricaoModel();
            $inscricaoId    = (int) $inscricaoModel->insert([
                'usuario_id'           => $userId,
                'trilha_id'            => $trilhaId,
                'percentual_conclusao' => 0,
                'data_inscricao'       => $agora,
                'ultimo_acesso'        => $agora,
            ], true);
        } else {
            $inscricaoId = (int) $inscricao['id'];
        }

        // Upsert em progresso_modulos
        $pm = $db->table('progresso_modulos')
            ->where('inscricao_id', $inscricaoId)
            ->where('modulo_id', $modulo['id'])
            ->get()
            ->getRowArray();

        if ($pm) {
            $db->table('progresso_modulos')
                ->where('id', $pm['id'])
                ->update([
                    'concluido'      => 1,
                    'data_conclusao' => $agora,
                    'updated_at'     => $agora,
                ]);
            $xpGanho = 0;
        } else {
            $db->table('progresso_modulos')->insert([
                'inscricao_id'   => $inscricaoId,
                'modulo_id'      => $modulo['id'],
                'concluido'      => 1,
                'data_conclusao' => $agora,
                'created_at'     => $agora,
                'updated_at'     => $agora,
            ]);
            $xpGanho = (int) ($modulo['xp'] ?? 3); // XP da missão (configurável), só na 1ª vez
        }

        $xpTotal = (new \App\Models\UserModel())->addXp($userId, $xpGanho);

        // Recalcula percentual de conclusão
        $totalModulos = $db->table('modulos')
            ->where('trilha_id', $trilhaId)
            ->where('deleted_at IS NULL', null, false)
            ->countAllResults();

        $concluidos = $db->table('progresso_modulos')
            ->where('inscricao_id', $inscricaoId)
            ->where('concluido', 1)
            ->countAllResults();

        $percentual = $totalModulos > 0 ? (int) round(($concluidos / $totalModulos) * 100) : 0;

        $db->table('inscricoes')->where('id', $inscricaoId)->update([
            'percentual_conclusao' => $percentual,
            'ultimo_acesso'        => $agora,
            'updated_at'           => $agora,
        ]);

        return $this->response->setJSON([
            'percentual_conclusao' => $percentual,
            'modulos_concluidos'   => $concluidos,
            'total_modulos'        => $totalModulos,
            'xp_ganho'             => $xpGanho,
            'xp_total'             => $xpTotal,
        ]);
    }

    /**
     * GET /api/trilhas/:hash/relatorio-progresso
     * Protegido — retorna progresso de todos os inscritos (admin/formador).
     * Formador só pode ver relatório de trilhas que criou.
     */
    public function relatorioProgresso(string $trilhaHash): ResponseInterface
    {
        $userId = $this->getAuthUserId();
        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $db = \Config\Database::connect();

        $trilha = $db->table('trilhas')
            ->where('hash', $trilhaHash)
            ->get()->getRowArray();

        if (!$trilha) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Trilha não encontrada.']);
        }

        if ($role === 'formador' && (int) $trilha['criado_por'] !== $userId) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $totalAulas = (int) $db->query(
            'SELECT COUNT(materiais.id) AS total
             FROM materiais
             JOIN modulos ON modulos.id = materiais.modulo_id
             WHERE modulos.trilha_id = ?
               AND modulos.deleted_at IS NULL',
            [$trilha['id']]
        )->getRow()->total;

        $rows = $db->query(
            "SELECT
                 users.hash,
                 users.name                          AS nome,
                 COALESCE(escolas.nome, '')          AS escola,
                 inscricoes.percentual_conclusao     AS progresso,
                 COUNT(CASE WHEN progresso_aulas.concluida = 1 THEN 1 END) AS aulasConcluidas,
                 DATE(inscricoes.ultimo_acesso)      AS ultimoAcesso
             FROM inscricoes
             JOIN users            ON users.id = inscricoes.usuario_id
             LEFT JOIN escolas     ON escolas.id = users.school_id
             LEFT JOIN progresso_aulas ON progresso_aulas.inscricao_id = inscricoes.id
             WHERE inscricoes.trilha_id = ?
               AND inscricoes.deleted_at IS NULL
             GROUP BY inscricoes.id, users.hash, users.name, escolas.nome,
                      inscricoes.percentual_conclusao, inscricoes.ultimo_acesso
             ORDER BY inscricoes.percentual_conclusao DESC",
            [$trilha['id']]
        )->getResultArray();

        $resultado = \array_map(fn($r) => [
            'hash'            => $r['hash'],
            'nome'            => $r['nome'],
            'escola'          => $r['escola'],
            'progresso'       => (int) $r['progresso'],
            'aulasConcluidas' => (int) $r['aulasConcluidas'],
            'totalAulas'      => $totalAulas,
            'ultimoAcesso'    => $r['ultimoAcesso'] ?? null,
        ], $rows);

        return $this->response->setJSON($resultado);
    }

    /**
     * POST /api/aulas/:id/concluir
     * Protegido — registra aula individual como concluída.
     */
    public function concluirAula(string $aulaHash): ResponseInterface
    {
        $db     = \Config\Database::connect();
        $userId = $this->getAuthUserId();

        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        // Busca trilha_id a partir da aula (materiais → modulos → trilha)
        $aula = $db->table('materiais m')
            ->select('m.id, mo.trilha_id')
            ->join('modulos mo', 'mo.id = m.modulo_id')
            ->where('m.hash', $aulaHash)
            ->where('mo.deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (!$aula) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Aula não encontrada.']);
        }

        $trilhaId = (int) $aula['trilha_id'];

        // Busca ou cria inscrição
        $agora     = date('Y-m-d H:i:s');
        $inscricao = $db->table('inscricoes')
            ->where('usuario_id', $userId)
            ->where('trilha_id', $trilhaId)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (!$inscricao) {
            $inscricaoModel = new \App\Models\InscricaoModel();
            $inscricaoId    = (int) $inscricaoModel->insert([
                'usuario_id'           => $userId,
                'trilha_id'            => $trilhaId,
                'percentual_conclusao' => 0,
                'data_inscricao'       => $agora,
                'ultimo_acesso'        => $agora,
            ], true);
        } else {
            $inscricaoId = (int) $inscricao['id'];
        }

        // Upsert em progresso_aulas
        $pa = $db->table('progresso_aulas')
            ->where('inscricao_id', $inscricaoId)
            ->where('aula_id', $aula['id'])
            ->get()
            ->getRowArray();

        if ($pa) {
            $db->table('progresso_aulas')
                ->where('id', $pa['id'])
                ->update([
                    'concluida'      => 1,
                    'data_conclusao' => $agora,
                    'updated_at'     => $agora,
                ]);
            $xpGanho = 0;
        } else {
            $db->table('progresso_aulas')->insert([
                'inscricao_id'   => $inscricaoId,
                'aula_id'        => $aula['id'],
                'concluida'      => 1,
                'data_conclusao' => $agora,
                'created_at'     => $agora,
                'updated_at'     => $agora,
            ]);
            $xpGanho = 1; // aula concluída pela 1ª vez
        }

        $xpTotal = (new \App\Models\UserModel())->addXp($userId, $xpGanho);

        // Recalcula percentual baseado em aulas (não módulos) e persiste
        $totalAulas = $db->table('materiais m')
            ->join('modulos mo', 'mo.id = m.modulo_id')
            ->where('mo.trilha_id', $trilhaId)
            ->where('mo.deleted_at IS NULL', null, false)
            ->countAllResults();

        $aulasConcluidasCount = $db->table('progresso_aulas pa')
            ->join('materiais m', 'm.id = pa.aula_id')
            ->join('modulos mo', 'mo.id = m.modulo_id')
            ->where('pa.inscricao_id', $inscricaoId)
            ->where('pa.concluida', 1)
            ->where('mo.trilha_id', $trilhaId)
            ->countAllResults();

        $percentual = $totalAulas > 0 ? (int) round(($aulasConcluidasCount / $totalAulas) * 100) : 0;

        $db->table('inscricoes')->where('id', $inscricaoId)->update([
            'percentual_conclusao' => $percentual,
            'ultimo_acesso'        => $agora,
            'updated_at'           => $agora,
        ]);

        return $this->response->setJSON([
            'ok'                   => true,
            'percentual_conclusao' => $percentual,
            'xp_ganho'             => $xpGanho,
            'xp_total'             => $xpTotal,
        ]);
    }
}
