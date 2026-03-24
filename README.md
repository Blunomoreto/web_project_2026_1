# Troca e Doa

Site academico simples para troca e doacao de itens, desenvolvido com `PHP 8.4`, `JavaScript` vanilla, `HTML/CSS` e `SQLite`.

## O que o projeto entrega
- Cadastro e login com sessao PHP.
- Catalogo publico de itens com filtro simples.
- Cadastro, edicao e visualizacao de itens por usuario.
- Conversa por item entre dono e interessado.
- Fluxo de reserva com aprovar, cancelar e concluir.
- Dashboard com estatisticas basicas e negociacoes recentes.

## Estrutura principal
- [public](C:/Users/Hueverton/Documents/web_project_2026_1/public): ponto de entrada, assets e router do servidor embutido.
- [src](C:/Users/Hueverton/Documents/web_project_2026_1/src): controllers, core, services, repositories e views.
- [config](C:/Users/Hueverton/Documents/web_project_2026_1/config): configuracao local do app e do banco.
- [database](C:/Users/Hueverton/Documents/web_project_2026_1/database): schema, seed e arquivo local do SQLite.
- [docs](C:/Users/Hueverton/Documents/web_project_2026_1/docs): documentacao complementar.
- [scripts](C:/Users/Hueverton/Documents/web_project_2026_1/scripts): comandos auxiliares de setup local.

## Requisitos
- PHP 8.4 ou superior
- Extensao PHP `pdo_sqlite`
- Porta livre `8000`

## Setup rapido
1. Habilite `pdo_sqlite` e revise o setup em [sqlite-setup.md](C:/Users/Hueverton/Documents/web_project_2026_1/docs/sqlite-setup.md).
2. Gere o banco local:

```powershell
php scripts/setup-sqlite.php --fresh
```

3. Inicie o servidor local:

```powershell
php -S localhost:8000 -t public public/router.php
```

4. Abra:

```text
http://localhost:8000
```

## Contas para demonstracao
- `ana@troca.local` / `demo123`
- `bruno@troca.local` / `demo123`

## Rotas principais
- `GET /`
- `GET|POST /login`
- `GET|POST /register`
- `POST /logout`
- `GET /dashboard`
- `GET|POST /items/create`
- `GET /items/{id}`
- `GET|POST /items/{id}/edit`
- `POST /items/{id}/interest`
- `GET /conversations`
- `GET|POST /conversations/{id}`
- `POST /reservations/{itemId}/approve`
- `POST /reservations/{itemId}/cancel`
- `POST /reservations/{itemId}/complete`

## Observacoes importantes
- O projeto nao usa framework para manter a curva de aprendizado baixa.
- O frontend usa renderizacao no servidor e JavaScript apenas para interacoes leves.
- O sistema nao faz upload de arquivos. Imagens entram por URL, e itens digitais entram como anuncio.
- A aplicacao foi planejada para `localhost:8000` e nao usa `8080` nem `8081`.
- O banco padrao e um arquivo local SQLite em `database/trocaedoa.sqlite`.
- Se o PHP exibir erro de conexao, verifique primeiro se `pdo_sqlite` esta ativo.

## Arquivos-chave para estudo
- [bootstrap.php](C:/Users/Hueverton/Documents/web_project_2026_1/src/bootstrap.php): inicializacao do app.
- [Router.php](C:/Users/Hueverton/Documents/web_project_2026_1/src/Core/Router.php): roteador simples.
- [Database.php](C:/Users/Hueverton/Documents/web_project_2026_1/src/Core/Database.php): conexao PDO com SQLite e `PRAGMA foreign_keys`.
- [ConversationService.php](C:/Users/Hueverton/Documents/web_project_2026_1/src/Services/ConversationService.php): regra de interesse, mensagens e contexto da conversa.
- [ReservationService.php](C:/Users/Hueverton/Documents/web_project_2026_1/src/Services/ReservationService.php): regra de aprovar, cancelar e concluir reserva.
- [schema.sql](C:/Users/Hueverton/Documents/web_project_2026_1/database/schema.sql): estrutura do banco.

## Roadmap
- O planejamento por area e sprint esta em [ROADMAP.md](C:/Users/Hueverton/Documents/web_project_2026_1/ROADMAP.md).
