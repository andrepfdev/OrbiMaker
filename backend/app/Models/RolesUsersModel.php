<?php

namespace App\Models;

use CodeIgniter\Model;

class RolesUsersModel extends Model
{
    protected $table            = 'roles_users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [];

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
        'user_id' => 'required|integer|is_not_unique[users.id]',
        'role_id' => 'required|integer|is_not_unique[roles.id]',
        'assigned_by' => 'required|integer|is_not_unique[users.id]',
        'status' => 'required|in_list[active,inactive]',
    ];
    protected $validationMessages   = [
        'user_id' => [
            'required' => 'O ID do usuário é obrigatório.',
            'integer'  => 'O ID do usuário deve ser um número inteiro.',
            'is_not_unique' => 'O usuário selecionado não existe.',
        ],
        'role_id' => [
            'required' => 'O ID do cargo é obrigatório.',
            'integer'  => 'O ID do cargo deve ser um número inteiro.',
            'is_not_unique' => 'O cargo selecionado não existe.',
        ],
        'assigned_by' => [
            'required' => 'O ID do usuário que atribuiu o cargo é obrigatório.',
            'integer'  => 'O ID do usuário que atribuiu o cargo deve ser um número inteiro.',
            'is_not_unique' => 'O usuário que atribuiu o cargo selecionado não existe.',
        ],
        'status' => [
            'required' => 'O status é obrigatório.',
            'in_list'  => 'O status deve ser "active" ou "inactive".',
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
