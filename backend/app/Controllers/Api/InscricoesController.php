<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class InscricoesController extends BaseController
{
    /**
     * POST /api/jornadas/:id/ingressar
     * Protegido — cria inscrição do usuário na jornada (idempotente).
     */
    public function ingressar(string $jornadaHash): ResponseInterface
    {
        $db     = \Config\Database::connect();
        $userId = $this->getAuthUserId();

        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $jornada = $db->table('jornadas')->where('hash', $jornadaHash)->get()->getRowArray();
        if (!$jornada) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Jornada não encontrada.']);
        }
        $jornadaId = (int) $jornada['id'];

        // Verifica se já existe inscrição ativa
        $inscricao = $db->table('inscricoes')
            ->where('usuario_id', $userId)
            ->where('jornada_id', $jornadaId)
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
            'jornada_id'            => $jornadaId,
            'percentual_conclusao' => 0,
            'data_inscricao'       => $agora,
            'ultimo_acesso'        => $agora,
        ], true);

        $inscricao = $db->table('inscricoes')->where('id', $novaId)->get()->getRowArray();
        unset($inscricao['id']);

        return $this->response->setStatusCode(201)->setJSON($inscricao);
    }

    /**
     * POST /api/missoes/:id/concluir
     * Protegido — registra missão como concluído e atualiza percentual na inscrição.
     */
    public function concluirMissao(string $missaoHash): ResponseInterface
    {
        $db     = \Config\Database::connect();
        $userId = $this->getAuthUserId();

        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        // Busca o jornada_id da missão
        $missao = $db->table('missoes')
            ->select('id, jornada_id, xp')
            ->where('hash', $missaoHash)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (!$missao) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Missão não encontrada.']);
        }

        $jornadaId = (int) $missao['jornada_id'];

        // Busca ou cria inscrição
        $agora     = date('Y-m-d H:i:s');
        $inscricao = $db->table('inscricoes')
            ->where('usuario_id', $userId)
            ->where('jornada_id', $jornadaId)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (!$inscricao) {
            $inscricaoModel = new \App\Models\InscricaoModel();
            $inscricaoId    = (int) $inscricaoModel->insert([
                'usuario_id'           => $userId,
                'jornada_id'            => $jornadaId,
                'percentual_conclusao' => 0,
                'data_inscricao'       => $agora,
                'ultimo_acesso'        => $agora,
            ], true);
        } else {
            $inscricaoId = (int) $inscricao['id'];
        }

        // Upsert em progresso_missoes
        $pm = $db->table('progresso_missoes')
            ->where('inscricao_id', $inscricaoId)
            ->where('missao_id', $missao['id'])
            ->get()
            ->getRowArray();

        if ($pm) {
            $db->table('progresso_missoes')
                ->where('id', $pm['id'])
                ->update([
                    'concluido'      => 1,
                    'data_conclusao' => $agora,
                    'updated_at'     => $agora,
                ]);
            $xpGanho = 0;
        } else {
            $db->table('progresso_missoes')->insert([
                'inscricao_id'   => $inscricaoId,
                'missao_id'      => $missao['id'],
                'concluido'      => 1,
                'data_conclusao' => $agora,
                'created_at'     => $agora,
                'updated_at'     => $agora,
            ]);
            $xpGanho = (int) ($missao['xp'] ?? 3); // XP da missão (configurável), só na 1ª vez
        }

        $xpTotal = (new \App\Models\UserModel())->addXp($userId, $xpGanho);

        // Recalcula percentual de conclusão
        $totalMissoes = $db->table('missoes')
            ->where('jornada_id', $jornadaId)
            ->where('deleted_at IS NULL', null, false)
            ->countAllResults();

        $concluidos = $db->table('progresso_missoes')
            ->where('inscricao_id', $inscricaoId)
            ->where('concluido', 1)
            ->countAllResults();

        $percentual = $totalMissoes > 0 ? (int) round(($concluidos / $totalMissoes) * 100) : 0;

        $db->table('inscricoes')->where('id', $inscricaoId)->update([
            'percentual_conclusao' => $percentual,
            'ultimo_acesso'        => $agora,
            'updated_at'           => $agora,
        ]);

        return $this->response->setJSON([
            'percentual_conclusao' => $percentual,
            'missoes_concluidos'   => $concluidos,
            'total_missoes'        => $totalMissoes,
            'xp_ganho'             => $xpGanho,
            'xp_total'             => $xpTotal,
        ]);
    }

    /**
     * GET /api/jornadas/:hash/relatorio-progresso
     * Protegido — retorna progresso de todos os inscritos (admin/formador).
     * Formador só pode ver relatório de jornadas que criou.
     */
    public function relatorioProgresso(string $jornadaHash): ResponseInterface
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

        $jornada = $db->table('jornadas')
            ->where('hash', $jornadaHash)
            ->get()->getRowArray();

        if (!$jornada) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Jornada não encontrada.']);
        }

        if ($role === 'formador' && (int) $jornada['criado_por'] !== $userId) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $totalAulas = (int) $db->query(
            'SELECT COUNT(materiais.id) AS total
             FROM materiais
             JOIN missoes ON missoes.id = materiais.missao_id
             WHERE missoes.jornada_id = ?
               AND missoes.deleted_at IS NULL',
            [$jornada['id']]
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
             WHERE inscricoes.jornada_id = ?
               AND inscricoes.deleted_at IS NULL
             GROUP BY inscricoes.id, users.hash, users.name, escolas.nome,
                      inscricoes.percentual_conclusao, inscricoes.ultimo_acesso
             ORDER BY inscricoes.percentual_conclusao DESC",
            [$jornada['id']]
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

        // Busca jornada_id a partir da aula (materiais → missoes → jornada)
        $aula = $db->table('materiais m')
            ->select('m.id, mo.jornada_id')
            ->join('missoes mo', 'mo.id = m.missao_id')
            ->where('m.hash', $aulaHash)
            ->where('mo.deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (!$aula) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Aula não encontrada.']);
        }

        $jornadaId = (int) $aula['jornada_id'];

        // Busca ou cria inscrição
        $agora     = date('Y-m-d H:i:s');
        $inscricao = $db->table('inscricoes')
            ->where('usuario_id', $userId)
            ->where('jornada_id', $jornadaId)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (!$inscricao) {
            $inscricaoModel = new \App\Models\InscricaoModel();
            $inscricaoId    = (int) $inscricaoModel->insert([
                'usuario_id'           => $userId,
                'jornada_id'            => $jornadaId,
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

        // Recalcula percentual baseado em aulas (não missões) e persiste
        $totalAulas = $db->table('materiais m')
            ->join('missoes mo', 'mo.id = m.missao_id')
            ->where('mo.jornada_id', $jornadaId)
            ->where('mo.deleted_at IS NULL', null, false)
            ->countAllResults();

        $aulasConcluidasCount = $db->table('progresso_aulas pa')
            ->join('materiais m', 'm.id = pa.aula_id')
            ->join('missoes mo', 'mo.id = m.missao_id')
            ->where('pa.inscricao_id', $inscricaoId)
            ->where('pa.concluida', 1)
            ->where('mo.jornada_id', $jornadaId)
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
