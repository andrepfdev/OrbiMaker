<?php

namespace App\Models;

use App\Libraries\HashGenerator;
use CodeIgniter\Model;

class EventoModel extends Model
{
    protected $table            = 'eventos';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'titulo',
        'capa_url',
        'descricao',
        'local',
        'modalidade',
        'data_inicio',
        'data_fim',
        'vagas',
        'carga_horaria',
        'status',
        'criado_por',
        'certificado',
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
    protected $validationRules = [
        'titulo'        => 'required|string|max_length[255]',
        'capa_url'      => 'permit_empty|string|max_length[255]',
        'descricao'     => 'permit_empty|string',
        'local'         => 'permit_empty|string|max_length[255]',
        'modalidade'    => 'permit_empty|in_list[presencial,online,hibrido]',
        'data_inicio'   => 'permit_empty|valid_date',
        'data_fim'      => 'permit_empty|valid_date',
        'vagas'         => 'permit_empty|integer|greater_than_equal_to[0]',
        'carga_horaria' => 'permit_empty|integer|greater_than_equal_to[1]',
        'status'        => 'permit_empty|in_list[rascunho,publicado]',
        'criado_por'    => 'required|integer',
        'certificado'   => 'permit_empty|integer|in_list[0,1]',
    ];
    protected $validationMessages = [
        'titulo' => [
            'required'   => 'O título do evento é obrigatório.',
            'max_length' => 'O título do evento não pode exceder 255 caracteres.',
        ],
        'local' => [
            'max_length' => 'O campo local não pode exceder 255 caracteres.',
        ],
        'modalidade' => [
            'in_list' => 'A modalidade deve ser presencial, online ou hibrido.',
        ],
        'data_inicio' => [
            'valid_date' => 'A data de início deve ser uma data válida.',
        ],
        'data_fim' => [
            'valid_date' => 'A data de fim deve ser uma data válida.',
        ],
        'vagas' => [
            'integer'              => 'O número de vagas deve ser um número inteiro.',
            'greater_than_equal_to' => 'O número de vagas deve ser maior ou igual a 0.',
        ],
        'carga_horaria' => [
            'integer'              => 'A carga horária deve ser um número inteiro.',
            'greater_than_equal_to' => 'A carga horária deve ser de pelo menos 1 hora.',
        ],
        'status' => [
            'in_list' => 'O status deve ser rascunho ou publicado.',
        ],
        'criado_por' => [
            'required' => 'O campo criado_por é obrigatório.',
            'integer'  => 'O campo criado_por deve ser um número inteiro.',
        ],
        'certificado' => [
            'in_list' => 'O campo certificado deve ser 0 ou 1.',
        ],
    ];
    protected $skipValidation       = false;
    protected $cleanValidationRules = false;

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
