<?php

namespace App\Models;

use App\Libraries\HashGenerator;
use CodeIgniter\Model;

class TentativaAvaliacaoModel extends Model
{
    protected $table            = 'tentativas_avaliacoes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'hash',
        'inscricao_id',
        'avaliacao_id',
        'tentativa_numero',
        'nota_obtida',
        'aprovado',
        'data_inicio',
        'data_fim',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'inscricao_id'     => 'required|integer',
        'avaliacao_id'     => 'required|integer',
        'tentativa_numero' => 'required|integer|greater_than_equal_to[1]',
        'data_inicio'      => 'required',
    ];

    protected $validationMessages = [
        'inscricao_id'     => ['required' => 'O campo inscricao_id é obrigatório.'],
        'avaliacao_id'     => ['required' => 'O campo avaliacao_id é obrigatório.'],
        'tentativa_numero' => ['required' => 'O campo tentativa_numero é obrigatório.'],
        'data_inicio'      => ['required' => 'O campo data_inicio é obrigatório.'],
    ];

    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    protected $allowCallbacks = true;
    protected $beforeInsert   = ['generateHash'];

    protected function generateHash(array $data): array
    {
        if (empty($data['data']['hash'])) {
            $data['data']['hash'] = HashGenerator::generate();
        }

        return $data;
    }
}
