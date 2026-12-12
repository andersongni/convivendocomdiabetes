# Checklist de aceite — desenvolvimento

> Use junto com os critérios de aceite de cada RF/RNF em `requisitos-desenvolvimento.md`.
> Itens que dependem de texto/decisão do editor só são marcados como concluídos quando o editor entregar;
> o desenvolvimento entrega o suporte técnico e registra a pendência, sem inventar conteúdo.

---

# Checklist para o desenvolvedor — convivendocomdiabetes.com

Auditoria como visitante em 11/12/2026, nas páginas: inicial, Sobre (`/sobre/`), Portfólio (`/clipping/`), Serviços (`/servicos/`), Blog (`/blog/`), um artigo, categoria Diabetes (`/diabetes/`) e Contato (`/contato/`). Sem login e sem envio de formulários. Não foram medidas métricas de performance/SEO nem feita emulação completa de aparelho móvel.

Legenda de esforço: **P** = pequeno, **M** = médio, **G** = grande (estimativa relativa, para priorização).

## Sprint 1 — Alto impacto, esforço pequeno/médio

### Página inicial e primeira impressão
- [ ] **(P)** Colocar cor de fundo ou overlay atrás do texto do hero, para o título branco nunca ficar invisível sobre fundo branco enquanto a foto carrega. Repetir em `/clipping/`, que tem o mesmo padrão.
- [ ] **(P)** Otimizar e precarregar (`preload`/`fetchpriority`) a imagem principal do hero.
- [ ] **(P)** Encurtar o hero para a frase de apoio não ficar cortada na primeira dobra.
- [ ] **(P)** Adicionar 1–2 CTAs claros no hero (ex.: “Começar pelo blog” e “Conhecer a Bia”; se o foco comercial importar, “Trabalhe comigo”), deixando explícito se o público principal é o paciente ou marcas.
- [ ] **(P)** Mostrar artigos/temas populares na página inicial (hoje ela não mostra nenhum artigo).

### Popup de newsletter
- [ ] **(P)** Atrasar o popup (mais tempo/scroll ou intenção de saída), em vez de abrir na primeira rolagem.
- [ ] **(P)** Aumentar o botão de fechar, com contraste (hoje é pequeno e azul sobre azul) e rótulo acessível.
- [ ] **(P)** Manter um formulário de newsletter inline no rodapé e/ou no blog, para quem fechar o popup não perder a opção.
- [ ] **(P)** Manter o comportamento atual de não reabrir o popup na mesma sessão após fechar.

### Confiança e conteúdo de saúde
- [ ] **(M)** Revisar, atualizar ou arquivar os posts antigos do blog (o mais recente listado é de 12/07/2017).
- [ ] **(P)** Exibir nos artigos: data de publicação, “atualizado em” e, quando houver, “revisado por” com credenciais.
- [ ] **(P)** Linkar as fontes primárias citadas nos artigos (ex.: estudos mencionados sem referência clicável).
- [ ] **(P)** Mover um aviso curto de que o conteúdo não substitui orientação médica para o topo dos artigos de saúde (hoje só está no fim).
- [ ] **(P)** Harmonizar a linha do tempo da Bia: a inicial e `/sobre/` trazem anos diferentes para o diagnóstico, e o texto “há 9 anos” já não bate com 2026.

### Encontrar conteúdo
- [ ] **(M)** Adicionar busca visível no cabeçalho.
- [ ] **(M)** Adicionar categorias/temas e filtros na página do blog (hoje só há paginação cronológica).
- [ ] **(P)** Adicionar breadcrumbs nos artigos (Início › Blog › tema).

## Sprint 2 — Impacto médio

### Acessibilidade
- [ ] **(P)** Garantir contraste mínimo em menu ativo, links “Leia mais” e demais textos em azul claro pequeno.
- [ ] **(M)** Trocar textos alternativos genéricos (“Design sem nome”, “unnamed”, nomes de arquivo) por descrições reais, ou alt vazio quando a imagem for decorativa.
- [ ] **(M)** Transformar a colagem única do Portfólio (imagem com texto embutido, não clicável) em itens/links reais.
- [ ] **(P)** Aumentar áreas de toque de “Leia mais”, paginação e ícones sociais (alvo mínimo de 44px).
- [ ] **(P)** Manter o que já funciona: link “Ir para o conteúdo”, foco visível no teclado e rótulos nos formulários.

