<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Config\AnosEscolares;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Dashboard do gestor — sempre escopado ao município do gestor autenticado.
 * O gestor não constrói nem assiste jornadas: só acompanha números.
 */
class GestorController extends BaseController
{
    /** Município do gestor logado, ou null se não houver. */
    private function municipioId(): ?int
    {
        $userId = $this->getAuthUserId();
        if (! $userId) {
            return null;
        }
        $row = \Config\Database::connect()
            ->table('users')
            ->select('municipio_id')
            ->where('id', $userId)
            ->get()
            ->getRowArray();

        return $row && $row['municipio_id'] ? (int) $row['municipio_id'] : null;
    }

    private function semMunicipio(): ResponseInterface
    {
        return $this->response->setStatusCode(422)->setJSON([
            'error' => 'Seu usuário de gestor não está vinculado a um município.',
        ]);
    }

    /**
     * Nº de alunos ativos por escola, numa query.
     *
     * @param int[] $schoolIds
     * @return array<int,int> school_id => contagem
     */
    private function alunosPorEscola(array $schoolIds): array
    {
        $schoolIds = array_values(array_unique(array_filter(array_map('intval', $schoolIds))));
        if (! $schoolIds) {
            return [];
        }

        $mapa = [];
        $linhas = \Config\Database::connect()->table('users u')
            ->select('u.school_id, COUNT(*) AS n')
            ->join('roles_users ru', "ru.user_id = u.id AND ru.status = 'active'", 'inner')
            ->join('roles r', 'r.id = ru.role_id', 'inner')
            ->where('r.name', 'aluno')
            ->where('u.deleted_at', null)
            ->whereIn('u.school_id', $schoolIds)
            ->groupBy('u.school_id')
            ->get()->getResultArray();
        foreach ($linhas as $l) {
            $mapa[(int) $l['school_id']] = (int) $l['n'];
        }

        return $mapa;
    }

    /**
     * GET /api/gestor/resumo
     */
    public function resumo(): ResponseInterface
    {
        $mid = $this->municipioId();
        if (! $mid) {
            return $this->semMunicipio();
        }
        $db = \Config\Database::connect();

        $contaPorPapel = function (string $papel) use ($db, $mid): int {
            return (int) $db->table('users u')
                ->join('roles_users ru', 'ru.user_id = u.id AND ru.status = \'active\'', 'inner')
                ->join('roles r', 'r.id = ru.role_id', 'inner')
                ->where('r.name', $papel)
                ->where('u.municipio_id', $mid)
                ->where('u.deleted_at', null)
                ->countAllResults();
        };

        $totalProfessores = $contaPorPapel('professor');
        $totalAlunos      = $contaPorPapel('aluno');

        $totalEscolas = (int) $db->table('escolas')
            ->where('municipio_id', $mid)
            ->where('status', 'active')
            ->where('deleted_at', null)
            ->countAllResults();

        // Inscrições dos alunos do município
        $insBuilder = fn () => $db->table('inscricoes i')
            ->join('users u', 'u.id = i.usuario_id', 'inner')
            ->where('u.municipio_id', $mid)
            ->where('i.jornada_id IS NOT NULL', null, false)
            ->where('i.deleted_at', null);

        $emAndamento = (int) $insBuilder()
            ->where('i.percentual_conclusao >', 0)
            ->where('i.percentual_conclusao <', 100)
            ->countAllResults();

        $concluidas = (int) $insBuilder()
            ->where('i.percentual_conclusao', 100)
            ->countAllResults();

        $xpTotal = (int) ($db->table('users u')
            ->selectSum('u.xp', 'total')
            ->join('roles_users ru', 'ru.user_id = u.id AND ru.status = \'active\'', 'inner')
            ->join('roles r', 'r.id = ru.role_id', 'inner')
            ->where('r.name', 'aluno')
            ->where('u.municipio_id', $mid)
            ->where('u.deleted_at', null)
            ->get()->getRowArray()['total'] ?? 0);

        return $this->response->setJSON([
            'total_professores'    => $totalProfessores,
            'total_alunos'         => $totalAlunos,
            'total_escolas'        => $totalEscolas,
            'jornadas_em_andamento' => $emAndamento,
            'jornadas_concluidas'  => $concluidas,
            'xp_total'             => $xpTotal,
            'ranking_escolas'      => $this->rankingEscolas($mid),
        ]);
    }

