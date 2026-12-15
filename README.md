# FinFlow — Gestão Financeira Pessoal

Aplicação web de controle financeiro pessoal desenvolvida em **PHP puro (arquitetura MVC)** e **MySQL (PDO)**, projetada para organizar receitas, despesas, recorrências mensais, categorias, cartões de crédito, faturas e o saldo mensal em um painel limpo e seguro.

> **Estado atual do projeto:** Concluído em suas 9 fases funcionais + revisão de segurança + documentação de manutenção. Atualmente em **uso e validação local no XAMPP** (publicação em produção adiada para o futuro).

---

## Principais Funcionalidades

- **Autenticação e Isolamento de Dados:** cadastro de conta (com geração automática de 12 categorias padrão), login seguro e isolamento estrito por usuário (`user_id` da sessão em todas as consultas).
- **Painel Principal (Dashboard):**
  - Cards KPI com **Saldo Mensal Previsto vs. Realizado**, **Total de Entradas** e **Total de Saídas**.
  - Navegação mês a mês (`<` / `>` / `Mês atual`).
  - **Modo de privacidade rápida** (*Ocultar/Mostrar valores* com persistência em `localStorage`).
  - **Alertas visuais de vencimento** para despesas e faturas vencidas ou a vencer nos próximos 7 dias.
- **Categorias:** criação, edição, exclusão, filtros por tipo (*Receitas* / *Despesas*) e trava de integridade que impede excluir categorias vinculadas a transações.
- **Cartões de Crédito e Faturas:** cadastro de cartões (limite, dia de fechamento e dia de vencimento), cálculo automático da fatura correta conforme a data da compra, detalhamento de lançamentos por ciclo e atualização de status (`Aberta`, `Fechada`, `Paga`).
- **Transações e Recorrências:** cadastro, edição, exclusão, filtros por mês/ano, status e categoria, paginação (20 registros por página), alternância rápida de status (`Pendente` ↔ `Pago / Recebido`) e geração automática mensal de lançamentos recorrentes (`is_recurring`).

---

## Tecnologias e Arquitetura

- **Back-end:** PHP 8.1+ puro em arquitetura **MVC** com front controller único em `public/index.php` (sem frameworks externos e sem Composer).
- **Banco de Dados:** MySQL (`InnoDB`, `utf8mb4_unicode_ci`) acessado exclusivamente via **PDO** com *prepared statements*.
- **Front-end:** HTML5, CSS próprio (`public/assets/css/app.css`) baseado no design system *Executive Precision* (`docs/DESIGN.md`) com numeração tabular (`ep-tnum`) e JavaScript puro (`public/assets/js/dashboard.js`), sem Node.js.
- **Configuração:** arquivo PHP dedicado `config/config.php` (fora do Git, baseado em `config/config.example.php`). **Não utiliza `.env`.**
- **Moeda padrão:** Real brasileiro (`R$`).

---

## Segurança Aplicada

- Senhas protegidas com `password_hash(..., PASSWORD_BCRYPT)` e verificadas com `password_verify()`.
- Sessões com `HttpOnly`, `SameSite=Lax`, `Secure` automático em HTTPS, `session.use_strict_mode=1`, `session.use_only_cookies=1`, regeneração de ID no login e timeout de inatividade (30 minutos).
- Proteção contra **CSRF** em todos os formulários e ações `POST`.
- Proteção contra **XSS** com escape via `Security::e(...)` e **Content-Security-Policy** (`script-src 'self'`, sem JavaScript inline).
- Consultas SQL 100% parametrizadas com PDO (`PDO::ATTR_EMULATE_PREPARES => false`) e filtro obrigatório por `user_id`.
- Proteção de diretórios internos (`app/`, `config/`, `database/`, `docs/`, `logs/`, `scripts/` e `.git/`) via `.htaccess`.
- Logs de erros (`logs/error.log`) e eventos de segurança (`logs/security.log`) gravados fora de `public/`.

---

## Estrutura de Pastas

