<?php

namespace App\Models;

use App\Libraries\HashGenerator;
use CodeIgniter\Model;

class MaterialModel extends Model
{
    protected $table            = 'materiais';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'missao_id',
        'titulo',
        'descricao',
        'tipo',
        'url',
        'ordem_exibicao',
        'conteudo_html',
        'duracao',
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
        'tipo' => 'required|in_list[video,texto,arquivo]',
        'url' => 'permit_empty|string',
        'ordem_exibicao' => 'required|integer',
    ];
    protected $validationMessages   = [
        'missao_id' => [
            'required' => 'O campa missão é obrigatório.',
            'integer' => 'O campa missão deve ser um número inteiro.',
        ],
        'titulo' => [
            'required' => 'O campo título é obrigatório.',
            'string' => 'O campo título deve ser uma string.',
            'max_length' => 'O campo título não pode exceder 255 caracteres.',
        ],
        'descricao' => [
            'string' => 'O campo descrição deve ser uma string.',
        ],
        'tipo' => [
            'required' => 'O campo tipo é obrigatório.',
            'in_list' => 'O campo tipo deve ser um dos seguintes: video, texto, arquivo.',
        ],
        'url' => [
            'required' => 'O campo URL é obrigatório.',
            'string' => 'O campo URL deve ser uma string.',
        ],
        'ordem_exibicao' => [
            'required' => 'O campo ordem de exibição é obrigatório.',
            'integer' => 'O campo ordem de exibição deve ser um número inteiro.',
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
