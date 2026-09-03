<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\JWT as JWTConfig;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * Gate por papel. Use depois de `jwtauth`:
 *
 *   $routes->group('api/admin', ['filter' => ['jwtauth', 'role:admin']], ...)
 *   $routes->post('jornadas', [...], ['filter' => 'role:formador']);
 *   $routes->get('gestor/resumo', [...], ['filter' => 'role:gestor']);
 *
 * Aceita uma lista separada por vírgula: `role:professor,aluno`.
 */
class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $permitidos = array_filter(array_map('trim', (array) $arguments));
        if (!$permitidos) {
            return; // nenhum papel exigido
        }

        $role = $this->papelDoRequest($request);
        if ($role === null || !in_array($role, $permitidos, true)) {
            return service('response')
                ->setStatusCode(403)
                ->setJSON(['error' => 'Acesso negado para o seu perfil.']);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    private function papelDoRequest(RequestInterface $request): ?string
    {
        // jwtauth já pode ter decodificado
        if (isset($request->user) && is_object($request->user) && isset($request->user->role)) {
            return (string) $request->user->role;
        }

        $authHeader = $request->getHeaderLine('Authorization');
        if (!$authHeader || !str_starts_with($authHeader, 'Bearer ')) {
            return null;
        }
        try {
            $config  = new JWTConfig();
            $decoded = JWT::decode(substr($authHeader, 7), new Key($config->secret, 'HS256'));
            return isset($decoded->role) ? (string) $decoded->role : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
