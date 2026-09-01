<?php

namespace App\Models;

use CodeIgniter\Model;

class RespostaUsuarioModel extends Model
{
    protected $table            = 'respostas_usuarios';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'usuario_id',
        'questao_id',
        'inscricao_id',
        'tentativa_avaliacao_id',
        'resposta_texto',
        'alternativa_id',
        'correta',
        'data_hora_resposta',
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
        'usuario_id' => 'required|integer',
        'questao_id' => 'required|integer',
        'inscricao_id' => 'required|integer',
        'resposta_texto' => 'required|string',
        'alternativa_id' => 'permit_empty|integer',
        'correta' => 'boolean',
        'data_hora_resposta' => 'permit_empty|valid_date',
    ];
    protected $validationMessages   = [
        'usuario_id' => [
            'required' => 'O campo usuario_id é obrigatório.',
            'integer' => 'O campo usuario_id deve ser um número inteiro.',
        ],
        'questao_id' => [
            'required' => 'O campo questao_id é obrigatório.',
            'integer' => 'O campo questao_id deve ser um número inteiro.',
        ],
        'inscricao_id' => [
            'required' => 'O campo inscricao_id é obrigatório.',
            'integer' => 'O campo inscricao_id deve ser um número inteiro.',
        ],
        'resposta_texto' => [
            'required' => 'O campo resposta_texto é obrigatório.',
            'string' => 'O campo resposta_texto deve ser uma string.',
        ],
        'alternativa_id' => [
            'integer' => 'O campo alternativa_id deve ser um número inteiro.',
        ],
        'correta' => [
            'boolean' => 'O campo correta deve ser verdadeiro ou falso.',
        ],
        'data_hora_resposta' => [
            'valid_date' => 'O campo data_hora_resposta deve ser uma data válida.',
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
