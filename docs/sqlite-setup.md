# Setup do SQLite no Windows

## 1. Habilitar a extensao do PHP
- O unico prerequisito de banco agora e a extensao `pdo_sqlite`.
- Se o seu PHP estiver sem `php.ini`, copie um arquivo de exemplo como `php.ini-development` para `php.ini`.
- No `php.ini`, garanta esta linha:

```ini
extension=pdo_sqlite
```

- Reinicie o terminal e confirme com:

```powershell
php -m
```

- A lista deve incluir `PDO` e `pdo_sqlite`.

## 2. Configuracao do projeto
- O projeto ja vem configurado para usar o arquivo local:

```text
database/trocaedoa.sqlite
```

- A configuracao fica em [app.php](C:/Users/Hueverton/Documents/web_project_2026_1/config/app.php).

## 3. Criar o banco e popular dados
- Rode o script local de setup:

```powershell
php scripts/setup-sqlite.php --fresh
```

- O script recria o arquivo do banco, aplica [schema.sql](C:/Users/Hueverton/Documents/web_project_2026_1/database/schema.sql) e depois [seed.sql](C:/Users/Hueverton/Documents/web_project_2026_1/database/seed.sql).

## 4. Subir a aplicacao

```powershell
php -S localhost:8000 -t public public/router.php
```

## 5. Contas de demonstracao
- `ana@troca.local` / `demo123`
- `bruno@troca.local` / `demo123`
