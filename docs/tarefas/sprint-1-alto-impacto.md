# Sprint 1 — Alto impacto

Referência: requisitos funcionais e não funcionais correspondentes em `docs/requisitos-desenvolvimento.md`. Implementar em tarefas pequenas, nesta ordem sugerida. **Sem alterar conteúdo editorial.**

## 1. Hero da inicial (e mesmo padrão em `/clipping/`)

- [ ] Fundo/overlay atrás do texto para o título nunca ficar ilegível durante o carregamento.
- [ ] Otimizar e priorizar a imagem principal; declarar dimensões.
- [ ] Hero mais curto: frase de apoio visível na primeira dobra.
- [ ] Componente de CTA(s) no hero, com rótulos definidos pelo cliente/editor. Se os rótulos não estiverem definidos, entregar o componente configurável e registrar a pendência.
- [ ] Bloco de artigos/temas populares na inicial, alimentado pelo conteúdo existente, sem reescrever títulos ou resumos.

## 2. Popup de newsletter

- [ ] Atrasar a exibição (tempo/scroll maior ou intenção de saída), conforme decisão registrada.
- [ ] Botão de fechar maior, com contraste e rótulo acessível; fechamento por teclado (Esc) e retorno de foco.
- [ ] Formulário inline alternativo no rodapé e/ou blog.
- [ ] Manter: não reabrir na mesma sessão após fechar.

## 3. Encontrar conteúdo

- [ ] Busca visível no cabeçalho, com página de resultados acessível e estado vazio tratado.
- [ ] Categorias/temas e filtros no blog usando a taxonomia existente. Categorias oficiais são decisão editorial; o desenvolvimento entrega o mecanismo.
- [ ] Breadcrumbs nos artigos gerados por template.

## 4. Suporte técnico à confiança do conteúdo

- [ ] Template de artigo capaz de exibir data de publicação, data de atualização e revisão quando esses dados existirem, sem inventar valores.
- [ ] Espaço/componente para aviso curto no topo do artigo, com texto fornecido pelo editor.
- [ ] Suporte a links de fontes no corpo do artigo sem quebrar a formatação existente. Preencher fontes é editorial.

## Aceite da sprint

- [ ] Critérios de aceite de cada RF atendidos e demonstrados no ambiente local.
- [ ] Screenshots antes/depois: inicial e artigo, desktop e 360px.
- [ ] Teclado e contraste verificados nos componentes novos/alterados.
- [ ] Diff revisado: zero alteração de conteúdo editorial.
