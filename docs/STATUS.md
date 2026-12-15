## Status do Projeto

- **Fase atual:** 9 – Revisão Final (concluída) + Revisão de Segurança (concluída) + Documentação de Manutenção (concluída) — **Uso e validação local no XAMPP**
- **Decisão de deploy:** Publicação em produção na Hostnet **adiada por decisão do usuário**; o sistema seguirá em validação e uso local no XAMPP (sem configuração de GitHub Actions, SSH, rsync ou `deploy-exclude.txt` neste momento).
- **Git:** repositório inicializado na branch `main`, `.gitignore` e `.gitattributes` configurados e sincronizados com `origin/main`.
- **Próxima fase:** Validação manual completa no navegador (XAMPP) e uso local contínuo (deploy em produção ficará para o futuro, quando o usuário decidir contratar hospedagem).

### Checklist da Etapa Git & GitHub
- [x] Git verificado/inicializado (`main`)
- [x] `.gitignore` criado e conferido (protegendo `config/config.php`, logs, dumps e arquivos sensíveis; permitindo `database/migrations/*.sql`)
- [x] `.gitattributes` criado e conferido
- [x] Conferência de segredos realizada antes do commit
- [x] Commits realizados
- [x] Repositório remoto no GitHub conectado (`origin`)
- [x] Primeiro `git push` realizado para `origin/main`

### Checklist de Fases
| Fase | Objetivo | Concluída |
|------|----------|-----------|
| 1 | Infraestrutura e Base do Projeto | ✅ (5/5 itens no `docs/PLANO.md`) |
| 2 | Banco de Dados & Migrations | ✅ (3/3 itens no `docs/PLANO.md`, validado pelo usuário no XAMPP) |
| 3 | Autenticação & Sessão | ✅ (4/4 itens no `docs/PLANO.md`) |
| 4 | Dashboard | ✅ (4/4 itens no `docs/PLANO.md`) |
| 5 | Módulo de Categorias | ✅ (2/2 itens no `docs/PLANO.md`) |
| 6 | Cartões de Crédito & Faturas | ✅ (3/3 itens no `docs/PLANO.md`) |
| 7 | Transações | ✅ (3/3 itens no `docs/PLANO.md`) |
| 8 | Logs, Segurança & Auditoria | ✅ (4/4 itens no `docs/PLANO.md`) |
| 9 | Revisão Final & Produção | ✅ (4/4 itens no `docs/PLANO.md`) |

### Registro da Fase 2 – Banco de Dados & Migrations
- **Tarefas concluídas:**
  - Criadas as 5 migrations SQL versionadas em `database/migrations/` (`001_create_users_table.sql` a `005_create_credit_card_invoices_table.sql`) com colunas, chaves estrangeiras e índices conforme Seção 11 do `docs/FSD.md`.
  - Criado `app/models/Database.php` com conexão PDO centralizada e tratamento seguro de exceções.
  - Criado `config/config.example.php` como modelo versionado (sem credenciais reais).
  - Criado o executor CLI `scripts/migrate.php` com tabela de controle `migrations` e proteção contra execução via navegador (`scripts/.htaccess` e `.htaccess` na raiz).
  - Ajustado `.gitignore` para versionar `database/migrations/*.sql`.
- **Validação no ambiente local:**
  - Teste da Fase 2 confirmado como executado pelo usuário no ambiente XAMPP.

### Registro da Fase 3 – Autenticação & Sessão
- **Tarefas concluídas:**
  - Criado `app/helpers/Security.php` com proteção XSS (`Security::e`), CSRF token (`csrfToken`, `csrfField`, `verifyCsrfToken`), controle de sessão, timeout por inatividade (`1800s`), proteção de rotas (`requireAuth`, `requireGuest`) e logs em `logs/security.log` e `logs/error.log`.
  - Criado `app/models/User.php` com consultas PDO preparadas (`findByEmail`, `findById`, `emailExists`, `create`).
  - Criado `app/controllers/AuthController.php` com `showLogin`, `login` (com `password_verify` e `session_regenerate_id(true)`), `showRegister`, `register` (com `password_hash(..., PASSWORD_BCRYPT)`), e `logout` (com `destroySession` via POST + CSRF).
  - Atualizado `app/controllers/DashboardController.php` para exigir autenticação e exibir tela provisória com botão de logout seguro.
  - Criadas as views `app/views/auth/login.php` e `app/views/auth/register.php`, além de `public/assets/css/app.css` (design system *Executive Precision*) e `public/assets/img/logo.svg`.
  - Atualizado `public/index.php` com roteamento para `/login`, `/register`, `/logout`, `/dashboard` e `/`.
