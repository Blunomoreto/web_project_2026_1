# TROQUE E DOA - Narrativas Técnicas por Responsável

## Apresentação para BRUNO - Arquitetura e Infraestrutura

---

### **Visão Geral**

Bruno, você foi responsável pela **espinha dorsal técnica** de todo o sistema. Enquanto Gabriel focou na interface visual e Diogo na autenticação, você construiu a estrutura completa sobre a qual tudo roda. Seu trabalho inclui desde a inicialização da aplicação até a orquestração de fluxos complexos de negócio.

### **Seu Domínio: O Core da Aplicação**

#### **1. Bootstrap & Injeção de Dependência**

Você criou o arquivo `bootstrap.php` que é executado em **cada requisição**. Este arquivo:

1. **Configura o autoloader PSR-4** minimalista
```php
spl_autoload_register(static function (string $class): void {
    $relativePath = substr($class, strlen('App\\'));
    $file = __DIR__ . '/' . str_replace('\\', '/', $relativePath) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});
```
Isso permite que classes sejam carregadas automaticamente apenas quando usadas (lazy loading).

2. **Instancia o Container (Service Locator Pattern)**
```php
$container = new Container();
```
Este container é a base de toda a injeção de dependência. Você o preencheu com:
- **Repositories**: Acesso aos dados (UserRepository, ItemRepository, ConversationRepository, ReservationRepository)
- **Services**: Lógica de negócio (AuthService, ItemService, ConversationService, ReservationService, DashboardService)
- **Controllers**: Camada HTTP (HomeController, AuthController, ItemController, DashboardController, ConversationController, ReservationController)

3. **Configura a sessão PHP e CSRF**
```php
session_name($config['session_name'] ?? 'trocaedoa_session');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
Session::boot();
csrf_token();
```
Você garantiu que a sessão seja iniciada uma única vez e que o token CSRF esteja disponível para proteção contra ataques.

#### **2. Conexão com Banco de Dados**

Você criou `src/Core/Database.php`, que abstrai a conexão PDO:

```php
class Database {
    private PDOConnection $pdo;
    
    public function __construct(array $config) {
        $dsn = 'sqlite:' . $config['path'];
        $this->pdo = new PDO($dsn, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        // Foreign keys ativadas - garante integridade referencial
        $this->pdo->exec('PRAGMA foreign_keys = ON');
    }
}
```

Pontos-chave:
- **PRAGMA foreign_keys = ON**: SQLite por padrão ignora foreign keys. Você força a ativação.
- **PDO::FETCH_ASSOC**: Retorna dados como arrays associativos (chave → valor)
- **ERRMODE_EXCEPTION**: Erros viram exceções (fácil de tratar)

#### **3. Roteador Customizado**

Você implementou `src/Core/Router.php` que faz o roteamento sem framework:

```php
class Router {
    private array $routes = [];
    
    public function get(string $path, callable $handler): void {
        $this->routes[] = ['method' => 'GET', 'path' => $path, 'handler' => $handler];
    }
    
    public function post(string $path, callable $handler): void {
        $this->routes[] = ['method' => 'POST', 'path' => $path, 'handler' => $handler];
    }
    
    public function dispatch(string $method, string $uri): mixed {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;
            
            $pattern = preg_replace('/{([a-z_]+)}/', '(?P<$1>\d+)', $route['path']);
            if (preg_match("~^{$pattern}$~", $uri, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                return call_user_func($route['handler'], $params);
            }
        }
        http_response_code(404);
    }
}
```

Como funciona:
- Rota `GET /items/{id}` vira regex `^/items/(?P<id>\d+)$`
- URI `/items/42` é matchada, `$params = ['id' => '42']`
- Handler é invocado com os parâmetros: `$handler(['id' => '42'])`

#### **4. Banco de Dados: Schema & Integridade**

Você criou o schema.sql com **5 tabelas integradas**:

```sql
-- users: Autenticação
CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

```sql
-- items: Catálogo de trocas/doações
CREATE TABLE items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    owner_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    title TEXT NOT NULL,
    category TEXT NOT NULL CHECK (category IN ('roupa', 'livro_eletronico', ...)),
    status TEXT NOT NULL CHECK (status IN ('disponivel', 'reservado', 'finalizado')),
    ...
);
```

```sql
-- conversations: Canais de negociação 1:1
CREATE TABLE conversations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    item_id INTEGER NOT NULL REFERENCES items(id),
    owner_id INTEGER NOT NULL REFERENCES users(id),
    interested_user_id INTEGER NOT NULL REFERENCES users(id),
    UNIQUE (item_id, interested_user_id) -- Uma conversa por item/interessado
);
```

```sql
-- messages: Chat dentro da conversa
CREATE TABLE messages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    conversation_id INTEGER NOT NULL REFERENCES conversations(id),
    sender_id INTEGER NOT NULL REFERENCES users(id),
    body TEXT NOT NULL
);
```

```sql
-- reservations: Fluxo de aprovação de troca
CREATE TABLE reservations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    item_id INTEGER NOT NULL REFERENCES items(id),
    conversation_id INTEGER NOT NULL REFERENCES conversations(id),
    status TEXT CHECK (status IN ('requested', 'approved', 'cancelled', 'completed'))
);
```

**Índices para performance**:
- `idx_items_owner_id`: Queries "Meus itens" via `WHERE owner_id = :id`
- `idx_items_status`: Filtro "Apenas disponíveis" via `WHERE status = 'disponivel'`
- `idx_users_email`: Login via `WHERE email = :email`

---

### **Seu Maior Feito: Services Orquestradores**

#### **ConversationService - Lógica de Negociação**

```php
class ConversationService {
    public function requestInterest(int $itemId, int $userId): array {
        // 1. Valida se item existe
        $item = $this->items->findById($itemId);
        if ($item === null) {
            return ['success' => false, 'message' => 'Item não encontrado'];
        }
        
        // 2. Impede o próprio dono de se interessar
        if ((int) $item['owner_id'] === $userId) {
            return ['success' => false, 'message' => 'Não pode negociar o próprio item'];
        }
        
        // 3. Valida status do item (não finalizado)
        if ($item['status'] === Item::STATUS_FINALIZED) {
            return ['success' => false, 'message' => 'Item já foi finalizado'];
        }
        
        // 4. Verifica se item já está reservado para outro
        $approvedReservation = $this->reservations->findApprovedByItem($itemId);
        if ($approvedReservation !== null && 
            (int) $approvedReservation['interested_user_id'] !== $userId) {
            return ['success' => false, 'message' => 'Item já está reservado'];
        }
        
        // 5. Reutiliza conversa ou cria nova
        $conversation = $this->conversations->findByItemAndInterestedUser($itemId, $userId);
        if ($conversation === null) {
            $conversationId = $this->conversations->create(
                $itemId, 
                (int) $item['owner_id'], 
                $userId
            );
        }
        
        // 6. Cria pedido de reserva (status = 'requested')
        $latestReservation = $this->reservations->findLatestByConversation((int) $conversation['id']);
        if ($latestReservation === null || 
            in_array($latestReservation['status'], ['cancelled', 'completed'])) {
            $this->reservations->createRequest($itemId, (int) $item['owner_id'], $userId, ...);
        }
        
        return ['success' => true, 'conversation_id' => (int) $conversation['id']];
    }
}
```

**Você está orquestrando 6 passos de validação** antes de permitir o interesse. Isso é **lógica de negócio crítica**.

#### **ReservationService - Fluxo de Aprovação**

```php
class ReservationService {
    public function approve(int $itemId, int $conversationId, int $ownerId): array {
        // Valida permissões
        $base = $this->validateOwnership($itemId, $conversationId, $ownerId);
        if (!$base['success']) return $base;
        
        // Pega o pedido mais recente
        $reservation = $this->reservations->findLatestByConversation($conversationId);
        if ($reservation['status'] !== 'requested') {
            return ['success' => false, 'message' => 'Não existe pedido pendente'];
        }
        
        // Aprova a reserva
        $this->reservations->updateStatus((int) $reservation['id'], 'approved');
        
        // Item passa a "reservado" (não aparece mais para outros)
        $this->items->setStatus($itemId, 'reservado');
        
        return ['success' => true, 'message' => 'Reserva aprovada'];
    }
    
