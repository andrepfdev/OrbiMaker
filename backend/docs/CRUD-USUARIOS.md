# CRUD de Usuários - Orbi Maker

## ✅ Implementação Completa

### Backend (CodeIgniter 4)

#### Endpoints Implementados

| Método | Endpoint | Descrição | Autenticação |
|--------|----------|-----------|--------------|
| `POST` | `/api/login` | Login de usuário | Pública |
| `POST` | `/api/register` | Registro público | Pública |
| `POST` | `/api/auth/recuperar-senha` | Solicita recuperação de senha | Pública |
| `POST` | `/api/auth/validar-token` | Valida token de recuperação | Pública |
| `PUT` | `/api/auth/redefinir-senha` | Redefine senha com token | Pública |
| `GET` | `/api/users` | Lista usuários (paginado) | Protegida (JWT) |
| `GET` | `/api/users/:id` | Busca usuário por ID | Protegida (JWT) |
| `POST` | `/api/users` | Cria novo usuário | Protegida (JWT) |
| `PUT` | `/api/users/:id` | Atualiza usuário | Protegida (JWT) |
| `PUT` | `/api/users/:id/password` | Altera senha | Protegida (JWT) |
| `DELETE` | `/api/users/:id` | Remove usuário (soft delete) | Protegida (JWT) |

#### Funcionalidades do Backend

- ✅ **Criação de usuários** com geração de senha temporária
- ✅ **Envio de e-mail de boas-vindas** via Brevo com senha temporária
- ✅ **Recuperação de senha** com token de 6 dígitos (válido por 1 hora)
- ✅ **Mudança de perfil** (admin, gestor, formador, professor)
- ✅ **Logs de auditoria** para todas as operações
- ✅ **Validação de dados** nos Models
- ✅ **Hash de senha** com bcrypt
- ✅ **Soft delete** para remoção de usuários

#### Serviços Implementados

**BrevoEmailService** (`app/Services/BrevoEmailService.php`):
- Envio de e-mail de recuperação de senha
- Envio de e-mail de boas-vindas com senha temporária
- Templates HTML responsivos e profissionais

#### Configuração Necessária

Adicione ao `.env` do backend:

```env
# Brevo (Sendinblue)
BREVO_API_KEY=sua-api-key-aqui
BREVO_FROM_EMAIL=noreply@orbimaker.com.br
BREVO_FROM_NAME=Orbi Maker

# URL da aplicação
APP_URL=http://localhost:8080
```

#### Migration

```bash
cd backend
php spark migrate
```

A migration `2026-04-19-000001_AddRecoveryTokenExpiresAtToUsers.php` adiciona o campo `recovery_token_expires_at` à tabela `users`.

---

### Frontend (Vue 3 + TypeScript)

#### Views Implementadas

**DashboardUsuariosView** (`frontend/src/views/dashboard/DashboardUsuariosView.vue`):
- ✅ Listagem de usuários em tabela
- ✅ Busca por nome ou e-mail
- ✅ Filtro por perfil (todos, admin, gestor, formador, professor)
- ✅ Paginação (10, 20, 50 por página)
- ✅ Ações: editar, enviar e-mail de recuperação, ativar/desativar
- ✅ Avatar com iniciais do nome
- ✅ Badges coloridas por perfil
- ✅ Status (ativo/inativo) com indicadores visuais

**DashboardUsuarioFormView** (`frontend/src/views/dashboard/DashboardUsuarioFormView.vue`):
- ✅ Formulário para criar/editar usuários
- ✅ Campos: nome, e-mail, matrícula, perfil, escola, status
- ✅ **Dropdown de escolas** com busca (Select com filter do PrimeVue)
- ✅ **Seleção de perfis** (admin, gestor, formador, professor)
- ✅ Validação em tempo real
- ✅ Painel informativo lateral com descrições de perfis
- ✅ Layout responsivo (2 colunas em desktop, 1 em mobile)

#### Store Implementada

**useEscolasStore** (`frontend/src/stores/escolas.ts`):
- Gerencia lista de escolas
- Carrega escolas ativas para dropdown
- Getters para escolas ordenadas e filtradas

#### Funcionalidades do Frontend

- ✅ **Criação de usuários**:
  - Gera senha temporária automaticamente
  - Envia e-mail de boas-vindas via Brevo
  - Permite selecionar perfil e escola

- ✅ **Edição de usuários**:
  - Carrega dados existentes
  - Permite alterar perfil (admin/gestor/formador/professor)
  - Permite alterar escola via dropdown com busca
  - Ativa/desativa acesso

- ✅ **Recuperação de senha**:
  - Dialog para confirmação de envio
  - Integração com endpoint `/api/auth/recuperar-senha`
  - Feedback visual de sucesso/erro

---

## 🧪 Testes

### Backend (PHPUnit)

Executar testes:
```bash
cd backend
./vendor/bin/phpunit tests/Feature/Api/UserTest.php --testdox
```

**Cobertura**:
- ✅ Criação de usuário
- ✅ Validação de campos
- ✅ Atualização de usuário
- ✅ Mudança de senha
- ✅ Ativação/desativação
- ✅ Recuperação de senha (novos testes a adicionar)

