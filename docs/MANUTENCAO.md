# Manual de Manutenção – Gestão Financeira Pessoal (FinFlow)

Este documento é o guia técnico oficial para manter, corrigir e evoluir o sistema **Gestão Financeira Pessoal (FinFlow)** com segurança, preservando a arquitetura, a identidade visual e os controles de segurança implementados.

---

## 1. Visão Geral

- **O que o sistema faz:** É uma aplicação web de controle financeiro pessoal que centraliza receitas, despesas, categorias personalizadas, cartões de crédito, faturas mensais e resumo consolidado do orçamento em um painel mensal.
- **Para quem foi criado:** Pessoas físicas que desejam organizar o orçamento pessoal ou familiar sem depender de planilhas manuais.
- **Quais problemas resolve:**
  - Elimina a falta de visibilidade do saldo mensal (previsto vs. realizado).
  - Organiza compras no cartão de crédito automaticamente na fatura correta, respeitando dia de fechamento e vencimento.
  - Automatiza lançamentos recorrentes mês a mês.
  - Emite alertas visuais de pendências vencidas e a vencer nos próximos 7 dias.
  - Garante isolamento estrito entre contas de diferentes usuários e modo de privacidade rápida para ocultar valores na tela.
- **Principais módulos construídos:**
  1. **Autenticação e Sessão** (`AuthController`, `User`): cadastro de conta (com geração automática de categorias padrão), login e logout seguro.
  2. **Painel Principal / Dashboard** (`DashboardController`, `Dashboard`): cards KPI de saldo mensal, entradas e saídas, navegação mês a mês, listagem resumida, alertas de vencimento e botão de privacidade rápida.
  3. **Categorias** (`CategoryController`, `Category`): cadastro, edição, exclusão e criação de categorias padrão, com bloqueio de exclusão para categorias que possuam transações vinculadas.
  4. **Cartões de Crédito e Faturas** (`CreditCardController`, `CreditCard`, `CreditCardInvoice`): gestão de cartões (limite, dia de fechamento e dia de vencimento), cálculo automático do ciclo de fatura, listagem de compras por fatura e atualização de status (`open`, `closed`, `paid`).
  5. **Transações** (`TransactionController`, `Transaction`): CRUD completo de receitas e despesas, filtros por mês/ano, status e categoria, paginação de 20 itens por página, alternância rápida de status (`pending`/`paid`) e geração automática mensal de lançamentos recorrentes (`is_recurring`).

---

## 2. Stack e Ambientes

- **Linguagem:** PHP 8.1 ou superior (extensões necessárias: `pdo_mysql`, `mbstring`, `session`).
- **Framework:** Nenhum framework PHP externo. O sistema utiliza **PHP puro em arquitetura MVC (Model-View-Controller)** com front controller único em `public/index.php`.
- **Banco de dados / Persistência:** MySQL (5.7+ / 8.0+ ou MariaDB compatível), acessado exclusivamente via **PDO** com *prepared statements* (`app/models/Database.php`).
- **Interface e bibliotecas:**
  - HTML5, CSS próprio (`public/assets/css/app.css`) baseado no design system *Executive Precision* (`docs/DESIGN.md`) e JavaScript puro (`public/assets/js/dashboard.js`).
  - Tipografia *Plus Jakarta Sans* e *Inter* carregada via Google Fonts (autorizada na `Content-Security-Policy`).
  - *Nota técnica:* Embora `docs/FSD.md` cite Bootstrap local na especificação inicial, a interface foi implementada integralmente com CSS próprio (`public/assets/css/app.css`) para fidelidade total ao `docs/DESIGN.md`, sem dependências de Composer ou Node.js.
- **Moeda padrão:** Real brasileiro (`R$`).
- **Ambiente de desenvolvimento local:** XAMPP (Apache + PHP 8.1+ + MySQL) no Windows.
- **Ambiente de produção:** Hospedagem Hostnet com PHP 8.1+, MySQL e HTTPS (ver procedimentos em `docs/DEPLOY.md`).
- **Configuração técnica:** Arquivo PHP dedicado `config/config.php` (não versionado no Git), baseado no modelo `config/config.example.php`. **O projeto não utiliza arquivos `.env`.**
- **Principais comandos reais do projeto:**
  - Aplicar migrations do banco de dados: `php scripts/migrate.php` (ou `C:\xampp\php\php.exe scripts/migrate.php` no Windows/XAMPP)
  - Rodar servidor PHP embutido local: `php -S localhost:8000 -t public`
  - Validar sintaxe de um arquivo PHP: `php -l caminho/do/arquivo.php`
  - Verificar estado do Git: `git status`

