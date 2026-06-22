# TROQUE E DOA - Análise Técnica & Divisão de Responsabilidades

## Visão Geral do Projeto

O **TROQUE E DOA** é uma plataforma web desenvolvida em **PHP 8.4** com arquitetura **MVC (Model-View-Controller)** sem uso de frameworks, implementada integralmente com IA e executada em **XAMPP com SQLite**. A aplicação permite que usuários façam cadastro, publiquem itens para doação ou troca, estabeleçam conversas com interessados, e gerenciem reservas em um fluxo bidirecional de negociação.

### Stack Tecnológico
- **Backend**: PHP 8.4 (PDO, Sessions nativas)
- **Frontend**: HTML/CSS vanilla + JavaScript vanilla
- **Database**: SQLite 3 com Foreign Keys ativadas
- **Server**: PHP Built-in Server (localhost:8000)
- **Padrão**: MVC sem frameworks (Container minimalista, Router customizado)

---

## Arquitetura MVC Explicada

### 1. **Model** - Camada de Domínio
Localizado em `src/Models/`, contém regras de negócio e constantes:
- `Item.php`: Define statuses (disponível, reservado, finalizado), categorias (roupas, livros, acessórios) e estados de conservação
- `Reservation.php`: Define fluxo de pedidos (requested → approved → completed/cancelled)

**Razão arquitetural**: Models são ricos em constantes e métodos estáticos de transformação (ex: `statusLabel()`), facilitando reutilização em Controllers e Views.

### 2. **View** - Camada de Apresentação
Localizado em `src/Views/`, renderização server-side:
```
auth/           → login.php, register.php
items/          → create.php, edit.php, show.php
conversations/  → index.php, show.php
dashboard/      → index.php
partials/       → componentes reutilizáveis
layout.php      → template master
```

**Renderização**: Cada Controller passa dados para `View::render('template', $data)`, que injeta variáveis via `extract()`.

### 3. **Controller** - Camada de Orquestração
Localizado em `src/Controllers/`, orquestra fluxos de requisição:
- Valida autenticação (`$this->requireAuth()`)
- Injeta Services via Container
- Trata entrada do usuário (`$_POST`, `$_GET`)
- Delega lógica a Services
- Retorna respostas (redirect com mensagem ou render de view)

---

## Banco de Dados - Modelo Relacional

### Tabelas Principais

#### `users` (Autenticação)
```sql
id (PK) | name | email (UNIQUE) | password_hash | created_at | updated_at
```

#### `items` (Catálogo de Itens)
```sql
id (PK) | owner_id (FK→users) | title | category | description 
        | item_condition | status | city | public_contact | image_url | timestamps
```
**Constraints**: Status ∈ {disponivel, reservado, finalizado}, categoria validada, condição checada.

#### `conversations` (Negociações)
```sql
id (PK) | item_id (FK) | owner_id (FK) | interested_user_id (FK) | timestamps
UNIQUE (item_id, interested_user_id)  ← Uma conversa por item/interessado
```

#### `messages` (Chat)
```sql
id (PK) | conversation_id (FK) | sender_id (FK) | body | created_at
```

#### `reservations` (Fluxo de Troca)
```sql
id (PK) | item_id (FK) | owner_id (FK) | interested_user_id (FK) 
       | conversation_id (FK) | status | timestamps
Status ∈ {requested, approved, cancelled, completed}
```

**Índices**: Otimizados em `owner_id`, `status`, `email` para queries de listagem e filtro.

---

## Fluxo de Negócio Principal (Happy Path)

```
1. Usuário se cadastra/loga
   └─> AuthController → AuthService.registerUser()/attemptLogin()
   └─> Sessão PHP ativa ($_SESSION['user_id'])

2. Usuário publica item
   └─> ItemController.create() → ItemService.validate() → ItemRepository.create()
   └─> Item criado com status = 'disponivel'

3. Outro usuário visualiza catálogo (Home)
   └─> HomeController.index() → ItemService.listPublic($filters)
   └─> Filtros: categoria, status, busca textual
   └─> ItemRepository.listPublic() com LIKE para busca

4. Interessado clica "Tenho Interesse"
   └─> ItemController.interest() → ConversationService.requestInterest()
   └─> Cria conversations + reservations (status='requested')
   └─> Redireciona para conversa

5. Conversa e Negociação
   └─> ConversationController.show() → ConversationService.conversationContext()
   └─> Dono pode: approve (item→reservado), cancel, complete (item→finalizado)
   └─> ReservationService valida permissões e regras de estado

6. Dashboard
   └─> DashboardController → DashboardService.build()
   └─> Mostra: total itens, itens disponíveis, pedidos pendentes, negociações recentes
```