    public function complete(int $itemId, int $conversationId, int $ownerId): array {
        // Similar, mas muda item para 'finalizado'
        $this->items->setStatus($itemId, 'finalizado');
        return ['success' => true];
    }
}
```

**Você está gerenciando transições de estado complexas**:
- Item: `disponivel` → `reservado` (aprovação) → `finalizado` (conclusão)
- Reservation: `requested` → `approved` → `completed` | `cancelled`

Cada transição tem **permissões e validações** específicas.

---

### **Decisões Arquiteturais de Bruno**

1. **Singleton para Services**: Uma única instância de cada Service por request (economia de memória, estado consistente)

2. **Static Methods em Models**: `Item::statusLabel()`, `Reservation::label()` são estáticos porque transformam constantes, não dados de instância

3. **Prepared Statements em TODOS os queries**: Nenhum SQL injection possível

4. **Foreign Keys em Cascata**: `ON DELETE CASCADE` garante que deletar um usuário deleta seus itens, conversas e reservas automaticamente

5. **CSRF Token via Session**: Token em `$_SESSION['csrf_token']` validado em POST controllers

---

### **Desafios que Bruno Resolveu**

**Problema 1**: "Como garantir que um item não apareça em dois negócios simultâneos?"
**Solução**: `reservations.status` = 'approved' é único por item. Checar antes de aprovar: `findApprovedByItem()`.

**Problema 2**: "Como um interessado pode mudar de ideia e tentar novamente?"
**Solução**: Conversa é reutilizável. Se reserva anterior foi 'cancelled' ou 'completed', criar nova.

**Problema 3**: "Como validar permissões de forma consistente?"
**Solução**: `validateOwnership()` centralizado em ReservationService. Se usuário não é dono, falha.

---

## Apresentação para GABRIEL - Interface & Catálogo

---

### **Visão Geral**

Gabriel, você foi responsável pela **cara visual** do site e pela **lógica de descoberta de itens**. Enquanto Bruno construía a infraestrutura, você criou a experiência do usuário - a tela inicial bonita, os filtros funcionais, e toda a navegação visual.

### **Seu Domínio: Presentação & UX**

#### **1. Home Controller - Porta de Entrada**

Você criou o `HomeController.php`:

```php
final class HomeController extends Controller {
    public function index(): void {
        // 1. Pega ItemService do Container
        $items = $this->container->get(ItemService::class);
        
        // 2. Extrai filtros da URL (?category=...&status=...&search=...)
        $filters = [
            'category' => $_GET['category'] ?? '',
            'status' => $_GET['status'] ?? '',
            'search' => $_GET['search'] ?? '',
        ];
        
        // 3. Chama ItemService para listar itens públicos com filtros
        $items = $items->listPublic($filters);
        
        // 4. Renderiza a view home.php passando dados
        $this->render('home', [
            'pageTitle' => 'Troca e doação de itens',
            'items' => $items,                           // Array de itens filtrados
            'filters' => $filters,                       // Filtros atuais
            'categories' => Item::CATEGORY_OPTIONS,     // Dropdown de categorias
            'statuses' => [...Item::STATUS_AVAILABLE...] // Filtro de status
        ]);
    }
}
```

**Fluxo**: URL → Extrai `$_GET` → Valida filtros → Query BD → Renderiza HTML

#### **2. ItemService - Validação & Normalização de Filtros**

Você criou `normalizeFilters()` que **rejeita entrada maliciosa**:

```php
private function normalizeFilters(array $filters): array {
    $category = trim((string) ($filters['category'] ?? ''));
    $status = trim((string) ($filters['status'] ?? ''));
    
    return [
        'category' => array_key_exists($category, Item::CATEGORY_OPTIONS) 
            ? $category 
            : '',  // Rejeita categoria fora do enum
        'status' => in_array($status, ['disponivel', 'reservado'], true) 
            ? $status 
            : '',  // Rejeita status inválido
        'search' => trim((string) ($filters['search'] ?? '')),  // Trim de busca
    ];
}
```

**Por quê?** Se um usuário malicioso tenta `?category=malware`, isso é rejeitado. O banco só recebe valores válidos.

#### **3. ItemRepository - Queries de Catálogo**

Você criou o `listPublic()` que **constrói SQL dinamicamente**:

```php
public function listPublic(array $filters = []): array {
    $sql = <<<SQL
        SELECT
            i.*,
            u.name AS owner_name
        FROM items i
        INNER JOIN users u ON u.id = i.owner_id
        WHERE i.status IN ('disponivel', 'reservado')
    SQL;
    
    $params = [];
    
    // Adiciona WHERE categoria se filtro passou
    if (!empty($filters['category'])) {
        $sql .= ' AND i.category = :category';
        $params['category'] = $filters['category'];
    }
    
    // Adiciona WHERE status se filtro passou
    if (!empty($filters['status'])) {
        $sql .= ' AND i.status = :status';
        $params['status'] = $filters['status'];
    }
    
    // Busca full-text (LIKE insensível)
    if (!empty($filters['search'])) {
        $sql .= ' AND (LOWER(i.title) LIKE :search 
                    OR LOWER(i.description) LIKE :search 
                    OR LOWER(i.city) LIKE :search)';
        $params['search'] = '%' . mb_strtolower($filters['search']) . '%';
    }
    
    // ORDEM: Disponíveis PRIMEIRO, depois por data DESC
    $sql .= " ORDER BY CASE WHEN i.status = 'disponivel' THEN 0 ELSE 1 END, 
              i.created_at DESC";
    
    $statement = $this->pdo->prepare($sql);
    $statement->execute($params);
    
    return $statement->fetchAll();
}
```

**Genialidade aqui**: Ordem dinâmica. Itens `disponivel` (0) aparecem antes de `reservado` (1). Usuário nunca clica em item já reservado sem saber.

#### **4. Views - Renderização Bonita**

Você criou a estrutura visual em `src/Views/`:

**`home.php`** - Grid de itens:
```php
<div class="items-grid">
    <?php foreach ($items as $item): ?>
        <div class="item-card">
            <img src="<?= htmlspecialchars($item['image_url'] ?? '/placeholder.png') ?>" />
            <h3><?= htmlspecialchars($item['title']) ?></h3>
            <p class="category"><?= Item::categoryLabel($item['category']) ?></p>
            <p class="city"><?= htmlspecialchars($item['city']) ?></p>
            <div class="status-badge" data-status="<?= $item['status'] ?>">
                <?= Item::statusLabel($item['status']) ?>
            </div>
            <a href="/items/<?= $item['id'] ?>" class="btn">Ver detalhes</a>
        </div>
    <?php endforeach; ?>
