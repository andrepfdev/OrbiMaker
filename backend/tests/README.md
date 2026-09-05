# Testes Backend - Orbi Maker

## Visão Geral

O projeto utiliza **PHPUnit 10.5** para testes automatizados do backend CodeIgniter 4.

## Estrutura de Testes

```
backend/tests/
├── _support/
│   └── Database/
│       └── Seeds/
│           └── TestSeeder.php       # Seed para testes (cria tabelas e dados)
├── Feature/
│   └── Api/
│       ├── ApiTestCase.php          # Base para testes de API
│       ├── AuthTest.php             # Testes de autenticação
│       ├── UserTest.php             # Testes de usuários
│       ├── BannerTest.php           # Testes de banners
│       ├── EscolaTest.php           # Testes de escolas
│       ├── AreaConhecimentoTest.php # Testes de áreas de conhecimento
│       ├── EtapaEnsinoTest.php      # Testes de etapas de ensino
│       ├── TipoEscolaTest.php       # Testes de tipos de escola
│       └── AuditLogTest.php         # Testes de logs de auditoria
├── database/
├── session/
└── unit/
```

## Executando os Testes

### Todos os testes
```bash
cd backend
./vendor/bin/phpunit
```

### Testes específicos
```bash
# Testes de autenticação
./vendor/bin/phpunit tests/Feature/Api/AuthTest.php

# Testes de usuários
./vendor/bin/phpunit tests/Feature/Api/UserTest.php

# Testes de banners
./vendor/bin/phpunit tests/Feature/Api/BannerTest.php

# Testes com relatório em formato testdox
./vendor/bin/phpunit --testdox
```

### Com coverage de código
```bash
./vendor/bin/phpunit --coverage-html build/logs/html
```

## Configuração

### Banco de Dados
Os testes utilizam **SQLite em memória** configurado em `phpunit.xml.dist`:

```xml
<env name="database.tests.DBDriver" value="SQLite3"/>
<env name="database.tests.database" value=":memory:"/>
```

### TestSeeder
O `TestSeeder.php` cria automaticamente:
- Todas as tabelas necessárias
- Dados iniciais (roles, usuários, escolas, áreas, etapas)
- 3 usuários de teste:
  - `admin@orbimaker.com.br` / `12345678` (role: admin, hash `admin_hash_1`)
  - `professor@orbimaker.com.br` / `12345678` (role: professor, hash `professor_hash_2`)
  - `formador@orbimaker.com.br` / `12345678` (role: formador, hash `formador_hash_3`)

Os registros fixos (usuários, escolas, trilha/módulo/material, eventos, notícias) são montados com as factories de `App\Database\Factories\*` via `->raw($overrides)`, que devolve um array pronto para insert direto na tabela (sem passar pelo Model), preservando IDs, hashes e demais valores literais que os testes referenciam (ex.: `admin_hash_1`, `modulo_id => 1`, `evento_id => 3`). Isso evita repetir arrays fixos à mão para os campos que as factories já sabem preencher, mantendo previsíveis apenas os valores que os testes realmente checam.

## Endpoints Testados

### AuthController
- ✅ POST `/api/login` - Login com sucesso
- ✅ Validação de email/senha
- ✅ Credenciais inválidas (401)
- ✅ Retorno de token JWT e dados do usuário

### UserController
- ✅ GET `/api/users` - Listar usuários (paginado)
- ✅ GET `/api/users/:id` - Buscar usuário
- ✅ POST `/api/users` - Criar usuário
- ✅ PUT `/api/users/:id` - Atualizar usuário
- ✅ PUT `/api/users/:id/password` - Alterar senha
- ✅ DELETE `/api/users/:id` - Remover usuário
- ✅ POST `/api/register` - Registro público

### BannerController
- ✅ GET `/api/banners` - Banners públicos
- ✅ GET `/api/banners/todos` - Todos os banners (protegido)
- ✅ GET `/api/banners/:id` - Buscar banner
- ✅ POST `/api/banners` - Criar banner
- ✅ PUT `/api/banners/:id` - Atualizar banner
- ✅ DELETE `/api/banners/:id` - Remover banner
- ✅ DELETE `/api/banners/:id/imagem` - Remover imagem

### EscolaController
- ✅ GET `/api/escolas` - Listar escolas (paginado)
- ✅ GET `/api/escolas/:id` - Buscar escola
- ✅ POST `/api/escolas` - Criar escola
- ✅ PUT `/api/escolas/:id` - Atualizar escola
- ✅ DELETE `/api/escolas/:id` - Desativar escola