- **Testes executados:**
  - Verificação de sintaxe (`php -l`) em todos os 7 arquivos PHP criados/alterados: sem erros.
  - Testes CLI de CSRF, escape XSS, `password_hash`/`password_verify` e renderização das views: todos aprovados (`ALL_CLI_CHECKS_OK`).
  - Testes de integração com MySQL e navegador ficam pendentes de validação manual pelo usuário no ambiente XAMPP (no sandbox não há acesso de rede local para MySQL/porta HTTP).

### Registro da Fase 4 – Painel Principal (Dashboard)
- **Tarefas concluídas:**
  - Criado `app/models/Dashboard.php` com consultas PDO preparadas e isoladas por `user_id` (`getMonthlySummary`, `getRecentMonthlyTransactions`, `getDueAlerts`).
  - Atualizado `app/controllers/DashboardController.php` com validação de período (`YYYY-MM`), cálculo de navegação mês a mês, formatação monetária em `R$` (`formatCurrency`), tratamento de exceções com `Security::logError` e renderização da view.
  - Criada a view `app/views/dashboard.php` seguindo o design system *Executive Precision* (sidebar fixa responsiva, topbar com seletor mês a mês, botão de privacidade rápida, banner de alertas de vencimento, 3 cards KPI com `ep-tnum`, listagem resumida de lançamentos e lista de alertas de vencimento).
  - Atualizado `public/assets/css/app.css` com estilos do shell do Dashboard, KPI cards, tabelas, badges e responsividade.
  - Criado `public/assets/js/dashboard.js` para alternância do modo de privacidade rápida (com `localStorage`) e menu mobile.
- **Testes executados:**
  - Verificação de sintaxe (`C:\xampp\php\php.exe -l`) em `app/models/Dashboard.php`, `app/controllers/DashboardController.php`, `app/views/dashboard.php` e `public/index.php`: sem erros.
  - Teste CLI de validação (`test_phase4.php` com `zend.assertions=1`): formatação monetária, renderização da view, navegação mensal, atributos de privacidade, numeração tabular (`ep-tnum`) e escape XSS aprovados (`PHASE4_CLI_CHECKS_OK`).
  - Validação visual no navegador e consulta ao MySQL local ficam pendentes de conferência pelo usuário no ambiente XAMPP.

### Registro da Fase 5 – Módulo de Categorias
- **Tarefas concluídas:**
  - Criado `app/models/Category.php` com CRUD completo isolado por `user_id` (`findAllByUser`, `countByTypeForUser`, `findByIdForUser`, `existsNameForUser`, `create`, `update`, `hasLinkedTransactions`, `deleteForUser`, `seedDefaultCategories`), campos de auditoria (`created_by`, `updated_by`) e trava de integridade contra exclusão com transações vinculadas.
  - Criado `app/controllers/CategoryController.php` com rotas protegidas por `Security::requireAuth`, validação de entrada, CSRF token em ações POST, verificação de propriedade, bloqueio de exclusão com vínculo e geração de categorias padrão.
  - Criado `app/views/partials/sidebar.php` compartilhado entre Dashboard e Categorias (ativando o link `Categorias`), evitando duplicação de HTML.
  - Criadas as views `app/views/categories/index.php` e `app/views/categories/form.php` seguindo o design system *Executive Precision*.
  - Atualizado `app/controllers/AuthController.php` para semear categorias padrão no registro de novos usuários.
  - Atualizado `public/index.php` com as rotas `/categories`, `/categories/create`, `/categories/edit`, `/categories/delete` e `/categories/seed`.
  - Atualizado `public/assets/css/app.css` com estilos para filtros em pill, ações de tabela, botão destrutivo e formulário interno.
