# Documento de Requisitos — Desenvolvimento

> Versão em Markdown para uso no Cursor, convertida do PDF de requisitos (34 páginas) entregue ao cliente.
> Em caso de divergência de formatação, vale o PDF. Em caso de conflito de escopo, vale o `AGENTS.md` deste pacote:
> **o desenvolvimento não altera o conteúdo dos posts nem das páginas.**
> Não implemente o documento inteiro de uma vez: trabalhe pelas tarefas em `docs/tarefas/`, citando os IDs RF/RNF.

---

CONVIVENDO COM DIABETES




Documento de
Requisitos
Desenvolvimento e evolução técnica do site
convivendocomdiabetes.com




    Regra central deste documento

    O desenvolvimento não altera o conteúdo dos posts nem das páginas: nada de reescrever, corrigir,
    atualizar, resumir ou excluir textos editoriais; nada de mudar títulos, datas ou corpo de artigos. O escopo
    é código, templates, tema, componentes, infraestrutura, performance, acessibilidade técnica, SEO
    técnico, formulários, busca, navegação e administração. Quando um requisito depender de texto novo, o
    desenvolvedor cria o campo, o componente ou o suporte técnico — e o preenchimento é do editor.




 Versão                1.0 — para entrega ao desenvolvedor/fornecedor

 Data                  11 de dezembro de 2026

 Base                  Auditoria como visitante (sem login, sem envio de formulários) das páginas inicial, Sobre (/sobre/),
                       Portfólio (/clipping/), Serviços (/servicos/), Blog (/blog/), um artigo, categoria Diabetes (/diabetes/) e
                       Contato (/contato/)

 Documento irmão       Recomendações ao editor (documento separado). Itens editoriais citados aqui aparecem apenas como
                       dependência, nunca como tarefa do desenvolvedor.



Qualquer alteração de conteúdo exige aprovação editorial expressa e está fora deste documento.
01     Controle do documento e como utilizá-lo

Controle de versão

 Versão      Data         Descrição                                                                               Responsável

 1.0         11/12/2026   Emissão inicial a partir da auditoria de experiência e do checklist do desenvolvedor.   Cliente / editor

 —           —            Alterações futuras devem ser registradas aqui, com impacto em escopo, prazo e           —
                          aceite.


Como ler este documento
     RF = requisito funcional (o que o site passa a fazer). RNF = requisito não funcional (como ele se comporta:
     acessibilidade, performance, segurança, operação).
     Cada requisito traz prioridade MoSCoW (Must / Should / Could / Won't nesta entrega), esforço relativo (P =
     pequeno, M = médio, G = grande — estimativa para priorização, não orçamento) e critérios de aceite
     testáveis.
     Aceite se verifica pelo critério escrito, não por opinião estética. Se um critério não puder ser testado, ele deve
     ser reescrito antes da sprint começar.
     Itens marcados como dependência editorial só são concluídos quando o editor fornecer o texto/arquivo; o
     desenvolvedor entrega o suporte técnico e registra a pendência, sem inventar conteúdo.
     Achados da auditoria são citados como evidência. Métricas que não foram medidas (performance, SEO,
     tráfego) não são afirmadas: o documento exige linha de base antes da intervenção (ver RNF-07).

Convenções de fronteira

 Símbolo            Significado

 [DEV]              Tarefa do desenvolvedor, dentro deste documento.

 [EDITOR]           Decisão ou texto do editor/cliente. O desenvolvedor apenas viabiliza tecnicamente.

 [DEV +             Desenvolvedor cria campo/componente; editor preenche/aprova. Aceite técnico independe do texto final,
 EDITOR]            salvo indicação contrária.



     Preservar o que já funciona. Menu simples e consistente, URLs amigáveis em português, link “Ir para o
     conteúdo”, foco visível no teclado, rótulos nos formulários, ausência de anúncios e de vídeos com autoplay,
     e o popup que não reabre na mesma sessão após ser fechado são requisitos de não regressão (RNF-17).




Documento de Requisitos · convivendocomdiabetes.com · 2
—    Sumário

01        Controle do documento e como utilizá-lo

02        Objetivo, contexto e evidências da auditoria

03        Escopo, fora de escopo e matriz de fronteira

04        Premissas, restrições, personas e princípios de UX

05        Requisitos funcionais — visão geral e priorização

06        RF · Página inicial e hero (RF-01 a RF-05)

07        RF · Navegação, busca e descoberta (RF-06 a RF-10)

08        RF · Blog, listagens e template de artigo (RF-11 a RF-16)

09        RF · Serviços, portfólio e prova social (RF-17 a RF-20)

10        RF · Contato, formulários e newsletter (RF-21 a RF-26)

11        RF · Rodapé, páginas de suporte e CMS/admin (RF-27 a RF-32)

12        Requisitos não funcionais — acessibilidade e responsividade (RNF-01 a RNF-05)

13        RNF · Performance e SEO técnico (RNF-06 a RNF-10)

14        RNF · Segurança, privacidade/LGPD técnica e compatibilidade (RNF-11 a RNF-14)

15        RNF · Analytics, operação, backup e manutenção (RNF-15 a RNF-18)

16        Plano de testes e homologação

17        Definição de pronto (Definition of Done)

18        Plano de implantação em sprints

19        Riscos, mitigações e dependências

20        Perguntas em aberto

21        Matriz de rastreabilidade

22        Checklist de aceite final e aprovação
Numeração estável: RF e RNF não devem ser renumerados em revisões; requisitos novos entram com o próximo número livre e
registro no controle de versão.




Documento de Requisitos · convivendocomdiabetes.com · 3
02    Objetivo, contexto e evidências da auditoria

Objetivo
Melhorar a experiência de quem visita o convivendocomdiabetes.com — encontrar conteúdo, ler com conforto,
entender a próxima ação e entrar em contato — sem alterar nenhum texto editorial existente. O trabalho é de
desenvolvimento: templates, componentes, navegação, busca, formulários, acessibilidade técnica, performance,
SEO técnico e administração.

Contexto observado
O site apresenta identidade acolhedora e menu simples (Início, Sobre, Portfólio, Serviços, Blog, Contato), URLs
amigáveis em português e uma autora presente (Bia). A auditoria foi feita como visitante, sem login e sem envio
de formulários, em 11/12/2026. Não foram medidas métricas de performance/SEO nem feita emulação completa
de aparelho móvel; portanto, este documento trata esses temas como exigência de medição, não como
diagnóstico fechado.

Evidências que originam os requisitos

 #     Achado (evidência)                                                           Onde                     Requisitos

 E-    Título branco do hero ilegível sobre fundo branco enquanto a foto carrega;   Inicial; mesmo padrão    RF-01, RF-02,
 01    frase de apoio cortada; sem botão de próxima ação.                           em /clipping/            RF-03

 E-    Página inicial não mostra artigos nem temas; visitante não vê por onde       Inicial                  RF-04, RF-05
 02    começar a ler.

 E-    Sem busca, categorias, tags ou filtros; blog só com paginação cronológica.   Cabeçalho, /blog/        RF-06, RF-07,
 03                                                                                                          RF-11

 E-    Popup de newsletter abre na primeira rolagem; X pequeno, azul sobre          Site inteiro             RF-23, RF-24,
 04    azul; sem formulário alternativo.                                                                     RF-25

 E-    Contrastes fracos em links/textos claros; alvos de toque pequenos (Leia      Site inteiro             RNF-01, RNF-
 05    mais, paginação, ícones, X).                                                                          03

 E-    Cards de Serviços não clicáveis e sem CTA próprio.                           /servicos/               RF-17
 06

 E-    Seção “Acompanhe no Instagram” sem feed visível; canais citados sem          Inicial, /sobre/         RF-19, RF-20
 07    link no template.

 E-    Linhas de artigo muito largas no desktop; resumo inicial cortado no meio     Artigos                  RF-14, RF-15
 08    da palavra pelo template.

 E-    Rodapé só com copyright: sem menu, contato, redes ou páginas legais.         Site inteiro             RF-27, RF-28
 09

 E-    Títulos de página genéricos gerados por template; URL /clipping/ diverge     Templates/rotas          RF-09, RF-10,
 10    do rótulo Portfólio; /diabetes/ duplica a listagem do blog; paginação em                              RNF-09
       inglês sem rótulo.

 E-    Imagens tardias e sem dimensões: áreas em branco e possíveis “pulos” de      Inicial, blog, /sobre/   RNF-06, RNF-
 11    layout.                                                                                               07

 E-    Captcha matemático nos comentários; nenhum banner de cookies                 Artigos, site            RF-22, RNF-12
 12    observado.


