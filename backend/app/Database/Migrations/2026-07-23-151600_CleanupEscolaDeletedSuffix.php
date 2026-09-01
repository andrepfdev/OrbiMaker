<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Reverte a abordagem anterior (sufixo "-deleted-<timestamp>" em nome/escola_code/
 * inep_code de escolas soft-deletadas) em favor de simplesmente zerar escola_code/
 * inep_code, já que um índice UNIQUE do MySQL não considera NULL como duplicado.
 */
class CleanupEscolaDeletedSuffix extends Migration
{
    public function up()
    {
        // Aplica em todas as escolas soft-deletadas (idempotente: regex não faz nada
        // se não houver sufixo, e escola_code/inep_code já nulos continuam nulos).
        $escolas = $this->db->table('escolas')
            ->where('deleted_at IS NOT NULL')
            ->get()
            ->getResultArray();

        foreach ($escolas as $escola) {
            $stripSuffix = static fn (?string $v): ?string => $v !== null
                ? preg_replace('/-deleted-\d+$/', '', $v)
                : null;

            $this->db->table('escolas')->where('id', $escola['id'])->update([
                'nome'        => $stripSuffix($escola['nome']),
                'escola_code' => null,
                'inep_code'   => null,
            ]);
        }
    }

    public function down()
    {
        // Não recuperável: os códigos/INEP originais das escolas já excluídas não são restaurados.
    }
}