- **Testes executados:**
  - Verificação de sintaxe (`C:\xampp\php\php.exe -l`) em todos os 8 arquivos PHP criados/alterados: sem erros.
  - Teste CLI de validação (`test_phase5.php` com `zend.assertions=1`): validação de entrada, renderização das views, escape XSS, proteção CSRF, bloqueio visual de categoria em uso e sidebar compartilhada aprovados (`PHASE5_CLI_CHECKS_OK`).
  - Validação visual no navegador e testes de persistência no MySQL local ficam pendentes de conferência pelo usuário no ambiente XAMPP.

### Registro da Fase 6 – Módulo de Cartões de Crédito & Faturas
- **Tarefas concluídas:**
  - Criado `app/models/CreditCard.php` com CRUD completo isolado por `user_id` (`findAllByUser`, `findByIdForUser`, `existsNameForUser`, `create`, `update`, `hasLinkedRecords`, `deleteForUser`) e auditoria (`created_by`, `updated_by`).
  - Criado `app/models/CreditCardInvoice.php` com cálculo automático de mês de referência e vencimento conforme `closing_day` e `due_day` (`calculateInvoiceMonthAndDueDate`, `getCycleDateRange`, `findOrCreateForPurchase`, `findAllByUser`, `findByIdForUser`, `getTransactionsForInvoice`, `updateStatusForUser`).
  - Criado `app/controllers/CreditCardController.php` com rotas protegidas por `Security::requireAuth`, CSRF token, validação estrita de entrada e gestão de faturas.
  - Criadas as views `app/views/cards/index.php`, `app/views/cards/form.php` e `app/views/cards/invoices.php` seguindo o design system *Executive Precision*.
  - Atualizado `app/views/partials/sidebar.php` para ativar o link `Cartões e Faturas` (`/cards`) e `public/index.php` com as rotas `/cards`, `/cards/create`, `/cards/edit`, `/cards/delete`, `/cards/invoices` e `/cards/invoices/status`.
- **Testes executados:**
  - Verificação de sintaxe (`C:\xampp\php\php.exe -l`) em todos os 8 arquivos PHP criados/alterados: sem erros.
  - Teste CLI unitário (`test_phase6.php` com `zend.assertions=1`): cálculo de fatura antes/no fechamento, virada de ano, fevereiro com dia 31, intervalo de ciclo e formatação monetária aprovados (`PHASE6_CLI_CHECKS_OK`).
  - Validação visual no navegador e persistência no MySQL local ficam pendentes de conferência pelo usuário no ambiente XAMPP.

### Registro da Fase 7 – Módulo de Transações
- **Tarefas concluídas:**
  - Criado `app/models/Transaction.php` com CRUD isolado por `user_id`, filtros (mês/ano, status e categoria), paginação (20 linhas/página), cálculo de totais mensais, alternância rápida de status (`pending`/`paid`), associação automática a faturas de cartão de crédito via `CreditCardInvoice::findOrCreateForPurchase` e geração automática mensal de lançamentos recorrentes (`generateRecurringForMonth`).
  - Criado `app/controllers/TransactionController.php` com rotas protegidas por `Security::requireAuth`, CSRF token, validação estrita de entrada e tratamento seguro de erros.
  - Criadas as views `app/views/transactions/index.php` e `app/views/transactions/form.php` seguindo o design system *Executive Precision*.
  - Atualizado `app/views/partials/sidebar.php` para ativar o link `Transações` (`/transactions`), `public/index.php` com as rotas `/transactions`, `/transactions/create`, `/transactions/edit`, `/transactions/toggle-status` e `/transactions/delete`, e `public/assets/css/app.css` com estilos complementares de paginação e filtros.
- **Testes executados:**
  - Verificação de sintaxe (`C:\xampp\php\php.exe -l`) em todos os 6 arquivos PHP criados/alterados: sem erros.
  - Teste CLI unitário (`test_phase7.php` com `zend.assertions=1`): ajuste de datas recorrentes (meses com menos dias e ano bissexto), formatação monetária, renderização das views, numeração tabular (`ep-tnum`), badge `Recorrente`, CSRF e escape XSS aprovados (`PHASE7_CLI_CHECKS_OK`).
  - Validação visual no navegador e persistência no MySQL local ficam pendentes de conferência pelo usuário no ambiente XAMPP.