---

## 3. Como Rodar Localmente

Siga estes passos no ambiente **XAMPP** (Windows):

1. **Iniciar serviços no XAMPP:**
   - Abra o **XAMPP Control Panel** e inicie **Apache** e **MySQL**.
2. **Criar o banco de dados local:**
   - Acesse o phpMyAdmin (`http://localhost/phpmyadmin`) ou cliente MySQL e crie um banco de dados (por padrão `financeiro`, com charset `utf8mb4` e collation `utf8mb4_unicode_ci`).
3. **Configurar `config/config.php`:**
   - Se `config/config.php` ainda não existir, copie `config/config.example.php` para `config/config.php`.
   - Ajuste o `dsn`, `username` e `password` do bloco `'db'` para as credenciais locais do MySQL do XAMPP (ex.: usuário `root` e senha configurada localmente).
   - Em desenvolvimento local, mantenha `'env' => 'local'`.
4. **Executar as migrations:**
   - Na pasta raiz do projeto, execute via terminal:
     ```bash
     php scripts/migrate.php
     ```
   - Caso o `php` não esteja no `PATH` do Windows, use:
     ```powershell
     C:\xampp\php\php.exe scripts/migrate.php
     ```
   - Alternativamente, importe manualmente os arquivos `.sql` de `database/migrations/` em ordem numérica pelo phpMyAdmin.
5. **Acessar o sistema no navegador:**
   - **Opção A (Apache do XAMPP):** acesse `http://localhost/sistema_financeiro/` (o `.htaccess` da raiz encaminha para `public/`).
   - **Opção B (Servidor embutido do PHP):** execute na raiz do projeto:
     ```bash
     php -S localhost:8000 -t public
     ```
     e acesse `http://localhost:8000/login`.
6. **Primeiro uso:**
   - Clique em criar conta (`/register`), cadastre um usuário (as 12 categorias padrão serão criadas automaticamente) e faça login em `/login`.

---

## 4. Mapa de Pastas

```text
/ (raiz do projeto)
├─ .htaccess                    # Bloqueia pastas sensíveis/arquivos ocultos e redireciona para public/
├─ .gitignore                   # Protege config/config.php, logs, dumps e arquivos locais
├─ .gitattributes               # Padronização de quebras de linha no Git
├─ AGENTS.md                    # Contexto e protocolo de manutenção para IAs
├─ app/
│  ├─ .htaccess                 # Bloqueia acesso HTTP direto à pasta app/
│  ├─ controllers/              # Controladores MVC (entrada HTTP, validação, CSRF, chamada aos models/views)
│  │  ├─ AuthController.php
│  │  ├─ CategoryController.php
│  │  ├─ CreditCardController.php
│  │  ├─ DashboardController.php
│  │  └─ TransactionController.php
│  ├─ helpers/                  # Utilitários globais
│  │  └─ Security.php           # XSS, CSRF, sessão, timeout, auth, parse monetário, headers CSP e logs
│  ├─ models/                   # Acesso ao banco via PDO e regras de domínio
│  │  ├─ Database.php           # Conexão PDO singleton com opções seguras
│  │  ├─ User.php
│  │  ├─ Dashboard.php
│  │  ├─ Category.php
│  │  ├─ CreditCard.php
│  │  ├─ CreditCardInvoice.php
│  │  └─ Transaction.php
│  └─ views/                    # Templates HTML/PHP (design Executive Precision)
│     ├─ dashboard.php
│     ├─ partials/sidebar.php   # Barra lateral compartilhada entre todas as telas autenticadas
│     ├─ auth/                  # login.php, register.php
│     ├─ categories/            # index.php, form.php
│     ├─ cards/                 # index.php, form.php, invoices.php
│     └─ transactions/          # index.php, form.php
├─ config/
│  ├─ .htaccess                 # Bloqueia acesso HTTP direto
│  ├─ config.example.php        # Modelo versionado de configuração (sem segredos)
│  └─ config.php                # Configuração real do ambiente (NÃO versionado)
├─ database/
│  ├─ .htaccess                 # Bloqueia acesso HTTP direto
│  └─ migrations/               # Scripts SQL versionados em ordem numérica (001_... a 005_...)
├─ docs/
│  ├─ .htaccess                 # Bloqueia acesso HTTP direto à documentação em produção
│  ├─ FSD.md                    # Especificação funcional oficial
│  ├─ DESIGN.md                 # Design system Executive Precision
│  ├─ INSUMOS.md                # Inventário de insumos originais
│  ├─ PLANO.md                  # Plano de fases executadas
│  ├─ STATUS.md                 # Histórico vivo de progresso e pendências
│  ├─ ERROS.md                  # Registro de erros, causas e soluções
│  ├─ DEPLOY.md                 # Guia de publicação na Hostnet
│  ├─ MANUTENCAO.md             # Este manual técnico
│  └─ COMO-PEDIR-MUDANCAS.md    # Guia de prompts para pedidos de alteração
├─ logs/
│  ├─ .htaccess                 # Bloqueia acesso HTTP direto aos logs
│  ├─ error.log                 # Erros e exceções internas (gerado em execução, não versionado)
│  └─ security.log              # Eventos de segurança em JSON por linha (não versionado)
├─ public/
│  ├─ .htaccess                 # Front controller rewrite para index.php e bloqueio de listagem
│  ├─ index.php                 # Ponto de entrada único: handlers, sessão, middleware de auth e rotas
│  └─ assets/
│     ├─ css/app.css            # Estilos completos do sistema (Executive Precision)
│     ├─ js/dashboard.js        # Modo privacidade, menu mobile e ações declarativas (data-confirm/auto-submit)
│     └─ img/logo.svg           # Logotipo FinFlow
└─ scripts/
   ├─ .htaccess                 # Bloqueia acesso HTTP direto
   └─ migrate.php               # Executor CLI das migrations SQL
```

