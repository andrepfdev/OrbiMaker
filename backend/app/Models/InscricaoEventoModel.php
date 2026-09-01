<?php

namespace App\Models;

use App\Libraries\HashGenerator;
use CodeIgniter\Model;

class InscricaoEventoModel extends Model
{
    protected $table            = 'inscricoes_eventos';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'evento_id',
        'usuario_id',
        'data_inscricao',
        'presente',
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
    protected $validationRules = [
        'evento_id'      => 'required|integer',
        'usuario_id'     => 'required|integer',
        'data_inscricao' => 'permit_empty|valid_date',
        'presente'       => 'permit_empty|integer|in_list[0,1]',
    ];
    protected $validationMessages = [
        'evento_id' => [
            'required' => 'O campo evento_id é obrigatório.',
            'integer'  => 'O campo evento_id deve ser um número inteiro.',
        ],
        'usuario_id' => [
            'required' => 'O campo usuario_id é obrigatório.',
            'integer'  => 'O campo usuario_id deve ser um número inteiro.',
        ],
        'data_inscricao' => [
            'valid_date' => 'A data de inscrição deve ser uma data válida.',
        ],
        'presente' => [
            'in_list' => 'O campo presente deve ser 0 ou 1.',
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
