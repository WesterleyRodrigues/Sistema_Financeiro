# Como Pedir Mudanças para a IA – Gestão Financeira Pessoal (FinFlow)

Este guia foi feito para ajudar você a pedir correções, ajustes visuais ou novas melhorias para uma IA em chats futuros **sem quebrar o sistema** e **sem precisar ser especialista em programação**.

---

## 1. Regra de Ouro ao Abrir um Novo Chat

Uma IA em um chat novo não lembra das conversas anteriores. Por isso, **sempre comece o pedido orientando a IA a ler os documentos oficiais do projeto** antes de alterar qualquer código:

- `docs/MANUTENCAO.md` (como o sistema funciona tecnicamente e o que não pode ser quebrado)
- `docs/FSD.md` (o que o sistema faz e suas regras)
- `docs/DESIGN.md` (cores, fontes e visual *Executive Precision*)
- `docs/STATUS.md` (o que já foi feito e o que está pendente)
- `docs/ERROS.md` (erros anteriores e como evitá-los)

### Dicas simples para pedir bem:
1. **Peça uma coisa por vez:** alterações pequenas são muito mais fáceis de testar e aprovar.
2. **Diga onde está na tela:** cite o nome da tela (ex.: *Dashboard*, *Transações*, *Categorias*, *Cartões e Faturas*, *Login*).
3. **Peça o plano antes do código:** peça para a IA explicar o que vai mudar antes de mexer nos arquivos.
4. **Peça o passo a passo de teste:** sempre peça para ela dizer como você pode testar no navegador (XAMPP).

---

## 2. Modelos de Prompts Prontos

Copie o modelo que melhor combina com o que você precisa, substitua o texto entre `[colchetes]` e envie para a IA.

---

### 1. Adicionar um campo em um cadastro

> **Exemplo prático:** adicionar o campo "Observações" no cadastro de Transações ou "Últimos 4 dígitos" no cadastro de Cartões de Crédito.

```text
Responda em português do Brasil.

Antes de alterar qualquer arquivo, leia:
- docs/MANUTENCAO.md
- docs/FSD.md
- docs/DESIGN.md
- docs/STATUS.md
- docs/ERROS.md

Quero adicionar um novo campo no cadastro de [Transações / Cartões de Crédito / Categorias]:
- Nome do campo na tela: [ex.: Observações]
- Tipo de dado: [ex.: texto curto opcional de até 300 caracteres]
- Onde deve aparecer: [ex.: formulário de cadastro/edição e coluna ou detalhe na listagem]

Regras importantes:
- Crie uma nova migration em database/migrations/ (não altere migrations antigas).
- Mantenha a arquitetura PHP MVC, validação no backend, CSRF, escape XSS (Security::e) e isolamento por usuário (user_id).
- Siga o visual do docs/DESIGN.md.

Primeiro, explique seu plano e quais arquivos serão alterados. Só execute depois da minha confirmação.
Ao final, atualize docs/STATUS.md e me diga como rodar a migration e testar no XAMPP.
```

---

### 2. Criar uma nova tela

> **Exemplo prático:** criar a tela "Minha Conta / Alterar Senha" ou "Resumo por Categoria".

```text
Responda em português do Brasil.

Antes de alterar qualquer arquivo, leia:
- docs/MANUTENCAO.md
- docs/FSD.md
- docs/DESIGN.md
- docs/STATUS.md
- docs/ERROS.md

Quero criar uma nova tela no sistema:
- Nome da tela: [ex.: Minha Conta – Alterar Senha]
- Onde deve aparecer no menu lateral: [ex.: abaixo de Categorias]
- O que o usuário poderá fazer nessa tela: [ex.: informar senha atual, nova senha e confirmação de senha para atualizar o acesso]

Regras importantes:
- A rota deve ser protegida por login (Security::requireAuth) e o usuário só pode ver/alterar seus próprios dados.
- Reutilize a barra lateral em app/views/partials/sidebar.php e os estilos em public/assets/css/app.css conforme docs/DESIGN.md.
- Não use JavaScript inline nas views (respeitar a Content-Security-Policy).
- Valide a sintaxe PHP (php -l) de todos os arquivos criados ou alterados.

Explique o plano antes de editar os arquivos. Depois de pronto, atualize docs/STATUS.md e me explique como testar no navegador.
```

