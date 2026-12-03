## Status do Projeto

- **Fase atual:** 3 – Autenticação & Sessão (concluída)
- **Git:** repositório inicializado na branch `main`, `.gitignore` e `.gitattributes` configurados e sincronizados com `origin/main`.
- **Próxima fase:** 4 – Painel Principal (Dashboard).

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
| 4 | Dashboard | ❌ |
| 5 | Módulo de Categorias | ❌ |
| 6 | Cartões de Crédito & Faturas | ❌ |
| 7 | Transações | ❌ |
| 8 | Logs, Segurança & Auditoria | ❌ |
| 9 | Revisão Final & Produção | ❌ |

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

**Última atualização:** 2026-12-02 20:57 (UTC-3)
