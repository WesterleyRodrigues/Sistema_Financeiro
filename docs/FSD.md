# DOCUMENTO DE ESPECIFICAÇÃO FUNCIONAL (FSD)

## 1. Visão Geral

O sistema **Gestão Financeira Pessoal** é uma aplicação web desenvolvida para proporcionar controle financeiro pessoal e familiar de forma simples, visual e intuitiva. O objetivo principal é prover visibilidade imediata sobre o orçamento, permitindo o registro de entradas e saídas, a gestão de faturas de cartão de crédito e o acompanhamento do saldo mensal unificado sem a complexidade de planilhas manuais. O público-alvo são pessoas físicas que buscam organizar suas finanças cotidianas com total segurança e isolamento estrito de dados entre contas de usuário.

---

## 2. Documentos do Projeto para Implementação

Para a implementação deste sistema, a IA codificadora deverá utilizar exclusivamente os seguintes documentos:

* `docs/FSD.md`
* `docs/DESIGN.md`

> **Nota:** Este FSD consolida integralmente todas as decisões técnicas, visuais e funcionais necessárias para a implementação, dispensando consultas a arquivos de requisitos ou decisões técnicas externos.

---

## 3. Stack Definida

* **Linguagem de programação:** PHP 8.1 ou superior
* **Banco de dados:** MySQL
* **Tecnologias de interface:** HTML, CSS, JavaScript puro, Bootstrap local
* **Padrão arquitetural:** MVC (Model-View-Controller), garantindo separação estrita entre dados, controle e apresentação
* **Moeda padrão:** Real brasileiro (R$)

---

## 4. Ambientes do Projeto

* **Desenvolvimento local:** XAMPP contendo PHP e MySQL
* **Sessões:** Utilizar sessões PHP padrão com *session cookie* `HttpOnly`. Recomenda‑se `session.gc_maxlifetime` = 1800 s e regenerar o ID após login.
* **Ambiente de testes/homologação:** Não aplicável nesta primeira versão (testes executados localmente)
* **Ambiente de produção:** Hospedagem na Hostnet com suporte a PHP e MySQL

---

## 5. Arquitetura do Sistema

O projeto adota o padrão arquitetural **MVC (Model-View-Controller)**. A estrutura de diretórios deve ser construída tendo como referência principal o diretório raiz do repositório.

### Organização de Pastas Recomendada
* `[Diretório do Projeto - Repositório]/`
  * `app/`
    * `controllers/` (Controladores responsáveis por receber ações e coordenar regras)
    * `models/` (Modelos responsáveis pela comunicação com o banco de dados e regras de dados)
    * `views/` (Interfaces de visualização em HTML/Bootstrap)
  * `config/` (Pasta contendo arquivos de configuração técnica)
  * `database/`
    * `migrations/` (Scripts versionados de migração do banco de dados)
  * `logs/` (Armazenamento de logs de erro do sistema em arquivo, posicionado de forma protegida)
  * `public/` ou arquivo de entrada raiz (`index.php`) (Ponto de entrada único da aplicação)

Pastas sensíveis como `config/`, `app/`, `models/`, `controllers/`, `database/`, `migrations/` e `logs/` devem ser rigorosamente protegidas contra acesso direto via URL pelo navegador.

---

## 6. Escopo Funcional da Primeira Versão

* **Autenticação e Cadastro:** Acesso seguro por e-mail e senha com isolamento total de dados por usuário.
* **Painel Principal (Dashboard):** Resumo do saldo mensal, total de entradas, total de saídas, navegação mês a mês, modo de privacidade rápida e alertas visuais de vencimento.
* **Gestão de Transações:** Cadastro, listagem, edição e exclusão de receitas e despesas, controle de status (pendente vs. pago/recebido) e suporte a lançamentos recorrentes mensais.
* **Cartão de Crédito:** Gestão de compras associadas a cartões de crédito com alocação automática na fatura do mês correspondente ao vencimento.
* **Categorias:** Lista padrão inicial com suporte a criação, edição e exclusão de categorias personalizadas, com bloqueio automático de exclusão para categorias vinculadas a transações ativas.

---

## 7. Fora de Escopo

* Gráficos visuais avançados de proporção (pizza ou barras).
* Metas de orçamento mensal por categoria.
* Exportação de dados para PDF, Excel ou CSV.
* Anexos de comprovantes ou recibos nas transações.
* Integração automática com Open Banking ou extratos bancários.
* Contas compartilhadas ou multi-usuário no mesmo espaço financeiro.
* Operação em múltiplas moedas (estrito a Real - R$).