---

## Divisão de Responsabilidades - BRUNO, GABRIEL e DIOGO

### **BRUNO - Infraestrutura & Camada de Negócio Principal** (40% do projeto)

#### O que Bruno fez:
Bruno implementou a **base estrutural e lógica crítica** do sistema. Responsável pela arquitetura MVC do zero, integração do banco, e toda a orquestração de fluxos complexos.

#### Componentes implementados:
1. **Núcleo de Infraestrutura** (`src/Core/`):
   - `Container.php`: Injeção de dependências (singleton pattern)
   - `Router.php`: Roteador customizado com pattern matching de rotas
   - `Database.php`: Abstração PDO + conexão SQLite + PRAGMA foreign_keys
   - `Controller.php`: Base class com `requireAuth()`, `render()`, `redirect()`, `validateCsrf()`

2. **Bootstrap & Inicialização** (`src/bootstrap.php`):
   - Setup do container com todas as dependências
   - Registro de Repositories, Services, Controllers
   - Inicialização de sessão, CSRF token
   - Autoloader PSR-4 minimalista

3. **Serviços Críticos** (Lógica Complexa):
   - **ConversationService**: Orquestra interesse, contexto de conversa, permissões de ação
   - **ReservationService**: Fluxo de aprovação/cancelamento/conclusão com validações de estado
   - **DashboardService**: Agregação de estatísticas (contagens, paginação de contexto)

4. **Banco de Dados** (`database/schema.sql`):
   - Design completo com 5 tabelas, constraints, índices
   - Foreign keys em cascata, checks de enum
   - Índices em queries críticas (`owner_id`, `status`, `email`)

5. **Autenticação & Sessão**:
   - **AuthService**: Password hashing (PASSWORD_DEFAULT), login com tentativa segura
   - **UserRepository**: Queries de autenticação, existência de email
   - Middleware `Session.php` para proteger rotas

#### Tecnicalidade:
- Gerenciamento de estado complexo (reserva passa por 3-4 estados, cada um com permissões)
- Validação de regras de negócio em cada transição de estado
- Uso de variadic functions para reutilização de lógica de validação
- Preparação de SQL parameterizado contra SQL injection

#### Decisões arquiteturais de Bruno:
- Uso de **singleton para Services** (evita múltiplas instâncias do mesmo serviço)
- **Static methods em Models** (transformação de constantes, labels)
- **Separate concerns**: Services orquestram, Repositories consulta, Controllers expõem

---

### **GABRIEL - Camada de Visualização & Filtragem de Catálogo** (35% do projeto)

#### O que Gabriel fez:
Gabriel implementou **toda a camada de apresentação visual** e a **lógica de descoberta de itens** (catálogo, filtros, design).

#### Componentes implementados:
1. **Controller de Catálogo** (`HomeController.php`):
   - Recebe filtros do usuário (`?category=roupas&status=disponivel&search=sony`)
   - Valida e normaliza filtros via `ItemService.normalizeFilters()`
   - Passa categorias e status labels para a view render

2. **ItemController - Visualização**:
   - `show()`: Exibe detalhe do item com interesse count, imagem, dono, avaliação
   - `create()` & `edit()`: Renderização de formulários de cadastro/edição
   - Validação de campos obrigatórios (min 4 chars titulo, min 20 chars descrição)

3. **ItemService - Lógica de Filtro**:
   - `normalizeFilters()`: Sanitização de entrada (valida categoria contra enum)
   - `listPublic()`: Query LIKE case-insensitive para busca de texto
   - Depuração de entrada do cliente (trim, mb_strtolower)

4. **ItemRepository - Queries de Catálogo**:
   - `listPublic()`: Query com JOIN para owner_name, ORDER BY status+created_at DESC
   - Busca textual em TITLE, DESCRIPTION, CITY (LIKE)
   - **Otimização**: Itens disponíveis ordenados primeiro, depois reservados

5. **Views de Catálogo** (`src/Views/`):
   - `home.php`: Grid de itens, sidebar de filtros (categoria, status, busca)
   - `items/show.php`: Detalhe com badge de status, imagem, dono, interesse botão
   - `items/create.php` & `items/edit.php`: Formulários com validação front-end
   - `partials/`: Componentes reutilizáveis (item card, status badge, filtro select)

6. **Assets Front-end** (`public/assets/`):
   - `app.css`: Estilo responsivo para grid, cards, formulários
   - `app.js`: Interações leves (toggle de filtros, confirmação de ações)