```text
/
├─ .htaccess                    # Bloqueia pastas sensíveis/arquivos ocultos e encaminha para public/
├─ .gitignore                   # Protege config/config.php, logs, dumps SQL e arquivos locais
├─ AGENTS.md                    # Contexto e protocolo de manutenção do projeto
├─ README.md                    # Este arquivo
├─ app/
│  ├─ controllers/              # Auth, Dashboard, Category, CreditCard, Transaction
│  ├─ helpers/Security.php      # XSS, CSRF, sessão, timeout, auth, parseMoneyAmount, CSP e logs
│  ├─ models/                   # Database, User, Dashboard, Category, CreditCard, CreditCardInvoice, Transaction
│  └─ views/                    # Telas MVC e barra lateral compartilhada (partials/sidebar.php)
├─ config/
│  ├─ config.example.php        # Modelo versionado (sem credenciais reais)
│  └─ config.php                # Credenciais reais do ambiente (ignorado no Git)
├─ database/
│  └─ migrations/               # Scripts SQL versionados (001_... a 005_...)
├─ docs/                        # Documentação viva (FSD, Design, Manutenção, Status, Erros, Deploy)
├─ logs/                        # error.log e security.log (fora de public/, ignorados no Git)
├─ public/
│  ├─ index.php                 # Front controller, sessão segura, middleware de auth e rotas
│  └─ assets/                   # css/app.css, js/dashboard.js, img/logo.svg
└─ scripts/
   └─ migrate.php               # Executor CLI das migrations SQL
```

---

## Como Rodar Localmente (XAMPP no Windows)

### Pré-requisitos
- **XAMPP** com **PHP 8.1+** (extensões `pdo_mysql`, `mbstring`, `session`) e **MySQL** (ou MariaDB compatível).

### Passo a passo

1. **Coloque o projeto no diretório `htdocs` do XAMPP** (por exemplo: `C:\xampp\htdocs\sistema_financeiro`).
2. **Inicie os serviços:** abra o **XAMPP Control Panel** e clique em **Start** para **Apache** e **MySQL**.
3. **Crie o banco de dados:** abra o phpMyAdmin (`http://localhost/phpmyadmin`) e crie um banco chamado `financeiro` com collation `utf8mb4_unicode_ci`.
4. **Configure `config/config.php`:**
   - Copie `config/config.example.php` para `config/config.php`.
   - Ajuste o bloco `'db'` com os dados do seu MySQL local (no XAMPP padrão: usuário `root` e senha vazia `''`).
   - Mantenha `'env' => 'local'`, `'debug' => false` e `'cookie_secure' => null`.
5. **Execute as migrations:** no terminal, dentro da pasta raiz do projeto, rode:
   ```powershell
   C:\xampp\php\php.exe scripts/migrate.php
   ```
   *(Se o `php` estiver no `PATH`, basta rodar `php scripts/migrate.php`.)*
6. **Acesse no navegador:**
   - Pelo Apache do XAMPP: `http://localhost/sistema_financeiro/`
   - Ou pelo servidor embutido do PHP:
     ```powershell
     php -S localhost:8000 -t public
     ```
     e acesse `http://localhost:8000/login`.
7. **Primeiro acesso:** clique em **Criar conta** (`/register`), cadastre seu usuário e faça login.

---

## Diagnóstico e Verificações Úteis

- **Validar sintaxe PHP de um arquivo:**
  ```powershell
  C:\xampp\php\php.exe -l public/index.php
  ```
- **Logs da aplicação:**
  - `logs/error.log` — registra erros internos do PHP e falhas de banco de dados.
  - `logs/security.log` — registra eventos de segurança em JSON (login válido/inválido, sessão expirada, acessos bloqueados).

---

## Documentação do Projeto

| Documento | Descrição |
|---|---|
| [docs/MANUTENCAO.md](docs/MANUTENCAO.md) | Guia técnico completo de manutenção, banco, rotas e segurança |
| [docs/FSD.md](docs/FSD.md) | Especificação funcional e regras de negócio |
| [docs/DESIGN.md](docs/DESIGN.md) | Design system *Executive Precision* (cores, tipografia e componentes) |
| [docs/STATUS.md](docs/STATUS.md) | Histórico de entregas, estado atual e pendências |
| [docs/ERROS.md](docs/ERROS.md) | Registro de incidentes encontrados e soluções aplicadas |
| [docs/COMO-PEDIR-MUDANCAS.md](docs/COMO-PEDIR-MUDANCAS.md) | Guia prático de prompts para evoluções futuras |
| [docs/DEPLOY.md](docs/DEPLOY.md) | Guia de publicação futura em produção (Hostnet) |
| [AGENTS.md](AGENTS.md) | Regras e protocolo de manutenção assistida |

---

## Aviso sobre Segredos e Versionamento

**Nunca versione** `config/config.php`, arquivos `.log` ou backups/dumps `.sql` no Git. O `.gitignore` já está configurado para proteger esses arquivos automaticamente.