### Quando mexer em cada pasta e cuidados

| Pasta | O que guarda | Quando mexer | Cuidados importantes |
|---|---|---|---|
| `public/` | Ponto de entrada (`index.php`), `.htaccess` e arquivos estáticos (`css`, `js`, `img`) | Ao criar rotas novas, ajustar estilos, scripts JS ou assets públicos | Nunca colocar credenciais, lógica de banco ou arquivos sensíveis aqui. Não usar JS inline nas views por causa da CSP (`script-src 'self'`). |
| `app/controllers/` | Recepção de requisições GET/POST, validação de entrada, verificação de CSRF e chamada de models/views | Ao criar novas telas, campos, filtros ou fluxos | Sempre validar `REQUEST_METHOD === 'POST'`, `Security::verifyCsrfToken()`, tipos de dados (`FILTER_VALIDATE_INT`, `Security::parseMoneyAmount`) e autenticar a rota. |
| `app/models/` | Consultas SQL via PDO e regras de dados/negócio | Ao alterar consultas, criar tabelas/campos ou ajustar regras de cálculo | Usar sempre *prepared statements* e filtrar obrigatoriamente por `user_id` para manter isolamento de dados. |
| `app/views/` | Interfaces HTML/PHP e partial `sidebar.php` | Ao mudar layout, adicionar campos visuais ou novas páginas | Escapar **toda** saída dinâmica com `Security::e(...)`. Incluir `Security::csrfField()` em todo `<form method="POST">`. Respeitar `docs/DESIGN.md` e `ep-tnum` em números. |
| `app/helpers/` | Classe `Security.php` | Apenas para reforçar utilitários globais de segurança, validação ou logs | Alterações aqui impactam toda a aplicação; testar cuidadosamente CSP, sessão, CSRF e handlers de erro. |
| `config/` | Configuração de banco, ambiente e sessão | Ao configurar novo ambiente ou adicionar nova chave de configuração | Nunca versionar `config/config.php`. Sempre refletir novas chaves em `config/config.example.php` e `docs/DEPLOY.md`. |
| `database/migrations/` | Scripts SQL incrementais da estrutura do banco | Ao criar tabelas, colunas ou índices | Nunca editar uma migration já aplicada em produção; sempre criar uma nova com numeração sequencial (`006_...sql`). |
| `scripts/` | Scripts executados apenas via linha de comando (CLI) | Ao manter o migrador ou criar utilitários administrativos CLI | Manter a checagem `if (PHP_SAPI !== 'cli')` no início do script e o `scripts/.htaccess`. |
| `logs/` | Registros de erro (`error.log`) e segurança (`security.log`) | Apenas para leitura/diagnóstico de incidentes | Nunca versionar arquivos `.log` e garantir permissão de escrita do servidor web em produção. |
| `docs/` | Documentação viva do projeto | Em toda alteração relevante (especialmente `STATUS.md` e `ERROS.md`) | Manter `STATUS.md`, `FSD.md` e `MANUTENCAO.md` coerentes com o código real. |