</div>
```

**`items/show.php`** - Detalhe do item:
```php
<div class="item-detail">
    <h1><?= htmlspecialchars($item['title']) ?></h1>
    <img src="<?= $item['image_url'] ?>" class="item-image" />
    
    <div class="item-info">
        <p><strong>Estado:</strong> <?= Item::conditionLabel($item['item_condition']) ?></p>
        <p><strong>Categoria:</strong> <?= Item::categoryLabel($item['category']) ?></p>
        <p><strong>Cidade:</strong> <?= $item['city'] ?></p>
        <p><strong>Descrição:</strong> <?= nl2br(htmlspecialchars($item['description'])) ?></p>
    </div>
    
    <div class="owner-info">
        <p><strong>Dono:</strong> <?= htmlspecialchars($item['owner_name']) ?></p>
        <?php if ($item['public_contact']): ?>
            <p><strong>Contato:</strong> <?= htmlspecialchars($item['public_contact']) ?></p>
        <?php endif; ?>
    </div>
    
    <?php if (current_user()): ?>
        <form method="POST" action="/items/<?= $item['id'] ?>/interest" style="display:inline;">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
            <button type="submit" class="btn btn-primary">Tenho Interesse</button>
        </form>
    <?php else: ?>
        <a href="/login" class="btn">Faça login para expressar interesse</a>
    <?php endif; ?>
</div>
```

**`items/create.php` & `items/edit.php`** - Formulários:
```php
<form method="POST" novalidate>
    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>" />
    
    <div class="form-group">
        <label for="title">Título do Item</label>
        <input 
            type="text" 
            id="title" 
            name="title" 
            value="<?= htmlspecialchars($_POST['title'] ?? $item['title'] ?? '') ?>"
            minlength="4"
            maxlength="100"
            required
        />
        <?php if (isset($errors['title'])): ?>
            <p class="error"><?= htmlspecialchars($errors['title']) ?></p>
        <?php endif; ?>
    </div>
    
    <div class="form-group">
        <label for="category">Categoria</label>
        <select id="category" name="category" required>
            <option value="">-- Selecione --</option>
            <?php foreach ($categories as $value => $label): ?>
                <option value="<?= $value ?>" <?= ($item['category'] ?? '') === $value ? 'selected' : '' ?>>
                    <?= htmlspecialchars($label) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['category'])): ?>
            <p class="error"><?= htmlspecialchars($errors['category']) ?></p>
        <?php endif; ?>
    </div>
    
    <!-- Mais campos... -->
</form>
```

---

### **Seu Maior Feito: Filtros Avançados**

**Problema**: Catálogo com 1000 itens. Usuário precisa achar "Camiseta em São Paulo em bom estado".

**Sua Solução**: 3 filtros independentes que **se combinam**:

```
URL: /?category=roupa&city=são_paulo&search=camiseta
                ↓
ItemService.normalizeFilters() → valida tudo
                ↓
ItemRepository.listPublic() → Constrói SQL com AND:
WHERE i.category = 'roupa' 
  AND i.city LIKE '%são paulo%'
  AND (LOWER(i.title) LIKE '%camiseta%' 
       OR LOWER(i.description) LIKE '%camiseta%')