### Conversão e links
- [ ] **(P)** Tornar os cards de `/servicos/` clicáveis, cada um com CTA para `/contato/` com assunto pré-selecionado.
- [ ] **(P)** Informar tamanho/formato do mídia kit em PDF (e, se possível, uma prévia).
- [ ] **(P)** Linkar os canais citados em `/sobre/` (YouTube, podcast, “Regras do Jogo”).
- [ ] **(P)** Adicionar botões de compartilhamento nos artigos.
- [ ] **(P)** Adicionar ícones de redes sociais (e WhatsApp, se fizer sentido) no rodapé.
- [ ] **(P)** Exibir o feed na seção “Acompanhe no Instagram” ou remover a seção vazia.

### Leitura dos artigos
- [ ] **(P)** Limitar a largura do texto dos artigos a uma medida de leitura confortável no desktop.
- [ ] **(P)** Corrigir o resumo inicial cortado no meio da palavra e a hierarquia de headings (resumo como H5 repetindo o excerpt do card).
- [ ] **(M)** Revisar palavras coladas visíveis no site (ex.: “trabalhoFunção”, “contaque”, “Jáquando”, “Acompanheno Instagram”) — provável perda de espaços ao formatar itálicos.
- [ ] **(P)** Padronizar os cards do blog (alguns não têm “Leia mais”).

### Rodapé e LGPD
- [ ] **(P)** Completar o rodapé: menu, contato e redes sociais (hoje só há o copyright).
- [ ] **(M)** Criar/linkar páginas de política de privacidade e termos, inclusive junto aos formulários de contato e newsletter.
- [ ] **(P)** Avaliar um anti-spam menos friccionante que o captcha matemático nos comentários.

## Sprint 3 — Impacto menor / refinamento

### SEO e descoberta
- [ ] **(P)** Dar títulos únicos e descritivos às páginas internas (hoje são genéricos, ex.: “Blog - …”, “Serviços - …”).
- [ ] **(P)** Criar `/portfolio/` e redirecionar `/clipping/` para ela (301), alinhando URL e menu.
- [ ] **(P)** Diferenciar a categoria `/diabetes/` da listagem do blog ou canonicalizá-la.
- [ ] **(P)** Traduzir e rotular a paginação (hoje “Posts navigation”, em inglês, com seta sem rótulo visível).

### Performance percebida
- [ ] **(M)** Comprimir e redimensionar imagens (cards do blog e foto de `/sobre/` aparecem em branco no primeiro instante).
- [ ] **(P)** Definir dimensões das imagens para evitar “pulos” de layout.
- [ ] **(P)** Aplicar lazy-load abaixo da dobra, priorizando a imagem principal.
- [ ] **(P)** Manter a leveza atual: sem anúncios e sem vídeos com autoplay.

### Mobile
- [ ] **(M)** Testar em largura de 360px: menu, hero e CTA cabendo na primeira dobra.
- [ ] **(P)** Garantir alvos de toque ≥ 44px (X do popup, “Leia mais”, paginação, ícones).

## Critérios de aceite (teste rápido após cada sprint)
- [ ] Abrir a inicial com cache limpo: título legível desde o primeiro instante, mesmo antes da foto carregar.
- [ ] Em até 5 segundos, um visitante novo consegue dizer para quem é o site e qual é a próxima ação.
- [ ] Buscar um tema comum (ex.: “glicemia”) e chegar a um artigo sem paginar às cegas.
- [ ] Fechar o popup com facilidade no celular e ainda encontrar como assinar a newsletter.
- [ ] Abrir um artigo e ver, sem rolar até o fim: autora, datas, fontes e aviso médico.
- [ ] Navegar só com teclado (Tab) com foco visível em todas as páginas principais.
- [ ] Rodapé com contato, redes, privacidade e termos em todas as páginas.

## Pontos fortes para não quebrar
- Identidade acolhedora e humana, linguagem próxima e presença da Bia.
- Menu simples e consistente; URLs amigáveis em português.
- Artigo com autora, data, imagem, posts relacionados e comentários.
- Contato com canais separados para imprensa e parcerias, sem exigir cadastro.
- Base de acessibilidade (skip link, foco visível) e ausência de anúncios/autoplay.