---

## 5. Banco de Dados e Persistência

### Estrutura atual
O banco utiliza **MySQL (InnoDB, `utf8mb4_unicode_ci`)** com 5 tabelas principais criadas pelas migrations em `database/migrations/`:

1. `001_create_users_table.sql` → `users` (usuários, `email` único, `password_hash`)
2. `002_create_categories_table.sql` → `categories` (`user_id`, `name`, `type` ENUM `'income'`/`'expense'`)
3. `003_create_credit_cards_table.sql` → `credit_cards` (`user_id`, `name`, `limit_amount` `DECIMAL(10,2)`, `closing_day`, `due_day`)
4. `004_create_transactions_table.sql` → `transactions` (`user_id`, `category_id`, `credit_card_id` NULLABLE, `amount` `DECIMAL(10,2)`, `description`, `date`, `status` ENUM `'pending'`/`'paid'`, `is_recurring` BOOLEAN)
5. `005_create_credit_card_invoices_table.sql` → `credit_card_invoices` (`credit_card_id`, `user_id`, `month_reference` `YYYY-MM`, `due_date`, `status` ENUM `'open'`/`'closed'`/`'paid'`, chave única `(credit_card_id, month_reference)`)

Todas as tabelas possuem campos de auditoria: `created_at`, `created_by`, `updated_at`, `updated_by`.
Além delas, `scripts/migrate.php` cria automaticamente a tabela `migrations` para controlar quais scripts já foram executados.

### Como criar e aplicar alterações de banco
1. Crie um novo arquivo em `database/migrations/` seguindo a numeração sequencial, por exemplo:
   `database/migrations/006_add_notes_to_transactions.sql`
2. Escreva o comando SQL (`ALTER TABLE ...` ou `CREATE TABLE ...`) usando `InnoDB` e `utf8mb4_unicode_ci`.
3. Aplique localmente executando:
   ```bash
   php scripts/migrate.php
   ```
4. Em produção (Hostnet), execute `php scripts/migrate.php` via SSH ou importe apenas a nova migration via phpMyAdmin e registre o nome do arquivo na tabela `migrations` se o executor CLI for usado depois.

### Dados iniciais (seeders)
- Não existe script seeder global separado para o banco.
- Os dados iniciais de categorias são criados automaticamente por usuário através de `Category::seedDefaultCategories(int $userId)` (12 categorias: 4 de receita e 8 de despesa), disparado:
  - No cadastro de nova conta (`AuthController::register()`).
  - Sob demanda na tela de categorias via botão/rota `POST /categories/seed` (`CategoryController::seedDefaults()`).

### Cuidados antes de alterar estrutura de dados
- **Nunca edite migrations já aplicadas** (`001` a `005`): crie sempre uma nova migration incremental.
- **Faça backup (dump)** antes de rodar alterações em produção (lembrando de não salvar dumps `.sql` dentro do repositório Git).
- **Respeite chaves estrangeiras (`ON DELETE RESTRICT`):** o banco bloqueia exclusões que deixariam registros órfãos. O sistema adota **hard delete** protegido por validações de integridade antes da exclusão (como `Category::hasLinkedTransactions()` e `CreditCard::hasLinkedRecords()`).
- **Valores monetários:** mantenha `DECIMAL(10,2)` (ou compatibilize o limite em `Security::parseMoneyAmount()` se mudar a precisão).
- **Índices:** sempre crie índices em novas chaves estrangeiras e colunas usadas em filtros frequentes (ex.: datas e `user_id`).

---

## 6. Autenticação, Autorização e Usuários

