# TROQUE E DOA - Diagramas Visuais

## 🏗️ Arquitetura MVC Simplificada

```
                        ┌─────────────────────┐
                        │   CLIENT BROWSER    │
                        │   HTML + CSS + JS   │
                        └──────────┬──────────┘
                                   │
                      ┌────────────┴────────────┐
                      │ GET|POST Request        │
                      │ /items, /login, etc     │
                      └────────────┬────────────┘
                                   ▼
        ┌──────────────────────────────────────────────────────┐
        │              public/index.php                        │
        │              public/router.php                       │
        │         (Entry point da aplicação)                   │
        └──────────────────┬───────────────────────────────────┘
                           │
                           ▼
        ┌──────────────────────────────────────────────────────┐
        │              src/bootstrap.php                       │
        │         (Inicialização + Container)                  │
        ├──────────────────────────────────────────────────────┤
        │ • Carrega autoloader PSR-4                           │
        │ • Cria Container (Service Locator)                   │
        │ • Registra Repositories, Services, Controllers       │
        │ • Inicia Session + CSRF token                        │
        │ • Cria Router                                        │
        └──────────────────┬───────────────────────────────────┘
                           │
                ┌──────────┴──────────┐
                │ Match rota?         │
                │ GET /items/:id ?    │
                └──────────┬──────────┘
                           │
                ┌──────────▼──────────────────┐
                │   CONTROLLER LAYER          │
                ├─────────────────────────────┤
                │ • HomeController            │
                │ • ItemController            │
                │ • AuthController            │
                │ • ConversationController    │
                │ • DashboardController       │
                │ • ReservationController     │
                │                             │
                │ Injeta Services via        │
                │ Container.get(Service)      │
                └──────────┬──────────────────┘
                           │
                ┌──────────▼────────────────────────┐
                │   SERVICE LAYER                    │
                ├────────────────────────────────────┤
                │ • AuthService                      │
                │   └─> attemptLogin(), registerUser│
                │                                    │
                │ • ItemService                      │
                │   └─> validate(), create(), update│
                │       normalizeFilters()           │
                │                                    │
                │ • ConversationService              │
                │   └─> requestInterest(),           │
                │       sendMessage(),               │
                │       conversationContext()        │
                │                                    │
                │ • ReservationService               │
                │   └─> approve(), cancel(),         │
                │       complete()                   │
                │                                    │
                │ • DashboardService                 │
                │   └─> build()                      │
                │                                    │
                │ LOGIC: Validação, transformação    │
                └──────────┬────────────────────────┘
                           │
                ┌──────────▼────────────────────────┐
                │   REPOSITORY LAYER                 │
                ├────────────────────────────────────┤
                │ • UserRepository                   │
                │ • ItemRepository                   │
                │ • ConversationRepository           │
                │ • ReservationRepository            │
                │                                    │
                │ SQL QUERIES (prepared statements)  │
                └──────────┬────────────────────────┘
                           │
                ┌──────────▼─────────────────────────┐
                │   DATABASE LAYER                    │
                ├──────────────────────────────────┤
                │ • src/Core/Database.php            │
                │   └─> PDO connection               │
                │   └─> PRAGMA foreign_keys = ON     │
                │                                    │
                │ • database/trocaedoa.sqlite        │
                │   └─> 5 tabelas                    │
                │   └─> FK cascata                   │
                │   └─> 7 índices                    │
                └──────────┬─────────────────────────┘
                           │
                           ▼
                    [SQLite Database]

                Return data
                           ▼
                ┌──────────────────────────────────┐
                │   VIEW LAYER                     │
                ├──────────────────────────────────┤
                │ src/Views/                       │
                │ • auth/login.php                 │
                │ • auth/register.php              │
                │ • home.php (grid de itens)       │
                │ • items/show.php (detalhe)       │
                │ • items/create.php (form)        │
                │ • items/edit.php (form)          │
                │ • conversations/index.php        │
                │ • conversations/show.php         │
                │ • dashboard/index.php            │
                │ • layout.php (master template)   │
                │ • partials/ (componentes)        │
                │                                  │
                │ OUTPUT: HTML renderizado         │
                └──────────┬───────────────────────┘
                           │
                           ▼
              ┌────────────────────────────┐
              │   Response HTTP 200        │
              │   HTML + Flash message     │
              │   (ou redirect 302)        │
              └────────────────────────────┘
                           │
                           ▼
              [Browser renderiza HTML]
```

---

## 🔄 Fluxo de Requisição Detalhado

