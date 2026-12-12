# Pacote Cursor — Convivendo com Diabetes

Pacote para desenvolver as melhorias técnicas de `convivendocomdiabetes.com` no Cursor, **sem alterar o conteúdo dos posts nem das páginas**.

## Como instalar no repositório

1. Faça backup completo (arquivos + banco) e trabalhe somente no ambiente local. O Railway é produção e só será mexido ao final de toda a jornada, com aprovação expressa: sem deploy e sem push que acione produção nesta fase.
2. Copie o conteúdo desta pasta para a raiz do repositório do site, preservando a estrutura:
   - `AGENTS.md`
   - `.cursor/rules/`
   - `docs/`
   - `prompts/`
3. Se já existir um `AGENTS.md` ou regras do Cursor no projeto, **mescle** em vez de sobrescrever: as regras de escopo deste pacote devem prevalecer em caso de conflito.
4. Versione o pacote no Git junto com o código. Assim, cada decisão fica registrada e revisável.
5. Não coloque neste repositório o documento de recomendações ao editor. O Cursor só precisa saber que conteúdo está fora do escopo.

## Ordem de uso

| Etapa | Modo no Cursor | Arquivo/prompt |
|---|---|---|
| 0. Descoberta da stack, sem editar | Ask | `prompts/00-descoberta.md` |
| 0.5. Contenção e linha de base | Plan | `prompts/05-sprint-0-5.md` |
| 1. Plano da sprint | Plan | `prompts/01-planejamento-sprint.md` |
| 2. Implementação de uma tarefa por vez | Agent | `prompts/02-implementacao-tarefa.md` |
| 3. Revisão do diff e do escopo | Ask ou Agent somente leitura | `prompts/03-revisao-diff.md` |
| 4. Correções pontuais | Agent | `prompts/04-correcao.md` |

Tarefas por sprint em `docs/tarefas/`. Requisitos completos em `docs/requisitos-desenvolvimento.md`. Aceite em `docs/checklist-aceite.md`.

## Modelo recomendado

- **Planejamento, Sprint 1 e revisão:** o Claude Opus mais recente disponível no seletor do Cursor, em modo thinking, se o plano permitir. É a etapa em que seguir o escopo à risca importa mais.
- **Implementação rotineira já planejada:** Composer 2.5.
- **Ajustes mecânicos pequenos de CSS/template:** Composer 2.5 ou Auto.
- **Revisão final:** modelo de família diferente da que implementou.

Evite Auto nas etapas sensíveis ao escopo: fixar o modelo dá comportamento mais previsível entre sessões. Nomes e disponibilidade mudam; confirme no seletor do seu Cursor.

## Regra de ouro

Uma tarefa por vez, uma branch por sprint, diff revisado antes de seguir. Se o Cursor propuser mudar texto, título, data ou corpo de post/página, pare: isso é trabalho editorial, fora deste pacote.
