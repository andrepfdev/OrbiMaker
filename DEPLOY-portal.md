# Guia de Deploy — Orbi Maker

> Documento com todas as necessidades, configurações e verificações antes de colocar o sistema em produção.

---

## 1. Pré-requisitos do Servidor

| Requisito | Versão Mínima | Observação |
|-----------|---------------|------------|
| PHP | 8.2+ | Com extensões: `intl`, `mbstring`, `mysqlnd`, `gd`, `curl`, `json`, `xml` |
| MySQL / MariaDB | 8.0 / 10.5+ | Charset `utf8mb4`, collation `utf8mb4_general_ci` |
| Node.js | 20.19+ ou 22.12+ | Para build do frontend |
| Nginx | 1.24+ | Reverse proxy + HTTPS |
| Composer | 2.5+ | Gerenciamento de dependências PHP |

---

## 2. Configurações Obrigatórias (`.env`)

### 2.1 Ambiente

```env
CI_ENVIRONMENT = production
```

> **NUNCA** usar `development` em produção. Isso expõe o Debug Toolbar, stack traces e desabilita proteções CSRF.

### 2.2 Banco de Dados

```env
database.default.hostname = 127.0.0.1
database.default.database = orbimaker
database.default.username = <USUARIO_REAL>
database.default.password = <SENHA_FORTE>
database.default.DBDriver = MySQLi
database.default.port = 3306
```

### 2.3 JWT Secret

```env
JWT_SECRET=<GERAR_COM: openssl rand -hex 32>
```

> Gere um novo secret **a cada deploy**. O valor atual do `.env` de desenvolvimento **não deve** ser reutilizado.

### 2.4 Email (Brevo)

```env
BREVO_API_KEY=<SUA_CHAVE_API_BREVO>
BREVO_FROM_EMAIL=noreply@orbimaker.com.br
BREVO_FROM_NAME="Orbi Maker"
APP_URL=https://orbimaker.com.br
FRONTEND_URL=https://orbimaker.com.br
```

### 2.5 CORS (produção)

```env
CORS_ALLOWED_ORIGINS=
```

> Em produção, frontend e API rodam no **mesmo domínio** via nginx. Deixe vazio para que nenhum header CORS seja adicionado.

### 2.6 Encryption Key (se usar)

```env
encryption.key=<GERAR_COM: php spark key:generate>
```

### 2.7 WhatsApp API (opcional)

```env
# Configurado via Dashboard → Configurações do sistema
# Não precisa definir aqui
```

---

## 3. Configurações do CodeIgniter

### 3.1 `app/Config/App.php`

| Configuração | Valor Dev | Valor Produção |
|---|---|---|
| `$forceGlobalSecureRequests` | `false` | `true` (se nginx não força HTTPS) |
| `$indexPage` | `'index.php'` | `''` (se nginx faz rewrite) |
| `$proxyIPs` | `[]` | `['127.0.0.1', '::1']` (ou IP do nginx) |
| `$CSPEnabled` | `false` | `true` (recomendado) |
| `$baseURL` | `'http://localhost:8080/'` | `'https://orbimaker.com.br/'` |

### 3.2 `app/Config/Filters.php`

O Debug Toolbar (`toolbar`) já é controlado por `CI_DEBUG`. Em produção (`CI_DEBUG = false`), ele é desativado automaticamente.

### 3.3 `app/Config/Routing.php`

- ✅ `$autoRoute = false` — já configurado corretamente.
- ✅ `$autoRoutesImproved = true` — já configurado.

---

## 4. Correções de Código Antes do Deploy

### 4.1 🔴 Role check ausente em EventosController

**Arquivo:** `backend/app/Controllers/Api/EventosController.php`

Os métodos `store()`, `update()` e `destroy()` verificam apenas autenticação (`$userId`), mas **não verificam a role**. Qualquer usuário logado (inclusive `professor`) pode criar/editar/deletar eventos.

**Corrigir:** Adicionar verificação de role como nos demais controllers:

```php
$role = $this->getTokenRole();
if (! in_array($role, ['admin', 'gestor'], true)) {
    return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
}
```

Aplicar em:
- `store()` (linha ~199)
- `update()` (linha ~239)
- `destroy()` (linha ~280)
- `uploadCapa()` (linha ~310)
- `removerCapa()` (linha ~340)
- `notificar()` (linha ~595 — já possui verificação)

### 4.2 🟡 Rate Limiting ausente nas rotas públicas

**Rotas vulneráveis a brute force:**
- `POST /api/login`
- `POST /api/register`
- `POST /api/auth/recuperar-senha`
- `POST /api/auth/validar-token`
- `PUT /api/auth/redefinir-senha`
- `POST /api/feedback`

**Solução:** Adicionar filtro `throttle` do CodeIgniter 4:

```php
// Em app/Config/Filters.php
public array $aliases = [
    'throttle' => \CodeIgniter\Filters\Throttle::class,
    // ...
];
```

```php
// Em app/Config/Routes.php
$routes->post('api/login', [AuthController::class, 'login'], ['filter' => 'throttle:10,60']);
```

> `throttle:10,60` = máximo 10 requisições por 60 segundos por IP.

---

## 5. Build e Deploy

### 5.1 Backend

```bash
cd backend

# Instalar dependências (sem dev)
composer install --no-dev --optimize-autoloader

# Rodar migrations
php spark migrate --force

# (Opcional) Rodar seeders iniciais
php spark db:seed AdminSeeder
php spark db:seed RoleSeeder

# Definir permissões
chmod -R 755 writable
chmod -R 755 public/uploads
```

