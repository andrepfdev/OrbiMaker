<?php

namespace App\Models;

use CodeIgniter\Model;

class BnccHabilidadeModel extends Model
{
    protected $table            = 'bncc_habilidades';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['codigo', 'nivel', 'ano', 'etapa', 'eixo', 'tema', 'texto'];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
}
