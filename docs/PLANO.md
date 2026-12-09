# Plano de Implementação – Gestão Financeira Pessoal

## Visão Geral
Este plano segue a **organização sugerida da implementação** descrita no FSD (seção 25) e mapeia as fases de construção em entregas incrementais, garantindo que dependências técnicas e funcionais sejam atendidas antes de avançar.

---

### Fase 1 – Infraestrutura e Base do Projeto
**Objetivo:** Preparar a estrutura de diretórios, arquivos de configuração e proteções iniciais.
- **Checklist**
  - [x] Criar árvore de diretórios MVC (`app/controllers`, `app/models`, `app/views`).
  - [x] Criar diretórios `config`, `database/migrations`, `logs` e `public`.
  - [x] Criar `config/config.php` com placeholders seguros (sem credenciais reais).
  - [x] Criar `public/index.php` como ponto de entrada único.
  - [x] Definir regras de proteção direta a pastas sensíveis (via `.htaccess` ou similar).
- **Critério de Pronto**: Estrutura de pastas presente, arquivos de configuração existentes e acesso a `public/index.php` funcionando em ambiente XAMPP.
- **Áreas Impactadas:** `app/`, `config/`, `database/`, `public/`, `logs/`.
- **Observação:** Esta fase será marcada como concluída ao final da criação dos diretórios e arquivos iniciais.

---

### Fase 2 – Banco de Dados & Migrations
**Objetivo:** Implementar o esquema relacional MySQL e migrations versionadas.
- **Checklist**
  - [x] Criar arquivos de migration para `users`, `categories`, `credit_cards`, `transactions` e `credit_card_invoices` em `database/migrations/`.
  - [x] Definir conexão PDO em `config/config.php` (placeholder DSN) e `app/models/Database.php`.
  - [x] Testar criação das tabelas via script de migração (`php scripts/migrate.php` com MySQL ativo e credenciais locais em `config/config.php`).
- **Critério de Pronto**: Todas as tabelas são criadas com colunas e índices conforme especificado no FSD.
- **Áreas Impactadas:** `database/migrations/`, `config/`.

---

### Fase 3 – Autenticação & Sessão
**Objetivo:** Implementar login, cadastro e gerenciamento de sessão segura.
- **Checklist**
  - [x] Controlador `AuthController.php` (login, registro, logout).
  - [x] Views `login.php`, `register.php`.
  - [x] Uso de `password_hash`/`password_verify` e sessão PHP com `HttpOnly`.
  - [x] Regeneração de session ID após login.
- **Critério de Pronto**: Usuário pode registrar, autenticar e permanecer logado; sessões são invalidadas ao logout.
- **Áreas Impactadas:** `app/controllers/`, `app/views/`, `app/models/` (User model).

---

### Fase 4 – Painel Principal (Dashboard)
**Objetivo:** Exibir resumo financeiro mensal (saldo, entradas, saídas, alertas).
- **Checklist**
  - [x] Controller `DashboardController.php`.
  - [x] View `dashboard.php` com cards KPI usando design system *Executive Precision*.
  - [x] Implementar consulta resumida ao banco.
  - [x] Botão de privacidade rápida (ocultar valores).
- **Critério de Pronto**: Dashboard mostra métricas corretas e segue as diretrizes visuais do `DESIGN.md`.
- **Áreas Impactadas:** `app/controllers/`, `app/views/`.

---

### Fase 5 – Módulo de Categorias
**Objetivo:** Gerenciar categorias de receitas e despesas.
- **Checklist**
  - [x] CRUD de categorias (controller, model, views).
  - [x] Regra de integridade: impedir exclusão de categoria com transações vinculadas.
- **Critério de Pronto**: Usuário pode criar, editar, listar e excluir categorias respeitando a regra de integridade.

---

### Fase 6 – Módulo de Cartões de Crédito & Faturas
**Objetivo:** Registrar cartões e gerar faturas mensais automaticamente.
- **Checklist**
  - [x] CRUD de cartões de crédito.
  - [x] Lógica de associação automática de transações ao mês da fatura conforme `closing_day` e `due_day`.
  - [x] Tela de visualização de faturas.
- **Critério de Pronto**: Cartões podem ser cadastrados e compras são alocadas na fatura correta.

---

### Fase 7 – Módulo de Transações
**Objetivo:** Inserir, listar, editar e excluir receitas e despesas, com suporte a recorrência.
- **Checklist**
  - [x] CRUD de transações.
  - [x] Filtro por mês/ano, status e categoria.
  - [x] Campo `is_recurring` e lógica de geração automática mensal.
- **Critério de Pronto**: Operações de transação funcionam e impactam corretamente o saldo do dashboard.

---

### Fase 8 – Logs, Segurança & Auditoria
**Objetivo:** Implementar logging de erro e segurança conforme FSD.
- **Checklist**
  - [x] Arquivo de log de erros em `logs/error.log` (fora da pasta pública).
  - [x] Log de segurança (`logs/security.log`).
  - [x] Middleware de verificação de autenticação em rotas privadas.
  - [x] Validação de entrada em todos os formulários.
- **Critério de Pronto**: Falhas são registradas, tentativas de acesso não autorizado são logadas e mensagens ao usuário são genéricas.

---

### Fase 9 – Revisão Final & Preparação para Produção
**Objetivo:** Ajustes finais, testes de integração e checklist de entrega.
- **Checklist**
  - [x] Revisão de conformidade com critérios de aceitação (seção 26 do FSD).
  - [x] Testes manuais de fluxos críticos (roteiro documentado para validação no XAMPP/produção).
  - [x] Atualização de `config/config.php` com credenciais reais de produção (documentado em `docs/DEPLOY.md`, mantendo credenciais fora do Git).
  - [x] Documentação de deploy para Hostnet (`docs/DEPLOY.md`).
- **Critério de Pronto**: Projeto pronto para migração ao ambiente de produção e todos os critérios de aceitação marcados.

---

*Este plano pode ser refinado conforme o progresso e eventuais decisões técnicas emergentes.*