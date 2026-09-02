<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\BnccHabilidadeModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * GET /api/bncc — lista de referência das habilidades da BNCC Computação
 * (EI, EF, EM). Pública; usada no seletor de habilidades das missões.
 * Opcional: ?nivel=fundamental|infantil|medio para filtrar.
 */
class BnccController extends BaseController
{
    public function index(): ResponseInterface
    {
        $model = new BnccHabilidadeModel();
        $builder = $model->select('codigo, nivel, ano, etapa, eixo, tema, texto')->orderBy('codigo', 'ASC');

        $nivel = $this->request->getGet('nivel');
        if (is_string($nivel) && $nivel !== '') {
            $builder->where('nivel', $nivel);
        }

        return $this->response->setJSON($builder->findAll());
    }
}
