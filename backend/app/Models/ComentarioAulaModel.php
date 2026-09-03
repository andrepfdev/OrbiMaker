<?php

namespace App\Models;

use App\Libraries\HashGenerator;
use CodeIgniter\Model;

/**
 * Comentário de aluno numa aula (`materiais`) e as respostas da equipe.
 * `parent_id` nulo = comentário de topo; preenchido = resposta.
 */
class ComentarioAulaModel extends Model
{
    protected $table            = 'comentarios_aulas';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'aula_id',
        'usuario_id',
        'parent_id',
        'papel_autor',
        'corpo',
        'editado_em',
        'hash',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    protected $validationRules = [
        'aula_id'     => 'required|is_natural_no_zero',
        'usuario_id'  => 'required|is_natural_no_zero',
        'parent_id'   => 'permit_empty|is_natural_no_zero',
        'papel_autor' => 'required|in_list[aluno,professor,formador,admin]',
        'corpo'       => 'required|string|min_length[2]|max_length[5000]',
    ];
    protected $validationMessages = [
        'corpo' => [
            'required'   => 'Escreva algo antes de enviar.',
            'min_length' => 'O comentário é muito curto.',
            'max_length' => 'O comentário pode ter no máximo 5000 caracteres.',
        ],
    ];

    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    protected $allowCallbacks = true;
    protected $beforeInsert   = ['generateHash'];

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