### Como o login e a sessão funcionam
- **Cadastro (`/register`):** valida nome (2–100 caracteres), e-mail válido e único (até 150 caracteres) e senha (8–72 caracteres, respeitando o limite efetivo do bcrypt). Armazena a senha com `password_hash($password, PASSWORD_BCRYPT)`.
- **Login (`/login`):** verifica e-mail e senha com `password_verify()` (executando verificação mesmo se o usuário não existir para mitigar *timing attack*). Ao autenticar:
  - Executa `session_regenerate_id(true)` (previne *session fixation*).
  - Regenera o token CSRF (`Security::regenerateCsrfToken()`).
  - Salva `user_id`, `user_name`, `user_email` e `last_activity` na sessão PHP.
  - Grava evento `login_success` (ou `login_failed`) em `logs/security.log`.
- **Segurança da sessão (`public/index.php`):**
  - `session.use_strict_mode = 1` e `session.use_only_cookies = 1`.
  - Cookie `HttpOnly`, `SameSite=Lax`, e `Secure` automático quando em HTTPS (ou forçado com `'cookie_secure' => true` em produção).
  - Timeout de inatividade de **1800 segundos (30 minutos)** validado em toda requisição por `Security::checkSessionTimeout()`.
- **Logout (`/logout`):** aceito exclusivamente via `POST` com token CSRF válido, chamando `Security::destroySession()` e invalidando o cookie.

### Perfis existentes
- **Estado atual implementado:** **Usuário Pessoal** — cada usuário autenticado acessa exclusivamente seus próprios dados (transações, categorias, cartões e faturas).
- **Nota sobre o FSD:** `docs/FSD.md` menciona o perfil **Admin**, **Recuperação de Senha** e **Configurações Globais**, mas esses recursos ainda não foram implementados nesta versão (não há coluna `role` em `users`). Caso sejam solicitados no futuro, exigirão nova migration, atualização de `Security.php` (RBAC por perfil) e novas rotas protegidas.

### Onde as permissões são verificadas
1. **Camada de roteamento (middleware centralizado):** em `public/index.php`, qualquer rota fora de `$publicRoutes = ['login', 'register']` passa obrigatoriamente por `Security::requireAuth($baseUrl . '/login')`.
2. **Camada de controller:** cada controller autenticado reafirma `Security::requireAuth(...)` e valida que IDs recebidos via `GET`/`POST` são inteiros positivos (`FILTER_VALIDATE_INT`).
3. **Camada de model (isolamento de dados):** todas as consultas `SELECT`, `UPDATE` e `DELETE` filtram obrigatoriamente por `user_id = :user_id` usando o ID da sessão (`$_SESSION['user_id']`), nunca confiando em `user_id` enviado pelo navegador. Tentativas de acesso a IDs inexistentes ou de terceiros geram registro em `logs/security.log`.

### Cuidados ao criar novas telas ou rotas protegidas
- **Não adicione rotas privadas** ao array `$publicRoutes` em `public/index.php`.
- Sempre chame `Security::requireAuth($this->baseUrl . '/login')` no método do controller.
- Toda ação que altera ou exclui dados deve ser `POST` com `Security::verifyCsrfToken($_POST['csrf_token'] ?? null)`.
- Toda consulta no model deve receber `$userId` da sessão e incluir `WHERE ... user_id = :user_id`.

---

## 7. Como Adicionar uma Nova Tela

Siga este fluxo para manter a arquitetura MVC e o design system intactos:

1. **Conferir requisitos e visual:** leia `docs/FSD.md` (regra funcional) e `docs/DESIGN.md` (tokens, cores, tipografia e componentes).
2. **Criar ou atualizar o Model (`app/models/`):** adicione os métodos de consulta/gravação usando `Database::getConnection()`, *prepared statements* e filtro por `$userId`.
3. **Criar ou atualizar o Controller (`app/controllers/`):**
   - Receba `$baseUrl` no construtor.
   - Proteja o método com `Security::requireAuth($this->baseUrl . '/login')`.
   - Carregue `$user`, valide parâmetros e trate exceções com `Security::logError(...)`.
   - Defina `$activeNav` e carregue a view correspondente.
4. **Criar a View (`app/views/<modulo>/`):**
   - Reutilize `app/views/partials/sidebar.php` para manter o menu lateral unificado.
   - Carregue `public/assets/css/app.css` e `public/assets/js/dashboard.js`.
   - Escape todas as variáveis com `Security::e(...)`.
   - Aplique a classe `ep-tnum` em todos os valores monetários e datas/números em tabela.
   - Inclua `<?= Security::csrfField() ?>` em todos os formulários `POST`.
   - Para confirmações ou envio automático, use `data-confirm="..."` ou `data-auto-submit="true"` (nunca `onclick`/`onsubmit`/`onchange` inline).