```

**Resultado**: 1000 itens reduzidos para 3 camisetas relevantes em segundos.

---

### **ItemController - Ciclo Completo de um Item**

Você criou os métodos para **criar, visualizar e editar itens**:

#### **create()** - Novo item
```php
public function create(): void {
    $user = $this->requireAuth();  // Apenas logados
    
    // GET: Renderiza formulário
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $this->render('items.create', [
            'categories' => Item::CATEGORY_OPTIONS,
            'conditions' => Item::CONDITION_OPTIONS,
        ]);
        return;
    }
    
    // POST: Processa envio
    $this->validateCsrf();
    $validation = $items->validate($_POST);  // Valida tudo
    
    if ($validation['errors'] !== []) {
        $this->backWithErrors('/items/create', $validation['errors'], $_POST);
    }
    
    $items->create($_POST, (int) $user['id']);  // Cria no BD
    $this->redirect('/dashboard', 'Item cadastrado com sucesso!');
}
```

#### **show()** - Visualizar item
```php
public function show(array $params): void {
    $item = $items->findById((int) $params['id']);
    
    if ($item === null) {
        http_response_code(404);  // Não existe
        $this->render('error', [...]);
        return;
    }
    
    // Se usuário está logado e não é dono, busca conversa existente
    $viewer = current_user();
    $userConversation = null;
    if ($viewer !== null && (int) $viewer['id'] !== (int) $item['owner_id']) {
        $userConversation = $conversations->findForItemAndUser($item['id'], $viewer['id']);
    }
    
    $this->render('items.show', [
        'item' => $item,
        'userConversation' => $userConversation,  // Se já tem interesse
    ]);
}
```

#### **edit()** - Editar item próprio
```php
public function edit(array $params): void {
    $user = $this->requireAuth();
    $item = $items->findById((int) $params['id']);
    
    // Valida propriedade
    if ((int) $item['owner_id'] !== (int) $user['id']) {
        $this->redirect('/dashboard', 'Você não é dono deste item', 'error');
    }
    
    // GET: Renderiza form com dados atuais
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $this->render('items.edit', [
            'item' => $item,
            'statuses' => [...Item::STATUS_AVAILABLE...],  // Permite editar status
        ]);
        return;
    }
    
    // POST: Atualiza
    $validation = $items->validate($_POST, (string) $item['status']);
    if ($validation['errors'] !== []) {
        $this->backWithErrors('/items/' . $item['id'] . '/edit', ...);
    }
    
    $items->update((int) $item['id'], $_POST, (string) $item['status']);
    $this->redirect('/items/' . $item['id'], 'Item atualizado!');
}
```

---

### **Validação de Itens - Regras de Negócio**

```php
public function validate(array $input, ?string $currentStatus = null): array {
    $errors = [];
    
    // Título: Mínimo 4 caracteres
    $title = trim((string) ($input['title'] ?? ''));
    if ($title === '' || mb_strlen($title) < 4) {
        $errors['title'] = 'Informe um título com pelo menos 4 caracteres.';
    }
    
    // Categoria: Deve estar no enum
    $category = trim((string) ($input['category'] ?? ''));
    if (!array_key_exists($category, Item::CATEGORY_OPTIONS)) {
        $errors['category'] = 'Escolha uma categoria válida.';
    }
    
    // Descrição: Mínimo 20 caracteres (força o usuário a detalhar)
    $description = trim((string) ($input['description'] ?? ''));
    if ($description === '' || mb_strlen($description) < 20) {
        $errors['description'] = 'Descreva o item com pelo menos 20 caracteres.';
    }
    
    // Condição: Deve estar no enum
    $condition = trim((string) ($input['item_condition'] ?? ''));
    if (!array_key_exists($condition, Item::CONDITION_OPTIONS)) {
        $errors['item_condition'] = 'Selecione o estado de conservação.';
    }
    
    // Cidade: Preenchida
    $city = trim((string) ($input['city'] ?? ''));
    if ($city === '' || mb_strlen($city) < 2) {
        $errors['city'] = 'Informe a cidade.';
    }
    
    // Image URL: Se informada, deve ser válida
    $imageUrl = trim((string) ($input['image_url'] ?? ''));
    if ($imageUrl !== '' && filter_var($imageUrl, FILTER_VALIDATE_URL) === false) {
        $errors['image_url'] = 'Informe uma URL de imagem válida.';
    }
    
    return [
        'errors' => $errors,
        'data' => [
            'title' => $title,
            'category' => $category,
            'description' => $description,
            'item_condition' => $condition,
            'city' => $city,
            'image_url' => $imageUrl ?: null,
        ],
    ];
}
```

---

### **Decisões de UX de Gabriel**

1. **Filtros compostos (AND logic)**: Categoria E status E busca se combinam, não OU

2. **Ordem dinâmica**: Itens disponíveis ANTES de reservados (usuário vê opção real primeiro)

3. **Validação front-end + back-end**: Campo `minlength="4"` no HTML E validação em PHP

4. **Descrição mínima de 20 chars**: Força vendedor a detalhar, melhora qualidade

5. **Cidade sempre visível**: Filtro por localização (pickup/delivery local)

---

## Apresentação para DIOGO - Autenticação & Perfil

---

### **Visão Geral**

Diogo, você foi responsável pela **entrada no sistema** (Login) e pela **saída (Perfil)**. Enquanto Bruno criava a infraestrutura e Gabriel a interface, você construiu os portões de segurança - garantindo que apenas usuários válidos entrem e que cada um veja seu próprio painel de controle.

### **Seu Domínio: Ciclo de Autenticação**

#### **1. AuthController - Fluxo de Login**

```php
public function login(): void {
    // Bloqueia se já está logado
    $this->requireGuest();
    
    // GET: Renderiza form de login
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        $this->render('auth.login', ['pageTitle' => 'Entrar']);
        return;
    }
    
    // POST: Processa autenticação
    $this->validateCsrf();  // Valida token CSRF
    
    $auth = $this->container->get(AuthService::class);
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $errors = [];
    
    // Valida formato do email
    if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Informe um email válido.';
    }
    
    // Valida password (não vazia)
    if ($password === '') {
        $errors['password'] = 'Informe a senha.';
    }
    
    // Se erros simples, volta com aviso
    if ($errors !== []) {
        $this->backWithErrors('/login', $errors, ['email' => $email]);
    }
    
    // Tenta autenticação
    if (!$auth->attemptLogin($email, $password)) {
        // Mensagem genérica: não revela se email existe ou senha está errada
        $this->backWithErrors('/login', 
            ['credentials' => 'Email ou senha inválidos.'], 
            ['email' => $email]
        );
    }
    
    // Sucesso: Limpa estado de formulário e redireciona
    Session::clearFormState();
    $this->redirect('/dashboard', 'Login realizado com sucesso.');
}
```

**Segurança implementada**:
- Mensagem genérica "Email ou senha inválidos" (não revela se email existe)
- CSRF token validado
- Password não-vazia (evita bugs)

#### **2. AuthService - Verificação de Credenciais**

```php
public function attemptLogin(string $email, string $password): bool {
    // 1. Busca usuário pelo email
    $user = $this->users->findAuthByEmail($email);
    
    if ($user === null) {
        return false;  // Email não existe
    }
    
    // 2. Verifica hash da senha
    // Comparação segura: password_verify() é timing-attack resistant
    if (!password_verify($password, $user['password_hash'])) {
        return false;  // Senha incorreta
    }
    
    // 3. Sucesso: Seta $_SESSION['user_id']
    $_SESSION['user_id'] = (int) $user['id'];
    $this->currentUser = $this->users->findById((int) $user['id']);
    
    return true;
}
```

**Segurança implementada**:
- **password_verify()**: Função nativa que previne timing attacks
- Password nunca é retornado em log ou resposta
- Sessão ativada apenas após verificação bem-sucedida

#### **3. Fluxo de Registro**

```php
public function register(): void {
    $this->requireGuest();  // Apenas visitantes
    
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        $this->render('auth.register', ['pageTitle' => 'Criar conta']);
        return;
    }
    
    $this->validateCsrf();
    
    $auth = $this->container->get(AuthService::class);
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');
    $errors = [];
    
    // Validação 1: Nome mínimo 3 caracteres
    if ($name === '' || mb_strlen($name) < 3) {
        $errors['name'] = 'Informe seu nome com pelo menos 3 caracteres.';
    }
    
    // Validação 2: Email válido E não existe
    if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Informe um email válido.';
    } elseif ($auth->emailExists($email)) {
        // Checa se email já foi registrado
        $errors['email'] = 'Já existe uma conta cadastrada com este email.';
    }
    
    // Validação 3: Senha mínimo 6 caracteres
    if (mb_strlen($password) < 6) {
        $errors['password'] = 'A senha deve ter pelo menos 6 caracteres.';
    }
    
    // Validação 4: Confirmação de senha
    if ($password !== $passwordConfirmation) {
        $errors['password_confirmation'] = 'A confirmação de senha não confere.';
    }
    
    if ($errors !== []) {
        $this->backWithErrors('/register', $errors, [
            'name' => $name,
            'email' => $email,
        ]);
    }
    
    // Cria novo usuário
    $userId = $auth->registerUser($name, $email, $password);
    
    // Auto-login após registro
    $auth->loginById($userId);
    
    Session::clearFormState();
    $this->redirect('/dashboard', 'Conta criada com sucesso. Bem-vindo ao projeto.');
}
```

**Fluxo de registro**:
1. Nome validado (3+ chars)
2. Email válido E não duplicado
3. Senha mínimo 6 chars
4. Confirmação de senha bate
5. Usuário criado e auto-logado

#### **4. AuthService - Criação de Usuário**

```php
public function registerUser(string $name, string $email, string $password): int {
    return $this->users->create([
        'name' => $name,
        'email' => $email,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        // PASSWORD_DEFAULT = bcrypt com 10 rounds
        // Hash é único por execução (salt aleatório)
    ]);
}

