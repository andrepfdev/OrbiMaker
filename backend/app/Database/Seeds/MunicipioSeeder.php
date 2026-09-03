<?php

namespace App\Database\Seeds;

use App\Models\MunicipioModel;
use CodeIgniter\Database\Seeder;

/**
 * Município default (id 1) e backfill do tenant nas escolas e usuários
 * existentes. O nome/UF vêm de `configuracoes` (municipio_nome / municipio_uf),
 * caindo para "Grajaú / MA" — a origem single-tenant do projeto.
 *
 * Idempotente. Roda no MainSeeder, ANTES de qualquer seeder de escola/usuário.
 */
class MunicipioSeeder extends Seeder
{
    public function run()
    {
        $db = $this->db;

        $existente = $db->table('municipios')->get()->getRowArray();
        if ($existente) {
            $municipioId = (int) $existente['id'];
        } else {
            $cfg = $db->table('configuracoes')
                ->whereIn('chave', ['municipio_nome', 'municipio_uf'])
                ->get()->getResultArray();
            $map = array_column($cfg, 'valor', 'chave');
            $nome = $map['municipio_nome'] ?? 'Grajaú';
            $uf   = strtoupper($map['municipio_uf'] ?? 'MA');

            (new MunicipioModel())->insert([
                'nome'       => $nome,
                'uf'         => $uf,
                'secretaria' => "Secretaria Municipal de Educação de {$nome}",
                'status'     => 'active',
            ]);
            $municipioId = (int) $db->insertID();
            echo "MunicipioSeeder: '{$nome} / {$uf}' criado (id {$municipioId}).\n";
        }

        // Backfill: toda escola/usuário sem tenant vai para o município default.
        $escolas = $db->table('escolas')->where('municipio_id', null)->update(['municipio_id' => $municipioId]);
        $db->table('users')
            ->where('municipio_id', null)
            ->whereIn('id', function ($q) {
                return $q->select('ru.user_id')
                    ->from('roles_users ru')
                    ->join('roles r', 'r.id = ru.role_id')
                    ->whereIn('r.name', ['gestor', 'professor', 'aluno']);
            })
            ->update(['municipio_id' => $municipioId]);

        echo "MunicipioSeeder: backfill de escolas e de usuários gestor/professor/aluno para o município {$municipioId}.\n";
    }
}