### Registro da Fase 8 – Logs, Segurança & Auditoria
- **Tarefas concluídas:**
  - Adicionados handlers globais de erro, exceção e desligamento fatal (`Security::registerErrorHandlers`) em `app/helpers/Security.php`, gravando falhas em `logs/error.log` e exibindo página de erro genérica (`Security::renderGenericErrorPage`) sem expor detalhes internos em produção.
  - Adicionados cabeçalhos HTTP de segurança (`Security::sendSecurityHeaders`: `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`).
  - Ativado o middleware centralizado de autenticação em `public/index.php` para todas as rotas privadas (mantendo `login` e `register` como rotas públicas) e mantendo os registros de segurança em `logs/security.log`.
- **Testes executados:**
  - Verificação de sintaxe (`C:\xampp\php\php.exe -l`) em `app/helpers/Security.php` e `public/index.php`: sem erros.
  - Validação visual no navegador e testes de fluxo no MySQL local ficam pendentes de conferência pelo usuário no ambiente XAMPP.

### Registro da Fase 9 – Revisão Final & Preparação para Produção
- **Tarefas concluídas:**
  - Revisão de conformidade com os critérios de aceitação da seção 26 do `docs/FSD.md`.
  - Verificação de sintaxe PHP (`php -l`) em todos os 28 arquivos `.php` do projeto: sem erros.
  - Criado o guia de deploy para produção na Hostnet em `docs/DEPLOY.md` (pré-requisitos, migrations, configuração de `config/config.php` sem expor credenciais no Git, proteção de pastas e checklist pós-deploy).
- **Testes executados:**
  - `php -l` em todos os 28 arquivos `.php` do projeto: 100% aprovados.
  - `git status`: repositório limpo antes do commit da Fase 9.
  - Testes manuais de fluxo completo no navegador e MySQL local ficam para validação final do usuário no ambiente XAMPP / Hostnet.

### Registro da Revisão de Segurança (Pré-Publicação)
- **Principais achados identificados:**
  - **Crítico/Alto:** Possibilidade de XSS armazenado em `onsubmit` com nome da categoria em `app/views/categories/index.php`.
  - **Alto:** Ausência da flag `Secure` em `session_set_cookie_params()` em `public/index.php` e divergência de chaves entre `config/config.example.php` e `docs/DEPLOY.md`; ausência de `docs/.htaccess` e bloqueio explícito de `.git/` no `.htaccess` da raiz; redirecionamento incompleto de `Security::requireAuth($this->baseUrl)` em `TransactionController`.
  - **Médio:** Falta de `Content-Security-Policy` e `Cache-Control: no-store` para páginas autenticadas; risco de conversão incorreta de valores com ponto decimal e ausência de teto `DECIMAL(10,2)` em `TransactionController` e `CreditCardController`; ausência de guarda `POST` direta em `CreditCardController::store`/`update` e de validação `FILTER_VALIDATE_INT` / logs de acesso suspeito em `TransactionController`.
  - **Baixo:** Ausência de proteção contra *timing attack* no login e limite máximo de 72 bytes do bcrypt no cadastro; carregamento tardio dos handlers de erro antes do `require config/config.php`.
- **Correções aplicadas:**
  - Removidos todos os handlers JS inline (`onsubmit`, `onchange`) das views, substituídos por atributos `data-confirm` e `data-auto-submit` em `public/assets/js/dashboard.js`.
  - Adicionados `Content-Security-Policy` (`script-src 'self'`), `Cache-Control: no-store` e `Pragma: no-cache` em `Security::sendSecurityHeaders()`.
  - Configurado `cookie_secure` automático por HTTPS (e configurável em `config/config.php`), `session.use_strict_mode=1`, `session.use_only_cookies=1` e `session_regenerate_id(true)` na expiração de sessão; alinhados `config/config.example.php`, `config/config.php` e `docs/DEPLOY.md`.
  - Criado `docs/.htaccess` e reforçado `.htaccess` na raiz para bloquear `.git/` e pastas internas com flag `[NC]`.
  - Corrigido `Security::requireAuth($this->baseUrl . '/login')` em `TransactionController`, criado `Security::parseMoneyAmount()` com limite `DECIMAL(10,2)`, adicionadas guardas `POST`, `FILTER_VALIDATE_INT`, logs de segurança e verificação constante no login.
