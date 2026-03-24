# ROADMAP

## Backend

### Sprint 1
- Estruturar `public/`, `src/`, `config/`, `database/` e `docs/`.
- Configurar bootstrap, autoload simples, router, container e conexao PDO.
- Criar schema inicial do SQLite e seed para demo local.
- Implementar autenticacao com sessoes, hash de senha e protecao basica por rotas.

### Sprint 2
- Implementar CRUD de itens do usuario.
- Adicionar validacao de formularios e mensagens de erro.
- Modelar regras de status `disponivel`, `reservado` e `finalizado`.
- Garantir que somente o dono edite o proprio item.

### Sprint 3
- Criar conversas por item + interessado.
- Implementar envio de mensagens em historico simples.
- Adicionar fluxo de interesse, aprovacao, cancelamento e conclusao de reserva.
- Bloquear novas interacoes quando o item estiver finalizado.

### Sprint 4
- Refinar tratamento de erros de rota, sessao e banco.
- Revisar protecoes basicas: CSRF, validacoes e checks de ownership.
- Organizar dados de demonstracao para a apresentacao.
- Documentar instalacao local e funcionamento do backend.

## Frontend

### Sprint 1
- Montar layout global com header, footer e navegacao.
- Criar paginas de login e cadastro.
- Definir componentes base de botoes, paines, cards e formularios.

### Sprint 2
- Construir home com hero, filtros e listagem publica de itens.
- Criar pagina de detalhe do item.
- Implementar formularios de criar e editar item.
- Mostrar feedback visual de validacao e sucesso.

### Sprint 3
- Construir dashboard com estatisticas, meus itens e negociacoes recentes.
- Criar lista de conversas e pagina individual de negociacao.
- Adicionar formularios de mensagem e botoes de acao da reserva.

### Sprint 4
- Refinar responsividade para mobile.
- Melhorar estados vazios, notas contextuais e consistencia visual.
- Adicionar pequenos comportamentos em JavaScript: preview de imagem, confirmacao e auto-scroll.

## UI/UX/Design

### Sprint 1
- Adotar direcao visual limpa e acolhedora.
- Definir paleta clara, gradientes suaves e contraste legivel.
- Escolher tipografia com cara editorial para destacar o projeto.

### Sprint 2
- Padronizar cards de item, badges de status e hierarquia de CTAs.
- Desenhar componentes de formulario com foco em clareza.
- Organizar grids para desktop e mobile.

### Sprint 3
- Melhorar a leitura dos fluxos de negociacao.
- Destacar a diferenca entre item disponivel, reservado e finalizado.
- Deixar o papel de dono e interessado evidente nas conversas.

### Sprint 4
- Polir microinteracoes e mensagem de feedback.
- Revisar contraste, espacos e acessibilidade basica.
- Preparar o visual final para demonstracao em localhost.
