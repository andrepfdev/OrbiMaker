<?php

namespace App\Database\Seeds;

use App\Libraries\HashGenerator;
use CodeIgniter\Database\Seeder;

class HashSeeder extends Seeder
{
    private function fillHash(string $table): void
    {
        $db = db_connect();
        $builder = $db->table($table)->where('hash', null)->orWhere('hash', '');
        $rows = $builder->get()->getResultArray();

        foreach ($rows as $row) {
            $hash = HashGenerator::generateUnique(function (string $candidate) use ($table, $db): bool {
                return $db->table($table)->where('hash', $candidate)->countAllResults() > 0;
            });

            $db->table($table)->where('id', $row['id'])->update(['hash' => $hash]);
        }
    }

    public function run()
    {
        $tables = [
            'jornadas',
            'eventos',
            'noticias',
            'banners',
            'users',
            'escolas',
            'missoes',
            'materiais',
            'avaliacoes',
            'questoes',
            'alternativas',
            'inscricoes',
            'inscricoes_eventos',
            'audit_logs',
            'area_conhecimento',
            'etapa_ensino',
            'tipo_escolas',
            'certificados',
            'tentativas_avaliacoes',
        ];

        foreach ($tables as $table) {
            $this->fillHash($table);
        }
    }
}