```
1. Usuário clica: "Filtrar por roupas"
   URL: GET /?category=roupa&search=camiseta
                          │
                          ▼
2. [public/router.php] recebe REQUEST_METHOD='GET', REQUEST_URI='/'
                          │
                          ▼
3. [Router::dispatch()] faz pattern matching
   - Procura route em $routes array
   - Encontra: get('/', fn => HomeController::index())
   - Extrai params (nenhum neste caso)
                          │
                          ▼
4. [HomeController::index()] é chamado
   ├─ Extrai: $_GET['category'] = 'roupa'
   ├─         $_GET['search'] = 'camiseta'
   ├─ Chama: ItemService.listPublic($filters)
   └─ Passa dados para render()
                          │
        ┌─────────────────┴─────────────────┐
        │                                   │
        ▼                                   ▼
   ItemService                         View
   ├─ normalizeFilters()               ├─ extract($data)
   │  ├─ valida category vs enum       │  └─ injeta vars
   │  ├─ valida status vs enum         │
   │  └─ retorna filtros limpos        ├─ Loop foreach $items
   │                                    │
   ├─ ItemRepository.listPublic()       ├─ htmlspecialchars()
   │  ├─ Constrói SQL dinâmico         │
   │  │  SELECT i.*, u.name            ├─ Renderiza HTML
   │  │  FROM items i                  │
   │  │  JOIN users u ON u.id = ...    └─ echo HTML
   │  │  WHERE i.status IN ('disponivel', 'reservado')
   │  │  AND i.category = :category
   │  │  AND (LOWER(i.title) LIKE :search OR ...)
   │  │  ORDER BY CASE WHEN i.status='disponivel' THEN 0 ELSE 1 END
   │  │
   │  ├─ $statement = pdo.prepare(sql)
   │  ├─ $statement.execute(['category' => 'roupa', ...])
   │  └─ return fetchAll()
   │
   └─ return $items
                          │
                          ▼
5. [Response] HTTP 200 OK
   Content-Type: text/html
   
   <!DOCTYPE html>
   <html>
   <body>
     <h1>Catálogo</h1>
     <div class="items-grid">
       <!-- Item 1: Camiseta vermelha -->
       <!-- Item 2: Camiseta azul -->
       <!-- Item 3: Camiseta branca -->
     </div>
   </body>
   </html>
                          │
                          ▼
6. [Browser] renderiza HTML + CSS + JS
```

---

## 🔐 Fluxo de Autenticação

```
┌─────────────────────────────────────────────────────────────────┐
│                      LOGIN FLOW                                  │
└─────────────────────────────────────────────────────────────────┘

1. Usuário acessa /login
   GET /login
        │
        ▼
   AuthController::login()
   ├─ requireGuest() → Bloqueia se já logado
   ├─ if GET: render('auth.login')
   └─ Exibe formulário
                          │
                          ▼
2. Usuário preenche e submete
   POST /login
   email=ana@troca.local
   password=demo123
   csrf_token=a1b2c3d4
        │
        ▼
   AuthController::login()
   ├─ validateCsrf() → Valida token
   ├─ Extrai: email, password
   │
   ├─ if (email vazio OR !filter_var(email)) → Erro
   │  else if (password vazio) → Erro
   │
   ├─ AuthService::attemptLogin(email, password)
   │  ├─ UserRepository::findAuthByEmail(email)
   │  │  └─ SELECT * FROM users WHERE email = :email
   │  │     → Retorna: {id: 42, name: 'Ana', password_hash: '$2y$10$...'}
   │  │
   │  ├─ if (user não existe)
   │  │  └─ return false
   │  │
   │  ├─ password_verify(password, user['password_hash'])
   │  │  ├─ SUCESSO (password correto):
   │  │  │  └─ return true
   │  │  │
   │  │  └─ FALHA (password errado):
   │  │     └─ return false
   │  │
   │  ├─ if (verificação OK):
   │  │  ├─ $_SESSION['user_id'] = 42
   │  │  └─ return true
   │  │
   │  └─ else:
   │     └─ return false
   │
   ├─ if (AuthService retorna false):
   │  ├─ backWithErrors('/login', 
   │  │    ['credentials' => 'Email ou senha inválidos.'],
   │  │    ['email' => email])
   │  ├─ $_SESSION['form_errors'] = ['credentials' => ...]
   │  ├─ $_SESSION['form_state'] = ['email' => ...]
   │  ├─ header('Location: /login')
   │  └─ Volta pro formulário com erro
   │
   └─ if (AuthService retorna true):
      ├─ Session::clearFormState()
      ├─ redirect('/dashboard', 'Login realizado com sucesso.')
      ├─ $_SESSION['flash_message'] = '...'
      ├─ $_SESSION['flash_type'] = 'success'
      ├─ header('Location: /dashboard')
      └─ Redireciona para dashboard

3. [Browser] recebe Location: /dashboard
   Segue redirect
   GET /dashboard
        │
        ▼
   DashboardController::index()
   ├─ $user = requireAuth()
   │  ├─ current_user() → checks $_SESSION['user_id']
   │  ├─ if (!isset) → redirect('/login')
   │  └─ return $user
   │
   ├─ DashboardService::build($user['id'])
   │  ├─ Conta items, reservas, etc
   │  └─ return ['stats' => [...], 'items' => [...]]
   │
   └─ render('dashboard.index', ['dashboard' => ...])
      └─ Exibe painel com "Bem-vindo, Ana!"


┌─────────────────────────────────────────────────────────────────┐
│                      LOGOUT FLOW                                 │
└─────────────────────────────────────────────────────────────────┘

1. Usuário clica "Sair"
   POST /logout (com CSRF token)
        │
        ▼
   AuthController::logout()
   ├─ validateCsrf() ✓
   │
   ├─ AuthService::logout()
   │  ├─ unset($_SESSION['user_id'])
   │  └─ $this->currentUser = null
   │
   ├─ redirect('/', 'Sessão encerrada com sucesso.', 'info')
   ├─ $_SESSION['flash_message'] = '...'
   ├─ $_SESSION['flash_type'] = 'info'
   ├─ header('Location: /')
   └─ Volta para home

2. Home renderiza sem usuário logado
   ✗ Botão "Login" visível
   ✗ Botão "Cadastro" visível
   ✓ Não há "Sair" nem "Dashboard"
```

