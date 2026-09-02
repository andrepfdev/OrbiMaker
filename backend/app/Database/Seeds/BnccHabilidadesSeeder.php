<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Habilidades da BNCC Computação (EI, EF, EM) — dado de referência real,
 * roda em qualquer ambiente (via MainSeeder).
 *
 * Lê app/Database/Seeds/data/bncc-habilidades.php (gerado por
 * backend/scripts/gen-bncc.php a partir de material-base/). Idempotente:
 * faz upsert por `codigo`.
 */
class BnccHabilidadesSeeder extends Seeder
{
    public function run()
    {
        $arquivo = __DIR__ . '/data/bncc-habilidades.php';
        if (!is_file($arquivo)) {
            echo "BnccHabilidadesSeeder: data/bncc-habilidades.php ausente — rode 'php backend/scripts/gen-bncc.php'. Pulando.\n";
            return;
        }

        $linhas = require $arquivo;
        $agora  = date('Y-m-d H:i:s');
        $tabela = $this->db->table('bncc_habilidades');

        $novos = 0;
        $atualizados = 0;
        foreach ($linhas as $h) {
            $dados = [
                'nivel' => $h['nivel'],
                'ano'   => $h['ano'],
                'etapa' => $h['etapa'] ?? '',
                'eixo'  => $h['eixo'] ?? '',
                'tema'  => $h['tema'] ?? null,
                'texto' => $h['texto'] ?? '',
            ];

            $existe = $tabela->where('codigo', $h['codigo'])->get()->getRowArray();
            if ($existe) {
                $tabela->where('id', $existe['id'])->update($dados + ['updated_at' => $agora]);
                $atualizados++;
            } else {
                $tabela->insert($dados + [
                    'codigo'     => $h['codigo'],
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ]);
                $novos++;
            }
        }

        echo "BnccHabilidadesSeeder: {$novos} inseridas, {$atualizados} atualizadas.\n";
    }
}
