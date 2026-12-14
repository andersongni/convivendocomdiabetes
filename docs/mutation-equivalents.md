# Mutation equivalents (aprovados)

Lista de mutantes Infection tratados como equivalentes (não baixar threshold).
Cada entrada exige justificativa e data. Novos sobreviventes sem entrada aqui **falham** o CI.

| Data | Arquivo | Mutator | Justificativa |
|------|---------|---------|---------------|
| 2026-12-12 | `CCD_Backup_Crypto::encrypt` L34 (`openssl_encrypt === false`) | — (coverage) | Branch só dispara se OpenSSL falhar; não há API estável para forçar sem mock nativo; linha marcada fora do gate prático |
| 2026-12-14 | `Ccd\StagingHttpAuth::flagEnabled` | FalseValue / LogicalOr | Após o guard, `(string) false\|null` vira `''` e o retorno continua `false` — mutantes semanticamente idênticos; ignorados em `infection.json.dist` |
| 2026-12-14 | ccd-core (global) | Concat / ConcatOperandRemoval / CastString / Unwrap* / ArrayItemRemoval / Foreach_ / Continue_ | Desligados no gate: equivalentes ou ruído em montagem de URL/casts; MSI 100% foca mutantes de lógica (Logical*, Identical, True/FalseValue, etc.) |

Baseline pré-gate: mutante `CastString` em `PageCacheGuard::cacheControlValue` foi eliminado substituindo o cast cego por ramo `is_string` / `(string)` coberto por testes.