---

### 3. Corrigir um erro

> **Exemplo prático:** erro ao salvar uma transação, valor exibido errado na fatura ou página exibindo "Ocorreu um erro inesperado".

```text
Responda em português do Brasil.

Antes de alterar qualquer arquivo, leia:
- docs/MANUTENCAO.md
- docs/FSD.md
- docs/STATUS.md
- docs/ERROS.md

Estou enfrentando o seguinte erro no sistema:
- Tela onde acontece: [ex.: Transações (/transactions/create)]
- O que eu fiz passo a passo: [ex.: preenchi valor 1.250,00, selecionei o cartão Nubank e cliquei em Salvar]
- O que aconteceu: [ex.: apareceu a mensagem "Não foi possível salvar a transação" / erro na tela]
- Mensagem em logs/error.log ou logs/security.log (se houver): [cole aqui a linha mais recente do log, se puder]

Peço que você:
1. Investigue a causa raiz sem remover nenhuma proteção de segurança (CSRF, CSP, isolamento por user_id, PDO preparado).
2. Explique a causa e a correção planejada antes de alterar o código.
3. Aplique a correção, valide com php -l e registre o incidente em docs/ERROS.md e docs/STATUS.md.
4. Me informe como testar no XAMPP para confirmar que foi resolvido.
```

---

### 4. Alterar uma regra de negócio

> **Exemplo prático:** mudar os alertas de vencimento do Dashboard de 7 dias para 15 dias, ou alterar como compras no dia do fechamento entram na fatura.

```text
Responda em português do Brasil.

Antes de alterar qualquer arquivo, leia:
- docs/MANUTENCAO.md
- docs/FSD.md
- docs/STATUS.md
- docs/ERROS.md

Quero alterar uma regra de negócio do sistema:
- Módulo afetado: [ex.: Painel Principal (Dashboard) / Cartões e Faturas / Transações Recorrentes]
- Como funciona hoje: [ex.: os alertas de vencimento mostram contas que vencem nos próximos 7 dias]
- Como deve passar a funcionar: [ex.: mostrar contas que vencem nos próximos 15 dias]

Antes de alterar qualquer código:
1. Verifique em docs/FSD.md se há impacto em outros módulos.
2. Localize os arquivos (models/controllers/views) onde essa regra é aplicada.
3. Explique o plano e possíveis efeitos colaterais.

Após minha aprovação, faça a alteração com cuidado, teste cenários principais e de borda, atualize docs/FSD.md (se a regra mudou) e docs/STATUS.md, e me diga como validar.
```

---

### 5. Ajustar visual conforme o `docs/DESIGN.md`

> **Exemplo prático:** melhorar espaçamento da tabela de transações no celular ou ajustar cores de um badge/botão.

```text
Responda em português do Brasil.

Antes de alterar qualquer arquivo, leia:
- docs/MANUTENCAO.md
- docs/DESIGN.md
- docs/STATUS.md
- docs/ERROS.md

Quero fazer um ajuste visual na tela [ex.: Transações / Dashboard / Faturas de Cartão]:
- O que quero melhorar: [ex.: deixar os botões de ação mais alinhados na tabela e melhorar a leitura em telas de celular]

Regras importantes:
- Siga rigorosamente o design system Executive Precision descrito em docs/DESIGN.md (cores, bordas, tipografia Inter/Plus Jakarta Sans e numeração tabular ep-tnum).
- Não altere regras de negócio nem remova proteções como Security::e() e data-confirm.
- Não adicione JavaScript inline e evite estilos quebrando a responsividade.

Explique o que vai alterar em public/assets/css/app.css ou nas views antes de aplicar. Ao final, atualize docs/STATUS.md e me diga o que conferir visualmente no desktop e no celular.
```

---

### 6. Criar um relatório ou filtro

> **Exemplo prático:** adicionar filtro por cartão de crédito ou campo de busca por descrição na tela de Transações.

