# AGENTS.md — Convivendo com Diabetes (desenvolvimento)

## Missão

Implementar as melhorias técnicas descritas em `docs/requisitos-desenvolvimento.md`, seguindo as tarefas em `docs/tarefas/`, sem alterar conteúdo editorial.

## Regra central — inegociável

- NÃO altere o conteúdo dos posts nem das páginas: nada de reescrever, corrigir, atualizar, resumir, traduzir ou excluir textos editoriais.
- NÃO mude títulos, datas, resumos/excerpts gravados, corpo de artigos ou textos institucionais.
- NÃO edite o banco de conteúdo (posts, páginas, mídia e seus metadados editoriais) por SQL, WP-CLI, scripts ou painel, salvo instrução expressa e registrada do cliente para uma operação técnica específica.
- Quando um requisito depender de texto novo (alt de imagem, título SEO, rótulo, política de privacidade), crie apenas o campo/componente/suporte técnico e registre a pendência editorial. Nunca invente o texto.
- O documento de recomendações ao editor não faz parte deste repositório e não é tarefa sua.

## Escopo permitido

Código, templates, tema filho, plugin próprio, componentes, CSS/JS, busca, navegação, formulários, acessibilidade técnica, performance, SEO técnico, segurança, infraestrutura e administração.

## Antes de codar

1. Leia esta página, as regras em `.cursor/rules/` e a tarefa da sprint atual.
2. Confirme que está somente no ambiente local, com backup e branch local. O Railway é produção e não deve ser tocado nesta jornada.
3. Mapeie tema ativo, tema filho, plugins e processo de build antes de propor mudanças. Não presuma a stack.
4. Para qualquer tarefa que toque vários arquivos, apresente um plano e aguarde aprovação.
5. Se faltar uma decisão do cliente/editor (ex.: público prioritário, categorias oficiais, destino de `/diabetes/`), registre a pergunta e siga apenas com o que não depende dela.

## Durante a implementação

- Faça a menor mudança que atende ao requisito. Sem refatorações oportunistas fora do escopo.
- Não edite tema pai, núcleo do CMS nem arquivos de plugins de terceiros. Use tema filho, plugin próprio ou hooks/filtros.
- Preserve o que já funciona: menu simples, URLs amigáveis, link “Ir para o conteúdo”, foco visível, rótulos de formulário, ausência de anúncios/autoplay e popup que não reabre na sessão após fechar.
- Toda URL alterada exige redirecionamento 301 e registro no plano da sprint.
- Não adicione dependências, plugins ou serviços externos sem justificar e obter aprovação.
- Não exponha segredos, não commite credenciais e não envie dados pessoais a serviços externos.

## Verificação obrigatória por tarefa

- Rodar os testes/linters existentes do projeto; se não existirem, dizer isso explicitamente.
- Conferir os critérios de aceite do requisito implementado, um a um.
- Verificar desktop e mobile (360px), teclado (Tab/foco visível) e contraste quando houver mudança visual.
- Revisar o próprio diff e confirmar: nenhum conteúdo editorial foi alterado.
- Entregar resumo com: o que mudou, arquivos tocados, como testou, pendências editoriais e riscos.

## Se algo conflitar

Em conflito entre uma tarefa e esta página, esta página vence. Em conflito entre requisitos, pare e pergunte, citando os IDs envolvidos (RF/RNF).

## Arquitetura descoberta na Sprint 0 (11/12/2026)

- WordPress com tema pai Mesmerize e tema ativo EmpowerWP, ambos de terceiros. Não existe tema filho próprio: customização somente em mu-plugins `ccd-*` e hooks. Nunca edite Mesmerize ou EmpowerWP.
- Não há build de CSS/JS: estilos e scripts ficam inline em PHP nos mu-plugins, mais CSS gravado no banco (Simple CSS/Customizer). Considere isso ao propor mudanças visuais.
- Cache HTML próprio e Redis: mudanças visuais exigem o mecanismo de bust de versão já usado nos mu-plugins e conferência com cache limpo.
- Depois de editar mu-plugins localmente, sincronize o `wp-content` para o container conforme o README do projeto.
- Decisões aprovadas em `docs/decisoes-sprint-0.md`, incluindo: proibido bump de versão das migrations editoriais e proibido gravar conteúdo/meta/alt automaticamente; Railway é produção e não deve ser tocado nesta jornada: trabalho somente no ambiente local, sem deploy e sem push que acione produção; paginação numerada como base no blog; busca nativa do WordPress.

## Ambiente: somente local

- O Railway é produção. Não acesse o Railway para escrita, não faça deploy, não sincronize banco/mídia local para produção e não altere configurações de produção.
- Toda alteração desta jornada é feita apenas no ambiente local do cliente, em branch local.
- Como push/PR na `main` aciona o pipeline de produção, não faça push para a `main` nem merge nela sem aprovação expressa do cliente ao final da jornada.
- Testes de formulários, newsletter e e-mail devem ser locais e em modo seguro, sem envios reais.
- A publicação final será uma etapa separada, com plano de deploy, backup e rollback aprovados.
