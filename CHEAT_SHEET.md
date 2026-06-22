# TROQUE E DOA - CHEAT SHEET para Apresentação

## ⚡ 1 Página de Referência Rápida

---

## 📍 STACK TECNOLÓGICO
| Componente | Tecnologia | Versão |
|-----------|-----------|--------|
| Linguagem | PHP | 8.4 |
| Padrão | MVC | Sem Framework |
| Banco | SQLite | 3 |
| Frontend | Vanilla | JS + CSS |
| Autenticação | Sessions PHP | + CSRF |

---

## 🎯 DIVISÃO DE RESPONSABILIDADES

### 🔧 **BRUNO - 40%** (Arquitetura & Infraestrutura)
**Componentes**:
- `src/bootstrap.php` - Container DI + inicialização
- `src/Core/Router.php` - Roteador com pattern matching
- `src/Core/Database.php` - PDO + SQLite + FK
- `database/schema.sql` - 5 tabelas, índices
- `src/Services/ConversationService.php` - Lógica de interesse
- `src/Services/ReservationService.php` - State machine (3-4 estados)
- `src/Services/DashboardService.php` - Agregação de dados

**Desafio Resolvido**: Como manter estado complexo e garantir integridade de dados?

---

### 🎨 **GABRIEL - 35%** (UX & Catálogo)
**Componentes**:
- `src/Controllers/HomeController.php` - Extrai e valida filtros
- `src/Services/ItemService.php` - normalizeFilters() + validação
- `src/Repositories/ItemRepository.php` - Queries com LIKE + ORDER BY
- `src/Controllers/ItemController.php` - create/edit/show
- `src/Views/home.php`, `items/create.php`, `items/edit.php`, `items/show.php`
- `public/assets/css/app.css` + `public/assets/js/app.js`

**Desafio Resolvido**: Como filtrar 1000 itens para 3 relevantes em segundos?

---

### 🔐 **DIOGO - 25%** (Autenticação & Perfil)
**Componentes**:
- `src/Controllers/AuthController.php` - login/register/logout
- `src/Services/AuthService.php` - password_hash (bcrypt)
- `src/Repositories/UserRepository.php` - Queries de user
- `src/Controllers/DashboardController.php` - Painel do usuário
- `src/Views/auth/login.php`, `auth/register.php`, `dashboard/index.php`

**Desafio Resolvido**: Como autenticar de forma segura sem framework?

---

## 📊 FLUXO RÁPIDO (Happy Path)

```
USER A: Cadastra item "Camiseta"
  ↓
[POST /items/create] → ItemController.create()
  ├─ ItemService.validate(title, category, description...)
  ├─ ItemRepository.create() → BD insert (status='disponivel')
  └─ redirect('/dashboard', '✅ Item publicado!')

USER B: Busca filtrado
  ↓
[GET /?category=roupa&search=camiseta] → HomeController.index()
  ├─ ItemService.normalizeFilters() → valida contra enum
  ├─ ItemRepository.listPublic() → SQL WHERE + LIKE
  └─ render('home', ['items' => [...], 'filters' => [...]])

USER B: Clica "Tenho Interesse"
  ↓
[POST /items/{id}/interest] → ItemController.interest()
  ├─ ConversationService.requestInterest() → cria conversation
  ├─ ReservationRepository.createRequest() → (status='requested')
  └─ redirect('/conversations/{id}', '✅ Interesse registrado!')

USER A (Dono): Aprova reserva
  ↓
[POST /reservations/{itemId}/approve] → ReservationController.approve()
  ├─ Valida: user = item.owner
  ├─ ReservationRepository.updateStatus() → 'approved'
  ├─ ItemRepository.setStatus() → 'reservado'
  └─ redirect('/conversations/{id}', '✅ Reserva aprovada!')

Conversa:
  [USER A]: "Posso buscar terça?"
  [USER B]: "Sim, a noite?"
  [USER A]: "Perfeito!"

USER A: Marca como concluído
  ↓
[POST /reservations/{itemId}/complete]
  ├─ ReservationRepository.updateStatus() → 'completed'
  ├─ ItemRepository.setStatus() → 'finalizado'
  └─ Item sai do catálogo público
```

---

## 🗄️ BANCO DE DADOS (Simplificado)

```
users (id, name, email, password_hash, created_at)
  ↓ 1:N
items (id, owner_id, title, category, description, status, city, image_url, ...)
  ↓ 1:N
conversations (id, item_id, owner_id, interested_user_id, UNIQUE(item_id, interested_user_id))
  ├─ 1:N → messages (id, conversation_id, sender_id, body)
  └─ 1:N → reservations (id, item_id, owner_id, interested_user_id, conversation_id, status)

STATUS ITEM: disponivel | reservado | finalizado
STATUS RESERVATION: requested | approved | cancelled | completed
```

**Índices**: owner_id, status, email (fast queries)  
**Constraints**: FK cascata, UNIQUE pairs, CHECK enums

---

## 🔒 SEGURANÇA

| Risco | Proteção | Status |
|------|----------|--------|
| SQL Injection | PDO Prepared Statements | ✅ |
| XSS | htmlspecialchars() | ⚠️ Parcial |
| CSRF | Token em $_SESSION | ✅ |
| Password | bcrypt 10 rounds | ✅ |
| Session Fixation | Não implementado YET | ❌ |
| Rate Limiting | Não implementado YET | ❌ |

---

## 🚀 NÚMEROS

- **Total de Controllers**: 6
- **Total de Services**: 5  
- **Total de Repositories**: 4
- **Linhas de Código**: ~2000 (sem views)
- **Tabelas BD**: 5
- **Índices**: 7
- **Queries críticas**: ~15
- **Tempo de dev**: ~16-20h com IA

---

