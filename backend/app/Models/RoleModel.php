<?php

namespace App\Models;

use CodeIgniter\Model;

class RoleModel extends Model
{
    protected $table            = 'roles';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['name', 'description', 'acess_level'];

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
        'name' => 'required|string|max_length[255]|unique[roles.name,id,{id}]',
        'description' => 'permit_empty|string',
        'acess_level' => 'required|integer|greater_than_equal_to[0]',
    ];
    protected $validationMessages   = [
        'name' => [
            'required' => 'O nome do cargo é obrigatório.',
            'string'   => 'O nome do cargo deve ser uma string.',
            'max_length' => 'O nome do cargo não pode exceder 255 caracteres.',
            'unique' => 'O nome do cargo já existe. Por favor, escolha outro nome.',
        ],
        'description' => [
            'string' => 'A descrição do cargo deve ser uma string.',
        ],
        'acess_level' => [
            'required' => 'O nível de acesso é obrigatório.',
            'integer'  => 'O nível de acesso deve ser um número inteiro.',
            'greater_than_equal_to' => 'O nível de acesso deve ser maior ou igual a 0.',
        ],
    ];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = [];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];
}
