# AGENTS.md

## Idioma
Responder sempre em **português do Brasil**.

## Stack, Arquitetura e Restrições (conforme `docs/FSD.md`)
- **Linguagem:** PHP 8.1+ 
- **Banco de Dados:** MySQL
- **Arquitetura:** MVC (Model‑View‑Controller)
- **Interface:** HTML, CSS, JavaScript puro + Bootstrap (local)
- **Ambientes:**
  - Desenvolvimento: XAMPP (PHP + MySQL) local
  - Produção: Hostnet (PHP + MySQL)
- **Configurações:** Arquivo `config/config.php` (sem uso de `.env`), sessões PHP com cookie `HttpOnly` e `session.gc_maxlifetime = 1800`.
- **Segurança:** Proteção de pastas sensíveis, validação de entrada, hash de senhas (`password_hash`), logs de erro e de segurança, CSRF e XSS protegidos conforme FSD.
- **Dependências:** Bootstrap (CSS/JS) local, nenhuma dependência via Composer especificada.

## Estrutura de Pastas (inicial)
```
/ (raiz)
├─ app/
│   ├─ controllers/
│   ├─ models/
│   └─ views/
├─ config/
│   └─ config.php
├─ database/
│   └─ migrations/
├─ logs/
├─ public/           # ponto de entrada web
│   └─ index.php
└─ docs/
    ├─ FSD.md
    ├─ DESIGN.md
    ├─ INSUMOS.md
    ├─ PLANO.md
    ├─ STATUS.md
    └─ ERROS.md
```

## Principais Comandos
- **Instalar dependências (se houver):** `composer install` *(não há dependências definidas no FSD)*
- **Rodar servidor local:** `php -S localhost:8000 -t public`
- **Executar migrations:** `php scripts/migrate.php` *(script a ser criado)*
- **Testes:** Ainda não definidos – criar `phpunit` quando necessário.

## Regras de Segurança
- Validação estrita de todos os inputs (PHP filter/validation).
- Uso de `password_hash`/`password_verify` para senhas.
- Sessões seguras (`HttpOnly`, regeneração de ID após login).
- Proteção de rotas autenticadas via middleware.
- Logs armazenados em `logs/` fora da pasta pública.
- CSRF token em formulários, escaping de saída para prevenir XSS.
- Controle de acesso por usuário (isolamento de dados).
- Nenhum upload de arquivos habilitado (FSD).

## Protocolo dos Arquivos Vivos
```
Antes de iniciar qualquer trabalho:
1. Ler `docs/FSD.md`.
2. Ler `docs/DESIGN.md`.
3. Ler `docs/INSUMOS.md`.
4. Ler `docs/PLANO.md`.
5. Ler `docs/STATUS.md`.
6. Ler `docs/ERROS.md`.

Ao terminar qualquer trabalho:
1. Atualizar `docs/STATUS.md`.
2. Registrar erros e soluções em `docs/ERROS.md`, se houver.
3. Informar ao usuário o que foi feito.
4. Informar como testar ou validar a entrega.
```

*Use sempre caminhos relativos ao projeto. Não usar links absolutos ou `file:///`.*