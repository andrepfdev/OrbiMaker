<?php

namespace App\Models;

use App\Libraries\HashGenerator;
use CodeIgniter\Model;

class AuditLogModel extends Model
{
    protected $table      = 'audit_logs';
    protected $primaryKey = 'id';

    protected $allowedFields = [
        'usuario_id',
        'acao',
        'entidade',
        'entidade_id',
        'dados_antes',
        'dados_depois',
        'ip',
        'user_agent',
        'created_at',
        'hash',
    ];

    protected $useTimestamps  = false;
    protected $useSoftDeletes = false;

    protected $allowCallbacks = true;
    protected $beforeInsert = ['generateHash'];

    protected function generateHash(array $data): array
    {
        if (!isset($data['data']['hash'])) {
            $data['data']['hash'] = HashGenerator::generate();
        }

        return $data;
    }
}