Achados de conteúdo (atualidade dos posts, fontes, consistência de textos) foram encaminhados ao documento do editor e não
geram tarefa de desenvolvimento, exceto o suporte técnico descrito nos RF/RNF.




Documento de Requisitos · convivendocomdiabetes.com · 4
03     Escopo, fora de escopo e matriz de fronteira

Dentro do escopo [DEV]
     Código, tema e templates (inicial, listagens, artigo, páginas internas, rodapé, cabeçalho).
     Componentes reutilizáveis: hero, cards, busca, filtros, breadcrumbs, popup, formulários, compartilhamento.
     Navegação, rotas e redirecionamentos; estrutura de categorias como mecanismo (não a classificação editorial
     dos posts).
     Acessibilidade técnica, responsividade, performance, SEO técnico e dados estruturados como suporte.
     Formulários, anti-spam, consentimento de cookies, analytics e mensuração.
     CMS/admin: campos, permissões, staging, backup, rollback e documentação de operação.

Fora de escopo (Won't nesta entrega)
     Reescrever, corrigir, atualizar, resumir, traduzir ou excluir qualquer post ou página; alterar títulos, datas ou
     corpo de artigos.
     Decidir temas, categorias editoriais ou quais posts destacar — o desenvolvedor cria o mecanismo de
     destaque; a escolha é do editor.
     Produzir textos novos (alt de imagem, título SEO, política de privacidade, rótulos de CTA): o desenvolvedor
     cria o campo e pode sugerir rascunho, mas só publica com aprovação editorial.
     Campanhas, redes sociais, mídia paga e produção de conteúdo para canais externos.
     Migração de plataforma ou troca de domínio, salvo decisão formal registrada como pergunta em aberto (seção
     20).

Matriz de fronteira desenvolvimento × editorial

 Tema                     Desenvolvedor [DEV]                                 Editor [EDITOR]

 Texto de                 Não toca. Preserva integralmente na implantação.    Único autorizado a alterar, aprovar e publicar.
 posts/páginas

 Hero e CTAs              Componente, overlay, botões e destinos              Texto dos botões e público prioritário.
                          configuráveis.

 Busca e categorias       Mecanismo de busca, filtros e taxonomia técnica.    Nomes das categorias e classificação dos
                                                                              posts.

 Imagens                  Compressão, dimensões, lazy-load, campo de alt.     Descrições (alt) e escolha das imagens.

 SEO                      Meta tags, canonical, sitemap, redirects, schema.   Títulos/descrições SEO de cada página/post.

 Páginas legais           Template, rotas e links nos formulários/rodapé.     Texto jurídico aprovado (privacidade, termos).

 Newsletter               Popup, formulário, integrações e consentimento.     Texto da oferta, frequência e conteúdo dos e-
                                                                              mails.

 Serviços/portfólio       Cards clicáveis, CTAs, grade de itens e links.      Descrições, mídia kit e itens exibidos.



     Regra de desempate: na dúvida se algo é conteúdo, trate como conteúdo — pare, registre como
     dependência editorial e não publique texto inventado.




Documento de Requisitos · convivendocomdiabetes.com · 5
04     Premissas, restrições, personas e princípios de
       UX

Premissas
     O site atual permanece no ar durante o trabalho; mudanças entram por staging e publicação controlada (RNF-
     16).
     Existe um CMS/administração capaz de receber campos e componentes novos; se não existir, o
     desenvolvedor apresenta alternativa antes de codar.
     O editor/cliente indica um aprovador único para decisões de texto e para o aceite final.
     Credenciais, hospedagem e contas de terceiros (newsletter, analytics, redes) são fornecidas pelo cliente; o
     desenvolvedor não cria contas em nome próprio.

Restrições
     Conteúdo congelado para o desenvolvimento: nenhum post ou página muda de texto por ação do
     desenvolvedor, inclusive “correções óbvias” de digitação ou espaços.
     URLs atuais devem continuar funcionando (redirecionamento 301 quando uma rota mudar), para não quebrar
     links externos e favoritos.
     Sem anúncios e sem vídeos com autoplay, preservando a leveza atual.
     Dados pessoais só com base legal e consentimento quando aplicável (LGPD), com minimização por padrão.

Personas e necessidades de uso (sem dados inventados)
As personas abaixo derivam das páginas e serviços que o próprio site oferece; não afirmam idade, volume de
tráfego ou comportamento medido. Servem para testar fluxos, não como pesquisa de público.

 Persona                   Chega para                       Precisa conseguir                           Fluxo de teste

 Leitora/leitor com        Ler sobre um tema específico     Buscar/filtrar, abrir artigo legível, ver   Busca → artigo →
 diabetes ou familiar      (ex.: glicemia, alimentação)     autora e data, compartilhar                 relacionados

 Visitante novo            Entender quem é a Bia e o que    Em segundos: proposta, prova de             Inicial → Sobre/Blog
                           o site oferece                   conteúdo e próxima ação

 Marca, imprensa ou        Avaliar serviços e falar com a   Ver serviços/portfólio e contato com        Serviços → Contato pré-
 parceiro                  autora                           assunto certo                               preenchido

 Assinante potencial       Receber novidades sem ser        Assinar (ou recusar) com facilidade e       Popup/formulário →
                           interrompido                     sem repetição                               confirmação

 Editora (admin)           Publicar e organizar sem         Campos claros para destaque, alt,           Admin → prévia →
                           depender de código               SEO e categorias                            publicação


Princípios de UX que orientam os requisitos
     Legível desde o primeiro instante: nenhum texto depende da foto carregar para ser lido.
     Uma próxima ação clara por tela, sem competir com popup ou excesso de botões.
     Encontrar antes de navegar: busca e temas visíveis, não paginação às cegas.
     Respeito à recusa: fechar popup é fácil, definitivo na sessão e não elimina a opção de assinar depois.
     Acessível por padrão: contraste, foco, teclado e toque tratados como requisito, não como polimento final.
     Nada some sem aviso: seção vazia não vai ao ar; ou exibe conteúdo, ou é ocultada por configuração.




Documento de Requisitos · convivendocomdiabetes.com · 6
05     Requisitos funcionais — visão geral e priorização

São 32 requisitos funcionais. A tabela resume prioridade e esforço; o detalhamento e o aceite estão nas seções
06 a 11. Must = sem isso a entrega não cumpre o objetivo. Should = importante, entra se a sprint permitir. Could
= desejável. Esforço é relativo (P/M/G) e deve ser reestimado pelo desenvolvedor após inspeção técnica do site
atual.

 Grupo                                 Requisitos         Must                         Should/Could

 Inicial e hero                        RF-01 a RF-05      RF-01, RF-02, RF-03          RF-04, RF-05

 Navegação e descoberta                RF-06 a RF-10      RF-06, RF-09                 RF-07, RF-08, RF-10

 Blog e artigo (template)              RF-11 a RF-16      RF-11, RF-14, RF-15          RF-12, RF-13, RF-16

 Serviços e portfólio                  RF-17 a RF-20      RF-17                        RF-18, RF-19, RF-20

 Contato e newsletter                  RF-21 a RF-26      RF-21, RF-23, RF-24          RF-22, RF-25, RF-26

 Rodapé e CMS/admin                    RF-27 a RF-32      RF-27, RF-30, RF-31          RF-28, RF-29, RF-32


Dependências editoriais que destravam requisitos
     Texto e destino dos CTAs do hero e definição do público prioritário (RF-03) [EDITOR].
     Nomes das categorias/temas e classificação dos posts existentes (RF-07, RF-11) [EDITOR].
     Posts/temas em destaque na inicial (RF-04) [EDITOR escolhe; DEV exibe].
     URLs oficiais de redes/canais e do mídia kit (RF-18 a RF-20, RF-27) [EDITOR fornece].
     Texto aprovado de privacidade/termos e da oferta de newsletter (RF-24, RF-28) [EDITOR].
     Textos alternativos das imagens e títulos/descrições SEO (RNF-02, RNF-09) [EDITOR preenche nos campos
     criados].


     Requisito com dependência editorial pode ser dado como tecnicamente pronto com conteúdo de exemplo
     apenas em staging. Em produção, só entra com texto aprovado — nunca com texto inventado pelo
     desenvolvedor.




Documento de Requisitos · convivendocomdiabetes.com · 7
06    RF · Página inicial e hero

     RF-01   Hero legível antes, durante e depois do carregamento                             Must      Esforço P

  Adicionar cor de fundo e/ou overlay (véu) atrás do texto do hero, de modo que título e frase de apoio
  tenham contraste suficiente mesmo sem a foto. Aplicar o mesmo componente na inicial e em /clipping/ (e
  em qualquer página que reuse o padrão), sem alterar os textos exibidos.

  Justificativa: E-01: título branco ficou quase invisível sobre fundo branco enquanto a imagem carregava.

     Aceite: Com cache limpo e rede lenta simulada, o título é legível desde o primeiro quadro; contraste
     texto/fundo atende RNF-01; nenhum texto editorial foi alterado.



     RF-02   Imagem principal priorizada e hero sem corte                                     Must      Esforço P

  Pré-carregar a imagem principal do hero (preload/fetchpriority), servi-la em tamanhos responsivos e ajustar
  a altura do hero para a frase de apoio não ficar cortada na primeira dobra em desktop e mobile. Dimensões
  reservadas para não deslocar o layout.

  Justificativa: E-01/E-11: foto tardia, frase cortada e áreas em branco.

     Aceite: Em 360px e em desktop, hero completo (título, apoio e CTA) visível sem corte; sem salto de
     layout perceptível ao carregar a imagem; imagem principal é a primeira a carregar entre as imagens da
     página.



     RF-03   Chamadas para ação (CTAs) configuráveis no hero                                  Must      Esforço P

  Criar 1–2 botões de CTA no hero, com texto, destino e estilo editáveis no admin [DEV + EDITOR].
  Sugestões de destino: blog e página Sobre; se o foco comercial for prioritário, contato/serviços. O
  desenvolvedor não fixa o texto final sem aprovação editorial.

  Justificativa: E-01: sem botão de próxima ação e sem clareza de público prioritário.

     Aceite: Botões visíveis na primeira dobra, focáveis por teclado, com alvo de toque conforme RNF-03;
     texto/destino alteráveis no admin sem código; em produção, apenas com texto aprovado pelo editor.




Documento de Requisitos · convivendocomdiabetes.com · 8
06    RF · Página inicial e hero (continuação)

     RF-04   Artigos e temas em destaque na inicial                                       Should     Esforço M

  Criar bloco configurável de artigos/temas em destaque na página inicial (seleção manual no admin e/ou
  mais recentes), reutilizando o card padrão do blog. A escolha editorial dos posts é do editor; o mecanismo é
  do desenvolvedor.

  Justificativa: E-02: a inicial não mostra nenhum artigo.

     Aceite: Editor seleciona/remove destaques no admin e vê o resultado em prévia; bloco some por
     completo se não houver itens (sem seção vazia); cards levam aos artigos corretos.



     RF-05   Seções da inicial sem estado vazio em produção                               Should     Esforço P

  Toda seção da inicial (destaques, Instagram, newsletter) deve ter comportamento definido para “sem
  conteúdo”: ocultar a seção ou exibir alternativa aprovada. Proibido publicar título de seção sem conteúdo
  abaixo.

  Justificativa: E-07: “Acompanhe no Instagram” apareceu sem feed.

     Aceite: Desativando a fonte de conteúdo em staging, a seção não aparece (nem o título); reativando,
     volta sem quebrar o layout.




Documento de Requisitos · convivendocomdiabetes.com · 9
07    RF · Navegação, busca e descoberta

     RF-06   Busca visível no cabeçalho                                                        Must     Esforço M

  Adicionar busca acessível a partir do cabeçalho (ícone com rótulo e/ou campo), pesquisando títulos e
  conteúdo dos posts existentes sem modificá-los. Resultados em página própria, com termo buscado,
  contagem, cards padrão e estado “nenhum resultado” com sugestões de temas [texto aprovado pelo editor].

  Justificativa: E-03: sem busca, quem procura um tema navega às cegas.

     Aceite: Buscar um termo presente em artigo conhecido (ex.: “glicemia”) retorna esse artigo; busca vazia e
     termo sem resultado têm comportamento definido; funciona por teclado e em mobile; URL de resultados é
     compartilhável.



     RF-07   Categorias/temas como mecanismo de navegação                                    Should     Esforço M

  Criar/organizar a taxonomia técnica de categorias e sua exibição (menu de temas, filtros e páginas de
  categoria). Nomes das categorias e classificação dos posts são decisão editorial [EDITOR]; o
  desenvolvedor entrega o mecanismo e, se solicitado, uma tela/relatório para facilitar a classificação em
  massa sem alterar textos.

  Justificativa: E-03: sem categorias, tags ou filtros observados.

     Aceite: Editor cria/edita categorias no admin; páginas de categoria listam só os posts classificados; post
     sem categoria não quebra listagens nem busca.



     RF-08   Breadcrumbs (trilha de navegação)                                               Should     Esforço P

  Exibir trilha Início › Blog › tema › artigo (e equivalente nas páginas internas), com links funcionais e
  marcação acessível (nav com aria-label; item atual indicado). O tema exibido vem da categoria do post; sem
  categoria, a trilha omite esse nível.

  Justificativa: E-03: artigos sem orientação de onde o leitor está.

     Aceite: Trilha correta em artigo com e sem categoria; navegação por teclado alcança cada link; não altera
     título nem corpo do artigo.




Documento de Requisitos · convivendocomdiabetes.com · 10
07    RF · Navegação, busca e descoberta (continuação)

     RF-09   Rotas coerentes com o menu e redirecionamentos                                   Must     Esforço P

  Criar a rota /portfolio/ alinhada ao rótulo “Portfólio” e redirecionar /clipping/ com 301 permanente,
  atualizando links internos. Tratar /diabetes/ para não duplicar a listagem do blog: ou vira página de categoria
  com identidade própria, ou canonicaliza/redireciona conforme decisão registrada (seção 20). Nenhum
  conteúdo é apagado nesse processo.

  Justificativa: E-10: URL diverge do menu e categoria duplica o blog.

     Aceite: Acessar /clipping/ cai em /portfolio/ com status 301; links internos apontam para a rota nova;
     /diabetes/ tem comportamento único e documentado; nenhum link interno quebrado no rastreamento de
     homologação.



     RF-10   Paginação em português, rotulada e acessível                                   Should     Esforço P

  Traduzir e rotular a paginação das listagens (anterior/próxima, página atual), com alvos de toque adequados
  e indicação acessível da página atual. Remover textos em inglês gerados pelo template (ex.: “Posts
  navigation”).

  Justificativa: E-10: paginação em inglês, com seta sem rótulo visível.

     Aceite: Listagem com mais de uma página navega nos dois sentidos; rótulos em português visíveis e
     lidos por tecnologia assistiva; página atual identificável sem depender só de cor.




Documento de Requisitos · convivendocomdiabetes.com · 11
08    RF · Blog, listagens e template de artigo

     RF-11   Listagem do blog com filtros por tema                                             Must    Esforço M

  Na página do blog, oferecer filtro por categoria/tema (e, se viável, ordenação), combinável com a paginação,
  mantendo os cards e textos atuais. Filtro ativo visível e removível; URL reflete o filtro para
  compartilhamento.

  Justificativa: E-03: só paginação cronológica.

     Aceite: Filtrar por um tema mostra apenas posts daquele tema; limpar o filtro restaura a lista completa;
     voltar/avançar do navegador preserva o estado; funciona em mobile.



     RF-12   Cards padronizados nas listagens                                                Should    Esforço P

  Padronizar o componente de card (imagem, título, data, resumo e “Leia mais”) em blog, busca, categorias e
  destaques, com a mesma estrutura e comportamento. O resumo exibido deve respeitar o resumo do post
  quando existir; na falta, corte automático em limite de palavra, nunca no meio dela.

  Justificativa: E-08: cards inconsistentes, alguns sem “Leia mais”; resumo cortado no meio da palavra.

     Aceite: Amostra de listagens exibe cards com os mesmos elementos; nenhum resumo termina no meio
     de uma palavra; card inteiro ou título e “Leia mais” levam ao mesmo artigo.



     RF-13   Metadados do artigo como suporte técnico                                        Should    Esforço M

  Criar/expor no template e no admin os campos de autora, data de publicação, “atualizado em” e “revisado
  por” (com credencial), além de área de fontes/referências com links. Os campos nascem vazios ou com os
  dados já existentes; preenchimento e qualquer atualização de conteúdo são do editor [DEV + EDITOR].
  Datas existentes não são alteradas pelo desenvolvedor.

  Justificativa: Confiança em conteúdo de saúde depende de autoria, datas e fontes visíveis; hoje o suporte
  é parcial.

     Aceite: Editor preenche os campos em staging e eles aparecem no artigo sem código; campos vazios
     não geram rótulos órfãos; datas originais dos posts permanecem idênticas após a implantação.




Documento de Requisitos · convivendocomdiabetes.com · 12
08    RF · Blog, listagens e template de artigo (continuação)

     RF-14   Largura de leitura confortável no artigo                                        Must    Esforço P

  Limitar a largura da coluna de texto dos artigos a uma medida de leitura confortável no desktop (referência:
  cerca de 65–75 caracteres por linha), com tamanho e entrelinha adequados, sem alterar o texto. Imagens e
  elementos largos podem usar largura maior que a do texto, de forma consistente.

  Justificativa: E-08: linhas muito largas no desktop dificultam a leitura.

     Aceite: Artigo longo em desktop mantém a medida definida; em mobile, texto ocupa a largura útil com
     margens; nenhum conteúdo fica cortado ou sobreposto.



     RF-15   Hierarquia de títulos e resumo do template                                      Must    Esforço P

  Corrigir a hierarquia gerada pelo template (um único H1 por página; resumo/introdução não como título
  repetindo o excerpt do card) e o corte do resumo inicial. Isso é estrutura HTML do template: o texto do post
  permanece o mesmo.

  Justificativa: E-08: resumo como H5 repetindo o excerpt e cortado no meio da palavra.

     Aceite: Inspeção do HTML mostra hierarquia sequencial sem saltos; leitor de tela anuncia título e resumo
     de forma coerente; texto visível do artigo inalterado.



     RF-16   Compartilhamento e relacionados no artigo                                      Could    Esforço P

  Adicionar botões de compartilhamento (copiar link e redes definidas pelo editor) e manter/organizar o bloco
  de posts relacionados por categoria, sem inserir texto editorial novo. Botões com rótulos acessíveis e sem
  rastreadores desnecessários.

  Justificativa: Artigos sem botões de compartilhamento; relacionados já existem e devem ser preservados.

     Aceite: Compartilhar/copiar link funciona em desktop e mobile; relacionados exibem posts da mesma
     categoria quando houver; sem relacionados, o bloco é ocultado.




Documento de Requisitos · convivendocomdiabetes.com · 13
09    RF · Serviços, portfólio e prova social

     RF-17   Cards de Serviços clicáveis com CTA e assunto pré-selecionado                     Must   Esforço P

  Tornar cada card de /servicos/ clicável e adicionar CTA próprio que leva ao contato já com o assunto/serviço
  pré-selecionado (parâmetro ou campo), sem alterar os textos dos serviços. O destino e o rótulo do CTA são
  configuráveis [DEV + EDITOR].

  Justificativa: E-06: cards não clicáveis e sem próxima ação.

     Aceite: Clicar em cada card/CTA abre o contato com o assunto correspondente selecionado; navegação
     por teclado alcança os CTAs; textos dos serviços inalterados.



     RF-18   Portfólio como grade de itens reais e clicáveis                                 Should   Esforço M

  Substituir tecnicamente a colagem única (imagem com texto embutido, não clicável) por grade de itens
  estruturados: imagem, título e link, editáveis no admin. Os itens e textos exibidos são fornecidos/aprovados
  pelo editor; enquanto não houver itens aprovados, manter o conteúdo atual e registrar a pendência — não
  inventar trabalhos.

  Justificativa: Colagem não é clicável, não é lida por tecnologia assistiva e não escala.

     Aceite: Em staging, editor cadastra item com imagem/título/link e ele aparece na grade; cada item é
     focável e clicável; imagens têm campo de texto alternativo (RNF-02).



     RF-19   Links para canais externos configuráveis                                        Should   Esforço P

  Criar campos no admin para URLs oficiais dos canais (YouTube, podcast e outros citados nas páginas) e
  exibi-los onde o template prevê (Sobre, rodapé, artigo), com abertura segura em nova guia quando
  aplicável. URLs são fornecidas pelo editor; sem URL, o ícone/link não aparece.

  Justificativa: E-07: canais citados sem link clicável.

     Aceite: Com URLs cadastradas em staging, os links aparecem e apontam para os destinos certos; sem
     cadastro, nenhum link quebrado ou ícone órfão é exibido.




Documento de Requisitos · convivendocomdiabetes.com · 14
09     RF · Serviços, portfólio e prova social (continuação)

     RF-20   Feed do Instagram com fallback definido                                       Could    Esforço M

  Exibir o feed na seção correspondente ou ocultar a seção automaticamente quando a integração falhar/não
  estiver configurada (RF-05). A integração deve respeitar privacidade (sem carregar rastreadores antes do
  consentimento, se aplicável) e não travar o carregamento da página.

  Justificativa: E-07: seção “Acompanhe no Instagram” sem feed visível.

     Aceite: Com integração ativa, imagens carregam e levam ao perfil/post; simulando falha da integração, a
     seção some sem erro visível nem buraco no layout.



     Mídia kit: se houver download em PDF, o componente deve exibir formato e tamanho do arquivo
     automaticamente a partir do arquivo cadastrado pelo editor, sem que o desenvolvedor altere o documento.




Documento de Requisitos · convivendocomdiabetes.com · 15
10    RF · Contato, formulários e newsletter

     RF-21   Formulário de contato robusto e pré-preenchível                                Must     Esforço M

  Manter os canais atuais (imprensa/parcerias) e garantir: rótulos associados aos campos, validação com
  mensagens claras em português junto ao campo, confirmação de envio, proteção anti-spam e recebimento
  do assunto pré-selecionado vindo de Serviços (RF-17). Textos das mensagens são aprovados pelo editor.

  Justificativa: Contato é a conversão principal para marcas/imprensa; hoje não há pré-seleção por serviço.

     Aceite: Enviar formulário válido em staging gera confirmação e entrega na caixa definida; campo inválido
     mostra erro específico sem apagar o que foi digitado; assunto vindo de Serviços chega selecionado.



     RF-22   Anti-spam de baixa fricção nos comentários e formulários                      Should    Esforço M

  Substituir o captcha matemático por solução de menor fricção (ex.: honeypot, verificação invisível ou
  moderação), mantendo comentários sob controle do editor e acessibilidade do fluxo. A escolha técnica é do
  desenvolvedor, com custo/privacidade documentados.

  Justificativa: E-12: captcha matemático gera fricção e barreira de acessibilidade.

     Aceite: Comentário legítimo em staging é enviado sem desafio matemático; spam simulado é barrado ou
     cai em moderação; fluxo operável por teclado.



     RF-23   Popup de newsletter com abertura respeitosa                                     Must    Esforço P

  Atrasar a abertura do popup (tempo e/ou rolagem maior, ou intenção de saída no desktop), nunca na
  primeira rolagem curta, e nunca sobre formulários ou durante digitação. Manter a regra atual de não reabrir
  na mesma sessão após fechar; definir e documentar a frequência entre sessões [decisão do editor].

  Justificativa: E-04: popup cobre a página logo na primeira rolagem.

     Aceite: Em visita nova, o popup não abre na primeira rolagem curta; após fechar, não reabre na sessão;
     regras de exibição estão documentadas e configuráveis sem código.




Documento de Requisitos · convivendocomdiabetes.com · 16
10    RF · Contato, formulários e newsletter (continuação)

     RF-24   Fechar o popup com facilidade e acessibilidade                                    Must      Esforço P

  Botão de fechar grande, com contraste, rótulo acessível (“Fechar”), alvo de toque conforme RNF-03,
  fechamento por tecla Esc e foco devolvido ao elemento anterior. O texto da oferta e do formulário é do editor
  [DEV + EDITOR]; o desenvolvedor não altera a promessa da newsletter.

  Justificativa: E-04: X pequeno e azul sobre azul.

     Aceite: Fechar funciona por clique/toque, teclado (Esc e Enter no botão) e tecnologia assistiva anuncia o
     botão; foco retorna de forma previsível.



     RF-25   Formulário de newsletter inline alternativo                                     Should      Esforço P

  Manter formulário de assinatura fora do popup (rodapé e/ou blog/artigo), ligado ao mesmo provedor e às
  mesmas regras de consentimento, para quem fechar o popup não perder a opção. Estado de sucesso/erro
  claro, sem recarregar a página quando viável.

  Justificativa: E-04: quem fecha o popup perde a opção de assinar.

     Aceite: Assinar pelo formulário inline em staging registra o e-mail no provedor definido e mostra
     confirmação; e-mail inválido gera erro compreensível.



     RF-26   Consentimento e descadastro da newsletter                                       Should      Esforço M

  Registrar consentimento (data, origem/formulário), usar double opt-in se o provedor oferecer e o editor
  aprovar, e garantir link de descadastro funcional nos e-mails. Nenhum e-mail é coletado para finalidade
  diversa da informada.

  Justificativa: LGPD e confiança: coleta precisa de base, registro e saída fácil.

     Aceite: Assinatura em staging grava origem e consentimento; descadastro de teste remove o contato;
     nenhum campo além do necessário é exigido.




Documento de Requisitos · convivendocomdiabetes.com · 17
11    RF · Rodapé, páginas de suporte e CMS/admin

     RF-27   Rodapé completo e consistente                                                    Must    Esforço P

  Completar o rodapé em todas as páginas: menu principal, link de contato, redes sociais cadastradas (RF-
  19), formulário de newsletter (RF-25) e links para privacidade/termos (RF-28), mantendo o copyright. Itens
  sem destino cadastrado não aparecem.

  Justificativa: E-09: rodapé só com copyright.

     Aceite: Rodapé idêntico nas páginas principais; todos os links funcionam; navegação por teclado percorre
     o rodapé com foco visível.



     RF-28   Páginas de privacidade e termos como suporte técnico                           Should    Esforço P

  Criar rotas e templates para política de privacidade e termos de uso e linká-las no rodapé e junto aos
  formulários de contato, comentários e newsletter. O texto jurídico é fornecido/aprovado pelo editor/cliente
  [EDITOR]; o desenvolvedor não redige nem publica texto legal por conta própria.

  Justificativa: E-09/E-12: formulários mencionam privacidade sem link para a política.

     Aceite: Rotas existem e são linkadas de rodapé e formulários; em produção, exibem apenas texto
     aprovado; sem texto aprovado, o item fica registrado como pendência editorial.



     RF-29   Página de erro 404 útil                                                         Could    Esforço P

  Criar página 404 com busca, links para inicial/blog/temas e identidade do site [texto aprovado pelo editor],
  retornando status HTTP 404 de verdade (não soft-404).

  Justificativa: Links antigos e rotas alteradas (RF-09) precisam de saída digna para o visitante.

     Aceite: URL inexistente retorna 404 com a página definida; busca e links da 404 funcionam; URLs
     redirecionadas não caem na 404.




Documento de Requisitos · convivendocomdiabetes.com · 18
11    RF · Rodapé, páginas de suporte e CMS/admin
      (continuação)



     RF-30   Admin orientado ao editor                                                         Must       Esforço M

  Organizar o admin para o editor operar sem código: destaques da inicial (RF-04), CTAs (RF-03), categorias
  (RF-07), canais sociais (RF-19), itens do portfólio (RF-18), campos de metadados/fontes (RF-13), alt de
  imagens e SEO (RNF-02/RNF-09). Prévia antes de publicar e permissões por papel (editor não precisa de
  acesso total de administrador).

  Justificativa: Sem admin claro, toda evolução vira dependência de desenvolvedor.

     Aceite: Editor de teste executa as tarefas listadas em staging sem ajuda técnica; prévia reflete o
     resultado; papéis limitam o que cada usuário pode alterar.



     RF-31   Preservação integral do conteúdo na implantação                                   Must       Esforço M

  Antes e depois de cada publicação, conferir automaticamente que posts e páginas mantêm título, data,
  corpo e imagens. Qualquer divergência não aprovada pelo editor bloqueia a publicação e aciona rollback
  (RNF-16).

  Justificativa: Regra central do cliente: desenvolvimento não altera conteúdo.

     Aceite: Relatório de conferência (contagem e amostragem de posts/páginas) sem divergências;
     divergência simulada em staging é detectada antes de ir ao ar.



     RF-32   Documentação de operação para o cliente                                         Should       Esforço P

  Entregar manual curto: como editar destaques/CTAs/categorias, onde ficam formulários e newsletter, como
  ver métricas, como pedir suporte e o que nunca alterar sem backup. Sem senhas no documento.

  Justificativa: Autonomia do editor e manutenção futura sem conhecimento tácito.

     Aceite: Manual entregue e revisado com o editor; um usuário novo consegue executar as tarefas do RF-
     30 seguindo apenas o manual.




Documento de Requisitos · convivendocomdiabetes.com · 19
12    RNF · Acessibilidade e responsividade

Meta de conformidade: WCAG 2.2 nível AA nas páginas e fluxos principais. A meta é do produto; a verificação
combina checagem automatizada e teste manual (teclado, zoom e tecnologia assistiva).


     RNF-01   Contraste mínimo de texto e elementos interativos                               Must    Esforço P

  Ajustar cores do tema (menu ativo, links “Leia mais”, textos claros, botão de fechar) para contraste AA: 4,5:1
  para texto normal e 3:1 para texto grande e componentes de interface. Identidade visual é preservada;
  muda-se o tom, não a marca.

  Justificativa: E-05: contrastes fracos em links e textos pequenos.

     Aceite: Medição dos pares texto/fundo principais atinge os índices AA; nenhum link depende só de cor
     para ser identificado.



     RNF-02   Textos alternativos como campo e regra técnica                                 Must     Esforço M

  Garantir campo de texto alternativo em toda imagem de conteúdo, alt vazio para imagem decorativa e alerta
  no admin quando o alt estiver ausente. As descrições são escritas pelo editor [EDITOR]; o desenvolvedor
  não inventa alt nem usa nome de arquivo como descrição.

  Justificativa: Alts genéricos (“Design sem nome”, nomes de arquivo) prejudicam quem usa leitor de tela.

     Aceite: Template nunca exibe nome de arquivo como alt; admin sinaliza imagens sem alt; imagens
     decorativas são ignoradas por tecnologia assistiva em teste.



     RNF-03   Alvos de toque e foco visível                                                   Must    Esforço P

  Alvos interativos com pelo menos 44×44px (ou espaçamento equivalente), foco visível e consistente, ordem
  de tabulação lógica, skip link mantido e nenhum conteúdo acessível só por hover.

  Justificativa: E-05: alvos pequenos em Leia mais, paginação, ícones e X do popup.

     Aceite: Teste só com teclado percorre inicial, blog, artigo e contato sem armadilhas; medição dos alvos
     principais ≥ 44px.




Documento de Requisitos · convivendocomdiabetes.com · 20
12    RNF · Acessibilidade e responsividade (continuação)

     RNF-04   Zoom, reflow e leitura sem perda                                           Should    Esforço P

  Páginas utilizáveis com zoom de 200% (e reflow em 320px de largura) sem rolagem horizontal nem perda
  de conteúdo/função; texto redimensionável sem corte.

  Justificativa: Leitura confortável inclui quem amplia a tela.

     Aceite: Em 200% de zoom, hero, cards, artigo e formulários permanecem operáveis; sem rolagem
     horizontal nas páginas principais.



     RNF-05   Responsividade mobile-first verificada                                      Must     Esforço M

  Layout e componentes testados em larguras representativas (incl. 360px), com menu mobile operável, hero
  e CTA na primeira dobra, formulários sem zoom forçado e popup que não cobre a tela inteira sem saída
  visível.

  Justificativa: A auditoria não fez emulação completa de aparelho móvel; é exigência de verificação, não
  diagnóstico.

     Aceite: Checklist mobile da seção 16 aprovado em 360px e em aparelho real ou emulação equivalente;
     menu, busca, popup e formulários funcionam sem sobreposição.




Documento de Requisitos · convivendocomdiabetes.com · 21
13    RNF · Performance e SEO técnico

     RNF-06    Imagens otimizadas, dimensionadas e com carregamento                            Must     Esforço M
               preguiçoso
  Comprimir e redimensionar imagens servidas (formatos modernos quando suportados), declarar
  dimensões/proporção para reservar espaço, usar srcset/sizes e lazy-load abaixo da dobra, priorizando a
  imagem principal (RF-02). Arquivos originais do editor são preservados; otimiza-se a cópia servida.

  Justificativa: E-11: imagens tardias, áreas em branco e possíveis pulos de layout.

     Aceite: Páginas principais sem áreas em branco prolongadas nem saltos ao carregar imagens; imagens
     abaixo da dobra só carregam ao se aproximar da tela.



     RNF-07    Linha de base e orçamento de performance                                        Must     Esforço M

  Antes de otimizar, medir a linha de base (ex.: Lighthouse/WebPageTest e, se houver, dados reais de campo)
  das páginas principais e registrar no relatório da sprint. Orçamentos-alvo propostos, a validar com a linha de
  base: LCP ≤ 2,5s, CLS ≤ 0,1 e INP ≤ 200ms no percentil 75 mobile; peso e requisições por página definidos
  a partir da medição. Nenhum valor atual é afirmado neste documento.

  Justificativa: Performance não foi medida na auditoria; sem linha de base, “melhorou” é opinião.

     Aceite: Relatório antes/depois com mesma ferramenta e condições; metas atingidas ou desvios
     justificados com plano; regressão acima do orçamento bloqueia a publicação.



     RNF-08    Cache, entrega e peso de scripts                                              Should     Esforço M

  Configurar cache de navegador/servidor, compressão de texto, minificação quando segura e carregamento
  adiado de scripts não críticos (popup, feed social, analytics), sem quebrar formulários nem busca.

  Justificativa: Leveza atual (sem anúncios/autoplay) deve ser preservada e ampliada.

     Aceite: Visita repetida reaproveita cache; scripts não críticos não bloqueiam a primeira exibição; fluxos
     principais seguem funcionando com cache ativo.




Documento de Requisitos · convivendocomdiabetes.com · 22
13    RNF · Performance e SEO técnico (continuação)

     RNF-09   SEO técnico como suporte (sem reescrever conteúdo)                           Must     Esforço M

  Garantir: títulos/descrições editáveis por página/post [EDITOR preenche], canonical correto (inclusive
  /diabetes/), sitemap XML atualizado, robots.txt coerente, redirecionamentos 301 (RF-09), Open
  Graph/Twitter Cards a partir dos dados existentes e dados estruturados (Article/BlogPosting,
  BreadcrumbList, Organization/Person quando aplicável) gerados dos campos do CMS. O desenvolvedor
  não cria títulos SEO nem altera títulos de posts.

  Justificativa: E-10: títulos genéricos de template e duplicidade de listagem.

     Aceite: Rastreamento de homologação sem canonical duplicado/quebrado; sitemap lista URLs válidas;
     dados estruturados válidos em ferramenta de teste; campos SEO editáveis no admin.



     RNF-10   Links internos íntegros e monitoramento de erros                            Should    Esforço P

  Após cada implantação, rastrear o site em busca de links internos quebrados, imagens ausentes e erros
  5xx; corrigir a causa técnica (rota/template) sem apagar conteúdo. Manter registro de erros acessível ao
  suporte.

  Justificativa: Rotas novas e redirects (RF-09) só valem se nada quebrar atrás deles.

     Aceite: Relatório de rastreamento sem 404 interno nem imagem quebrada nas páginas principais; erros
     registrados com data e página.




Documento de Requisitos · convivendocomdiabetes.com · 23
14    RNF · Segurança, privacidade/LGPD técnica e
      compatibilidade

     RNF-11   Segurança básica e atualizações                                               Must    Esforço M

  HTTPS em todo o site com redirecionamento, atualizações de CMS/tema/plugins em janela controlada,
  senhas fortes e autenticação em dois fatores para administradores, permissões mínimas (RF-30), proteção
  contra força bruta no login e cabeçalhos de segurança compatíveis com os serviços usados.

  Justificativa: Site público com formulários e admin é alvo comum; prevenção é mais barata que
  recuperação.

     Aceite: Checklist de segurança da seção 16 aprovado; admin exige 2FA; nenhum usuário com permissão
     além da necessária; atualizações registradas.



     RNF-12   Consentimento de cookies e privacidade técnica                                Must    Esforço M

  Inventariar cookies/rastreadores, exibir banner de consentimento quando houver cookies não essenciais,
  bloquear rastreadores até o aceite, permitir recusar com a mesma facilidade de aceitar e rever a escolha
  depois. Sem rastreadores não essenciais, documentar a dispensa em vez de exibir banner decorativo. Texto
  do banner aprovado pelo editor/cliente.

  Justificativa: E-12: nenhum banner de cookies observado; uso de rastreadores não foi inventariado.

     Aceite: Inventário entregue; antes do aceite, nenhum cookie não essencial é gravado em teste; recusar e
     aceitar têm o mesmo destaque; escolha pode ser alterada.



     RNF-13   Minimização e direitos do titular (suporte técnico)                         Should    Esforço M

  Coletar só os dados necessários em cada formulário, definir retenção e exclusão com o cliente, e viabilizar
  tecnicamente acesso/correção/exclusão de dados de contato e newsletter quando solicitado. Decisões
  jurídicas e prazos são do cliente/editor; o desenvolvedor implementa o mecanismo.

  Justificativa: LGPD exige finalidade, minimização e atendimento ao titular.

     Aceite: Formulários sem campos supérfluos; procedimento técnico de exclusão testado em staging;
     retenção documentada no manual (RF-32).




Documento de Requisitos · convivendocomdiabetes.com · 24
14    RNF · Segurança, privacidade/LGPD técnica e
      compatibilidade (continuação)

     RNF-14   Compatibilidade de navegadores e dispositivos                               Should     Esforço P

  Suportar as versões atuais dos navegadores principais (Chrome, Edge, Firefox, Safari) em desktop e
  mobile, com degradação graciosa: busca, leitura, formulários e contato funcionam mesmo se um script
  opcional falhar.

  Justificativa: Visitante não deve depender de um único navegador para ler ou falar com a autora.

     Aceite: Matriz de teste da seção 16 executada sem erro bloqueante; desativando scripts opcionais,
     conteúdo e contato continuam acessíveis.




Documento de Requisitos · convivendocomdiabetes.com · 25
15    RNF · Analytics, operação, backup e manutenção

     RNF-15   Analytics e mensuração de eventos-chave                                      Should     Esforço M

  Instalar/configurar analytics respeitando o consentimento (RNF-12) e medir eventos: busca realizada (termo
  anonimizado conforme decisão do cliente), clique em CTA, envio de contato por assunto, assinatura de
  newsletter por origem e clique em compartilhar. Painel/relatório acessível ao editor, sem dados pessoais
  desnecessários.

  Justificativa: Sem mensuração, não há como saber se busca, CTAs e formulários melhoraram.

     Aceite: Eventos de teste aparecem na ferramenta; nenhum evento dispara antes do consentimento
     quando ele é exigido; editor acessa o relatório.



     RNF-16   Staging, backup e rollback                                                     Must     Esforço M

  Ambiente de staging para homologação, backup automático (arquivos + banco) com retenção definida e
  restauração testada, e plano de rollback de cada publicação. Nenhuma alteração estrutural direto em
  produção sem backup imediatamente anterior.

  Justificativa: Regra de preservação de conteúdo (RF-31) exige caminho de volta.

     Aceite: Restauração de backup testada em staging; publicação simulada com rollback executado;
     backups monitorados com alerta de falha.



     RNF-17   Não regressão do que já funciona                                                Must    Esforço P

  Preservar menu simples, URLs amigáveis, skip link, foco visível, rótulos de formulário, ausência de
  anúncios/autoplay, relacionados nos artigos e popup que não reabre na sessão. Cada sprint roda a
  regressão da seção 16.

  Justificativa: Melhorar sem quebrar os pontos fortes observados na auditoria.

     Aceite: Checklist de regressão aprovado a cada publicação; qualquer regressão vira defeito prioritário da
     sprint seguinte ou rollback.




Documento de Requisitos · convivendocomdiabetes.com · 26
15    RNF · Analytics, operação, backup e manutenção
      (continuação)



     RNF-18   Manutenção e evolução contínua                                              Should       Esforço P

  Definir rotina de manutenção (atualizações, backup, links quebrados, performance e acessibilidade) com
  periodicidade, responsáveis e registro. Novas demandas entram como requisitos numerados, com
  prioridade e aceite, sem alterar conteúdo por atalho.

  Justificativa: Site de saúde e relacionamento precisa de cuidado contínuo, não só de lançamento.

     Aceite: Calendário e responsáveis registrados; relatório periódico entregue; backlog numerado e
     priorizado com o editor.




Documento de Requisitos · convivendocomdiabetes.com · 27
16     Plano de testes e homologação

Homologação em staging, com conteúdo real copiado (sem alterá-lo) e dados de teste identificados. Defeito
bloqueante impede a publicação; defeito menor entra no backlog com prazo combinado.

 Área                     Testes mínimos                                                              Evidência

 Funcional                Busca (com/sem resultado), filtros, breadcrumbs, cards/CTA de Serviços,     Roteiro executado com
                          contato por assunto, newsletter (popup e inline), compartilhamento, 404 e   resultado por RF
                          redirects.

 Conteúdo preservado      Conferência de títulos, datas, corpo e imagens de posts/páginas             Relatório de conferência
                          antes/depois (RF-31).

 Acessibilidade           Teclado completo, foco visível, contraste medido, zoom 200%, leitor de      Checklist WCAG 2.2 AA
                          tela nas páginas principais, alts e rótulos.

 Mobile/responsivo        360px e larguras intermediárias: menu, hero/CTA, busca, popup,              Capturas ou gravação
                          formulários, paginação.                                                     dos fluxos

 Performance              Linha de base e medição pós-mudança nas mesmas condições (RNF-07).          Relatório antes/depois

 SEO técnico              Canonical, sitemap, robots, redirects 301, dados estruturados, links        Rastreamento de
                          internos.                                                                   homologação

 Privacidade/segurança    Cookies antes/depois do consentimento, anti-spam, 2FA, permissões,          Inventário + checklist
                          backup e restauração.

 Regressão                Menu, URLs amigáveis, skip link, relacionados, popup sem reabrir na         Checklist RNF-17
                          sessão, sem autoplay.


Fluxos de aceite do visitante (teste rápido)
     Cache limpo: título do hero legível desde o primeiro instante, mesmo antes da foto carregar.
     Em até 5 segundos, um visitante novo diz para quem é o site e qual é a próxima ação.
     Buscar um tema comum (ex.: “glicemia”) e chegar a um artigo sem paginar às cegas.
     Fechar o popup com facilidade no celular e ainda encontrar como assinar a newsletter.
     Abrir um artigo e ver, sem rolar até o fim: autora, datas e campos de confiança disponíveis.
     Navegar só com teclado (Tab) com foco visível em todas as páginas principais.
     Rodapé com contato, redes, privacidade e termos em todas as páginas.

Ambientes e aparelhos testados devem ser listados no relatório de homologação; o que não foi testado é declarado, não
presumido.




Documento de Requisitos · convivendocomdiabetes.com · 28
17     Definição de pronto (Definition of Done)

Um requisito só é considerado pronto quando todos os itens aplicáveis estão cumpridos:

     Critérios de aceite do requisito demonstrados em staging e registrados (roteiro, captura ou relatório).
     Nenhum texto editorial alterado, criado ou publicado pelo desenvolvedor; dependências editoriais pendentes
     estão listadas.
     Testes da seção 16 executados nas áreas afetadas, incluindo regressão (RNF-17) e preservação de conteúdo
     (RF-31).
     Acessibilidade e mobile verificados no componente entregue (contraste, teclado, toque, 360px).
     Performance sem regressão além do orçamento definido a partir da linha de base (RNF-07).
     Configurável no admin quando o requisito prevê; manual de operação atualizado (RF-32).
     Backup imediatamente anterior à publicação e rollback conhecido (RNF-16).
     Analytics/eventos e consentimento funcionando quando o requisito envolve coleta de dados.
     Código/tema versionado e implantação reproduzível; nada existe só “na mão” em produção.

O que não é “pronto”
     “Funciona no meu computador” sem homologação em staging.
     Componente entregue com texto inventado no lugar do texto do editor.
     Seção publicada vazia, link quebrado ou formulário que não entrega a mensagem.
     Melhoria afirmada sem medição antes/depois quando o requisito é de performance ou conversão.




Documento de Requisitos · convivendocomdiabetes.com · 29
18     Plano de implantação em sprints

Ordem sugerida por impacto e risco. Duração e esforço devem ser estimados pelo desenvolvedor após inspeção
técnica; este documento não fixa prazo nem preço.

 Sprint                       Entrega                                                                Requisitos

 0 · Preparação              Staging, backup testado, linha de base de performance/SEO,              RF-31, RNF-07, RNF-
                             inventário de cookies e conferência de conteúdo.                        12, RNF-16

 1 · Primeira impressão e    Hero legível com CTA, destaques na inicial, popup respeitoso, busca,    RF-01 a RF-08, RF-11,
 descoberta                  filtros do blog, breadcrumbs.                                           RF-23 a RF-25

 2 · Leitura, conversão e    Template de artigo, cards, Serviços clicáveis, portfólio estruturado,   RF-12 a RF-22, RF-26 a
 confiança técnica           canais, rodapé, páginas legais (suporte), contato/anti-spam.            RF-29

 3 · Qualidade e operação    Acessibilidade AA, performance, SEO técnico, segurança/LGPD,            RF-30, RF-32, RNF-01 a
                             analytics, admin/manual e manutenção.                                   RNF-18


Regras de implantação
     Publicar por sprint (ou menor), sempre com backup, conferência de conteúdo e janela combinada com o
     editor.
     Redirects e mudanças de rota entram junto com a atualização dos links internos e do sitemap.
     Dependência editorial pendente não segura o restante: entrega-se o suporte técnico e publica-se o texto
     quando aprovado.
     Ao fim de cada sprint: relatório do que entrou, medições antes/depois quando aplicável e backlog atualizado.




Documento de Requisitos · convivendocomdiabetes.com · 30
19     Riscos, mitigações e dependências

 Risco                                   Impacto                           Mitigação prevista

 Alteração acidental de conteúdo na      Perda de confiança e retrabalho   RF-31 + backup/rollback (RNF-16); conferência
 implantação                             editorial                         antes/depois bloqueia publicação.

 Tema/plugins limitam componentes        Escopo ou prazo maiores que o     Inspeção técnica na Sprint 0 e reestimativa antes de
 (busca, filtros, popup)                 estimado                          comprometer prazo.

 Dependências editoriais atrasam         Seções prontas sem poder          Entregar suporte técnico, registrar pendência e
 (textos, categorias, URLs)              publicar                          publicar o texto depois, sem inventar conteúdo.

 Redirect/canonical mal configurado      Perda de tráfego e links          Rastreamento de homologação (RNF-09/RNF-10) e
                                         quebrados                         monitoramento pós-publicação.

 Integração social/newsletter instável   Seção vazia ou formulário que     Fallback que oculta seção (RF-05/RF-20) e teste de
                                         não entrega                       entrega em staging.

 Otimização quebra layout ou             Regressão de                      Orçamento de performance + regressão por sprint
 formulário                              experiência/conversão             (RNF-07/RNF-17).

 Coleta de dados sem consentimento       Risco LGPD e de reputação         Inventário, bloqueio prévio de rastreadores e
 adequado                                                                  minimização (RNF-12/RNF-13).


Dependências do editor/cliente
     Aprovador único e janela de homologação/publicação por sprint.
     Textos aprovados: CTAs, oferta de newsletter, banner de cookies, privacidade/termos, mensagens de
     formulário.
     Categorias/temas e classificação dos posts; destaques da inicial; itens do portfólio e mídia kit.
     URLs oficiais de canais/redes e acessos (hospedagem, CMS, newsletter, analytics) por canal seguro.
     Decisões da seção 20, registradas por escrito.




Documento de Requisitos · convivendocomdiabetes.com · 31
20    Perguntas em aberto

Precisam de decisão do cliente/editor. Nenhuma bloqueia o início; cada uma bloqueia apenas a publicação do
item correspondente.

 #      Pergunta                                                        Afeta           Se não decidir

 Q-     Público prioritário da inicial: leitor/paciente ou              RF-03, RF-04    CTA provisório só em staging.
 01     marcas/parceiros?

 Q-     Quais categorias/temas oficiais e quem classifica os posts      RF-07, RF-11    Filtros entregues sem publicar
 02     existentes?                                                                     classificação.

 Q-     /diabetes/ vira categoria própria ou canonicaliza/redireciona   RF-09, RNF-09   Manter comportamento atual e
 03     para o blog?                                                                    registrar.

 Q-     Frequência do popup entre sessões e provedor de newsletter      RF-23, RF-26    Regra conservadora documentada.
 04     definitivo?

 Q-     Quais redes/canais exibir e com quais URLs oficiais?            RF-19, RF-20,   Ícones ocultos até cadastrar.
 05                                                                     RF-27

 Q-     Quem fornece/aprova textos legais e prazos de retenção de       RF-28, RNF-13   Páginas não publicadas sem texto
 06     dados?                                                                          aprovado.

 Q-     Haverá revisão profissional de conteúdo de saúde com            RF-13           Campo entregue e oculto quando
 07     campo “revisado por”?                                                           vazio.

 Q-     Ferramenta de analytics e eventos que o editor quer             RNF-15          Eventos mínimos especificados,
 08     acompanhar?                                                                     sem painel.

 Q-     Orçamento de performance final após a linha de base?            RNF-07          Metas propostas valem como
 09                                                                                     referência.

 Q-     Responsável e periodicidade da manutenção contínua?             RNF-18          Rotina mínima documentada no
 10                                                                                     manual.




Documento de Requisitos · convivendocomdiabetes.com · 32
21     Matriz de rastreabilidade

Cada achado da auditoria aponta para os requisitos que o tratam e para onde o aceite é verificado. Achados
editoriais não aparecem aqui como tarefa de desenvolvimento; estão no documento do editor.

 Achado                                     Requisitos                    Verificação

 E-01 Hero ilegível/sem CTA                 RF-01, RF-02, RF-03, RNF-01   Cache limpo + rede lenta; contraste medido; CTA
                                                                          na primeira dobra

 E-02 Inicial sem artigos/temas             RF-04, RF-05                  Destaques configuráveis; sem seção vazia

 E-03 Sem                                   RF-06, RF-07, RF-08, RF-11    Busca por termo conhecido; filtro por tema; trilha
 busca/categorias/breadcrumbs                                             correta

 E-04 Popup intrusivo, X fraco, sem         RF-23, RF-24, RF-25, RF-26    Primeira rolagem sem popup; fechar fácil;
 alternativa                                                              assinatura inline

 E-05 Contraste e toque                     RNF-01, RNF-03, RNF-04,       Medição AA; alvos ≥ 44px; teclado e zoom
                                            RNF-05

 E-06 Serviços sem clique/CTA               RF-17, RF-21                  Card → contato com assunto pré-selecionado

 E-07 Instagram vazio/canais sem link       RF-05, RF-19, RF-20           Feed ou seção oculta; links só com URL
                                                                          cadastrada

 E-08 Artigo largo/resumo cortado           RF-12, RF-14, RF-15           Medida de leitura; resumo sem corte; hierarquia
                                                                          de títulos

 E-09 Rodapé só copyright                   RF-27, RF-28                  Rodapé completo; legais linkadas de formulários

 E-10 Títulos/rotas/paginação               RF-09, RF-10, RNF-09          301 de /clipping/; canonical; paginação em
                                                                          português

 E-11 Imagens tardias/sem dimensões         RF-02, RNF-06, RNF-07,        Sem saltos; linha de base e orçamento medidos
                                            RNF-08

 E-12 Captcha matemático/sem banner         RF-22, RNF-12, RNF-13         Comentário sem desafio matemático;
                                                                          consentimento testado

 Regra central: não alterar conteúdo        RF-13, RF-30, RF-31, RNF-     Conferência antes/depois; backup e rollback
                                            16, RNF-17                    testados



     Requisito sem achado correspondente só entra com justificativa registrada no controle de versão — para o
     escopo não crescer sem decisão do cliente.




Documento de Requisitos · convivendocomdiabetes.com · 33
22      Checklist de aceite final e aprovação

Preencher na entrega de cada sprint e no aceite geral. Item não aplicável deve ser marcado como tal, com
justificativa.

 #        Item de aceite                                                                                                   OK?

 A-01     Hero legível desde o primeiro quadro, com CTA aprovado e sem corte (RF-01 a RF-03).                              []

 A-02     Busca, filtros, categorias e breadcrumbs funcionam (RF-06 a RF-08, RF-11).                                       []

 A-03     Blog/artigo: cards padronizados, leitura confortável, metadados como suporte (RF-12 a RF-16).                    []

 A-04     Serviços clicáveis com assunto pré-selecionado; portfólio e canais conforme cadastro (RF-17 a RF-20).            []

 A-05     Contato entrega mensagens; newsletter respeitosa, com alternativa inline e descadastro (RF-21 a RF-26).          []

 A-06     Rodapé completo e páginas legais publicadas apenas com texto aprovado (RF-27, RF-28).                            []

 A-07     Acessibilidade AA verificada: contraste, teclado, toque, zoom, mobile 360px (RNF-01 a RNF-05).                   []

 A-08     Performance medida antes/depois contra o orçamento definido (RNF-06 a RNF-08).                                   []

 A-09     SEO técnico íntegro: canonical, sitemap, redirects, dados estruturados, links (RNF-09, RNF-10).                  []

 A-10     Segurança, consentimento de cookies e minimização de dados verificados (RNF-11 a RNF-14).                        []

 A-11     Analytics, backup/restauração, rollback e não regressão demonstrados (RNF-15 a RNF-17).                          []

 A-12     Conteúdo editorial integralmente preservado, com relatório de conferência (RF-31).                               []

 A-13     Manual de operação entregue e pendências editoriais listadas (RF-32).                                            []


Aprovação

 Papel                                                  Nome              Assinatura / aceite                       Data

 Cliente / editor

 Desenvolvedor / fornecedor


Ao aprovar, as partes confirmam o escopo de desenvolvimento deste documento e que qualquer alteração de conteúdo dos
posts ou das páginas depende de aprovação editorial separada.




Documento de Requisitos · convivendocomdiabetes.com · 34