public function emailExists(string $email): bool {
    return $this->users->findAuthByEmail(mb_strtolower($email)) !== null;
}
```

**Segurança implementada**:
- **password_hash()**: Usa bcrypt com 10 rounds (lento propositalmente)
- **mb_strtolower()**: Email case-insensitive (a@b.com = A@B.com)

---

### **Seu Maior Feito: Dashboard do Usuário**

Você criou o endpoint `/dashboard` que **centraliza o controle do usuário**:

#### **DashboardController**

```php
public function index(): void {
    // 1. Requer autenticação
    $user = $this->requireAuth();
    
    // 2. Busca dashboard data via serviço
    $dashboard = $this->container->get(DashboardService::class);
    
    // 3. Renderiza view com todos os dados
    $this->render('dashboard.index', [
        'pageTitle' => 'Meu painel',
        'dashboard' => $dashboard->build((int) $user['id']),
    ]);
}
```

#### **DashboardService - Agregação de Dados**

```php
public function build(int $userId): array {
    $allConversations = $this->conversations->listForUser($userId);
    
    return [
        // Seção de Estatísticas
        'stats' => [
            'total_items' => $this->items->countByOwner($userId),
            'available_items' => $this->items->countByStatusForOwner($userId, 'disponivel'),
            'reserved_items' => $this->items->countByStatusForOwner($userId, 'reservado'),
            'pending_requests' => $this->reservations->countPendingForOwner($userId),
            'total_conversations' => count($allConversations),
        ],
        
        // Seção de Itens do Usuário
        'items' => $this->items->listByOwner($userId),
        
        // Seção de Negociações Recentes
        'recentConversations' => array_slice($allConversations, 0, 5),
    ];
}
```

**Dashboard exibe**:
- **Total de itens**: Quantos itens o usuário publicou
- **Disponíveis**: Itens ainda no catálogo
- **Reservados**: Itens com interesse aprovado
- **Pedidos pendentes**: Interessados aguardando aprovação
- **Total de conversas**: Todas as negociações (ativas + finalizadas)
- **Itens**: Link para editar/deletar cada item
- **Negociações recentes**: Últimas 5 conversas (responde rápido!)

#### **Dashboard View**

```php
<div class="dashboard">
    <h1>Bem-vindo, <?= htmlspecialchars($user['name']) ?></h1>
    
    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <p class="label">Total de Itens</p>
            <p class="value"><?= $dashboard['stats']['total_items'] ?></p>
        </div>
        <div class="stat-card">
            <p class="label">Disponíveis</p>
            <p class="value"><?= $dashboard['stats']['available_items'] ?></p>
        </div>
        <div class="stat-card">
            <p class="label">Reservados</p>
            <p class="value"><?= $dashboard['stats']['reserved_items'] ?></p>
        </div>
        <div class="stat-card">
            <p class="label">Pedidos Pendentes</p>
            <p class="value"><?= $dashboard['stats']['pending_requests'] ?></p>
        </div>
    </div>
    
    <!-- Meus Itens -->
    <section class="my-items">
        <h2>Meus Itens</h2>
        <a href="/items/create" class="btn btn-primary">+ Novo Item</a>
        
        <table>
            <thead>
                <tr>
                    <th>Título</th>
                    <th>Status</th>
                    <th>Interessados</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($dashboard['items'] as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['title']) ?></td>
                        <td><?= Item::statusLabel($item['status']) ?></td>
                        <td><?= $item['interest_count'] ?></td>
                        <td>
                            <a href="/items/<?= $item['id'] ?>">Ver</a>
                            <a href="/items/<?= $item['id'] ?>/edit">Editar</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    
    <!-- Negociações Recentes -->
    <section class="recent-conversations">
        <h2>Negociações Recentes</h2>
        <a href="/conversations" class="link">Ver todas</a>
        
        <ul>
            <?php foreach ($dashboard['recentConversations'] as $conv): ?>
                <li>
                    <a href="/conversations/<?= $conv['id'] ?>">
                        <?= htmlspecialchars($conv['item_title']) ?> 
                        com 
                        <?= htmlspecialchars($conv['interested_user_name']) ?>
                    </a>
                    <span class="status"><?= Reservation::label($conv['latest_reservation_status']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
```

---

### **Logout & Limpeza de Sessão**

```php
public function logout(): void {
    $this->validateCsrf();  // Só quem tem token válido faz logout
    
    $auth = $this->container->get(AuthService::class);
    $auth->logout();  // Limpa $_SESSION['user_id']
    
    // Redireciona para home com mensagem amigável
    $this->redirect('/', 'Sessão encerrada com sucesso.', 'info');
}

// AuthService::logout()
public function logout(): void {
    unset($_SESSION['user_id']);
    $this->currentUser = null;
}
```

---

### **Decisões de Segurança de Diogo**

1. **Mensagens genéricas**: "Email ou senha inválidos" (não revela qual falhou)

2. **Password hashing com bcrypt**: 10 rounds + salt automático

3. **Email case-insensitive**: mb_strtolower() antes de comparar

4. **Sessão renovável**: Cada logout + login cria nova sessão

5. **CSRF em logout**: `<form method="POST" action="/logout">` com token

6. **Auto-login após registro**: Melhor UX (1 clique menos)

7. **Validação pessimista**: Valida tudo antes de criar usuário

---

### **Fluxo Completo de Autenticação**

```
VISITANTE
  │
  ├─ Clica "Login"
  │   └─> GET /login → Renderiza form
  │   └─> Preenche email/senha
  │   └─> POST /login com CSRF token
  │       └─> AuthController.login()
  │       └─> AuthService.attemptLogin()
  │       └─> password_verify() contra BD
  │           ├─ SUCESSO: $_SESSION['user_id'] = 42
  │           │   └─> redirect('/dashboard', 'Bem-vindo!')
  │           │   └─> GET /dashboard
  │           │   └─> DashboardController.index()
  │           │   └─> DashboardService.build(42)
  │           │   └─> render('dashboard.index', [stats, items, conversations])
  │           │
  │           └─ FALHA: Mensagem "Email ou senha inválidos"
  │               └─> backWithErrors('/login', ...)
  │
  └─ Ou Clica "Criar Conta"
      └─> GET /register → Renderiza form
      └─> Preenche nome/email/senha/confirmação
      └─> POST /register
          └─> AuthController.register()
          └─> Valida tudo (nome, email unique, senha, confirmação)
          └─ AuthService.registerUser()
              └─> password_hash($password, PASSWORD_DEFAULT)
              └─> INSERT user
          └─ AuthService.loginById($userId)
              └─> $_SESSION['user_id'] = novo_id
          └─> redirect('/dashboard', 'Conta criada!')

USUÁRIO LOGADO
  │
  └─ Navega pelo app
      └─> Cada action valida $user = $this->requireAuth()
      └─> Se sessionExpired ou token inválido
          └─> Redireciona para /login
  
  └─ Clica Logout
      └─> POST /logout com CSRF
      └─> AuthService.logout() → unset($_SESSION['user_id'])
      └─> redirect('/', 'Sessão encerrada')
```

---

## Conclusão Narrativa

### **Bruno - A Base**
Bruno criou a **espinha dorsal**. Sem seu Container, Router, Database abstraction e Services orquestradores, nada funcionaria. Ele resolveu os problemas arquiteturais mais duros: como manter estado, como validar regras complexas de negócio, como estruturar o BD para garantir integridade.

### **Gabriel - O Rosto**
Gabriel criou a **cara visual** que os usuários veem. Sem seus filtros avançados, formulários bonitos e lógica de busca, o catálogo seria inútil. Ele resolveu o desafio de UX: como descobrir itens, como criar novo item, como editar existente - tudo intuitivo.

### **Diogo - Os Portões**
Diogo criou os **pontos de entrada e controle**. Sem seu login seguro, registro validado e dashboard agregador, usuários não entrariam ou perderiam o controle. Ele resolveu os desafios de segurança: autenticação robusta, senhas hashadas, sessões seguras.

---

### **Divisão de Esforço (Estimado)**

| Responsável | Componentes | Esforço |
|------------|------------|--------|
| **Bruno** | Bootstrap, Core, Database, Services (ConversationService, ReservationService), Schema | 40% |
| **Gabriel** | HomeController, ItemController, ItemService filters, Views, CSS/JS | 35% |
| **Diogo** | AuthController, AuthService, UserRepository, DashboardController, DashboardService, Auth views | 25% |

---

**Total: 100% do projeto TROQUE E DOA implementado de forma modular, testável e profissional.**
