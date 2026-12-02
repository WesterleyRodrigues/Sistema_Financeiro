## Status do Projeto

- **Fase atual:** 2 – Banco de Dados & Migrations (implementação concluída; validação em MySQL local pendente de execução no XAMPP)
- **Git:** repositório inicializado na branch `main`, `.gitignore` e `.gitattributes` configurados e sincronizados com `origin/main`.
- **Próxima fase:** Concluir a validação da Fase 2 no MySQL local (`scripts/migrate.php`) e, em seguida, iniciar a **Fase 3 – Autenticação & Sessão**.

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
| 2 | Banco de Dados & Migrations | ⏳ (2/3 itens; falta executar `scripts/migrate.php` no MySQL local do XAMPP) |
| 3 | Autenticação & Sessão | ❌ |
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
- **Tarefas pendentes (dependência de ambiente/usuário):**
  - Iniciar o MySQL no XAMPP, criar o banco `financeiro`, preencher as credenciais locais em `config/config.php` e executar `c:\xampp\php\php.exe scripts/migrate.php` para criar as tabelas no MySQL local.
- **Testes executados:**
  - `c:\xampp\php\php.exe -l` em `config/config.php`, `config/config.example.php`, `app/models/Database.php` e `scripts/migrate.php`: **Passou** (sem erros de sintaxe).
  - `c:\xampp\php\php.exe scripts/migrate.php`: **Falhou na conexão** (`Não foi possível estabelecer conexão com o banco de dados.`), pois a porta `3306` do MySQL não estava acessível no ambiente de execução e `config/config.php` mantém placeholders (`seu_usuario` / `sua_senha`).

**Última atualização:** 2026-12-02 20:38 (UTC-3)