---

## 📊 State Machine de Reserva

```
                          ┌─────────────────┐
                          │   INICIAL       │
                          │   (nenhuma)     │
                          └────────┬────────┘
                                   │
                   Interessado clica "Tenho Interesse"
                                   │
                                   ▼
                    ┌──────────────────────────┐
                    │   REQUESTED              │
                    │   (pedido aguardando)    │
                    └────────┬──────────────────┘
                             │
                  ┌──────────┴──────────┐
                  │                     │
          Dono aprova            Dono rejeita
                  │                     │
                  ▼                     ▼
    ┌──────────────────────┐  ┌────────────────────┐
    │   APPROVED           │  │   CANCELLED        │
    │   (reservado)        │  │   (cancelado)      │
    │   Item → 'reservado' │  │   Item → 'disponível' (se era approved)
    │   Em conversa        │  │                    │
    └──────┬───────────────┘  └────────────────────┘
           │
    Negociação ok,
    Dono marca concluído
           │
           ▼
    ┌─────────────────────┐
    │   COMPLETED         │
    │   (concluído)       │
    │   Item → 'finalizado'│
    │   Sai do catálogo   │
    └─────────────────────┘

┌────────────────────────────────────────────────────────────┐
│ PERMISSÕES DE AÇÃO                                         │
├────────────────────────────────────────────────────────────┤
│ canApprove:                                                │
│   ✓ User = item.owner                                      │
│   ✓ status = 'requested'                                   │
│   ✓ Não existe outra reserva 'approved'                    │
│                                                            │
│ canCancel:                                                 │
│   ✓ User = item.owner                                      │
│   ✓ status = 'requested' OR 'approved'                     │
│   ✓ Item não é 'finalizado'                               │
│                                                            │
│ canComplete:                                               │
│   ✓ User = item.owner                                      │
│   ✓ status = 'approved'                                    │
│   ✓ Esta é a reserva aprovada do item                      │
│                                                            │
│ canSendMessage:                                            │
│   ✓ User participa da conversa (owner ou interested)       │
│   ✓ Item não é 'finalizado'                               │
│   ✓ Não existe outra reserva 'approved'                    │
│                                                            │
└────────────────────────────────────────────────────────────┘
```

---

## 📋 Validação em Profundidade