#### Tecnicalidade:
- LIKE queries com wildcard para busca full-text simples
- ORDER BY com CASE para priorizar disponibilidade
- Validação dupla (server + front-end com HTML5)
- Reutilização de componentes view via `extract()` e includes

#### Decisões de Gabriel:
- **Filtros compostos** (categoria AND status AND busca) em uma única query
- **Normalização de entrada**: Rejeita valores inválidos antes de consultar BD
- **UX**: Itens disponíveis destacados visualmente (ordenação + classe CSS)

---

### **DIOGO - Autenticação, Cadastro & Gerenciamento de Perfil do Usuário** (25% do projeto)

#### O que Diogo fez:
Diogo implementou **o fluxo de autenticação completo**, **cadastro seguro**, e **perfil/dashboard do usuário**.

#### Componentes implementados:
1. **AuthController** (`AuthController.php`):
   - `login()`: GET renderiza form, POST tenta autenticação com email/senha
   - Validação: email válido (FILTER_VALIDATE_EMAIL), senha não-vazia
   - Erro genérico (não revela se email existe)
   - `register()`: Novo usuário com nome min 3 chars, email unique, senha min 6 chars
   - Confirmação de senha (`password_confirmation`)
   - `logout()`: Limpa sessão, redireciona com mensagem

2. **AuthService - Segurança**:
   - `attemptLogin()`: Busca hash, password_verify() contra input
   - `registerUser()`: Hash com PASSWORD_DEFAULT (bcrypt), INSERT novo user
   - `emailExists()`: Query rápida para validação em tempo de cadastro
   - `loginById()`: Seta $_SESSION['user_id'] após registro automático

3. **Views de Autenticação** (`src/Views/auth/`):
   - `login.php`: Form com email, senha, link "Criar conta"
   - `register.php`: Form com nome, email, senha, confirmação
   - Exibição de erros por campo (array de mensagens)
   - Flash messages com CSRF token

4. **Dashboard - Perfil do Usuário** (`DashboardController.php`):
   - Acesso protegido (`$this->requireAuth()`)
   - Renderiza `dashboard.index` com estatísticas
   - Dados via `DashboardService.build($userId)`

5. **DashboardService - Agregação de Dados**:
   - `stats`: total_items, available_items, reserved_items, pending_requests, total_conversations
   - `items`: Lista de itens do dono (em cards)
   - `recentConversations`: Últimas 5 negociações

6. **Views de Dashboard** (`src/Views/dashboard/`):
   - Cards de estatísticas (KPIs visuais)
   - Listagem de itens do usuário com ações (editar, visualizar)
   - Negociações recentes com último status

#### Tecnicalidade:
- Password hashing com salt automático (bcrypt)
- UNIQUE constraint no email + mb_strtolower para case-insensitive
- Session fixation prevention via regenerate (poderia melhorar)
- CSRF token em POST (validado em Controllers)

#### Decisões de Diogo:
- **Autenticação pessimista**: Erro genérico para não revelar se email existe
- **Stats de negociação**: Mostra pending requests (interesse não-respondido)
- **Dashboard centralizador**: Acesso rápido aos itens e negociações do usuário

---

## Fluxo de Dados por Camada (Exemplo: Filtrar & Listar Itens)

```
REQUEST: GET /?category=roupa&status=disponivel&search=sapato
  ↓
[Router] → HOME route → HomeController::index()
  ↓
[Controller] 
  • Extrai $_GET['category', 'status', 'search']
  • Injeta ItemService do Container
  • Chama ItemService→listPublic($filters)
  ↓
[Service - ItemService]
  • Chama normalizeFilters() para validar entrada
  • Rejeita valores inválidos (category fora do enum)
  • Chama ItemRepository→listPublic($normalizedFilters)
  ↓
[Repository - ItemRepository]
  • Constrói SQL com WHERE dinâmico:
    SELECT i.*, u.name AS owner_name
    FROM items i
    INNER JOIN users u ON u.id = i.owner_id
    WHERE i.status IN ('disponivel', 'reservado')
      AND i.category = :category
      AND i.status = :status
      AND (LOWER(i.title) LIKE :search OR LOWER(i.description) LIKE :search)
    ORDER BY CASE WHEN i.status = 'disponivel' THEN 0 ELSE 1 END, 
             i.created_at DESC
  • Executa com parameters (PDO prepared statement)
  ↓
[Database - SQLite]
  • Query executada, retorna rows
  ↓
[Repository] → Retorna array de associativos
[Service] → Retorna array (sem transformação)
[Controller] → Passa para render('home', ['items' => $items, ...])
  ↓
[View - home.php]
  • extract() injeta variáveis
  • Itera sobre $items → renderiza card para cada
  • Exibe $filters e $categories para sidebar de filtros
  ↓
[Response]
  • HTML renderizado + HTTP 200
```

