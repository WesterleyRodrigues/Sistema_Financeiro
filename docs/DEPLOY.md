# Guia de Deploy em Produção (Hostnet) – Gestão Financeira Pessoal

Este documento descreve o procedimento recomendado para publicar o sistema **Gestão Financeira Pessoal** em ambiente de produção (Hostnet), mantendo as restrições de segurança definidas em `docs/FSD.md`.

---

## 1. Pré-requisitos do Ambiente

- **PHP:** 8.1 ou superior, com extensões `pdo_mysql`, `mbstring` e `session` habilitadas.
- **Banco de Dados:** MySQL 5.7+ / 8.0+ ou MariaDB compatível.
- **HTTPS:** Certificado SSL ativo (recomendado para proteção de cookies de sessão `Secure` e `HttpOnly`).

---

## 2. Banco de Dados e Migrations

1. No painel da Hostnet, crie o banco de dados MySQL e um usuário com permissões apenas para esse banco.
2. Execute as migrations na ordem numérica:
   - **Via SSH/CLI (se disponível):**
     ```bash
     php scripts/migrate.php
     ```
   - **Via phpMyAdmin (alternativa):** importe os arquivos de `database/migrations/` na ordem:
     1. `001_create_users_table.sql`
     2. `002_create_categories_table.sql`
     3. `003_create_credit_cards_table.sql`
     4. `004_create_transactions_table.sql`
     5. `005_create_credit_card_invoices_table.sql`

---

## 3. Configuração (`config/config.php`)

O arquivo `config/config.php` **não é versionado** no Git. Em produção:

1. Copie `config/config.example.php` para `config/config.php`.
2. Preencha os dados reais do banco de dados da Hostnet (`host`, `port`, `database`, `username`, `password`).
3. Ajuste as flags de produção:
   - `'env' => 'production'`
   - `'debug' => false`
   - `'cookie_secure' => true` (quando o domínio estiver operando em HTTPS)
   - `'cookie_httponly' => true`
   - `'gc_maxlifetime' => 1800`

---

## 4. Publicação dos Arquivos e Proteção de Pastas

1. Envie os arquivos do projeto para o servidor (via Git, SFTP ou FTP), **exceto** arquivos locais de desenvolvimento e **sem expor o diretório `.git/`** em área pública.
2. Configure o domínio/subdomínio para apontar o **DocumentRoot** para a pasta `public/`.
3. Caso o provedor não permita alterar o DocumentRoot diretamente para `public/`, mantenha o `.htaccess` na raiz bloqueando acesso direto a `.git/`, `app/`, `config/`, `database/`, `docs/`, `logs/` e `scripts/`.
4. Garanta que a pasta `logs/` possua permissão de escrita para o usuário do servidor web (ex.: `0755` ou `0775`), para gravação de `logs/error.log` e `logs/security.log`.

---

## 5. Checklist de Validação Pós-Deploy

- [ ] Acessar `/login` e confirmar carregamento correto do layout (*Executive Precision*).
- [ ] Cadastrar um usuário de teste em `/register` e verificar redirecionamento e criação de categorias padrão.
- [ ] Confirmar que `config/config.php`, `logs/error.log` e `logs/security.log` retornam acesso negado (403/404) se acessados diretamente pelo navegador.
- [ ] Criar uma categoria, um cartão de crédito e uma transação, validando o impacto no Dashboard.
- [ ] Testar o logout e confirmar que rotas privadas redirecionam para `/login`.
