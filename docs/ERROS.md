## Erros do Projeto

Este documento registra incidentes, suas causas e soluções aplicadas.

### Modelo de Registro
```
## <data> - <título curto do erro>

- Sintoma:
- Causa:
- Solução aplicada:
- Como evitar no futuro:
```

*Exemplo:* 
```
## 2026-11-25 - Falha ao criar diretório logs

- Sintoma: O script de inicialização tenta gravar em `logs/error.log` e gera erro de permissão.
- Causa: Diretório `logs/` não existia.
- Solução aplicada: Criado o diretório `logs/` com permissões adequadas (0775).
- Como evitar no futuro: Garantir que o diretório seja criado na fase de infraestrutura.
```

---

## 2026-12-02 - TypeError em `session_name()` e ausência de view provisória em `public/index.php`

- Sintoma: Ao executar `public/index.php`, ocorria `Fatal error: Uncaught TypeError: session_name(): Argument #1 ($name) must be of type ?string, array given` na linha 9, além de `DashboardController::index()` exigir `app/views/dashboard.php` (ainda não criada na Fase 1).
- Causa: A expressão `session_name(require ...)['session']['name']` passava o array inteiro retornado por `require` para `session_name()` antes de acessar `['session']['name']`; além disso, o controller não possuía fallback enquanto a view do Dashboard não existe.
- Solução aplicada: Armazenado o retorno de `config/config.php` na variável `$config` antes de configurar `session_set_cookie_params()`, `session.gc_maxlifetime` e `session_name()`; ajustada a normalização da URI base para subdiretórios no XAMPP; adicionado fallback em `app/controllers/DashboardController.php` enquanto `app/views/dashboard.php` não existir.
- Como evitar no futuro: Sempre atribuir arquivos de configuração retornados por `require` a uma variável antes de indexar chaves e validar o ponto de entrada com `php -l` e execução de teste.

## 2026-12-08 - XSS em handler inline, cookie Secure ausente e inconsistências na revisão de segurança

- Sintoma: Na revisão de segurança pré-publicação, identificou-se interpolação de nome de categoria dentro de `onsubmit="return confirm(...)"` (risco de XSS armazenado), ausência da opção `secure` em `session_set_cookie_params()`, ausência de `docs/.htaccess` e bloqueio explícito de `.git/` no `.htaccess`, redirecionamento para `$this->baseUrl` sem `/login` em `TransactionController` e remoção indevida de ponto decimal em valores como `150.50`.
- Causa: Uso de event handlers JavaScript inline nas views, divergência entre `config/config.example.php`, `public/index.php` e `docs/DEPLOY.md`, e sanitização monetária simplificada sem helper centralizado.
- Solução aplicada: Substituídos `onsubmit` e `onchange` inline por atributos `data-confirm` e `data-auto-submit` tratados em `public/assets/js/dashboard.js`; ativada `Content-Security-Policy` com `script-src 'self'` e `Cache-Control: no-store`; configurado `cookie_secure` e `session.use_strict_mode`; criado `docs/.htaccess` e reforçado `.htaccess` raiz; corrigido `requireAuth` em `TransactionController`; centralizada a validação monetária em `Security::parseMoneyAmount()`.
- Como evitar no futuro: Nunca interpolar dados do usuário em JavaScript inline (usar atributos `data-*` e CSP sem `'unsafe-inline'` em scripts) e manter `config.example.php` sincronizado com todas as chaves lidas pela aplicação e descritas no guia de deploy.