## ✅ BOAS PRÁTICAS

✔ PHP 8.4 Strict Types  
✔ Type Hints Completos  
✔ Final Classes (não pode herdar)  
✔ Dependency Injection  
✔ Single Responsibility  
✔ Repository Pattern  
✔ Service Layer  
✔ Validation in Depth (front + back)  
✔ Prepared Statements  
✔ Password Hashing (bcrypt)

---

## 🔴 TOP 3 MELHORIAS CRÍTICAS

### 1. Session Regeneration após Login
```php
// ANTES: $_SESSION['user_id'] = $user['id'];
// DEPOIS:
session_regenerate_id(true);
$_SESSION['user_id'] = $user['id'];
```
**Risco**: Session fixation attack

### 2. Rate Limiting em Login
```php
$attempts = $_SESSION['login_attempts'] ?? 0;
if ($attempts >= 5) {
    // Bloqueia por 15 minutos
    return false;
}
```
**Risco**: Brute force de senha

### 3. Output Escaping em Views
```php
// ANTES: echo $item['title'];
// DEPOIS: echo htmlspecialchars($item['title'], ENT_QUOTES);
```
**Risco**: XSS attack

---

## 🟠 TOP 3 MELHORIAS DE PERFORMANCE

### 1. N+1 Query em Conversations
```php
// ANTES: Loop que faz query individual para cada item
// DEPOIS: 1 query com JOINs
SELECT c.*, i.title, u.name
FROM conversations c
JOIN items i ON i.id = c.item_id
JOIN users u ON u.id = c.owner_id
```

### 2. Paginação (20 items/página)
```php
LIMIT :limit OFFSET :offset
```

### 3. Cache de Dashboard (1h TTL)
```php
apcu_fetch("dashboard:{$userId}");
apcu_store("dashboard:{$userId}", $data, 3600);
```

---

## 📋 SCRIPT APRESENTAÇÃO (30s por pessoa)

### BRUNO:
"Bruno fez a arquitetura. Criou Container de DI pra injetar dependências, Router sem framework que faz pattern matching de rotas, abstração de BD com PDO, schema SQL com 5 tabelas e FK cascata. Orquestrou a lógica complexa em Services - ConversationService gerencia interesse de usuários, ReservationService implementa máquina de estados (requested → approved → completed)."

### GABRIEL:
"Gabriel fez a UX. Criou HomeController que normaliza filtros (?category=...&search=...) contra validações de enum, ItemRepository com LIKE case-insensitive pra busca textual. Implementou formulários bonitos em HTML/CSS com validação redundante (front + back). Decisão inteligente: itens disponíveis ANTES de reservados na listagem."

### DIOGO:
"Diogo fez autenticação e perfil. Implementou login/register/logout com validações pessimistas (email válido + não duplicado, senha 6+ chars com confirmação). Usou password_hash com bcrypt (10 rounds + salt automático). Criou Dashboard com estatísticas centralizadas (total itens, disponíveis, reservados, pedidos pendentes). Tudo protegido por CSRF tokens."

---

## 🎬 DEMO CHECKLIST

- [ ] Abrir localhost:8000
- [ ] Login com ana@troca.local / demo123
- [ ] Visitar home e filtrar (categoria + busca)
- [ ] Clicar em item, ver detalhe
- [ ] Criar novo item (validação em action)
- [ ] Dashboard (stats + items + conversas)
- [ ] Logout
- [ ] Register novo usuário
- [ ] Pesquisar item do outro usuário
- [ ] Clicar "Tenho Interesse"
- [ ] Conversa abre
- [ ] Aprovar reserva
- [ ] Marcar como concluído
- [ ] Item some do catálogo

---

## 📞 PERGUNTAS ESPERADAS & RESPOSTAS

**P: Por que PHP e não Node/Python?**  
R: Escolha da disciplina. PHP é simples, tem built-in server, SQL integration nativa.

**P: Por que sem framework?**  
R: Para aprender MVC do zero, entender como funciona, sem "magic".

**P: Quanto código?**  
R: ~2000 LOC (Controllers + Services + Repositories). Views não contadas.

**P: Como escalaria?**  
R: Adicionar paginação, cache, logging. Depois: API REST, microservices.

**P: Qual o maior desafio?**  
R: (BRUNO) State machine de reservas. (GABRIEL) Filtros compostos. (DIOGO) Segurança sem framework.

**P: Testado?**  
R: Teste manual. Futuro: PHPUnit.

**P: Deploy?**  
R: Em produção: Apache/Nginx + PHP-FPM. SQLite OK para <1k users.

---

## 📊 TEMPO DE APRESENTAÇÃO

| Parte | Tempo | Responsável |
|------|------|------------|
| Intro & Visão Geral | 2 min | Todos |
| Arquitetura (Bruno) | 8 min | Bruno |
| UX & Catálogo (Gabriel) | 8 min | Gabriel |
| Auth & Perfil (Diogo) | 8 min | Diogo |
| Demo Fluxo Completo | 5 min | Rodízio |
| Melhorias & Q&A | 4 min | Todos |
| **TOTAL** | **35 min** | - |

---

## 🏆 PONTOS-CHAVE A DESTACAR

1. **MVC puro** → Aprendizado profundo, nenhum framework magic
2. **Padrões profissionais** → DI, Repository, Service Layer
3. **Type-safe** → PHP 8.4 strict types, type hints
4. **Segurança baseline** → Hash, SQL Injection, CSRF
5. **Divisão clara** → 3 pessoas, 3 áreas, zero conflito
6. **Banco robusto** → Schema com constraints, FK cascata
7. **Código legível** → Final classes, single responsibility
8. **Fácil debugar** → Sem framework magic, traces claros

---

**Boa sorte! Vocês fizeram um projeto sólido! 🎓**
