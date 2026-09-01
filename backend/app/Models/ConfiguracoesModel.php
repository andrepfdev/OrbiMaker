<?php

namespace App\Models;

use CodeIgniter\Model;

class ConfiguracoesModel extends Model
{
    protected $table         = 'configuracoes';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['chave', 'valor', 'sensivel'];
    protected $useTimestamps = true;

    public static function toMap(array $rows): array
    {
        $map = [];
        foreach ($rows as $row) {
            $map[$row['chave']] = $row['valor'];
        }
        return $map;
    }
}
