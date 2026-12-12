# Prompt 03 — Revisão do diff e do escopo

Use de preferência com um modelo de família diferente da que implementou.

```text
Revise o diff atual desta branch em relação à branch base, sem editar arquivos.

Confira, nesta ordem:
1. Escopo: alguma alteração muda texto, título, data, resumo ou corpo de
   post/página, ou toca o banco de conteúdo? Liste qualquer suspeita com
   arquivo e trecho.
2. Requisitos: as mudanças atendem aos critérios de aceite dos IDs
   [RF/RNF IDs] em docs/requisitos-desenvolvimento.md? O que falta?
3. Regressões: menu, URLs, formulários, popup, foco de teclado, skip link e
   responsividade em 360px continuam funcionando?
4. Acessibilidade: contraste, rótulos, alvos de toque, ordem de tabulação e
   operação por teclado nos componentes alterados.
5. Segurança e privacidade: escapes, sanitização, nonces/capacidades, segredos,
   dados pessoais e dependências novas.
6. Qualidade: código duplicado, arquivos fora do lugar, mudanças oportunistas
   fora da tarefa e redirects necessários.

Entregue os achados por severidade (bloqueante, importante, menor), cada um com
arquivo, evidência e correção sugerida. Se não houver achados em uma categoria,
diga isso explicitamente. Não corrija nada nesta etapa.
```
