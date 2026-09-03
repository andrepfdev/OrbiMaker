<?php

namespace App\Models;

use App\Libraries\HashGenerator;
use CodeIgniter\Model;

class NotificacaoModel extends Model
{
    protected $table            = 'notificacoes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'usuario_id',
        'tipo',
        'titulo',
        'mensagem',
        'link',
        'hash',
        'lida',
        'lida_em',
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
        'tipo' => 'required|in_list[info,alerta,certidicado,evento,comentario]',
        'titulo' => 'required|string|max_length[255]',
        'mensagem' => 'required|string',
        'link' => 'permit_empty|max_length[255]',
        'lida' => 'permit_empty|in_list[0,1]',
        'lida_em' => 'permit_empty|valid_date',
    ];
    protected $validationMessages   = [
        'usuario_id' => [
            'required' => 'O campo usuario_id é obrigatório.',
            'integer' => 'O campo usuario_id deve ser um número inteiro.',
        ],
        'tipo' => [
            'required' => 'O campo tipo é obrigatório.',
            'in_list' => 'Tipo de notificação inválido.',
        ],
        'titulo' => [
            'required' => 'O campo titulo é obrigatório.',
            'string' => 'O campo titulo deve ser uma string.',
        ],
        'mensagem' => [
            'required' => 'O campo mensagem é obrigatório.',
            'string' => 'O campo mensagem deve ser uma string.',
        ],
        'lida' => [
            'boolean' => 'O campo lida deve ser verdadeiro ou falso.',
        ],
        'lida_em' => [
            'valid_date' => 'O campo lida_em deve ser uma data válida.',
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

    /**
     * Gera o hash público. Só dispara em insert() single — o fan-out de
     * comentários usa insertBatch(), que NÃO chama beforeInsert, e precisa
     * montar o hash de cada linha na mão.
     */
    protected function generateHash(array $data): array
    {
        if (empty($data['data']['hash'])) {
            $data['data']['hash'] = HashGenerator::generateUnique(
                fn ($h) => $this->where('hash', $h)->withDeleted()->first() !== null
            );
        }

        return $data;
    }
}