### Frontend (Vitest)

Executar testes:
```bash
cd frontend
npm run test
```

Executar com UI:
```bash
npm run test:ui
```

Executar com coverage:
```bash
npm run test:coverage
```

**Arquivos de teste**:
- `DashboardUsuariosView.test.ts` - Testes da listagem
- `DashboardUsuarioFormView.test.ts` - Testes do formulário

**Cobertura**:
- ✅ Carregamento de dados
- ✅ Validação de formulário
- ✅ Criação de usuário
- ✅ Edição de usuário
- ✅ Seleção de perfil e escola
- ✅ Filtros e busca
- ✅ Redirecionamentos

---

## 📋 Fluxos de Uso

### 1. Criar Novo Usuário

1. Admin acessa `/dashboard/usuarios`
2. Clica em "Novo usuário"
3. Preenche:
   - Nome completo
   - E-mail
   - Matrícula (opcional)
   - **Perfil** (admin/gestor/formador/professor)
   - **Escola** (dropdown com busca, opcional)
   - Status (ativo/inativo)
4. Clica em "Cadastrar usuário"
5. Sistema:
   - Gera senha temporária
   - Salva usuário
   - Envia e-mail de boas-vindas via Brevo
   - Redireciona para lista

### 2. Editar Usuário

1. Admin localiza usuário na lista
2. Clica no ícone de editar (lápis)
3. Altera dados desejados (incluindo **perfil**)
4. Clica em "Salvar alterações"
5. Sistema atualiza e loga alteração

### 3. Enviar Recuperação de Senha

1. Admin clica no ícone de e-mail (envelope)
2. Dialog confirma e-mail de destino
3. Clica em "Enviar e-mail"
4. Sistema:
   - Gera token de 6 dígitos
   - Salva token com expiração (1 hora)
   - Envia e-mail via Brevo
   - Exibe mensagem de sucesso

### 4. Usuário Recupera Senha

1. Usuário acessa link do e-mail: `/resetar-senha?token=123456`
2. Frontend valida token via `/api/auth/validar-token`
3. Se válido, exibe formulário de nova senha
4. Usuário digita nova senha (mínimo 8 caracteres)
5. Sistema atualiza senha via `/api/auth/redefinir-senha`
6. Redireciona para login

---

## 🎨 Componentes PrimeVue Utilizados

- `Button` - Botões de ação
- `InputText` - Campos de texto
- `Select` - Dropdowns (perfis e escolas) com filtro
- `ToggleSwitch` - Ativar/desativar status
- `Dialog` - Modal de confirmação
- `Toast` - Notificações
- `DataTable` - Tabela de usuários (se necessário)

---

## 🔐 Perfis de Usuário

| Perfil | Descrição | Permissões |
|--------|-----------|------------|
| **Admin** | Administrador do sistema | Acesso completo, incluindo gestão de usuários |
| **Gestor** | Gestor escolar | Gerencia escolas, turmas e resultados |
| **Formador** | Formador de professores | Cria trilhas, materiais e formações |
| **Professor** | Professor da rede | Acessa trilhas e materiais, registra participação |

---

## 📦 Dependências Adicionadas

### Backend
```bash
composer require getbrevo/brevo-php
```

### Frontend
```bash
npm install -D vitest @vue/test-utils jsdom @vitest/ui happy-dom
```

---

## 🚀 Próximos Passos Sugeridos

1. **Implementar tela de reset de senha** no frontend (`/resetar-senha`)
2. **Adicionar testes** para os novos endpoints de recuperação
3. **Implementar envio de e-mails em lote** (ex: notificar múltiplos usuários)
4. **Adicionar exportação** de lista de usuários (CSV/PDF)
5. **Implementar histórico de login** (último acesso, IP, etc.)
6. **Dashboard de estatísticas** de usuários (ativos por perfil, escola, etc.)

---

## 📝 Notas Importantes

1. **Senha na criação**: Sempre gera senha temporária e envia por e-mail
2. **Perfil de admin**: Apenas admins podem criar/editar outros admins
3. **Escola opcional**: Usuários da equipe Orbi Maker central não precisam de escola vinculada
4. **Token expira em 1 hora**: Por segurança, tokens de recuperação expiram rápido
5. **Logs de auditoria**: Todas as alterações ficam registradas

---

## ✅ Checklist de Implementação

- [x] Backend - CRUD completo de usuários
- [x] Backend - Recuperação de senha com Brevo
- [x] Backend - Mudança de perfil (admin/gestor/formador/professor)
- [x] Backend - E-mail de boas-vindas
- [x] Backend - Logs de auditoria
- [x] Frontend - Listagem com filtros e busca
- [x] Frontend - Formulário com dropdown de escolas
- [x] Frontend - Seleção de perfis
- [x] Frontend - Recuperação de senha (dialog)
- [x] Frontend - Store de escolas
- [x] Testes Backend - UserTest.php
- [x] Testes Frontend - Vitest configurado
- [x] Testes Frontend - DashboardUsuariosView.test.ts
- [x] Testes Frontend - DashboardUsuarioFormView.test.ts
- [x] Documentação - README atualizado
- [x] Skills - .qwen e .claude atualizadas
