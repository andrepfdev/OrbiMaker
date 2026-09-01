<?php

namespace App\Models;

use App\Libraries\HashGenerator;
use CodeIgniter\Model;

class BannerModel extends Model
{
    protected $table      = 'banners';
    protected $primaryKey = 'id';

    protected $allowedFields = [
        'badge',
        'titulo_linha1',
        'titulo_destaque',
        'titulo_linha3',
        'descricao',
        'imagem',
        'gradient_overlay',
        'ctas',
        'ordem',
        'ativo',
        'hash',
    ];

    protected $useTimestamps  = true;
    protected $useSoftDeletes = true;

    protected $allowCallbacks = true;
    protected $beforeInsert = ['generateHash'];

    protected function generateHash(array $data): array
    {
        if (!isset($data['data']['hash'])) {
            $data['data']['hash'] = HashGenerator::generate();
        }

        return $data;
    }

    protected array $casts = [
        'ctas'  => '?json-array',
        'ativo' => 'boolean',
    ];

    /**
     * Retorna apenas os banners ativos, ordenados pela coluna `ordem`.
     */
    public function ativos(): array
    {
        return $this->where('ativo', true)
                    ->orderBy('ordem', 'ASC')
                    ->findAll();
    }
}
