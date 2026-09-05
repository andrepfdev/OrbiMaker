# AVA – Backend (CodeIgniter 4)

API REST do Ambiente Virtual de Aprendizagem da Secretaria Municipal de Educação.

## Requisitos

- PHP 8.2+
- MySQL 8.0+
- Composer
- Extensão **Imagick** (conversão de imagens para WebP)

### Instalando o Imagick (VPS Ubuntu)

```bash
sudo apt install php8.2-imagick
sudo systemctl restart php8.2-fpm   # se usar PHP-FPM + Nginx
# ou
sudo systemctl restart apache2      # se usar Apache
```

Verifique se foi instalado:
```bash
php -r "echo extension_loaded('imagick') ? 'OK' : 'NÃO instalado';"
```

### Limites de upload

O arquivo `public/.user.ini` já configura os limites para o servidor embutido do PHP:

```ini
upload_max_filesize = 15M
post_max_size = 18M
memory_limit = 256M
```

Em **produção com Nginx + PHP-FPM**, adicione também em `/etc/nginx/sites-available/seu-site`:
```nginx
client_max_body_size 20M;
```

E em `/etc/php/8.2/fpm/php.ini`:
```ini
upload_max_filesize = 15M
post_max_size = 18M
```

## Instalação

```bash
composer install
cp env .env
# edite .env: database, JWT_SECRET, baseURL
php spark migrate
php spark db:seed MainSeeder   # dados reais/bootstrap: roles, admin, tipos de escola, áreas, etapas
php spark serve
```

### Dados fake para desenvolvimento (factories)

Seeders (`app/Database/Seeds/`) só devem conter **dados reais** que a aplicação precisa em qualquer ambiente (roles, admin inicial, tipos de escola, áreas do conhecimento, etapas de ensino — populados pelo `MainSeeder`).

Dados fake (usuários de exemplo, escolas, trilhas/módulos/materiais, eventos, notícias) são **fabricados** via `App\Database\Factories\*` (equivalente às factories do Laravel, usando `fakerphp/faker` com locale `pt_BR`), nunca escritos à mão em arrays fixos.

Para popular seu banco de **desenvolvimento** com dados fake:

```bash
php spark db:seed DemoDataSeeder
```

- Roda apenas fora de produção — lança exceção se `ENVIRONMENT=production`.
- Usa as factories para fabricar escolas, usuários (professor/formador/gestor), banners, trilhas com módulos/materiais/avaliações, eventos e notícias.
- Não é idempotente: rodar de novo cria mais registros fake. Para recomeçar, rode as migrations novamente (`php spark migrate:refresh`) antes de semear.

Para usar uma factory diretamente (ex.: em tinkering ou em um seeder específico):

```php
use App\Database\Factories\UserFactory;

// fabrica e persiste 5 usuários fake (hooks do Model rodam: hash de senha, hash público)
(new UserFactory())->createMany(5);

// fabrica 1 usuário fake com campos específicos sobrescritos
(new UserFactory())->create(['email' => 'exemplo@orbimaker.com.br', 'status' => 'inactive']);
```

Os testes PHPUnit (`tests/_support/Database/Seeds/TestSeeder.php`) também usam as mesmas factories — via `->raw($overrides)`, que devolve o array pronto para insert direto (sem passar pelo Model), preservando IDs e hashes fixos que os testes referenciam (ver `backend/tests/README.md`).

## Estrutura relevante

```
app/
├── Config/
│   ├── JWT.php          # secret e TTL do token
│   ├── Routes.php       # rotas públicas e protegidas
│   ├── Filters.php      # registro do filtro jwtauth
│   └── Cors.php         # origens permitidas
├── Controllers/Api/     # todos os controllers retornam JSON
├── Filters/
│   └── JWTAuth.php      # valida Bearer token e injeta $request->user
├── Models/
├── Services/
│   └── AuditService.php # log de auditoria (create/update/delete)
└── Database/
    ├── Migrations/
    ├── Seeds/       # apenas dados reais (MainSeeder) + DemoDataSeeder (dev)
    └── Factories/   # fabricação de dados fake via Faker (App\Database\Factories)
```

## Autenticação

JWT manual (sem Shield). O token é gerado no login e deve ser enviado em toda requisição protegida:

```
Authorization: Bearer <token>
```

O filtro `JWTAuth` decodifica o token e injeta o payload em `$request->user`. O `user_id` **nunca** deve ser lido do body — sempre de `$request->user->sub`.

Rotas públicas: apenas `POST /api/login`.  
Demais rotas: agrupadas com `filter => 'jwtauth'` em `Routes.php`.

---

## AuditService

Registra ações de **create**, **update** e **delete** realizadas por administradores e formadores, para fins de auditoria da secretaria.

### Tabela `audit_logs`

| Coluna | Tipo | Descrição |
|---|---|---|
| `usuario_id` | INT (FK, SET NULL) | Quem executou a ação |
| `acao` | ENUM | `create`, `update` ou `delete` |
| `entidade` | VARCHAR(64) | Nome da tabela afetada (ex: `trilhas`) |
| `entidade_id` | INT | ID do registro afetado |
| `dados_antes` | JSON | Estado anterior (update/delete) |
| `dados_depois` | JSON | Estado novo (create/update) |
| `ip` | VARCHAR(45) | IPv4 ou IPv6 do solicitante |
| `user_agent` | VARCHAR(255) | Navegador/cliente |
| `created_at` | DATETIME | Momento da ação |

> A tabela é **imutável**: sem `updated_at`, sem soft delete. Logs nunca são alterados.

### Como usar nos controllers

```php
use App\Services\AuditService;

// CREATE — após inserir
$id = $this->model->insert($dados);
AuditService::logCreate('trilhas', $id, $dados);

// UPDATE — antes e depois
$antes  = $this->model->find($id);
$this->model->update($id, $dados);
AuditService::logUpdate('trilhas', $id, $antes, $dados);

// DELETE — antes de excluir
$antes = $this->model->find($id);
$this->model->delete($id);
AuditService::logDelete('trilhas', $id, $antes);
```

### Comportamento do `logUpdate`

O método `logUpdate` compara automaticamente os dois arrays e **grava apenas os campos que mudaram**, evitando JSON desnecessariamente grande:

```php
// Exemplo: apenas status e titulo foram alterados
// dados_antes → { "titulo": "Letramento", "status": "inactive" }
// dados_depois → { "titulo": "Letramento Digital", "status": "active" }
```

### Quem deve auditar

Aplique o `AuditService` em controllers de recursos sensíveis acessados por roles `admin` e `formador`:

- `TrilhasController` — create / update / delete
- `ModulosController` — create / update / delete
- `EventosController` — create / update / delete
- `UsuariosController` — create / update / delete
- `CertificadosController` — create / delete
- `InscricoesController` — delete

Controllers de leitura (`index`, `show`) **não** precisam de log.

### Consultas úteis de auditoria

```sql
-- Tudo que um usuário fez
SELECT * FROM audit_logs WHERE usuario_id = 5 ORDER BY created_at DESC;

-- Histórico de um registro específico
SELECT * FROM audit_logs WHERE entidade = 'trilhas' AND entidade_id = 12;

-- Todas as exclusões dos últimos 30 dias
SELECT * FROM audit_logs WHERE acao = 'delete' AND created_at >= NOW() - INTERVAL 30 DAY;
```

---

## Segurança

- Senhas: `password_hash()` / `password_verify()` (bcrypt)
- SQL: sempre Query Builder ou Models do CI4 — nunca concatenação
- HTTPS obrigatório em produção
- `user_id` extraído do token JWT, nunca do body da requisição
