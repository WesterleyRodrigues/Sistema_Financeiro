# AGENTS.md (Modo Manutenção)

## Idioma
Responder sempre em **português do Brasil**.

## Visão Geral, Stack e Arquitetura
Sistema **Gestão Financeira Pessoal (FinFlow)** em operação/manutenção, com foco em controle de receitas, despesas, recorrências, categorias, cartões de crédito, faturas e painel mensal.

- **Linguagem:** PHP 8.1+ (extensões `pdo_mysql`, `mbstring`, `session`)
- **Framework:** Nenhum (PHP puro em arquitetura **MVC** com front controller único em `public/index.php`)
- **Banco de Dados:** MySQL (`InnoDB`, `utf8mb4_unicode_ci`) acessado exclusivamente via **PDO** (`app/models/Database.php`) com *prepared statements*
- **Interface:** HTML5, CSS próprio (`public/assets/css/app.css` seguindo `docs/DESIGN.md` – *Executive Precision*) e JavaScript puro (`public/assets/js/dashboard.js`), sem Composer/Node.js
- **Ambientes:**
  - Desenvolvimento local: XAMPP (Apache + PHP + MySQL) no Windows
  - Produção: Hostnet (PHP + MySQL + HTTPS) — ver `docs/DEPLOY.md`
- **Configuração:** `config/config.php` (não versionado; baseado em `config/config.example.php`). **Não usar `.env`.**
- **Moeda padrão:** Real brasileiro (`R$`)

## Resumo da Estrutura do Projeto
```text
/ (raiz)
├─ .htaccess                     # Bloqueia pastas sensíveis/arquivos ocultos e encaminha para public/
├─ AGENTS.md                     # Este arquivo de contexto (modo manutenção)
├─ app/
│  ├─ controllers/               # Auth, Dashboard, Category, CreditCard, Transaction
│  ├─ helpers/
│  │  └─ Security.php            # XSS, CSRF, sessão, timeout, auth, parseMoneyAmount, CSP, logs
│  ├─ models/                    # Database, User, Dashboard, Category, CreditCard, CreditCardInvoice, Transaction
│  └─ views/                     # Telas MVC + partials/sidebar.php
├─ config/
│  ├─ config.example.php         # Modelo versionado (sem segredos)
│  └─ config.php                 # Credenciais reais do ambiente (ignorado no Git)
├─ database/
│  └─ migrations/                # Scripts SQL versionados (001_... a 005_...)
├─ docs/                         # Documentação viva: FSD, DESIGN, MANUTENCAO, COMO-PEDIR-MUDANCAS, DEPLOY, STATUS, ERROS
├─ logs/                         # error.log e security.log (fora de public/, ignorados no Git)
├─ public/
│  ├─ index.php                  # Front controller, sessão segura, middleware de auth e roteamento
│  └─ assets/                    # css/app.css, js/dashboard.js, img/logo.svg
└─ scripts/
   └─ migrate.php                # Executor CLI de migrations SQL
```

## Principais Comandos
- **Executar migrations:** `php scripts/migrate.php` (no Windows/XAMPP, se necessário: `C:\xampp\php\php.exe scripts/migrate.php`)
- **Rodar servidor local (alternativa ao Apache do XAMPP):** `php -S localhost:8000 -t public`
- **Validar sintaxe PHP:** `php -l caminho/do/arquivo.php`
- **Conferir Git antes de commit:** `git status`

## Documentos Obrigatórios Antes de Alterar
1. `docs/MANUTENCAO.md` — guia técnico de manutenção, banco, rotas e segurança.
2. `docs/FSD.md` — especificação funcional e regras de negócio oficiais.
3. `docs/DESIGN.md` — design system *Executive Precision* (obrigatório quando envolver interface).
4. `docs/STATUS.md` — histórico de entregas, pendências e estado atual.
5. `docs/ERROS.md` — incidentes anteriores e prevenções.

## Protocolo para Mudanças Futuras