    /** Ranking de escolas do município por progresso médio dos alunos. */
    private function rankingEscolas(int $mid): array
    {
        $db = \Config\Database::connect();

        $escolas = $db->table('escolas e')
            ->select('e.id, e.nome')
            ->where('e.municipio_id', $mid)
            ->where('e.status', 'active')
            ->where('e.deleted_at', null)
            ->orderBy('e.nome', 'ASC')
            ->get()->getResultArray();
        if (! $escolas) {
            return [];
        }

        $ids = array_column($escolas, 'id');

        // Alunos por escola (1 query) + média de progresso e concluídas por escola (1 query).
        $alunosPorEscola = $this->alunosPorEscola($ids);

        $progPorEscola = [];
        $agregados = $db->table('inscricoes i')
            ->select('u.school_id, AVG(i.percentual_conclusao) AS media, SUM(i.percentual_conclusao = 100) AS concluidas')
            ->join('users u', 'u.id = i.usuario_id', 'inner')
            ->where('i.jornada_id IS NOT NULL', null, false)
            ->where('i.deleted_at', null)
            ->whereIn('u.school_id', $ids)
            ->groupBy('u.school_id')
            ->get()->getResultArray();
        foreach ($agregados as $a) {
            $progPorEscola[(int) $a['school_id']] = $a;
        }

        $rows = [];
        foreach ($escolas as $e) {
            $prog = $progPorEscola[(int) $e['id']] ?? null;
            $rows[] = [
                'nome'             => $e['nome'],
                'alunos'           => $alunosPorEscola[(int) $e['id']] ?? 0,
                'percentual_medio' => (int) round((float) ($prog['media'] ?? 0)),
                'concluidas'       => (int) ($prog['concluidas'] ?? 0),
            ];
        }

        usort($rows, fn ($a, $b) => $b['percentual_medio'] <=> $a['percentual_medio']);
        return $rows;
    }

    /**
     * GET /api/gestor/professores
     */
    public function professores(): ResponseInterface
    {
        $mid = $this->municipioId();
        if (! $mid) {
            return $this->semMunicipio();
        }
        $db = \Config\Database::connect();

        $rows = $db->table('users u')
            ->select('u.hash, u.name, u.email, u.status, e.nome AS escola_nome, u.school_id')
            ->join('roles_users ru', 'ru.user_id = u.id AND ru.status = \'active\'', 'inner')
            ->join('roles r', 'r.id = ru.role_id', 'inner')
            ->join('escolas e', 'e.id = u.school_id', 'left')
            ->where('r.name', 'professor')
            ->where('u.municipio_id', $mid)
            ->where('u.deleted_at', null)
            ->orderBy('u.name', 'ASC')
            ->get()->getResultArray();

        $alunosPorEscola = $this->alunosPorEscola(array_column($rows, 'school_id'));
        foreach ($rows as &$p) {
            $p['alunos'] = $p['school_id'] ? ($alunosPorEscola[(int) $p['school_id']] ?? 0) : 0;
            unset($p['school_id']);
        }
        unset($p);

        return $this->response->setJSON(['data' => $rows]);
    }