5. **Registrar a rota (`public/index.php`):** adicione o novo `case` no `switch ($uri)` direcionando `GET`/`POST` para o método correto do controller.
6. **Adicionar link no menu (se aplicável):** atualize `app/views/partials/sidebar.php` respeitando a variável `$activeNav`.
7. **Estilos (se necessário):** adicione classes reutilizáveis em `public/assets/css/app.css` seguindo a paleta e espaçamentos de `docs/DESIGN.md`.
8. **Validar e documentar:** rode `php -l` nos arquivos alterados, teste no navegador e atualize `docs/STATUS.md`.

---

## 8. Como Adicionar um Novo Campo

Exemplo: adicionar um campo `notes` (observações) ao cadastro de transações.

1. **Banco de dados (Migration):**
   - Crie uma nova migration em `database/migrations/` (ex.: `006_add_notes_to_transactions.sql`) com `ALTER TABLE transactions ADD COLUMN notes VARCHAR(500) NULL AFTER description;`.
   - Aplique localmente com `php scripts/migrate.php`.
2. **Model (`app/models/Transaction.php`):**
   - Inclua o novo campo nas consultas `SELECT`, `INSERT` e `UPDATE` (e na lógica de recorrência, se o campo também dever ser copiado em meses futuros).
3. **Controller e Validação (`app/controllers/TransactionController.php`):**
   - Extraia e limpe o valor em `extractInput()` (com `trim`, limites de tamanho ou formato).
   - Valide em `validateInput()` (tipo, obrigatoriedade, tamanho máximo) e devolva mensagem clara em `$errors`.
   - Garanta valor padrão no array inicial em `create()`.
4. **Formulário (`app/views/transactions/form.php`):**
   - Adicione o `<label>` e o `<input>`/`<textarea>` seguindo os estilos de formulário do `public/assets/css/app.css` (`ep-input`, `ep-label`).
   - Preencha o `value` escapando com `Security::e(...)`.
5. **Listagem (`app/views/transactions/index.php` e, se fizer sentido, `app/views/dashboard.php`):**
   - Exiba o campo na tabela ou detalhes, sempre escapado com `Security::e(...)`.
6. **Testes:**
   - Rode `php -l` nos arquivos alterados.
   - Teste no navegador: criar com o campo preenchido, criar vazio (se opcional), editar, testar limite máximo e testar entrada com caracteres especiais (`<script>`) para confirmar escape XSS.
7. **Documentação:**
   - Atualize `docs/FSD.md` (seção 11 – Modelo de Dados), `docs/STATUS.md` e, se surgir algum erro, `docs/ERROS.md`.

---

## 9. Como Adicionar ou Alterar uma Regra de Negócio

Antes de alterar qualquer cálculo ou restrição:

1. **Confira `docs/FSD.md`** (seções 13, 14, 18 e 26) para verificar se a mudança altera um requisito oficial ou impacta outro módulo.
2. **Localize onde a regra vive hoje:**
   - **Integridade de categorias** (não excluir categoria com transações vinculadas): `app/models/Category.php` (`hasLinkedTransactions`, `deleteForUser`) e `app/controllers/CategoryController.php`.
   - **Integridade de cartões** (não excluir cartão com transações/faturas vinculadas): `app/models/CreditCard.php` (`hasLinkedRecords`, `deleteForUser`) e `app/controllers/CreditCardController.php`.
   - **Cálculo de ciclo e vencimento de fatura de cartão:** `app/models/CreditCardInvoice.php` (`calculateInvoiceMonthAndDueDate`, `getCycleDateRange`, `findOrCreateForPurchase`).
   - **Geração automática de lançamentos recorrentes e ajuste de dias (ex.: dia 31 em fevereiro):** `app/models/Transaction.php` (`generateRecurringForMonth`, `buildRecurringDate`, `removeOtherRecurringOccurrences`).
   - **Cálculo de saldo mensal (previsto vs. realizado) e alertas de vencimento (próximos 7 dias / vencidos):** `app/models/Dashboard.php` (`getMonthlySummary`, `getDueAlerts`).
   - **Validação monetária (`R$ 0,01` a `R$ 99.999.999,99`):** `app/helpers/Security.php` (`parseMoneyAmount`).
