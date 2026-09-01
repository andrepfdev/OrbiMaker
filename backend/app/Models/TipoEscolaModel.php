<?php

namespace App\Models;

use App\Libraries\HashGenerator;
use CodeIgniter\Model;

class TipoEscolaModel extends Model
{
    protected $table            = 'tipo_escolas';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'tipo',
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
        'tipo' => 'required|string|max_length[50]|is_unique[tipo_escolas.tipo,id,{id}]',
        'status' => 'in_list[active,inactive]',
    ];
    protected $validationMessages   = [
        'tipo' => [
            'required' => 'O tipo de escola é obrigatório.',
            'string'   => 'O tipo de escola deve ser uma string.',
            'max_length' => 'O tipo de escola não pode exceder 50 caracteres.',
            'is_unique' => 'Este tipo de escola já existe.',
        ],
        'status' => [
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
