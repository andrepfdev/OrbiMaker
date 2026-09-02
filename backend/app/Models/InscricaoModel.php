<?php

namespace App\Models;

use App\Libraries\HashGenerator;
use CodeIgniter\Model;

class InscricaoModel extends Model
{
    protected $table            = 'inscricoes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'usuario_id',
        'jornada_id',
        'evento_id',
        'percentual_conclusao',
        'data_inscricao',
        'ultimo_acesso',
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
        'usuario_id' => 'required|integer',
        'jornada_id' => 'permit_empty|integer',
        'evento_id' => 'permit_empty|integer',
        'percentual_conclusao' => 'required|integer|greater_than_equal_to[0]|less_than_equal_to[100]',
        'data_inscricao' => 'permit_empty|valid_date',
        'ultimo_acesso' => 'permit_empty|valid_date',
    ];
    protected $validationMessages   = [
        'usuario_id' => [
            'required' => 'O campo usuario_id é obrigatório.',
            'integer' => 'O campo usuario_id deve ser um número inteiro.',
        ],
        'jornada_id' => [
            'integer' => 'O campo jornada_id deve ser um número inteiro.',
        ],
        'evento_id' => [
            'integer' => 'O campo evento_id deve ser um número inteiro.',
        ],
        'percentual_conclusao' => [
            'required' => 'O campo percentual_conclusao é obrigatório.',
            'integer' => 'O campo percentual_conclusao deve ser um número inteiro.',
            'greater_than_equal_to' => 'O campo percentual_conclusao deve ser maior ou igual a 0.',
            'less_than_equal_to' => 'O campo percentual_conclusao deve ser menor ou igual a 100.',
        ],
        'data_inscricao' => [
            'valid_date' => 'O campo data_inscricao deve conter uma data válida.',
        ],
        'ultimo_acesso' => [
            'valid_date' => 'O campo ultimo_acesso deve conter uma data válida.',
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
