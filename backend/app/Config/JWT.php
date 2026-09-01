<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class JWT extends BaseConfig
{
    public string $secret = '';

    public int $ttl = 3600;

    public function __construct()
    {
        parent::__construct();
        $this->secret = env('JWT_SECRET', '');
    }
}
