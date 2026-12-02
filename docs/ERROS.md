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