---

## 8. Perfis de Usuário e Permissões

* **Usuário Pessoal:** Possui acesso total e exclusivo ao seu próprio espaço de dados financeiros (transações, faturas, categorias e configurações de conta), sem qualquer visibilidade sobre dados de outros usuários.
* **Admin:** Possui acesso total ao sistema, incluindo gerenciamento de usuários, categorias, cartões, visualização de todas as transações/faturas e acesso à página de Configurações Globais.

---

## 9. Recursos Estruturais do Sistema

* **Autenticação:** Baseada em e-mail e senha com sessões seguras.
* **RBAC / Controle de Acesso:** Isolamento estrito de dados garantido em nível de backend para cada usuário autenticado.
* **Auditoria Básica:** Campos de controle temporal e de autoria (`created_at`, `created_by`, `updated_at`, `updated_by`) em registros essenciais.
* **Exclusão de Registros:** Adota-se **hard delete** (exclusão física direta no banco de dados) para todas as entidades, resguardado pelas regras de integridade relacional.
* **Log de Erros:** Registro de falhas do sistema em arquivo localizado fora da pasta pública.
* **Log de Segurança:** Monitoramento de eventos críticos, como tentativas inválidas de login e acessos não autorizados.
* **Configurações Globais:** Ajustes de preferências de exibição e do modo de privacidade.

---

## 10. Entidades do Sistema

* `users` (Usuários do sistema)
* `categories` (Categorias de receitas e despesas)
* `credit_cards` (Cartões de crédito)
* `transactions` (Lançamentos financeiros de receitas e despesas)
* `credit_card_invoices` (Faturas de cartão de crédito vinculadas por vencimento)

---

## 11. Modelo de Dados Proposto

O banco de dados relacional (MySQL) contempla as seguintes tabelas, colunas, tipos e relacionamentos:

### 1. `users` (Usuários)
* `id`: INT (Primary Key, Auto Increment)
* `name`: VARCHAR(100) (Nome completo do usuário)
* `email`: VARCHAR(150) (E-mail único de acesso)
* `password_hash`: VARCHAR(255) (Hash seguro da senha usando `password_hash` com `PASSWORD_BCRYPT`)
* `created_at`: DATETIME, `created_by`: INT
* `updated_at`: DATETIME, `updated_by`: INT

### 2. `categories` (Categorias)
* `id`: INT (Primary Key, Auto Increment)
* `user_id`: INT (Foreign Key -> `users.id`)
* `name`: VARCHAR(100) (Nome da categoria)
* `type`: ENUM('income', 'expense') (Tipo: Receita ou Despesa)
* `created_at`: DATETIME, `created_by`: INT
* `updated_at`: DATETIME, `updated_by`: INT

### 3. `credit_cards` (Cartões de Crédito)
* `id`: INT (Primary Key, Auto Increment)
* `user_id`: INT (Foreign Key -> `users.id`)
* `name`: VARCHAR(100) (Nome ou apelido do cartão)
* `limit_amount`: DECIMAL(10,2) (Limite total do cartão)
* `closing_day`: INT (Dia de fechamento da fatura)
* `due_day`: INT (Dia de vencimento da fatura)
* `created_at`: DATETIME, `created_by`: INT
* `updated_at`: DATETIME, `updated_by`: INT

### 4. `transactions` (Transações / Lançamentos)
* `id`: INT (Primary Key, Auto Increment)
* `user_id`: INT (Foreign Key -> `users.id`)
* `category_id`: INT (Foreign Key -> `categories.id`)
* `credit_card_id`: INT (Foreign Key -> `credit_cards.id`, NULLABLE para transações que não usam cartão)
* `amount`: DECIMAL(10,2) (Valor monetário em R$)
* `description`: VARCHAR(200) (Descrição do lançamento)
* `date`: DATE (Data da transação)
* `status`: ENUM('pending', 'paid') (Status: Pendente ou Pago/Recebido)
* `is_recurring`: BOOLEAN (Indica se é lançamento recorrente mensal)
* `created_at`: DATETIME, `created_by`: INT
* `updated_at`: DATETIME, `updated_by`: INT