```text
Responda em português do Brasil.

Antes de alterar qualquer arquivo, leia:
- docs/MANUTENCAO.md
- docs/FSD.md
- docs/DESIGN.md
- docs/STATUS.md
- docs/ERROS.md

Quero adicionar um novo filtro na tela de [ex.: Transações (/transactions) ou Faturas (/cards/invoices)]:
- Filtro desejado: [ex.: buscar por palavra na descrição e filtrar por cartão de crédito]
- Comportamento esperado: [ex.: manter os filtros funcionando juntos com o seletor de mês e a paginação de 20 itens por página]

Regras importantes:
- Use consultas PDO preparadas (prepared statements) e filtre obrigatoriamente por user_id.
- Valide todos os parâmetros GET no controller e escape a exibição com Security::e().
- Mantenha a paginação e o visual alinhados ao docs/DESIGN.md (sem JS inline).

Explique o plano antes de alterar arquivos. Depois de implementar, valide com php -l, atualize docs/STATUS.md e me diga os cenários para testar.
```

---

### 7. Revisar segurança depois de uma mudança

> **Quando usar:** sempre depois de criar uma tela nova, novo formulário, novo filtro ou alterar login/permissões.

```text
Responda em português do Brasil.

Antes de revisar, leia:
- docs/MANUTENCAO.md
- docs/FSD.md
- docs/STATUS.md
- docs/ERROS.md

Fiz alterações recentes no sistema em [cite o módulo ou peça para conferir via git diff].
Faça uma revisão de segurança focada nos arquivos alterados, verificando:
1. Proteção de rota (Security::requireAuth) e método HTTP (POST para alterações/exclusões).
2. Validação de CSRF (Security::csrfField e Security::verifyCsrfToken).
3. Isolamento de dados por usuário (todas as queries filtrando por user_id da sessão).
4. Proteção contra SQL Injection (somente PDO preparado).
5. Proteção contra XSS (Security::e em todas as saídas e zero JavaScript inline para respeitar a CSP).
6. Validação de entradas (IDs inteiros, datas válidas, valores monetários com Security::parseMoneyAmount).
7. Nenhum segredo, senha real ou arquivo de log exposto ou versionado.

Me entregue um resumo claro do que está seguro e, se encontrar qualquer risco, explique antes de corrigir.
```

---

### 8. Preparar uma alteração para commit

> **Quando usar:** quando você já testou a mudança no navegador e quer salvar a nova versão no Git e no GitHub.

```text
Responda em português do Brasil.

Antes de versionar, leia docs/STATUS.md e docs/ERROS.md.

Já testei e aprovei as alterações recentes no sistema. Agora quero preparar o commit no Git com segurança:
1. Rode git status e git diff --stat para listar o que mudou.
2. Confirme que nenhum segredo ou arquivo sensível será versionado (ex.: config/config.php, logs/*.log, dumps .sql).
3. Verifique se docs/STATUS.md (e docs/ERROS.md, se houve erro) estão atualizados.
4. Crie um commit com uma mensagem clara em português explicando o que foi feito (ou me entregue os comandos prontos se não puder executar).
5. Me lembre de executar git push para enviar ao GitHub.
```

---

## 3. Checklist Antes de Aceitar uma Alteração da IA

Antes de dar uma mudança como concluída e fazer `git push`, confira estes pontos rápidos:

- [ ] **A IA explicou o que alterou** em linguagem clara e sem mexer em módulos que você não pediu?
- [ ] **O banco de dados continuou funcionando?** Se houve nova migration, você executou `php scripts/migrate.php` sem erro?
- [ ] **A tela abriu normalmente no navegador (XAMPP)** sem erros de layout no computador e no celular?
- [ ] **O recurso novo funcionou nos testes principais** (criar, editar, filtrar, excluir ou calcular corretamente)?
- [ ] **O restante do sistema continuou funcionando** (Dashboard, Login, Transações, Categorias, Cartões e Faturas)?
- [ ] **O modo privacidade ("Ocultar valores") e os valores em R$** continuam alinhados e funcionando?
- [ ] **Nenhum dado sensível apareceu no `git status`** (confira se `config/config.php` e `logs/*.log` **não** estão na lista de commit)?
- [ ] **Os documentos vivos foram atualizados** (`docs/STATUS.md` e, se houve erro, `docs/ERROS.md`)?
