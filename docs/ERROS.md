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