    /**
     * GET /api/gestor/alunos
     */
    public function alunos(): ResponseInterface
    {
        $mid = $this->municipioId();
        if (! $mid) {
            return $this->semMunicipio();
        }
        $db = \Config\Database::connect();

        $rows = $db->table('users u')
            ->select('u.id, u.hash, u.name, u.email, u.ano_escolar, u.xp, u.status, e.nome AS escola_nome')
            ->join('roles_users ru', 'ru.user_id = u.id AND ru.status = \'active\'', 'inner')
            ->join('roles r', 'r.id = ru.role_id', 'inner')
            ->join('escolas e', 'e.id = u.school_id', 'left')
            ->where('r.name', 'aluno')
            ->where('u.municipio_id', $mid)
            ->where('u.deleted_at', null)
            ->orderBy('u.name', 'ASC')
            ->get()->getResultArray();

        // Resumo de progresso de todos os alunos numa única query (evita N+1).
        $ids     = array_column($rows, 'id');
        $resumos = [];
        if ($ids) {
            $linhas = $db->table('inscricoes')
                ->select('usuario_id, COUNT(*) AS total, AVG(percentual_conclusao) AS media, SUM(percentual_conclusao = 100) AS concluidas')
                ->whereIn('usuario_id', $ids)
                ->where('jornada_id IS NOT NULL', null, false)
                ->where('deleted_at', null)
                ->groupBy('usuario_id')
                ->get()->getResultArray();
            foreach ($linhas as $linha) {
                $resumos[(int) $linha['usuario_id']] = $linha;
            }
        }

        foreach ($rows as &$a) {
            $resumo = $resumos[(int) $a['id']] ?? null;
            $a['jornadas_total']      = (int) ($resumo['total'] ?? 0);
            $a['jornadas_concluidas'] = (int) ($resumo['concluidas'] ?? 0);
            $a['percentual_medio']    = (int) round((float) ($resumo['media'] ?? 0));
            unset($a['id']);
        }
        unset($a);

        return $this->response->setJSON(['data' => $rows]);
    }

    /**
     * GET /api/gestor/relatorios?por=escola|ano|jornada
     */
    public function relatorios(): ResponseInterface
    {
        $mid = $this->municipioId();
        if (! $mid) {
            return $this->semMunicipio();
        }
        $por = $this->request->getGet('por') ?: 'escola';
        $db  = \Config\Database::connect();

        if ($por === 'ano') {
            $rows = $db->table('users u')
                ->select('u.ano_escolar')
                ->select('COUNT(DISTINCT u.id) AS alunos', false)
                ->select('AVG(i.percentual_conclusao) AS media', false)
                ->select('SUM(i.percentual_conclusao = 100) AS concluidas', false)
                ->join('roles_users ru', 'ru.user_id = u.id AND ru.status = \'active\'', 'inner')
                ->join('roles r', 'r.id = ru.role_id', 'inner')
                ->join('inscricoes i', 'i.usuario_id = u.id AND i.jornada_id IS NOT NULL AND i.deleted_at IS NULL', 'left')
                ->where('r.name', 'aluno')
                ->where('u.municipio_id', $mid)
                ->where('u.deleted_at', null)
                ->groupBy('u.ano_escolar')
                ->get()->getResultArray();

            $dados = array_map(fn ($r) => [
                'rotulo'           => AnosEscolares::label($r['ano_escolar']) ?: 'Sem ano',
                'alunos'           => (int) $r['alunos'],
                'percentual_medio' => (int) round((float) ($r['media'] ?? 0)),
                'concluidas'       => (int) ($r['concluidas'] ?? 0),
            ], $rows);
        } elseif ($por === 'jornada') {
            $rows = $db->table('inscricoes i')
                ->select('j.titulo AS rotulo')
                ->select('COUNT(DISTINCT i.usuario_id) AS alunos', false)
                ->select('AVG(i.percentual_conclusao) AS media', false)
                ->select('SUM(i.percentual_conclusao = 100) AS concluidas', false)
                ->join('users u', 'u.id = i.usuario_id', 'inner')
                ->join('jornadas j', 'j.id = i.jornada_id', 'inner')
                ->where('u.municipio_id', $mid)
                ->where('i.deleted_at', null)
                ->where('u.deleted_at', null)
                ->groupBy('j.id')
                ->orderBy('alunos', 'DESC')
                ->get()->getResultArray();

            $dados = array_map(fn ($r) => [
                'rotulo'           => $r['rotulo'],
                'alunos'           => (int) $r['alunos'],
                'percentual_medio' => (int) round((float) ($r['media'] ?? 0)),
                'concluidas'       => (int) ($r['concluidas'] ?? 0),
            ], $rows);
        } else {
            $por   = 'escola';
            $dados = array_map(fn ($r) => [
                'rotulo'           => $r['nome'],
                'alunos'           => (int) $r['alunos'],
                'percentual_medio' => (int) $r['percentual_medio'],
                'concluidas'       => (int) ($r['concluidas'] ?? 0),
            ], $this->rankingEscolas($mid));
        }

        return $this->response->setJSON(['por' => $por, 'dados' => $dados]);
    }
}
