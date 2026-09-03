<?php

namespace App\Models;

use App\Libraries\HashGenerator;
use CodeIgniter\Model;

class EscolaModel extends Model
{
    protected $table            = 'escolas';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'nome',
        'municipio_id',
        'escola_code',
        'inep_code',
        'tipo_id',
        'etapa_ensino_id',
        'total_estudantes',
        'status',
        'endereco',
        'regiao',
        'telefone',
        'gestor',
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
        'id'   => 'permit_empty|integer', // Usado para validação em updates, onde o ID é necessário para verificar unicidade
        'nome' => 'required|string|max_length[255]|is_unique_active[escolas,nome,id,{id}]',
        'escola_code' => 'permit_empty|string|max_length[50]|is_unique_active[escolas,escola_code,id,{id}]',
        'inep_code' => 'permit_empty|string|max_length[50]|is_unique_active[escolas,inep_code,id,{id}]',
        'tipo_id' => 'permit_empty|integer|greater_than[0]',
        'etapa_ensino_id' => 'permit_empty|integer|greater_than[0]',
        'total_estudantes' => 'required|integer|greater_than_equal_to[0]',
        'status' => 'required|in_list[active,inactive]',
        'endereco' => 'permit_empty|string',
        'regiao' => 'permit_empty|string|max_length[100]',
        'telefone' => 'permit_empty|string|max_length[20]',
        'gestor' => 'permit_empty|string|max_length[255]',
    ];
    protected $validationMessages   = [
        'nome' => [
            'required'   => 'O nome da escola é obrigatório.',
            'string'     => 'O nome da escola deve ser uma string.',
            'max_length' => 'O nome da escola não pode exceder 255 caracteres.',
            'is_unique_active' => 'Já existe uma escola cadastrada com este nome.',
        ],
        'escola_code' => [
            'required' => 'O código da escola é obrigatório.',
            'string'   => 'O código da escola deve ser uma string.',
            'max_length' => 'O código da escola não pode exceder 50 caracteres.',
            'is_unique_active' => 'O código da escola já existe. Por favor, escolha outro código.',
        ],
        'inep_code' => [
            'required' => 'O código INEP é obrigatório.',
            'string'   => 'O código INEP deve ser uma string.',
            'max_length' => 'O código INEP não pode exceder 50 caracteres.',
            'is_unique_active' => 'O código INEP já existe. Por favor, escolha outro código.',
        ],
        'tipo_id' => [
            'integer'      => 'O tipo de escola deve ser um ID numérico válido.',
            'greater_than' => 'Selecione um tipo de escola válido.',
        ],
        'etapa_ensino_id' => [
            'integer'      => 'A etapa de ensino deve ser um ID numérico válido.',
            'greater_than' => 'Selecione uma etapa de ensino válida.',
        ],
        'total_estudantes' => [
            'required' => 'O total de estudantes é obrigatório.',
            'integer'  => 'O total de estudantes deve ser um número inteiro.',
            'greater_than_equal_to' => 'O total de estudantes deve ser maior ou igual a 0.',
        ],
        'status' => [
            'required' => 'O status da escola é obrigatório.',
            'in_list'  => 'O status da escola deve ser "active" ou "inactive".',
        ],
        // Mensagens para os campos opcionais
        'endereco' => [
            'string' => 'O endereço deve ser uma string.',    
        ],
        'regiao' => [
            'string'   => 'A região deve ser uma string.',
            'max_length' => 'A região não pode exceder 100 caracteres.',
        ],
        'telefone' => [
            'string'   => 'O telefone deve ser uma string.',
            'max_length' => 'O telefone não pode exceder 20 caracteres.',
        ],
        'gestor' => [
            'string'   => 'O gestor deve ser uma string.',
            'max_length' => 'O gestor não pode exceder 255 caracteres.',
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