3. **Aplique a alteração no local certo:**
   - Regras de domínio e integridade de dados devem ficar nos **Models** (ou em `Security.php` se forem validações transversais), nunca apenas na View/JavaScript.
   - Os **Controllers** validam a entrada do formulário e exibem mensagens amigáveis ao usuário.
4. **Teste cenários principais e de erro:**
   - Teste o caminho feliz, casos de borda (ex.: virada de ano, mês com 28/29/30 dias, valores `0`, negativos, decimais com ponto e vírgula) e tentativas inválidas.
   - Verifique o impacto no Dashboard e nas Faturas.
5. **Atualize `docs/FSD.md`** (se a especificação funcional mudou) e `docs/STATUS.md`.

---

## 10. Como Testar Alterações

### Comandos de verificação existentes
O projeto ainda não possui suíte PHPUnit configurada. As verificações automatizadas disponíveis são:

- **Validação de sintaxe PHP em um arquivo:**
  ```bash
  php -l app/controllers/TransactionController.php
  ```
- **Validação de sintaxe em todos os arquivos PHP do projeto (PowerShell no Windows):**
  ```powershell
  Get-ChildItem -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
  ```
- **Validação de migrations:**
  ```bash
  php scripts/migrate.php
  ```

### Fluxos principais para testes manuais (XAMPP + navegador)
Após qualquer alteração relevante, valide no navegador:
1. **Autenticação e sessão:** cadastro de conta, login com credenciais válidas e inválidas, acesso a `/dashboard` sem login (deve redirecionar para `/login`) e logout via botão (POST).
2. **Isolamento de dados:** com dois usuários diferentes, confirmar que nenhum consegue ver, editar ou excluir registros do outro (inclusive tentando trocar `?id=` na URL).
3. **Dashboard:** alternar meses (`<` e `>`), ativar/desativar o botão **Ocultar valores** (e recarregar a página para confirmar persistência em `localStorage`) e conferir se alertas de vencimento aparecem corretamente.
4. **Categorias:** criar, editar, tentar excluir categoria com transação vinculada (deve bloquear com mensagem clara) e excluir categoria sem vínculos.
5. **Cartões e Faturas:** cadastrar cartão, lançar compra no cartão antes e depois do `closing_day`, conferir alocação na fatura correta em `/cards/invoices` e alterar status da fatura (`open`/`closed`/`paid`).
6. **Transações e Recorrência:** criar receita e despesa, testar valores com vírgula (`1.250,50`) e ponto (`150.50`), filtrar por status/categoria, alternar status rápido (`pending`/`paid`), marcar lançamento como recorrente e avançar para o próximo mês para confirmar geração automática sem duplicidade.
7. **Proteção de pastas:** tentar acessar diretamente `/config/config.php`, `/logs/error.log`, `/logs/security.log` e `/.git/HEAD` pelo navegador — todos devem retornar acesso negado (`403` ou `404`).

### Como verificar erros e logs
- **Erros de aplicação / exceções:** consulte `logs/error.log`.
- **Eventos de segurança (falhas de login, CSRF inválido, sessão expirada, acesso não autorizado a registros):** consulte `logs/security.log` (formato JSON, uma linha por evento).
- **Erros do Apache/PHP no XAMPP:** consulte os logs do XAMPP (`C:\xampp\apache\logs\error.log`).
- Em ambiente local, se precisar investigar um erro na tela, você pode temporariamente definir `'debug' => true` em `config/config.php` (mantendo `'env' => 'local'`) e voltar para `false` depois. **Nunca ative `debug => true` em produção.**

### Quando atualizar `docs/ERROS.md`
Sempre que ocorrer um bug, erro de configuração, falha de migration ou vulnerabilidade que precisou de diagnóstico e correção, registre imediatamente em `docs/ERROS.md` com: data, sintoma, causa, solução aplicada e como evitar no futuro.

---

## 11. Cuidados de Segurança

Estes controles foram auditados e **devem ser preservados** em toda alteração futura:

- **Autenticação:** senhas sempre com `password_hash(..., PASSWORD_BCRYPT)` (limite máximo de 72 caracteres) e verificação com `password_verify()` em tempo constante (`AuthController::login`).
- **Autorização e isolamento de dados:** toda consulta SQL em registros do usuário deve filtrar por `user_id = :user_id` vindo de `$_SESSION['user_id']`. Nunca confiar em `user_id` recebido via GET/POST.
- **Controle de sessão:** manter `session.use_strict_mode=1`, `session.use_only_cookies=1`, `httponly=true`, `samesite=Lax`, `cookie_secure=true` em HTTPS/produção, `session_regenerate_id(true)` no login/expiração e timeout de `1800s` (`Security::checkSessionTimeout`).
- **Validação de entradas:** validar tipo, tamanho, formato de data (`checkdate`), IDs (`FILTER_VALIDATE_INT`) e valores monetários via `Security::parseMoneyAmount()` (respeitando `DECIMAL(10,2)`).
- **Proteção contra SQL Injection:** usar **exclusivamente** PDO com *prepared statements* e `PDO::ATTR_EMULATE_PREPARES => false`. Nunca concatenar variáveis do usuário diretamente em SQL.
- **Proteção contra XSS:** escapar toda saída HTML com `Security::e(...)`. **Nunca usar JavaScript inline** (`onclick`, `onsubmit`, `onchange`, `<script>...</script>`) nas views; a `Content-Security-Policy` exige `script-src 'self'`. Use atributos `data-*` tratados em `public/assets/js/dashboard.js`.
- **Proteção contra CSRF:** todo formulário `POST` deve incluir `<?= Security::csrfField() ?>` e todo endpoint `POST` deve validar `Security::verifyCsrfToken($_POST['csrf_token'] ?? null)`.
- **Cabeçalhos HTTP de segurança:** preservar `Security::sendSecurityHeaders()` (`X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `Permissions-Policy`, `Cache-Control: no-store`, `Content-Security-Policy`).
- **Proteção de arquivos e pastas sensíveis:** manter os `.htaccess` da raiz e das pastas `app/`, `config/`, `database/`, `docs/`, `logs/`, `scripts/` e `public/`. Nunca expor `.git/` em produção.
- **Logs:** gravar erros e eventos de segurança apenas em `logs/error.log` e `logs/security.log` (fora de `public/`). Nunca exibir stack trace ou erros de SQL ao usuário final em produção.
- **Uploads:** o sistema **não permite upload de arquivos**. Se um dia for adicionado, exigirá revisão completa de segurança (validação MIME real, renomeação, armazenamento fora de `public/`).
- **APIs externas:** o sistema não consome nem expõe APIs externas (apenas carrega fontes do Google Fonts via CSS).
- **Segredos e configuração:** não usar `.env`. Credenciais ficam apenas em `config/config.php`, que está no `.gitignore` e **jamais deve ser commitado**.

---

## 12. Como Registrar Progresso

Ao concluir qualquer manutenção, correção ou evolução:

1. **Atualize `docs/STATUS.md`:** registre o que foi alterado, quais testes/validações foram executados, eventuais pendências e a data da atualização.
2. **Atualize `docs/ERROS.md` (se houve erro):** documente o sintoma, a causa, a solução aplicada e como evitar recorrência.
3. **Atualize `docs/FSD.md` ou `docs/MANUTENCAO.md`** caso uma nova regra de negócio, tabela, rota ou comando tenha sido criado.

---

## 13. O Que Não Fazer

- **Não reescrever o sistema sem necessidade:** evolua de forma incremental respeitando o MVC existente.
- **Não alterar a stack sem decisão explícita:** não introduza Laravel, Node.js, React, Composer, `.env` ou outro banco de dados sem autorização expressa do usuário.
- **Não remover segurança para "resolver rápido":** nunca desative CSRF, CSP, `Security::e()`, `requireAuth`, `cookie_httponly` ou filtros `user_id` para contornar um erro.
- **Não versionar segredos:** nunca faça commit de `config/config.php`, dumps `.sql`, senhas reais ou arquivos `.log`.
- **Não editar migrations antigas já aplicadas:** crie sempre um novo arquivo numerado em `database/migrations/`.
- **Não usar JavaScript inline nas views:** viola a `Content-Security-Policy` (`script-src 'self'`) e aumenta risco de XSS.
- **Não ignorar testes:** rode ao menos `php -l` em todos os arquivos modificados e oriente os testes manuais dos fluxos afetados.
- **Não mexer em várias áreas sem explicar o impacto:** antes de alterar arquivos, apresente o plano, os arquivos impactados e os riscos ao usuário.