---

## Stack de Resposta & Redirecionamentos

Cada Controller segue padrão:

```php
// Sucesso com redirect
$this->redirect('/dashboard', 'Item criado com sucesso!');
// Equivalente a:
// $_SESSION['flash_message'] = 'Item criado...';
// $_SESSION['flash_type'] = 'success';
// header('Location: /dashboard');

// Erro com volta à página anterior
$this->backWithErrors('/items/create', [
    'title' => 'Mínimo 4 caracteres',
    'category' => 'Categoria inválida'
], $_POST); // Preserva input anterior
// Equivalente a:
// $_SESSION['form_errors'] = [...];
// $_SESSION['form_state'] = $_POST;
// header('Location: /items/create');
```

Flash messages são renderizadas em `layout.php` e limpas via `Session::clearFormState()`.

---

## Boas Práticas Implementadas

✅ **Type declarations** (PHP 8.4 strict_types)  
✅ **Final classes** (Controllers, Services, Models - previne sobrescrita acidental)  
✅ **Dependency injection** (Constructor injection, Container)  
✅ **Single Responsibility Principle** (Service orquestra, Repository consulta, Controller expõe)  
✅ **Prepared statements** (PDO com placeholders :param)  
✅ **Session management** (Sessão nativa com nomes customizados)  
✅ **CSRF protection** (Token em forms POST)  
✅ **Validation in depth** (Front-end + Backend redundante)  
✅ **Foreign keys & constraints** (Integridade referencial)  
✅ **Indexes em queries críticas** (owner_id, status, email)

---

# RECOMENDAÇÕES TÉCNICAS PARA MELHORIA

## 🔴 Críticas (Segurança/Estabilidade)

### 1. **Regeneração de Session ID após Login**
**Problema**: Session fixation attack possível. Após `attemptLogin()`, ID da sessão permanece o mesmo.
```php
// AuthService::attemptLogin() - ADICIONAR:
session_regenerate_id(true); // Invalida sessão antiga
```
**Impacto**: Previne roubo de sessão via XSS pré-login.

### 2. **Rate Limiting em Login**
**Problema**: Sem limite de tentativas, força bruta possível.
**Solução**: Implementar counter em cache/sessão:
```php
$attempts = $_SESSION['login_attempts'] ?? 0;
if ($attempts >= 5) {
    // Bloqueia por 15 minutos
}
$_SESSION['login_attempts']++;
```

### 3. **Sanitização de Output em Views**
**Problema**: Alguns campos usam `{{ }}` sem escape. Se item title for `<script>...`, executará.
```php
// Cambiar: echo $item['title'];
// Por:     echo htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8');
```
**Impacto**: XSS prevention.

### 4. **Validação de image_url Mais Restritiva**
**Problema**: Aceita qualquer URL válida, incluindo data: URIs ou redirects maliciosos.
```php
// Adicionar whitelist:
$urlParts = parse_url($imageUrl);
if (!in_array($urlParts['scheme'] ?? '', ['http', 'https'])) {
    $errors['image_url'] = 'Apenas URLs HTTP/HTTPS permitidas';
}
```

---

## 🟠 Altas (Performance/Escalabilidade)

### 5. **N+1 Query Problem em Conversations**
**Problema**: `conversations.listForUser()` retorna conversas, mas cada conversa precisa de item e usuário info.
```php
// Atual (N+1):
$conversations = $repo->listForUser($userId); // Query 1
foreach ($conversations as $c) {
    $item = itemRepo->findById($c['item_id']); // Query N
    $user = userRepo->findById($c['owner_id']); // Query N
}

// Melhor:
$sql = <<<SQL
SELECT 
    c.*, 
    i.title, i.status, i.image_url,
    u.name, u.email
FROM conversations c
INNER JOIN items i ON i.id = c.item_id
INNER JOIN users u ON u.id = c.owner_id
WHERE c.interested_user_id = :user_id
ORDER BY c.updated_at DESC
SQL;
// Uma única query com JOINs
```

### 6. **Paginação Não Implementada**
**Problema**: `listPublic()` retorna TODOS os itens. Com 10k itens, fica 1.5MB de response.
```php
// Adicionar offset/limit:
public function listPublic(array $filters = [], int $page = 1, int $limit = 20): array {
    $offset = ($page - 1) * $limit;
    // ... WHERE ... LIMIT :limit OFFSET :offset
}
```

