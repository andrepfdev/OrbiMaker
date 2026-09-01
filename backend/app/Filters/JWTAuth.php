<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;
use Config\JWT as JWTConfig;

class JWTAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $authHeader = $request->getHeaderLine('Authorization');

        if (! $authHeader || ! str_starts_with($authHeader, 'Bearer ')) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON(['error' => 'Token ausente.']);
        }

        $token = substr($authHeader, 7);

        try {
            $config  = new JWTConfig();
            $decoded = JWT::decode($token, new Key($config->secret, 'HS256'));

            $request->user = $decoded;
        } catch (ExpiredException) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON(['error' => 'Token expirado.']);
        } catch (\Exception) {
            return service('response')
                ->setStatusCode(401)
                ->setJSON(['error' => 'Token inválido.']);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