### 5. `credit_card_invoices` (Faturas de Cartão de Crédito)
* `id`: INT (Primary Key, Auto Increment)
* `credit_card_id`: INT (Foreign Key -> `credit_cards.id`)
* `user_id`: INT (Foreign Key -> `users.id`)
* `month_reference`: VARCHAR(7) (Mês de referência da fatura no formato YYYY-MM)
* `due_date`: DATE (Data de vencimento da fatura)
* `status`: ENUM('open', 'closed', 'paid') (Status da fatura)
* `created_at`: DATETIME, `created_by`: INT
* `updated_at`: DATETIME, `updated_by`: INT

### Diretrizes de Desempenho e Estrutura:
* **Índices:** Criação de índices nas colunas de chave estrangeira (`user_id`, `category_id`, `credit_card_id`) e datas (`date`, `due_date`) para otimizar listagens mensais e cálculos do painel.
* **Migrations:** O projeto utilizará arquivos de migration versionados localizados em `database/migrations/` para criação automatizada da estrutura.

---

## 12. Módulos e Telas

A interface do sistema segue rigorosamente as diretrizes visuais do design system *Executive Precision* (`docs/DESIGN.md`):
* **Fundação Visual:** Canvas de fundo em `#F8FAFC` (Slate 50), cartões e containers em branco `#FFFFFF` com bordas sutis de 1px em `#E2E8F0` e sombras difusas de nível 1.
* **Tipografia:** Uso de *Plus Jakarta Sans* para títulos e cabeçalhos (`headline-lg`, `metric-num-lg`) e *Inter* para dados e formulários. Todos os valores monetários e numéricos devem aplicar obrigatoriamente a regra de numeração tabular (`font-feature-settings: "tnum" 1`) para manter o alinhamento vertical perfeito nas tabelas.
* **Badges e Tags de Status:**
  * Sucesso / Entradas / Pagos: Fundo verde suave (`#ECFDF5`), texto esmeralda (`#047857`), borda (`#A7F3D0`).
  * Alerta / Pendente: Fundo âmbar (`#FFFBEB`), texto âmbar escuro (`#B45309`), borda (`#FDE68A`).
  * Saídas / Crítico: Fundo rosa suave (`#FFF1F2`), texto rosa escuro (`#BE123C`), borda (`#FECDD3`).
* **Componentes de Ação:** Botões primários com preenchimento sólido em `#2563EB` (hover em `#1D4ED8`) e botões secundários em branco com borda `#CBD5E1`.

### Módulos Principais:
* **Módulo de Autenticação:** Telas de Login, Cadastro de Nova Conta e Recuperação de Senha.
* **Painel Principal (Dashboard):** Exibição de cartões KPI com saldo mensal, entradas, saídas, botão de privacidade rápida para ocultação de valores, listagem resumida e alertas visuais de vencimento.
* **Módulo de Transações:** Tela de listagem com navegação mês a mês, filtros por status, formulários de cadastro e edição de receitas/despesas. * Paginação: 20 linhas por página.
* **Módulo de Cartões de Crédito:** Gestão de faturas mensais e despesas associadas.
* **Módulo de Conciliação Bancária:** Integração de extratos bancários para cruzamento automático com transações (fora de escopo para a primeira versão, previsto como incremento futuro).
* **Módulo de Categorias:** Listagem, inclusão e edição de categorias customizadas com validação de vínculo ativo.

---

## 13. Fluxos Funcionais

* **Fluxo de Cadastro de Transação:** O usuário acessa o módulo de lançamentos, clica em nova transação, preenche valor, descrição, data, categoria, forma de pagamento e status, e confirma. O sistema valida os dados e atualiza o saldo unificado do mês correspondente.
* **Fluxo de Fatura de Cartão:** O usuário cadastra uma compra no cartão, e o sistema direciona automaticamente o lançamento para a fatura do mês correspondente à **data da compra**.

---

## 14. Validações e Regras de Negócio

* Preenchimento obrigatório de campos críticos (valor, descrição, data e categoria).
* Isolamento estrito de dados: nenhum usuário consegue visualizar ou alterar registros de terceiros.
* Regra de integridade de categorias: o sistema proíbe a exclusão de categorias que possuam transações ativas vinculadas, emitindo alerta visual.
* Impacto do cartão de crédito restrito ao mês de vencimento da fatura.

---

## 15. Autenticação e Sessão

* Autenticação via e-mail e senha com hash seguro.
* Controle de sessão ativa para restringir o acesso a rotas privadas apenas a usuários autenticados.
* Redirecionamento automático para a tela de login em caso de sessões expiradas ou inexistentes.

---

## 16. Controle de Acesso

* Arquitetura baseada no isolamento estrito por conta de usuário no nível do backend, assegurando que todas as consultas SQL filtrem obrigatoriamente pelo ID do usuário autenticado.

