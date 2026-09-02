<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * GET /api/regioes/:slug/resumo — dados da página de destino de uma região de Orbis:
 * trilhas (desafios), XP disponível na região e, se autenticado, progresso do usuário.
 * Público; se vier JWT válido, inclui os campos de progresso.
 */
class RegioesController extends BaseController
{
    public function resumo(string $slug): ResponseInterface
    {
        $db     = \Config\Database::connect();
        $userId = $this->getAuthUserId();

        $trilhasRows = $db->table('trilhas t')
            ->select('t.id, t.hash, t.titulo, t.nivel, t.duracao')
            ->where('t.regiao', $slug)
            ->where('t.publicada', 1)
            ->orderBy('t.created_at', 'ASC')
            ->get()->getResultArray();

        $ids = array_map(static fn ($r) => (int) $r['id'], $trilhasRows);

        $modCount = $aulaCount = $avalCount = $xpSum = [];

        if ($ids) {
            foreach (
                $db->table('modulos')
                    ->select('trilha_id, COUNT(*) AS n, COALESCE(SUM(xp), 0) AS xp')
                    ->whereIn('trilha_id', $ids)
                    ->where('deleted_at IS NULL', null, false)
                    ->groupBy('trilha_id')->get()->getResultArray() as $r
            ) {
                $modCount[(int) $r['trilha_id']] = (int) $r['n'];
                $xpSum[(int) $r['trilha_id']]    = (int) $r['xp'];
            }

            foreach (
                $db->table('materiais mat')
                    ->select('m.trilha_id, COUNT(mat.id) AS n')
                    ->join('modulos m', 'm.id = mat.modulo_id')
                    ->whereIn('m.trilha_id', $ids)
                    ->where('m.deleted_at IS NULL', null, false)
                    ->groupBy('m.trilha_id')->get()->getResultArray() as $r
            ) {
                $aulaCount[(int) $r['trilha_id']] = (int) $r['n'];
            }

            foreach (
                $db->table('avaliacoes a')
                    ->select('m.trilha_id, COUNT(a.id) AS n')
                    ->join('modulos m', 'm.id = a.modulo_id')
                    ->whereIn('m.trilha_id', $ids)
                    ->where('a.deleted_at IS NULL', null, false)
                    ->where('m.deleted_at IS NULL', null, false)
                    ->groupBy('m.trilha_id')->get()->getResultArray() as $r
            ) {
                $avalCount[(int) $r['trilha_id']] = (int) $r['n'];
            }
        }

        // ── Progresso do usuário ──────────────────────────────────────────
        $progPerc = [];
        $missoesConcluidas = 0;
        $xpConquistado     = 0;

        if ($userId && $ids) {
            $inscr = $db->table('inscricoes')
                ->select('id, trilha_id, percentual_conclusao')
                ->where('usuario_id', $userId)
                ->whereIn('trilha_id', $ids)
                ->where('deleted_at IS NULL', null, false)
                ->get()->getResultArray();

            $inscrIds = [];
            foreach ($inscr as $i) {
                $progPerc[(int) $i['trilha_id']] = (int) $i['percentual_conclusao'];
                $inscrIds[] = (int) $i['id'];
            }

            if ($inscrIds) {
                $mc = $db->table('progresso_modulos pm')
                    ->select('COUNT(*) AS n, COALESCE(SUM(m.xp), 0) AS xp')
                    ->join('modulos m', 'm.id = pm.modulo_id')
                    ->whereIn('pm.inscricao_id', $inscrIds)
                    ->where('pm.concluido', 1)
                    ->get()->getRowArray();
                $missoesConcluidas = (int) ($mc['n'] ?? 0);
                $xpConquistado    += (int) ($mc['xp'] ?? 0);

                $xpConquistado += $db->table('progresso_aulas')
                    ->whereIn('inscricao_id', $inscrIds)
                    ->where('concluida', 1)
                    ->countAllResults() * 1;

                $qa = $db->table('tentativas_avaliacoes ta')
                    ->select('COUNT(DISTINCT ta.avaliacao_id) AS n')
                    ->join('avaliacoes a', 'a.id = ta.avaliacao_id')
                    ->join('modulos m', 'm.id = a.modulo_id')
                    ->join('inscricoes i', 'i.id = ta.inscricao_id')
                    ->whereIn('m.trilha_id', $ids)
                    ->where('ta.aprovado', 1)
                    ->where('i.usuario_id', $userId)
                    ->get()->getRowArray();
                $xpConquistado += (int) ($qa['n'] ?? 0) * 2;
            }
        }

        // ── Monta trilhas + totais ───────────────────────────────────────
        $trilhas      = [];
        $totalMissoes = 0;
        $xpDisponivel = 0;

        foreach ($trilhasRows as $t) {
            $id = (int) $t['id'];
            $m  = $modCount[$id] ?? 0;
            $a  = $aulaCount[$id] ?? 0;
            $av = $avalCount[$id] ?? 0;
            $xpTrilha = ($xpSum[$id] ?? 0) + $a * 1 + $av * 2;

            $totalMissoes += $m;
            $xpDisponivel += $xpTrilha;

            $trilhas[] = [
                'hash'         => $t['hash'],
                'titulo'       => $t['titulo'],
                'nivel'        => $t['nivel'] ?? null,
                'duracao'      => $t['duracao'] ?? '',
                'totalModulos' => $m,
                'totalAulas'   => $a,
                'progresso'    => $progPerc[$id] ?? 0,
                'xpTrilha'     => $xpTrilha,
            ];
        }

        $percentual = $totalMissoes > 0
            ? (int) round($missoesConcluidas / $totalMissoes * 100)
            : 0;

        return $this->response->setJSON([
            'slug'                => $slug,
            'totalTrilhas'        => count($trilhas),
            'totalMissoes'        => $totalMissoes,
            'xpDisponivel'        => $xpDisponivel,
            'missoesConcluidas'   => $missoesConcluidas,
            'xpConquistadoRegiao' => $xpConquistado,
            'percentual'          => $percentual,
            'trilhas'             => $trilhas,
        ]);
    }
}
