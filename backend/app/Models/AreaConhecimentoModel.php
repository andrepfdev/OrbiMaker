<?php

namespace App\Models;

use App\Libraries\HashGenerator;
use CodeIgniter\Model;

class AreaConhecimentoModel extends Model
{
    protected $table            = 'area_conhecimento';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'area',
        'cor',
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
        'area' => 'required|string|max_length[255]',
        'cor' => 'permit_empty|string|max_length[50]',
        'status' => 'required|in_list[active,inactive]',
    ];
    protected $validationMessages   = [
        'area' => [
            'required' => 'O nome da área de conhecimento é obrigatório.',
            'string'   => 'O nome da área de conhecimento deve ser uma string.',
            'max_length' => 'O nome da área de conhecimento não pode exceder 255 caracteres.',
        ],
        'cor' => [
            'permit_empty' => 'A cor é opcional.',
            'string' => 'A cor deve ser uma string.',
            'max_length' => 'A cor não pode exceder 50 caracteres.',
        ],
        'status' => [
            'required' => 'O status é obrigatório.',
            'in_list' => 'O status deve ser "active" ou "inactive".',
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
