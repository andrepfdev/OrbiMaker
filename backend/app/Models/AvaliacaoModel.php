<?php

namespace App\Models;

use App\Libraries\HashGenerator;
use CodeIgniter\Model;

class AvaliacaoModel extends Model
{
    protected $table            = 'avaliacoes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'missao_id',
        'titulo',
        'descricao',
        'nota_minima',
        'tentativas_max',
        'tipo',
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
        'missao_id' => 'required|integer',
        'titulo' => 'required|string|max_length[255]',
        'descricao' => 'permit_empty|string',
        'nota_minima' => 'required|decimal|greater_than_equal_to[0]',
        'tentativas_max' => 'required|integer|greater_than_equal_to[1]',
        'tipo' => 'required|in_list[quiz,prova]',
    ];
    protected $validationMessages   = [
        'missao_id' => [
            'required' => 'O campo missao_id é obrigatório.',
            'integer' => 'O campo missao_id deve ser um número inteiro.',
        ],
        'titulo' => [
            'required' => 'O campo titulo é obrigatório.',
            'string' => 'O campo titulo deve ser uma string.',
            'max_length' => 'O campo titulo não pode exceder 255 caracteres.',
        ],
        'descricao' => [
            'permit_empty' => 'O campo descricao é opcional.',
            'string' => 'O campo descricao deve ser uma string.',
        ],
        'nota_minima' => [
            'required' => 'O campo nota_minima é obrigatório.',
            'decimal' => 'O campo nota_minima deve ser um número decimal.',
            'greater_than_equal_to' => 'O campo nota_minima deve ser maior ou igual a 0.',
        ],
        'tentativas_max' => [
            'required' => 'O campo tentativas_max é obrigatório.',
            'integer' => 'O campo tentativas_max deve ser um número inteiro.',
            'greater_than_equal_to' => 'O campo tentativas_max deve ser maior ou igual a 1.',
        ],
        'tipo' => [
            'required' => 'O campo tipo é obrigatório.',
            'in_list' => 'O campo tipo deve ser "quiz" ou "prova".',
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