### 5.2 Frontend

```bash
cd frontend

# Instalar dependências
npm ci

# Build de produção
npm run build

# O output vai para frontend/dist/
```

### 5.3 Verificações pós-build

```bash
# Backend — verificar rotas
php spark routes

# Backend — rodar testes
php spark test

# Frontend — type check
npm run type-check

# Frontend — lint
npm run lint

# Frontend — testes
npm run test
```

---

## 6. Configuração do Nginx

```nginx
server {
    listen 443 ssl http2;
    server_name orbimaker.com.br;

    ssl_certificate     /etc/ssl/certs/orbimaker.com.br.crt;
    ssl_certificate_key /etc/ssl/private/orbimaker.com.br.key;

    # Forçar HTTPS
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;

    root /var/www/orbimaker;
    index index.php index.html;

    # Frontend estático (build do Vite)
    location / {
        try_files $uri $uri/ /index.html;
    }

    # API — CodeIgniter 4
    location /api/ {
        alias /var/www/orbimaker/backend/public/;
        try_files $uri $uri/ /api/index.php?$query_string;

        location ~ \.php$ {
            fastcgi_pass unix:/run/php/php8.2-fpm.sock;
            fastcgi_param SCRIPT_FILENAME $request_filename;
            include fastcgi_params;
        }
    }

    # Uploads públicos
    location /uploads/ {
        alias /var/www/orbimaker/backend/public/uploads/;
        expires 30d;
        add_header Cache-Control "public, immutable";
    }

    # Proteger arquivos sensíveis
    location ~ /\.(env|git|htaccess) {
        deny all;
    }

    # Proteger diretórios internos
    location ~ ^/backend/(app|config|tests|vendor|writable) {
        deny all;
    }
}

# Redirect HTTP → HTTPS
server {
    listen 80;
    server_name orbimaker.com.br;
    return 301 https://$host$request_uri;
}
```

---

## 7. Checklist Final

### Antes do Deploy

- [ ] `CI_ENVIRONMENT = production` no `.env`
- [ ] Novo `JWT_SECRET` gerado com `openssl rand -hex 32`
- [ ] Credenciais de banco definidas (não usar defaults de dev)
- [ ] `BREVO_API_KEY` preenchido (se usar e-mails)
- [ ] `CORS_ALLOWED_ORIGINS=` vazio (mesmo domínio)
- [ ] Correção de role check em `EventosController` aplicada
- [ ] Rate limiting configurado nas rotas públicas
- [ ] `composer install --no-dev` executado
- [ ] `npm run build` executado
- [ ] Migrations rodadas (`php spark migrate --force`)
- [ ] HTTPS configurado no nginx
- [ ] Certificado SSL válido (Let's Encrypt ou comercial)
- [ ] `forceGlobalSecureRequests = true` (se nginx não força HTTPS)
- [ ] `proxyIPs` configurado com IP do nginx
- [ ] Permissões de `writable/` e `public/uploads/` corretas
- [ ] Arquivo `.env` **NÃO** versionado (verificar com `git ls-files backend/.env`)
- [ ] `baseURL` apontando para domínio real

### Pós-Deploy

- [ ] Acessar `https://orbimaker.com.br` — página carrega
- [ ] Testar login com admin
- [ ] Testar criação de trilha
- [ ] Testar criação de evento
- [ ] Testar inscrição em evento
- [ ] Testar emissão de certificado
- [ ] Testar recuperação de senha (e-mail chega?)
- [ ] Verificar que Debug Toolbar **não** aparece
- [ ] Verificar que erros não expõem stack traces
- [ ] Verificar que `https://orbimaker.com.br/api/stats` retorna dados
- [ ] Verificar que uploads funcionam
- [ ] Verificar que PDF de certificado gera corretamente

---

## 8. Monitoramento e Manutenção

### Logs

| Tipo | Localização |
|------|-------------|
| PHP errors | `backend/writable/logs/log-YYYY-MM-DD.log` |
| Nginx access | `/var/log/nginx/orbimaker.com.br-access.log` |
| Nginx error | `/var/log/nginx/orbimaker.com.br-error.log` |
| Audit logs | Tabela `audit_logs` no banco |

### Backup

```bash
# Banco de dados
mysqldump -u root -p orbimaker > backup_$(date +%Y%m%d).sql

# Uploads
tar -czf uploads_backup_$(date +%Y%m%d).tar.gz backend/public/uploads/
```

### Atualizações

```bash
# 1. Backup
mysqldump -u root -p orbimaker > backup_pre_deploy.sql

# 2. Pull do código
git pull origin main

# 3. Backend
cd backend && composer install --no-dev --optimize-autoloader
php spark migrate --force

# 4. Frontend
cd frontend && npm ci && npm run build

# 5. Limpar cache
php spark cache:clear
```

---

## 9. Estrutura de Arquivos em Produção

```
/var/www/orbimaker/
├── frontend/dist/              # Build do Vite (estático)
│   ├── index.html
│   ├── assets/
│   └── ...
├── backend/
│   ├── app/
│   ├── public/
│   │   ├── index.php
│   │   └── uploads/           # Imagens e documentos
│   ├── vendor/                # Composer (não versionado)
│   ├── writable/              # Logs, cache, sessions
│   └── .env                   # Segredos (não versionado)
├── .git/
└── nginx.conf                 # Configuração do nginx
```

---

*Documento gerado em 18/07/2026 — Revisar a cada novo deploy.*