```
┌──────────────────────────────────────────────────────────────┐
│                  REGISTRO DE NOVO USUÁRIO                     │
└──────────────────────────────────────────────────────────────┘

HTML Form (front-end):
┌────────────────────────────────┐
│ <input name="name"             │
│        minlength="3"           │
│        maxlength="100"         │
│        required />             │ ← Validação HTML5
│ <input name="email"            │
│        type="email"            │
│        required />             │
│ <input name="password"         │
│        minlength="6"           │
│        type="password"         │
│        required />             │
└────────────────────────────────┘

                    │
                    ▼
            POST /register
                    │
                    ▼
        AuthController (servidor):
        ├─ $name = trim($_POST['name'])
        ├─ $email = trim($_POST['email'])
        ├─ $password = $_POST['password']
        ├─ $passConfirm = $_POST['password_confirmation']
        │
        └─ Validações:

            ┌─ Nome
            │  ├─ if (vazio): ERROR
            │  ├─ if (strlen < 3): ERROR 'Mínimo 3 caracteres'
            │  └─ OK ✓
            │
            ├─ Email
            │  ├─ if (vazio): ERROR
            │  ├─ if (!filter_var(..., FILTER_VALIDATE_EMAIL)): ERROR
            │  ├─ AuthService.emailExists($email):
            │  │  └─ SELECT COUNT(*) FROM users WHERE email = :email
            │  │     if (existe): ERROR 'Email já cadastrado'
            │  └─ OK ✓
            │
            ├─ Senha
            │  ├─ if (strlen < 6): ERROR 'Mínimo 6 caracteres'
            │  └─ OK ✓
            │
            └─ Confirmação
               ├─ if ($password !== $passConfirm): ERROR 'Não confere'
               └─ OK ✓

        Se errors:
        ├─ $_SESSION['form_errors'] = [...]
        ├─ $_SESSION['form_state'] = ['name' => ..., 'email' => ...]
        ├─ header('Location: /register')
        └─ Volta com erros

        Se OK:
        ├─ AuthService.registerUser($name, $email, $password)
        │  ├─ $hash = password_hash($password, PASSWORD_DEFAULT)
        │  │  └─ bcrypt com 10 rounds + salt aleatório
        │  │
        │  └─ UserRepository.create([
        │      'name' => $name,
        │      'email' => mb_strtolower($email),  ← case-insensitive
        │      'password_hash' => $hash
        │     ])
        │     └─ INSERT INTO users (...) VALUES (...)
        │
        ├─ Session::clearFormState()
        ├─ redirect('/dashboard', '✓ Conta criada!')
        └─ Auto-login

                    ▼
        GET /dashboard
        └─ Exibe painel do novo usuário
```

---

## 🗂️ Estrutura de Pastas

```
projeto/
├── public/
│   ├── index.php          ← Entry point
│   ├── router.php         ← Router do servidor
│   └── assets/
│       ├── css/
│       │   └── app.css
│       └── js/
│           └── app.js
│
├── src/
│   ├── bootstrap.php      ← Inicialização
│   ├── Core/
│   │   ├── Container.php  ← DI
│   │   ├── Router.php     ← Roteador
│   │   ├── Database.php   ← PDO
│   │   └── Controller.php ← Base class
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── HomeController.php
│   │   ├── ItemController.php
│   │   ├── ConversationController.php
│   │   ├── DashboardController.php
│   │   └── ReservationController.php
│   ├── Services/
│   │   ├── AuthService.php
│   │   ├── ItemService.php
│   │   ├── ConversationService.php
│   │   ├── ReservationService.php
│   │   └── DashboardService.php
│   ├── Repositories/
│   │   ├── UserRepository.php
│   │   ├── ItemRepository.php
│   │   ├── ConversationRepository.php
│   │   └── ReservationRepository.php
│   ├── Models/
│   │   ├── Item.php
│   │   └── Reservation.php
│   ├── Views/
│   │   ├── layout.php
│   │   ├── error.php
│   │   ├── home.php
│   │   ├── auth/
│   │   │   ├── login.php
│   │   │   └── register.php
│   │   ├── items/
│   │   │   ├── show.php
│   │   │   ├── create.php
│   │   │   └── edit.php
│   │   ├── conversations/
│   │   │   ├── index.php
│   │   │   └── show.php
│   │   ├── dashboard/
│   │   │   └── index.php
│   │   └── partials/
│   │       ├── header.php
│   │       ├── footer.php
│   │       └── item-card.php
│   └── Support/
│       ├── Session.php
│       └── helpers.php
│
├── config/
│   ├── app.example.php
│   └── app.php
│
├── database/
│   ├── schema.sql
│   ├── seed.sql
│   └── trocaedoa.sqlite ← BD local
│
├── routes/
│   └── web.php
│
├── docs/
│   └── sqlite-setup.md
│
├── scripts/
│   └── setup-sqlite.php
│
└── README.md
```

