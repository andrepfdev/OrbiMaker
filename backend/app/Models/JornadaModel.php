<?php

namespace App\Models;

use App\Libraries\HashGenerator;
use CodeIgniter\Model;

class JornadaModel extends Model
{
    protected $table = 'jornadas';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'titulo', 'descricao', 'area_conhecimento_id', 'etapa_ensino_id', 'criado_por',
        'slug', 'area_color', 'publicada', 'restrita', 'duracao', 'capa_url', 'hash',
        'regiao', 'nivel',
    ];

    protected bool $allowEmptyInserts = false;

    protected $allowCallbacks = true;
    protected $beforeInsert = ['generateHash'];

    protected function generateHash(array $data): array
    {
        if (!isset($data['data']['hash'])) {
            $data['data']['hash'] = HashGenerator::generate();
        }

        return $data;
    }

    protected $validationRules = [
        'titulo' => 'required|string|max_length[255]',
        'descricao' => 'permit_empty|string',
        'area_conhecimento_id' => 'required|integer',
        'etapa_ensino_id' => 'required|integer',
    ];

    protected $validationMessages = [
        'titulo' => [
            'required' => 'O campo título é obrigatório.',
            'string' => 'O campo título deve ser uma string.',
            'max_length' => 'O campo título não pode exceder 255 caracteres.',
        ],
        'descricao' => [
            'string' => 'O campo descrição deve ser uma string.',
        ],
        'area_conhecimento_id' => [        
            'required' => 'O campo área de conhecimento é obrigatório.',
            'integer' => 'O campo área de conhecimento deve ser um número inteiro.',
        ],
        'etapa_ensino_id' => [
            'required' => 'O campo etapa de ensino é obrigatório.',
            'integer' => 'O campo etapa de ensino deve ser um número inteiro.',
        ],
    ];


    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    // Relationships
    public function areaConhecimento()
    {
        return $this->belongsTo(AreaConhecimentoModel::class, 'area_conhecimento_id', 'id');
    }

    public function etapaEnsino()
    {
        return $this->belongsTo(EtapaEnsinoModel::class, 'etapa_ensino_id', 'id');
    }
}
