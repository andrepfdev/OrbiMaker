<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Config\AnosEscolares;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Ranking / placar do AVA — visível a qualquer usuário autenticado.
 * Lista GLOBAL de alunos ordenada por XP acumulado (soma de users.xp).
 * Filtros opcionais por município, escola e ano/série — a posição
 * devolvida é sempre a posição global (antes de filtrar), para o
 * aluno saber onde está no Orbi Maker inteiro.
 */
class RankingController extends BaseController
{
    /**
     * GET /api/ranking?municipio=<hash>&escola=<hash>&ano=<codigo>&busca=<texto>
     */
    public function index(): ResponseInterface
    {
        $db = \Config\Database::connect();

        $municipioHash = $this->request->getGet('municipio') ?: null;
        $escolaHash    = $this->request->getGet('escola') ?: null;
        $ano           = $this->request->getGet('ano') ?: null;
        $busca         = trim((string) $this->request->getGet('busca'));

        // Hash do usuário logado, p/ marcar a própria linha.
        $atualHash = null;
        $uid = $this->getAuthUserId();
        if ($uid) {
            $row = $db->table('users')->select('hash')->where('id', $uid)->get()->getRowArray();
            $atualHash = $row['hash'] ?? null;
        }

        // Todos os alunos ativos, do maior XP para o menor.
        $rows = $db->table('users u')
            ->select('u.hash, u.name, u.avatar_preset, u.ano_escolar, COALESCE(u.xp, 0) AS xp,'
                . ' e.nome AS escola, e.hash AS escola_hash,'
                . ' m.nome AS municipio, m.uf AS municipio_uf, m.hash AS municipio_hash')
            ->join('roles_users ru', "ru.user_id = u.id AND ru.status = 'active'", 'inner')
            ->join('roles r', 'r.id = ru.role_id', 'inner')
            ->join('escolas e', 'e.id = u.school_id', 'left')
            ->join('municipios m', 'm.id = u.municipio_id', 'left')
            ->where('r.name', 'aluno')
            ->where('u.deleted_at', null)
            ->orderBy('xp', 'DESC')
            ->orderBy('u.name', 'ASC')
            ->get()->getResultArray();

        $dados = [];
        $posicao = 0;
        foreach ($rows as $r) {
            $posicao++;

            if ($municipioHash && $r['municipio_hash'] !== $municipioHash) {
                continue;
            }
            if ($escolaHash && $r['escola_hash'] !== $escolaHash) {
                continue;
            }
            if ($ano && $r['ano_escolar'] !== $ano) {
                continue;
            }
            if ($busca !== '' && mb_stripos($r['name'], $busca) === false) {
                continue;
            }

            $dados[] = [
                'posicao'        => $posicao,
                'hash'           => $r['hash'],
                'nome'           => $r['name'],
                'personagem'     => $r['avatar_preset'] ?: null,
                'escola'         => $r['escola'],
                'escola_hash'    => $r['escola_hash'],
                'municipio'      => $r['municipio'] ? $r['municipio'] . ' — ' . $r['municipio_uf'] : null,
                'municipio_hash' => $r['municipio_hash'],
                'ano'            => $r['ano_escolar'],
                'ano_label'      => AnosEscolares::label($r['ano_escolar']) ?: null,
                'xp'             => (int) $r['xp'],
                'eu'             => $atualHash !== null && $r['hash'] === $atualHash,
            ];
        }

        // Opções para os filtros em cascata.
        $municipios = $db->table('municipios')
            ->select('hash, nome, uf')
            ->where('status', 'active')
            ->where('deleted_at', null)
            ->orderBy('nome', 'ASC')
            ->get()->getResultArray();

        $escolas = $db->table('escolas e')
            ->select('e.hash, e.nome, m.hash AS municipio_hash')
            ->join('municipios m', 'm.id = e.municipio_id', 'left')
            ->where('e.status', 'active')
            ->where('e.deleted_at', null)
            ->orderBy('e.nome', 'ASC')
            ->get()->getResultArray();

        return $this->response->setJSON([
            'atual_hash' => $atualHash,
            'total'      => count($rows),
            'dados'      => $dados,
            'filtros'    => [
                'municipios' => $municipios,
                'escolas'    => $escolas,
            ],
        ]);
    }
}