### AreaConhecimentoController
- ✅ GET `/api/areas-conhecimento` - Listar áreas
- ✅ POST `/api/areas-conhecimento` - Criar área
- ✅ PUT `/api/areas-conhecimento/:id` - Atualizar área
- ✅ DELETE `/api/areas-conhecimento/:id` - Remover área

### EtapaEnsinoController
- ✅ GET `/api/etapas-ensino` - Listar etapas
- ✅ POST `/api/etapas-ensino` - Criar etapa
- ✅ PUT `/api/etapas-ensino/:id` - Atualizar etapa
- ✅ DELETE `/api/etapas-ensino/:id` - Remover etapa

### TipoEscolaController
- ✅ GET `/api/tipo-escolas` - Listar tipos
- ✅ POST `/api/tipo-escolas` - Criar tipo
- ✅ PUT `/api/tipo-escolas/:id` - Atualizar tipo
- ✅ DELETE `/api/tipo-escolas/:id` - Remover tipo

### AuditLogController
- ✅ GET `/api/audit-logs` - Listar logs (paginado, com filtros)
- ✅ GET `/api/audit-logs/:id` - Buscar log específico
- ✅ Filtros: usuario_id, acao, entidade, data_inicio, data_fim, busca

## Escrevendo Novos Testes

### Estrutura básica
```php
<?php

namespace Tests\Feature\Api;

use CodeIgniter\Test\FeatureTestTrait;

class MeuControllerTest extends ApiTestCase
{
    use FeatureTestTrait;

    public function testExemplo(): void
    {
        // Teste sem autenticação
        $response = $this->get('api/endpoint');
        $response->assertStatus(200);
        
        // Teste com autenticação
        $response = $this->withHeaders($this->withAuth())
            ->post('api/endpoint', ['campo' => 'valor']);
        $response->assertStatus(201);
        $response->assertJSONFragment(['message' => 'Sucesso']);
    }
}
```

### Métodos úteis da ApiTestCase

```php
// Gerar token JWT para usuário
$token = $this->getApiToken(['id' => 1, 'role' => 'admin']);

// Headers com autenticação
$headers = $this->withAuth(['id' => 2, 'role' => 'professor']);

// Usar em requests
$response = $this->withHeaders($headers)->get('api/endpoint');
```

## Asserts Comuns

```php
// Status HTTP
$response->assertStatus(200);
$response->assertStatus(201);
$response->assertStatus(401);
$response->assertStatus(404);
$response->assertStatus(422);

// JSON
$response->assertJSONFragment(['key' => 'value']);
$data = $response->getJSON();
$this->assertEquals('value', $data['key']);
$this->assertArrayHasKey('key', $data);
$this->assertIsArray($data['items']);

// Validação
$this->assertGreaterThan(0, count($data));
$this->assertNotEmpty($data['token']);
```

## Troubleshooting

### Erro: "Class not found"
Execute:
```bash
composer dump-autoload
```

### Erro: "no such table"
Verifique se o `TestSeeder.php` está criando todas as tabelas necessárias.

### Erro: "UNIQUE constraint failed"
Remova IDs fixos dos inserts ou use `$forge->dropTable()` antes de recriar.

### Testes lentos
O SQLite em memória é rápido. Se estiver lento, verifique:
- Quantidade de dados no seed
- Queries sem índice
- Migrations sendo executadas indevidamente

## Boas Práticas

1. **Nomes descritivos**: `testLoginComCredenciaisInvalidas()` ao invés de `testLogin2()`
2. **Teste uma coisa por vez**: Cada método testa um cenário específico
3. **Use factories**: para dados fake, use as factories de `App\Database\Factories\*` (ex.: `(new UserFactory())->raw([...])`) em vez de escrever arrays fixos à mão
4. **Mantenha o seed limpo**: Apenas dados essenciais para os testes
5. **Teste cenários de erro**: 401, 404, 422 são tão importantes quanto 200/201

## Integração Contínua

Adicione ao seu pipeline CI/CD:

```yaml
# Exemplo GitHub Actions
- name: Run Tests
  working-directory: ./backend
  run: ./vendor/bin/phpunit --testdox
```

## Próximos Passos

- [ ] Adicionar testes de integração para fluxos completos
- [x] Implementar factories para geração de dados (`App\Database\Factories\*`, ver `../README.md`)
- [ ] Adicionar testes de performance para endpoints críticos
- [ ] Configurar coverage mínimo de 80%
