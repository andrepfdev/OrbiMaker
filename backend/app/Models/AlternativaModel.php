<?php

namespace App\Models;

use App\Libraries\HashGenerator;
use CodeIgniter\Model;

class AlternativaModel extends Model
{
    protected $table            = 'alternativas';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'questao_id',
        'texto',
        'correta',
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
        'questao_id' => 'required|integer',
        'texto' => 'required|string',
        'correta' => 'required|in_list[0,1]',
        'ordem_exibicao' => 'required|integer|greater_than_equal_to[0]',
    ];
    protected $validationMessages   = [
        'questao_id' => [
            'required' => 'O campo questao_id é obrigatório.',
            'integer' => 'O campo questao_id deve ser um número inteiro.',
        ],
        'texto' => [
            'required' => 'O campo texto é obrigatório.',
            'string' => 'O campo texto deve ser uma string.',
        ],
        'correta' => [
            'required' => 'O campo correta é obrigatório.',
            'in_list' => 'O campo correta deve ser 0 ou 1.',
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
