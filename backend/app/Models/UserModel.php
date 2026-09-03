<?php

namespace App\Models;

use App\Libraries\HashGenerator;
use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $allowedFields    = ['name', 'email', 'matricula', 'whatsapp', 'password', 'school_id', 'municipio_id', 'ano_escolar', 'status', 'avatar', 'avatar_preset', 'xp', 'last_login', 'recovery_token', 'recovery_token_expires_at', 'hash'];

    /**
     * Faixas de XP → nível do Maker (só exibição). Nomes de `ideia_central.md`.
     * @var array<int, array{min:int, nome:string}>
     */
    public const NIVEIS = [
        ['min' => 0,    'nome' => 'Recruta'],
        ['min' => 100,  'nome' => 'Explorador'],
        ['min' => 300,  'nome' => 'Construtor'],
        ['min' => 700,  'nome' => 'Engenheiro'],
        ['min' => 1500, 'nome' => 'Arquiteto'],
        ['min' => 3000, 'nome' => 'Mestre Maker'],
    ];

    public static function nivelPorXp(int $xp): string
    {
        $nome = self::NIVEIS[0]['nome'];
        foreach (self::NIVEIS as $faixa) {
            if ($xp >= $faixa['min']) {
                $nome = $faixa['nome'];
            }
        }
        return $nome;
    }

    /**
     * Soma XP ao usuário (atômico). Retorna o total após a soma, ou null se o usuário não existe.
     */
    public function addXp(int $userId, int $delta): ?int
    {
        if ($delta === 0) {
            $row = $this->select('xp')->find($userId);
            return $row ? (int) $row['xp'] : null;
        }

        $this->db->table('users')
            ->where('id', $userId)
            ->set('xp', "xp + {$delta}", false)
            ->set('updated_at', date('Y-m-d H:i:s'))
            ->update();

        $row = $this->db->table('users')->select('xp')->where('id', $userId)->get()->getRowArray();
        return $row ? (int) $row['xp'] : null;
    }

    protected bool $allowEmptyInserts = false;

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // Validation
    protected $validationRules = [
        'id'        => 'permit_empty|integer',
        'name'      => 'required|string|max_length[80]',
        'email'     => 'required|valid_email|is_unique[users.email,id,{id}]|max_length[255]',
        'matricula' => 'permit_empty|integer|max_length[20]',
        'whatsapp'  => 'permit_empty|max_length[20]',
        'password'  => 'required|string|min_length[8]',
        'school_id' => 'permit_empty|integer|is_not_unique[escolas.id]',
        'municipio_id' => 'permit_empty|integer|is_not_unique[municipios.id]',
        'ano_escolar' => 'permit_empty|string|max_length[20]',
        'status'    => 'required|in_list[active,inactive]',
        'avatar'    => 'permit_empty|valid_url|max_length[255]',
        'avatar_preset' => 'permit_empty|in_list[menina_acenando,menino_arduino,professor_bracos_cruzados,professora_tablet]',
        'last_login' => 'permit_empty|valid_date',
        'recovery_token' => 'permit_empty|string|exact_length[6]',
    ];

    protected $validationMessages = [
        'email' => [
            'required' => 'O e-mail é obrigatório.',
            'valid_email' => 'O e-mail fornecido não é válido.',
            'is_unique' => 'Este e-mail já está em uso.',
            'max_length' => 'O e-mail não pode exceder 100 caracteres.',
        ],
        'name' => [
            'required' => 'O nome é obrigatório.',
            'max_length' => 'O nome não pode exceder 80 caracteres.',
        ],
        'matricula' => [
            'integer' => 'A matrícula deve conter apenas números.',
            'max_length' => 'A matrícula não pode exceder 20 caracteres.',
        ],
        'password' => [
            'min_length' => 'A senha deve ter no mínimo 8 caracteres.',
        ],
        'school_id' => [
            'is_not_unique' => 'A escola selecionada não existe.',
        ],
        'recovery_token' => [
            'exact_length' => 'O token de recuperação deve ter exatamente 6 dígitos.',
        ],
    ];

    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = ['hashPassword', 'generateHash'];
    protected $beforeUpdate   = ['hashPassword'];

    public function getRole(int $userId): string
    {
        $row = $this->db->table('roles_users ru')
            ->select('r.name')
            ->join('roles r', 'r.id = ru.role_id')
            ->where('ru.user_id', $userId)
            ->where('ru.status', 'active')
            ->get()->getRowArray();

        return $row['name'] ?? 'professor';
    }

    public function countActiveAdmins(): int
    {
        $rolesUsers = $this->db->prefixTable('roles_users');
        $roles      = $this->db->prefixTable('roles');
        $users      = $this->db->prefixTable('users');

        $row = $this->db->query(
            "SELECT COUNT(*) AS total
             FROM {$rolesUsers}
             JOIN {$roles} ON {$roles}.id = {$rolesUsers}.role_id
             JOIN {$users} ON {$users}.id = {$rolesUsers}.user_id
             WHERE {$roles}.name = ?
               AND {$rolesUsers}.status = 'active'
               AND {$users}.status = 'active'
               AND {$users}.deleted_at IS NULL",
            ['admin']
        )->getRowArray();

        return (int) ($row['total'] ?? 0);
    }

    protected function hashPassword(array $data): array
    {
        if (isset($data['data']['password'])) {
            $data['data']['password'] = password_hash($data['data']['password'], PASSWORD_DEFAULT);
        }

        return $data;
    }

    protected function generateHash(array $data): array
    {
        if (!isset($data['data']['hash'])) {
            $data['data']['hash'] = HashGenerator::generate();
        }

        return $data;
    }
}