---

## 17. Auditoria e Histórico

* Rastreamento básico de criação e atualização de registros por meio dos campos temporais (`created_at`, `updated_at`) e de identificação de autoria (`created_by`, `updated_by`) nas entidades principais.

---

## 18. Hard Delete e Exclusões

* O sistema adota **hard delete** (exclusão física definitiva) para todas as entidades.
* A segurança contra perda acidental de dados consistentes é garantida pelas travas de integridade relacional (ex: bloqueio de exclusão de categorias com lançamentos ativos).

---

## 19. Logs

* **Log de Erros:** Exceções e falhas críticas da aplicação são gravadas em arquivos de log localizados em diretório protegido fora da pasta pública, exibindo mensagens genéricas e seguras aos usuários.
* **Log de Segurança:** Tentativas inválidas de login e acessos não autorizados são monitorados e registrados.

---

## 20. Configurações Globais

* **Estratégia de Configuração Técnica:** O sistema não utiliza arquivos `.env`. Todas as credenciais de banco de dados e parâmetros técnicos sensíveis devem ser armazenados em um arquivo de configuração em código dedicado, preferencialmente `config/config.php`, localizado dentro da pasta `config/` e estritamente protegido contra acesso direto via navegador.

---

## 21. Uploads, Anexos e Arquivos

* O sistema **não** contempla upload de arquivos, anexos ou comprovantes nesta primeira versão.

---

## 22. Relatórios, Consultas e Exportações

* O sistema disponibiliza consultas e listagens filtradas por mês/ano e status de transação no próprio painel e módulos operacionais.
* Não há recursos de exportação de dados (PDF/Excel/CSV) nesta versão.

---

## 23. APIs e Integrações Externas

* O sistema opera de forma isolada, sem consumo ou exposição de APIs externas ou integração com Open Banking na primeira versão.

---

## 24. Segurança Funcional

* Proteção de todas as rotas autenticadas no backend.
* Validação rigorosa de parâmetros de entrada para prevenir vulnerabilidades.
* Ocultação de detalhes sensíveis de erros do banco de dados em ambiente de produção.

---

## 25. Organização Sugerida da Implementação

1. Preparação e estruturação inicial do diretório do projeto.
2. Criação da árvore de diretórios MVC (`app/controllers`, `app/models`, `app/views`, `config`, `database/migrations`).
3. Implementação do arquivo de configuração técnica seguro (`config/config.php`) sem uso de `.env`.
4. Configuração de proteções contra acesso direto a pastas internas.
5. Conexão com o banco de dados MySQL e estruturação do mecanismo de migrations.
6. Criação das migrations para as tabelas `users`, `categories`, `credit_cards`, `transactions` e `credit_card_invoices` (conforme especificado na Seção 11).
7. Implementação do módulo de Autenticação e Sessões.
8. Implementação do Painel Principal (Dashboard) e Modo de Privacidade com aderência ao design *Executive Precision*.
9. Implementação do módulo de Categorias com regra de restrição de exclusão.
10. Implementação do módulo de Cartões de Crédito e Faturas.
11. Implementação do módulo de Transações e Recorrências.
12. Configuração de logs de erro e de segurança.
13. Revisão geral de segurança e qualidade para entrega em produção na Hostnet.

---

## 26. Critérios de Aceitação Técnica e Funcional

* [ ] Arquitetura MVC respeitada com separação clara de responsabilidades.
* [ ] Conexão e operações com MySQL funcionando via migrations controladas.
* [ ] Autenticação e isolamento de dados por usuário validados.
* [ ] Painel principal exibindo saldo, totais mensais e alertas de vencimento com numeração tabular (`tnum`).
* [ ] Cadastro, edição e exclusão de transações e cartões operando corretamente.
* [ ] Validação de categorias ativas impedindo exclusões indevidas.
* [ ] Arquivo de configuração em código (`config/config.php`) implementado sem uso de `.env`.
* [ ] Logs de erro gravados em arquivo protegido fora da pasta pública.
* [ ] Aderência visual completa ao design system *Executive Precision* (`docs/DESIGN.md`).

---

## 27. Pontos Pendentes e Decisões Futuras

Não foram identificadas pendências para iniciar a codificação com base neste FSD.

---

## 28. Conclusão

O presente Documento de Especificação Funcional (FSD) encontra-se completo, consolidado e autossuficiente para orientar a IA codificadora na implementação integral do sistema **Gestão Financeira Pessoal**.