<?php

namespace App\Models;

use App\Libraries\HashGenerator;
use CodeIgniter\Model;

class QuestaoModel extends Model
{
    protected $table            = 'questoes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'avaliacao_id',
        'enunciado',
        'tipo',
        'ordem_exibicao',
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
        'avaliacao_id' => 'required|integer',
        'enunciado' => 'required|string',
        'tipo' => 'required|in_list[multipla_escolha,verdadeiro_falso]',
        'ordem_exibicao' => 'required|integer|greater_than_equal_to[0]',
    ];
    protected $validationMessages   = [
        'avaliacao_id' => [
            'required' => 'O campo avaliacao_id é obrigatório.',
            'integer' => 'O campo avaliacao_id deve ser um número inteiro.',
        ],
        'enunciado' => [
            'required' => 'O campo enunciado é obrigatório.',
            'string' => 'O campo enunciado deve ser uma string.',
        ],
        'tipo' => [
            'required' => 'O campo tipo é obrigatório.',
            'in_list' => 'O campo tipo deve ser "multipla_escolha" ou "verdadeiro_falso".',
        ],
        'ordem_exibicao' => [
            'required' => 'O campo ordem_exibicao é obrigatório.',
            'integer' => 'O campo ordem_exibicao deve ser um número inteiro.',
            'greater_than_equal_to' => 'O campo ordem_exibicao deve ser maior ou igual a 0.',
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
