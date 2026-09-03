<?php

namespace App\Models;

use App\Libraries\HashGenerator;
use CodeIgniter\Model;

class MunicipioModel extends Model
{
    protected $table            = 'municipios';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = ['nome', 'uf', 'secretaria', 'status', 'hash'];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    protected $validationRules = [
        'nome'       => 'required|string|max_length[160]',
        'uf'         => 'required|string|exact_length[2]',
        'secretaria' => 'permit_empty|string|max_length[200]',
        'status'     => 'permit_empty|in_list[active,inactive]',
    ];
    protected $validationMessages = [
        'nome' => ['required' => 'O nome do município é obrigatório.'],
        'uf'   => ['required' => 'A UF é obrigatória.', 'exact_length' => 'A UF deve ter 2 letras.'],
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
        if (isset($data['data']['uf'])) {
            $data['data']['uf'] = strtoupper($data['data']['uf']);
        }

        return $data;
    }
}