### 7. **Cache de Estatísticas do Dashboard**
**Problema**: `DashboardService.build()` faz 5 COUNT queries a cada acesso.
```php
// Cachear por 1 hora:
$cacheKey = "dashboard:{$userId}";
$cached = apcu_fetch($cacheKey);
if ($cached !== false) return $cached;

$data = [...]; // Fazer queries
apcu_store($cacheKey, $data, 3600);
return $data;
```

---

## 🟡 Médias (Código/Manutenibilidade)

### 8. **Transações em Operações Multi-Step**
**Problema**: Se `reservations.create()` falha mas `items.setStatus()` já rodou, BD inconsistente.
```php
// ReservationService::approve()
$this->pdo->beginTransaction();
try {
    $this->reservations->updateStatus(...);
    $this->items->setStatus(...);
    $this->pdo->commit();
} catch (Exception $e) {
    $this->pdo->rollBack();
    throw $e;
}
```

### 9. **Logging de Ações Críticas**
**Problema**: Sem logs, difícil debugar issues em produção.
```php
// Adicionar logs em AuthService, ReservationService
logger()->info('User login', ['user_id' => $userId, 'timestamp' => time()]);
logger()->error('Reservation approval failed', ['error' => $exception]);
```

### 10. **Mensagens de Erro Inconsistentes**
**Problema**: Alguns erros são em português, outros em inglês; faltam contextos.
**Solução**: Centralizar mensagens:
```php
// src/Messages/ErrorMessages.php
const AUTH_INVALID_CREDENTIALS = 'Email ou senha inválidos.';
const ITEM_NOT_FOUND = 'Item não encontrado.';
const RESERVATION_ALREADY_APPROVED = 'Já existe outra reserva aprovada.';
```

### 11. **Abstrair Lógica de Permissões**
**Problema**: `canApprove`, `canCancel`, `canComplete` espalhados em ConversationService.
```php
// Criar src/Policies/ReservationPolicy.php
class ReservationPolicy {
    public function canApprove(Reservation $res, User $user): bool { ... }
    public function canCancel(Reservation $res, User $user): bool { ... }
}
// Usar em Controller:
if (!$policy->canApprove($res, $user)) throw new UnauthorizedException();
```

### 12. **DTOs para Estruturar Dados**
**Problema**: Dados passam como arrays associativos. Sem type hints, fácil errar chaves.
```php
// src/DTOs/ItemDTO.php
class ItemDTO {
    public function __construct(
        public int $id,
        public string $title,
        public string $category,
        // ...
    ) {}
}

// Usar:
public function listPublic(array $filters): array {
    return array_map(fn ($row) => ItemDTO::fromRow($row), 
                     $this->repository->listPublic($filters));
}
```

---

## 🟢 Boas Futuras (Features)

### 13. **Soft Deletes**
Adicionar `deleted_at` em items, conversations. Preserva referential integrity.

### 14. **Notifications / Email**
Quando interessado contacta, enviar email ao dono. Quando reserva aprovada, notificar interessado.

### 15. **Rating & Reputação**
Após conclusão de transação, dono e interessado trocam ratings (1-5 stars).

### 16. **Busca Full-Text com Relevância**
SQLite suporta FTS5. Implementar para melhor ranking de busca.

### 17. **API REST**
Separar Controllers em APIControllers. Retornar JSON. Mobile-friendly.

### 18. **Testes Automatizados**
PHPUnit para Services, Repositories. Coverage > 80%.

---

## Resumo de Pontos de Entrada de Dados

| Entrada | Validação | Risco | Fix |
|---------|-----------|-------|-----|
| `$_POST['email']` | `FILTER_VALIDATE_EMAIL` | SQL Injection | Prepared statement ✓ |
| `$_POST['password']` | Length check | Brute force | Rate limiting ✗ |
| `$_GET['search']` | Trim + mb_strtolower | LIKE injection | Prepared statement ✓ |
| `$_POST['image_url']` | `FILTER_VALIDATE_URL` | Arbitrary URLs | Whitelist schemes ✗ |
| View output | None | XSS | htmlspecialchars ✗ |

---

## Conclusão

O projeto **TROQUE E DOA** demonstra uma arquitetura MVC **sólida e bem pensada** para um MVP. As responsabilidades foram bem divididas:

- **Bruno**: Camada crítica (Services, DB, Core) - 40%
- **Gabriel**: UX & Catálogo (Views, filtros, front-end) - 35%
- **Diogo**: Auth & Perfil (Autenticação, Dashboard) - 25%

**Pontos fortes**: Separação clara de concerns, prepared statements, use of dependency injection, sessão nativa segura.

**Próximos passos**: Implementar as correções críticas de segurança, refatorar N+1 queries, adicionar paginação, e estruturar testes automatizados.
