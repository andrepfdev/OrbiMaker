<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Escolas soft-deletadas antes da correção que passou a neutralizar
 * nome/escola_code/inep_code no momento da exclusão continuam ocupando
 * esses valores nas constraints UNIQUE do banco, impedindo reaproveitá-los
 * em novas escolas. Esta migration neutraliza retroativamente os registros
 * já excluídos.
 */
class NeutralizeDeletedEscolasUniqueFields extends Migration
{
    public function up()
    {
        $escolas = $this->db->table('escolas')
            ->where('deleted_at IS NOT NULL')
            ->get()
            ->getResultArray();

        foreach ($escolas as $escola) {
            if (str_contains((string) $escola['escola_code'], '-deleted-')) {
                continue; // já neutralizada
            }

            $sufixo = '-deleted-' . strtotime($escola['deleted_at']);

            $this->db->table('escolas')->where('id', $escola['id'])->update([
                'nome'        => substr($escola['nome'] . $sufixo, 0, 255),
                'escola_code' => substr($escola['escola_code'] . $sufixo, 0, 50),
                'inep_code'   => $escola['inep_code'] ? substr($escola['inep_code'] . $sufixo, 0, 50) : null,
            ]);
        }
    }

    public function down()
    {
        // Irreversível: os valores originais de nome/escola_code/inep_code não são recuperáveis.
    }
}
