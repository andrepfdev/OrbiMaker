<?php

namespace App\Models;

use CodeIgniter\Model;

class ProgressoMissaoModel extends Model
{
    protected $table            = 'progresso_missoes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'inscricao_id',
        'missao_id',
        'concluido',
        'data_conclusao',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected array $casts = [];
    protected array $castHandlers = [];

    // Dates
    protected $useTimestamps = false;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules      = [
        'inscricao_id' => 'required|integer',
        'missao_id' => 'required|integer',
        'concluido' => 'boolean',
        'data_conclusao' => 'permit_empty|valid_date',
    ];
    protected $validationMessages   = [
        'inscricao_id' => [
            'required' => 'O campo inscrição é obrigatório.',
            'integer' => 'O campo inscrição deve ser um número inteiro.',
        ],
        'missao_id' => [
            'required' => 'O campa missão é obrigatório.',
            'integer' => 'O campa missão deve ser um número inteiro.',
        ],
        'concluido' => [
            'boolean' => 'O campo concluído deve ser verdadeiro ou falso.',
        ],
        'data_conclusao' => [
            'valid_date' => 'O campo data de conclusão deve ser uma data válida.',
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