```text
Antes de qualquer alteração:
1. Ler docs/MANUTENCAO.md.
2. Ler docs/FSD.md.
3. Ler docs/DESIGN.md, se a alteração envolver interface.
4. Ler docs/STATUS.md.
5. Ler docs/ERROS.md.
6. Entender o pedido do usuário.
7. Explicar o plano antes de alterar arquivos.

Depois de qualquer alteração:
1. Testar o que foi alterado.
2. Atualizar docs/STATUS.md.
3. Registrar erro e solução em docs/ERROS.md, se houver.
4. Fazer commit ou entregar os comandos.
5. Explicar ao usuário como validar.
```

## Regras de Segurança (Não Negociáveis)
- **Autenticação e sessão:** senhas com `password_hash(..., PASSWORD_BCRYPT)` (limite 72 chars) e `password_verify()`; sessões com `HttpOnly`, `SameSite=Lax`, `cookie_secure` em HTTPS/produção, `session.use_strict_mode=1`, `session.use_only_cookies=1`, timeout `1800s` e `session_regenerate_id(true)` no login/expiração.
- **Proteção de rotas:** manter middleware centralizado em `public/index.php` (`$publicRoutes = ['login', 'register']`) e `Security::requireAuth(...)` nos controllers.
- **Isolamento de dados:** toda consulta SQL em registros de usuário deve filtrar por `user_id = :user_id` vindo de `$_SESSION['user_id']`.
- **SQL Injection:** usar exclusivamente PDO com *prepared statements* (`PDO::ATTR_EMULATE_PREPARES => false`).
- **XSS e CSP:** escapar toda saída HTML com `Security::e(...)`. **Nunca usar JavaScript inline** (`onclick`, `onsubmit`, `onchange`, `<script>...</script>`) nas views; usar atributos `data-*` tratados em `public/assets/js/dashboard.js`, mantendo `Content-Security-Policy: script-src 'self'`.
- **CSRF:** todo formulário `POST` deve incluir `Security::csrfField()` e todo handler `POST` deve validar `Security::verifyCsrfToken()`.
- **Validação de entradas:** validar IDs com `FILTER_VALIDATE_INT`, datas com `checkdate()` e valores monetários com `Security::parseMoneyAmount()` (respeitando `DECIMAL(10,2)`).
- **Proteção de arquivos e segredos:** preservar todos os `.htaccess` (raiz, `app/`, `config/`, `database/`, `docs/`, `logs/`, `scripts/`, `public/`), manter logs fora de `public/`, não habilitar uploads sem nova especificação e **nunca versionar `config/config.php`, logs ou dumps SQL**.

## Cuidados para Não Quebrar Funcionalidades Existentes
- Não reescrever módulos inteiros nem trocar a stack sem pedido explícito.
- Nunca editar migrations já aplicadas (`001` a `005`); sempre criar nova migration numerada (`006_...sql`).
- Respeitar as travas de integridade relacional (exclusão física protegida para categorias e cartões com registros vinculados).
- Preservar a numeração tabular (`ep-tnum`), o modo privacidade (`data-privacy-value`) e a barra lateral compartilhada (`app/views/partials/sidebar.php`).
- Evitar mexer em várias áreas sem antes explicar o impacto ao usuário.

## Testes, Registro e Versionamento
- **Testar antes de concluir:** executar `php -l` em todos os arquivos PHP alterados/criados, rodar `php scripts/migrate.php` se houver nova migration e indicar ao usuário os cenários manuais para validar no XAMPP (fluxo principal, erros, isolamento de usuário e visual).
- **Atualizar `docs/STATUS.md`:** registrar resumo da alteração, testes realizados e pendências.
- **Atualizar `docs/ERROS.md`:** sempre que um erro/bug for encontrado e corrigido, documentar sintoma, causa, solução e prevenção.
- **Commit após alterações relevantes:** conferir `git status` para garantir que nenhum segredo será incluído, fazer commit com mensagem clara (ou entregar os comandos prontos) e lembrar o usuário de executar `git push`.

*Use sempre caminhos relativos ao projeto. Não usar links absolutos ou `file:///`.*
