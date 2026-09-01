<?php

namespace App\Models;

use CodeIgniter\Model;

class FeedbackModel extends Model
{
    protected $table      = 'feedback';
    protected $primaryKey = 'id';

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';

    protected $allowedFields = [
        'mensagem',
        'nome',
        'email',
        'tipo',
        'aceite_lgpd',
        'finalidade',
        'ip_hash',
    ];

    protected $validationRules = [
        'mensagem'    => 'required|min_length[10]|max_length[1000]',
        'tipo'        => 'required|in_list[sugestao,elogio,critica,outro]',
        'aceite_lgpd' => 'required|in_list[1]',
        'nome'        => 'permit_empty|max_length[150]',
        'email'       => 'permit_empty|valid_email|max_length[200]',
    ];

    protected $validationMessages = [
        'mensagem' => [
            'required'   => 'A mensagem é obrigatória.',
            'min_length' => 'A mensagem deve ter pelo menos 10 caracteres.',
            'max_length' => 'A mensagem não pode ultrapassar 1000 caracteres.',
        ],
        'tipo' => [
            'required' => 'O tipo de feedback é obrigatório.',
            'in_list'  => 'Tipo inválido.',
        ],
        'aceite_lgpd' => [
            'required' => 'É necessário aceitar os termos de uso dos dados (LGPD).',
            'in_list'  => 'É necessário aceitar os termos de uso dos dados (LGPD).',
        ],
        'email' => [
            'valid_email' => 'Informe um e-mail válido.',
            'max_length'  => 'E-mail muito longo.',
        ],
        'nome' => [
            'max_length' => 'Nome muito longo.',
        ],
    ];
}
