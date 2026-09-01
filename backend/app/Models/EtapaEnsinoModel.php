<?php

namespace App\Models;

use App\Libraries\HashGenerator;
use CodeIgniter\Model;

class EtapaEnsinoModel extends Model
{
    protected $table = 'etapa_ensino';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $protectFields = true;
    protected $allowedFields = ['etapa', 'status', 'hash'];

    protected bool $allowEmptyInserts = false;

    protected $validationRules = [
        'etapa' => 'required|string|max_length[255]',
        'status' => 'required|in_list[active,inactive]',
    ];

    protected $validationMessages = [
        'etapa' => [
            'required' => 'O campo etapa é obrigatório.',
            'string' => 'O campo etapa deve ser uma string.',
            'max_length' => 'O campo etapa não pode exceder 255 caracteres.',
        ],
        'status' => [
            'required' => 'O campo status é obrigatório.',
            'in_list' => 'O campo status deve ser "active" ou "inactive".',
        ],
    ];

    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $allowCallbacks = true;
    protected $beforeInsert = ['generateHash'];

    protected function generateHash(array $data): array
    {
        if (!isset($data['data']['hash'])) {
            $data['data']['hash'] = HashGenerator::generate();
        }

        return $data;
    }
}
