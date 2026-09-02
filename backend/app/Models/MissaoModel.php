<?php

namespace App\Models;

use App\Libraries\HashGenerator;
use CodeIgniter\Model;

class MissaoModel extends Model
{
    protected $table            = 'missoes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'jornada_id',
        'titulo',
        'descricao',
        'objetivo',
        'bncc_codigos',
        'xp',
        'ordem_exibicao',
        'status',
        'hash',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected array $casts = [];
    protected array $castHandlers = [];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules      = [
        'jornada_id' => 'permit_empty|integer',
        'titulo' => 'required|string|max_length[255]',
        'descricao' => 'permit_empty|string',
        'ordem_exibicao' => 'permit_empty|integer',
        // A coluna é ENUM('active','inactive') — a regra estava em pt e barrava tudo.
        'status' => 'permit_empty|in_list[active,inactive]',
    ];
    protected $validationMessages   = [
        'jornada_id' => [
            'required' => 'A jornada é obrigatória.',
            'integer' => 'A jornada deve ser um número inteiro.',
        ],
        'titulo' => [
            'required' => 'O campo título é obrigatório.',
            'string' => 'O campo título deve ser uma string.',
            'max_length' => 'O campo título não pode exceder 255 caracteres.',
        ],
        'descricao' => [
            'string' => 'O campo descrição deve ser uma string.',
        ],
        'ordem_exibicao' => [
            'required' => 'O campo ordem de exibição é obrigatório.',
            'integer' => 'O campo ordem de exibição deve ser um número inteiro.',
        ],
        'status' => [
            'required' => 'O campo status é obrigatório.',
            'in_list' => 'O campo status deve ser "ativo" ou "inativo".',
        ],
    ];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = ['generateHash'];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];

    protected function generateHash(array $data): array
    {
        if (!isset($data['data']['hash'])) {
            $data['data']['hash'] = HashGenerator::generate();
        }

        return $data;
    }
}