---

## 🔗 Fluxo de Interesse

```
USER B está vendo item de USER A

                    ┌──────────────────────────────────┐
                    │  home.php (Catálogo)             │
                    ├──────────────────────────────────┤
                    │ <a href="/items/{id}">            │
                    │   Ver item                       │
                    │ </a>                             │
                    └─────────────┬────────────────────┘
                                  │
                                  ▼
                    ┌──────────────────────────────────┐
                    │  items/show.php (Detalhe)        │
                    ├──────────────────────────────────┤
                    │ Título, descrição, dono,         │
                    │ imagem, contato                  │
                    │                                  │
                    │ <form method="POST"              │
                    │       action="/items/{id}/        │
                    │                   interest">      │
                    │   <button>Tenho Interesse</button│
                    │ </form>                          │
                    └─────────────┬────────────────────┘
                                  │
                        USER B clica botão
                                  │
                                  ▼
                    ┌──────────────────────────────────┐
                    │  POST /items/{id}/interest       │
                    │  ItemController::interest()      │
                    ├──────────────────────────────────┤
                    │ ├─ validateCsrf() ✓              │
                    │ ├─ ConversationService.          │
                    │ │  requestInterest($itemId,      │
                    │ │                 $userId_B)     │
                    │ │                                │
                    │ │  ├─ Valida item existe ✓       │
                    │ │  ├─ Valida não é dono ✓        │
                    │ │  ├─ Valida não finalizado ✓    │
                    │ │  ├─ Valida não reserved p/ outro │
                    │ │  │                             │
                    │ │  ├─ Busca conversa existente   │
                    │ │  │  (item_id, interested_user_id)
                    │ │  │                             │
                    │ │  └─ if (!exists):              │
                    │ │     ├─ INSERT conversations    │
                    │ │     │  (item_id, owner_id=A,   │
                    │ │     │   interested_user_id=B)  │
                    │ │     └─ Gets conversation       │
                    │ │                                │
                    │ │  └─ if (nenhuma reserva ativa)│
                    │ │     └─ INSERT reservations    │
                    │ │        (status='requested')    │
                    │ │                                │
                    │ │  return success + conversation_id
                    │ │                                │
                    │ └─ redirect('/conversations/{id}',
                    │              'Interesse registrado')
                    └─────────────┬────────────────────┘
                                  │
                                  ▼
                    ┌──────────────────────────────────┐
                    │  GET /conversations/{id}         │
                    │  ConversationController::show()  │
                    ├──────────────────────────────────┤
                    │ ├─ ConversationService.          │
                    │ │  conversationContext()         │
                    │ │  ├─ Busca messages            │
                    │ │  ├─ Busca latest reservation  │
                    │ │  ├─ Define permissões:        │
                    │ │  │  ├─ canSendMessage?        │
                    │ │  │  ├─ canApprove? (se dono) │
                    │ │  │  ├─ canCancel? (se dono)  │
                    │ │  │  └─ canComplete? (se dono)│
                    │ │  └─ return context            │
                    │ │                              │
                    │ └─ render('conversations.show')│
                    │    ├─ Exibe conversa           │
                    │    ├─ Form para enviar msg     │
                    │    └─ Botões (se tem permissão)│
                    │       ├─ [Aprovar Reserva]     │
                    │       ├─ [Cancelar]            │
                    │       └─ [Concluir]            │
                    └──────────────────────────────────┘
                                  │
                    USER A (dono) vê notificação
                         Clica para aprovar
                                  │
                                  ▼
                    ┌──────────────────────────────────┐
                    │  POST /reservations/{itemId}/    │
                    │           approve               │
                    ├──────────────────────────────────┤
                    │ ├─ ReservationService.approve()  │
                    │ │  ├─ validateOwnership() ✓      │
                    │ │  ├─ Busca latest reservation   │
                    │ │  ├─ Valida status='requested'  │
                    │ │  ├─ UPDATE reservations        │
                    │ │  │  SET status='approved'      │
                    │ │  ├─ UPDATE items               │
                    │ │  │  SET status='reservado'     │
                    │ │  └─ return success             │
                    │ │                                │
                    │ └─ Item some do catálogo        │
                    │    (aparece como 'reservado')    │
                    └──────────────────────────────────┘
```

---

**Diagramas prontos para impressão! Use durante a apresentação! 📊**
