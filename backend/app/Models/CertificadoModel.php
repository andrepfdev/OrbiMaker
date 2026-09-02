<?php

namespace App\Models;

use App\Libraries\HashGenerator;
use CodeIgniter\Model;

class CertificadoModel extends Model
{
    protected $table            = 'certificados';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'hash',
        'tipo',
        'inscricao_evento_id',
        'inscricao_id',
        'usuario_id',
        'evento_id',
        'jornada_id',
        'codigo_certificado',
        'carga_horaria',
        'data_emissao',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected array $casts        = [];
    protected array $castHandlers = [];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules = [
        'tipo'                => 'required|in_list[evento,jornada]',
        'inscricao_evento_id' => 'permit_empty|integer',
        'inscricao_id'        => 'permit_empty|integer',
        'usuario_id'          => 'required|integer',
        'evento_id'           => 'permit_empty|integer',
        'jornada_id'           => 'permit_empty|integer',
        'codigo_certificado'  => 'required|string|max_length[64]',
        'carga_horaria'       => 'permit_empty|integer|greater_than_equal_to[0]',
        'data_emissao'        => 'permit_empty|valid_date',
    ];
    protected $validationMessages = [
        'tipo' => [
            'required'  => 'O tipo do certificado é obrigatório.',
            'in_list'   => 'O tipo deve ser evento ou jornada.',
        ],
        'usuario_id' => [
            'required' => 'O campo usuario_id é obrigatório.',
            'integer'  => 'O campo usuario_id deve ser um número inteiro.',
        ],
        'codigo_certificado' => [
            'required'   => 'O campo codigo_certificado é obrigatório.',
            'max_length' => 'O código não pode exceder 64 caracteres.',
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
        if (empty($data['data']['hash'])) {
            $data['data']['hash'] = HashGenerator::generate();
        }

        return $data;
    }
}
