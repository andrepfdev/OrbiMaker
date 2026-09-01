<?php

namespace App\Models;

use CodeIgniter\Model;

class PerfilFormadorModel extends Model
{
    protected $table         = 'perfil_formadores';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['user_id', 'formacao', 'instituicao', 'bio', 'especialidades'];
}
