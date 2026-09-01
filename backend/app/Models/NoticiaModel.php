<?php

namespace App\Models;

use App\Libraries\HashGenerator;
use CodeIgniter\Model;

class NoticiaModel extends Model
{
    protected $table            = 'noticias';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'tipo',
        'titulo',
        'descricao',
        'corpo',
        'capa_url',
        'publicada',
        'destaque',
        'data_publicacao',
        'criado_por',
        'hash',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected array $casts = [
        'id'        => 'integer',
        'criado_por' => 'integer',
        'publicada' => 'boolean',
        'destaque'  => 'boolean',
    ];
    protected array $castHandlers = [];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules = [
        'tipo'            => 'required|in_list[Evento,Material novo,Webinar gravado,Aviso,Resultado]',
        'titulo'          => 'required|string|max_length[255]',
        'descricao'       => 'permit_empty|string',
        'corpo'           => 'permit_empty|string',
        'capa_url'        => 'permit_empty|string|max_length[255]',
        'publicada'       => 'permit_empty|integer|in_list[0,1]',
        'destaque'        => 'permit_empty|integer|in_list[0,1]',
        'data_publicacao' => 'permit_empty|valid_date',
        'criado_por'      => 'required|integer',
    ];
    protected $validationMessages = [
        'tipo' => [
            'required' => 'O tipo da notícia é obrigatório.',
            'in_list'  => 'O tipo deve ser: Evento, Material novo, Webinar gravado, Aviso ou Resultado.',
        ],
        'titulo' => [
            'required'   => 'O título da notícia é obrigatório.',
            'max_length' => 'O título não pode exceder 255 caracteres.',
        ],
        'data_publicacao' => [
            'valid_date' => 'A data de publicação deve ser uma data válida.',
        ],
        'criado_por' => [
            'required' => 'O campo criado_por é obrigatório.',
            'integer'  => 'O campo criado_por deve ser um número inteiro.',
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