- **Pendências que dependem do usuário:**
  - Decidir sobre funcionalidades previstas no FSD fora do plano atual (recuperação/troca de senha, perfil Admin e Configurações Globais) e eventual limite de tentativas de login (rate limiting).
  - Configurar `config/config.php` de produção na Hostnet com `'env' => 'production'`, `'debug' => false` e `'cookie_secure' => true` com HTTPS ativo, além de testar os fluxos no navegador e MySQL.
- **Próximos passos:**
  - Validar manualmente no XAMPP e prosseguir para a etapa de deploy (Passo 6).

### Registro da Documentação Final de Manutenção
- **Tarefas concluídas:**
  - Conferido `docs/STATUS.md`: todas as 9 fases funcionais e a revisão de segurança pré-publicação estão concluídas.
  - Criado `docs/MANUTENCAO.md` com visão geral, stack/ambientes reais, passo a passo local no XAMPP, mapa de pastas, banco de dados e migrations, autenticação/autorização, guias de como adicionar telas, campos e regras de negócio, testes, cuidados de segurança, registro de progresso e lista do que não fazer.
  - Criado `docs/COMO-PEDIR-MUDANCAS.md` com explicação simples para usuários leigos, orientação de leitura obrigatória dos documentos vivos, 8 modelos de prompts prontos adaptados ao FinFlow e checklist antes de aceitar alterações.
  - Atualizado `AGENTS.md` para o **modo manutenção**, com estrutura atualizada, comandos reais, regras de segurança e protocolo obrigatório antes/depois de mudanças futuras.
- **Pendências registradas (dependem do usuário):**
  - Validação manual completa no navegador com MySQL/XAMPP local.
  - Decisão futura sobre recursos citados no FSD fora do escopo inicial entregue (recuperação/troca de senha, perfil Admin, Configurações Globais e rate limiting).
  - Configuração de `config/config.php` de produção na Hostnet na etapa de deploy.
- **Próximo passo recomendado:**
  - Abrir um chat novo com o prompt do passo 7 caso queira publicar o sistema na Hostnet (após validar manualmente no XAMPP).

### Registro da Decisão de Uso Local no XAMPP (Deploy Adiado)
- **Decisão registrada:**
  - Por decisão do usuário, a contratação de hospedagem e a publicação em produção na **Hostnet** foram **adiadas para o futuro**.
  - O sistema seguirá em **validação e uso exclusivamente local no XAMPP** no computador do usuário.
  - Não foram criados arquivos de automação de deploy (workflow do GitHub Actions, SSH, rsync ou `deploy-exclude.txt`).
- **Verificações realizadas para ambiente local (XAMPP):**
  - Conferido `config/config.php` local (`env => 'local'`, `debug => false`, `dsn` para `financeiro`, `cookie_secure => null` compatível com `http://localhost`).
  - Conferidas as 5 migrations em `database/migrations/` (`001` a `005`) e o executor `scripts/migrate.php`.
  - Conferidos os 8 arquivos `.htaccess` (raiz, `public/`, `app/`, `config/`, `database/`, `docs/`, `logs/`, `scripts/`) e o roteamento em subpasta no `public/index.php`.
  - Criado `README.md` na raiz do projeto para apresentação no GitHub (funcionalidades, stack, segurança, estrutura de pastas, instruções locais no XAMPP e links relativos para `docs/`).
  - Conferido `.gitignore` e `git status` garantindo que `config/config.php` e `logs/*.log` permaneçam fora do versionamento.
- **Próximo passo:**
  - Executar o roteiro de validação manual no navegador via XAMPP (cadastro, login, dashboard, privacidade, categorias, cartões/faturas, transações, isolamento e proteção de pastas) e acompanhar `logs/error.log` e `logs/security.log`.

**Última atualização:** 2026-12-15 20:22 (UTC-3)
