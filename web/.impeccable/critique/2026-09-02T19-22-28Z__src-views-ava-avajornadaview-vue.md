---
target: "faixa do herói de /ava/jornadas/:hash (AvaJornadaView.vue)"
total_score: 21
max_score: 28
na_heuristics: 7,9,10
p0_count: 0
p1_count: 2
timestamp: 2026-09-02T19-22-28Z
slug: src-views-ava-avajornadaview-vue
---
## Escopo

Crítica da **faixa do herói** de `src/views/ava/AvaJornadaView.vue` (visão geral da jornada) — screenshot fornecido + inspeção ao vivo em `/ava/jornadas/4dsucN3pGJSfBvuAXd6s` (OrbiCity · Parte 1), logado como professor. O restante da página (acordeão de missões) não está em avaliação aqui. A página inteira foi criticada antes nesta sessão como `AvaTrilhaView.vue` → 26/40, e reformada desde então (rename + `$impeccable` layout/distill/colorize/clarify/adapt/polish).

## Design Health Score

| # | Heurística | Nota | Problema-chave |
|---|-----------|------|----------------|
| 1 | Visibilidade do status | 3 | Barra de progresso presente mas 0% vazia; sem "onde estou / próximo passo" |
| 2 | Correspondência com o mundo real | 4 | "Jornada", "Missão", "Método Orbi Maker" — fala a metodologia |
| 3 | Controle e liberdade | 3 | Breadcrumb existe mas com contraste baixo; nenhum outro controle na faixa |
| 4 | Consistência e padrões | 2 | Dois pesos de chip; "quizzes" vs "avaliações" (resto do app); verde fora do sistema roxo+amarelo |
| 5 | Prevenção de erro | 3 | Superfície pequena; nada a errar; sem armadilhas |
| 6 | Reconhecer em vez de lembrar | 4 | Todos os fatos visíveis no card |
| 8 | Estético e minimalista | 2 | 163 px de vazio abaixo do texto; descrição termina em linha-fragmento; barra 0% é peso morto; a arte forte é minada por composição solta |
| 7, 9, 10 | Flexibilidade / Recuperação de erro / Ajuda | n/a | Uma faixa de herói não governa essas heurísticas |
| **Total** | | **21/28** (75%) | **Bom — no limite; a composição segura a nota para baixo** |

## Design Specificity Verdict

**Avaliação (não-ancorada):** A faixa é *reconhecivelmente Orbi Maker* — a arte noturna da OrbiCity com os postes quentes contra o céu roxo é um primeiro quadro forte, e a copy ("no ritmo do Método Orbi Maker", "Jornada", "Missão") carrega a metodologia. Mas a **composição não está resolvida**: o bloco de texto ocupa 60% da altura do herói e os 40% restantes são só céu recortado, porque a coluna esquerda não está ancorada em nada — nem alinhada ao topo do conteúdo do card, nem centralizada verticalmente, nem com base própria. O resultado parece inacabado, apesar da imagem bonita.

**Varredura determinística:** `detect.mjs` em `AvaJornadaView.vue` → 1 aviso `ai-color-palette` na linha 142 (`from-purple-950` no `heroBgMap`). Falso-positivo parcial — roxo é a cor real da marca e esse par só aparece quando a jornada não tem capa. Sem outros achados. O detector não pega o vazio de composição, o contraste sobre a foto nem a divergência de vocabulário — tudo veio da inspeção no browser.

**Overlays visuais:** não injetados (execução single-context).

## Overall Impression

A arte carrega a faixa. Tudo que a interface acrescenta em volta — a grade, os chips, a barra de progresso zerada, a descrição com cauda solta — está um passo atrás do material. A maior oportunidade: **ancorar a coluna esquerda** (centralizar contra o card, ou dar uma linha-resumo de base) e **subir o contraste do texto** sobre a imagem. Feito isso, a faixa passa de "bonita mas frouxa" para "resolvida".

## What's Working

1. **Arte + gradiente direcional.** A capa da OrbiCity + `from-black/80 via-black/70 to-black/30` cria atmosfera e é genuinamente da marca. O `<img>` real (com `alt`, `loading="lazy"`) é a implementação certa.
2. **O card como painel "num relance".** Missões, aulas+quizzes, duração, BNCC, formador, progresso e o CTA — o conjunto certo de fatos no ponto onde o olho pousa; o vidro (`bg-white/8 backdrop-blur`) lê como objeto distinto sem brigar com a arte.
3. **CTA inequívoco e coerente.** "Começar jornada" agora é o mesmo rótulo no card, no rodapé e na barra fixa.

## Priority Issues

### [P1] 163 px de espaço morto abaixo da coluna esquerda
- **Por que importa:** herói tem 424 px de altura; título + descrição terminam em 261 px, o card vai até 391 px. A metade esquerda fica com ~38% da faixa vazia — só céu recortado. Sem âncora (topo, centro ou base), o bloco "flutua" e a faixa parece cortada pela metade. Numa jornada com título/descrição curtos a faixa colapsa; numa com descrição longa ela incha — inconsistente no catálogo.
- **Correção:** `items-center` na grade (centraliza o bloco esquerdo contra o card, que é mais alto), **ou** dar base à coluna esquerda movendo uma linha-resumo para baixo da descrição (`4 missões · 16 aulas · 6h · Ensino Fundamental`), **ou** fixar `min-height` do herói a partir do conteúdo, não do card.
- **Comando sugerido:** `$impeccable layout`

### [P1] Contraste do corpo de texto sobre a foto
- **Por que importa:** descrição e breadcrumb são branco a ~55% de opacidade sobre um fundo fotográfico cujo terço esquerdo ainda tem brilho de lâmpada. A razão efetiva fica em torno de 4:1 — abaixo do AA (4.5) para texto de corpo. O overlay `from-black/80` ajuda mas não resolve onde a arte é clara. "AVA" no breadcrumb cai justo sobre o poste aceso.
- **Correção:** descrição → `text-white/75`; links do breadcrumb → `text-white/60` (hoje `/45`); aprofundar a parada esquerda do overlay para `from-black/85`. Opcional: scrim leve atrás do breadcrumb.
- **Comando sugerido:** `$impeccable audit` (a11y) → `$impeccable polish`

### [P2] Dois pesos visuais para chips que são irmãos
- **Por que importa:** "INICIANTE" é pílula verde preenchida; "Ensino Fundamental" é contorno apagado. São a mesma categoria de metadado com tratamentos diferentes, e o verde é um terceiro acento sem sistema (marca = roxo + amarelo).
- **Correção:** um só tratamento para os dois (preenchimento translúcido sutil, tingido da marca ou do branco), ou fundir nível + etapa numa linha.
- **Comando sugerido:** `$impeccable colorize`

### [P2] "Progresso 0%" + barra vazia para quem ainda não começou
- **Por que importa:** para uma jornada não iniciada, a barra zerada e o "0%" não informam nada — é peso morto no card. Some para o anônimo, mas aparece para qualquer logado em 0%.
- **Correção:** renderizar a linha de progresso só quando `progresso > 0`; antes disso o CTA sozinho já diz "você não começou".
- **Comando sugerido:** `$impeccable distill`

### [P2] Descrição termina em linha-fragmento; sem `text-wrap`
- **Por que importa:** "…no ritmo do Método Orbi Maker: descobrir, planejar, construir, testar e compartilhar." — a cauda com dois-pontos quebra numa terceira linha órfã. E o `<h1>` não tem `text-wrap: balance`, então em coluna mais estreita quebra feio no "Parte 1 —".
- **Correção:** `text-wrap: balance` no `<h1>`, `text-pretty` na descrição, e considerar cortar a cauda de passos do método (já implícita em "Método Orbi Maker" e repetida no acordeão logo abaixo).
- **Comando sugerido:** `$impeccable typeset`

### [P2] Vocabulário: "quizzes" vs "avaliações"
- **Por que importa:** o resto do AVA (player, editor, o próprio acordeão nesta página) chama de "Avaliação". O card diz "16 aulas · 4 quizzes".
- **Correção:** "4 avaliações" mantém o vocabulário do sistema coerente.
- **Comando sugerido:** `$impeccable clarify`

## Persona Red Flags

**Jordan (professor iniciante na plataforma):** entende a essência, mas o vazio de 163 px faz parecer que falta conteúdo ("é só isso?"). O verde "INICIANTE" vs o fantasma "Ensino Fundamental" faz pensar que um é mais importante. "8 habilidades BNCC" é um número sem porta — a primeira pergunta de um professor ("quais?") não tem resposta aqui.

**Casey (mobile):** o card empilha abaixo do texto (ok), mas a imagem do herói é recortada com força numa faixa fina em tela alta, e os 163 px de vazio viram uma tarja escura em branco entre a descrição e o card. O widget A+/A (fixed à direita) tende a encostar no card empilhado em telas estreitas.

**Sam (leitor de tela / baixa visão):** os problemas de contraste acima; os chevrons do breadcrumb são fonte de ícone `pi` sem `aria-hidden` — podem ser anunciados; ícones do card a `white/45` são quase invisíveis.

## Minor Observations

- Ícones do card a `white/45`, rótulos a `white/75` sobre vidro `white/8`: legível, mas os ícones somem — `white/60` equilibra.
- `heroBgMap` fallback (`from-purple-950`, linha 142): aceitável (só aparece sem capa), mas o par poderia vir dos tokens de marca (`--primary`) em vez do `purple-950` do Tailwind.
- Herói sem `min-height` definido → altura varia com o tamanho do título/descrição de cada jornada; inconsistente no catálogo.
- A11y widget não encosta no card a 1400 px, mas o risco aumenta em larguras intermediárias (~1100–1300 px) e no mobile.

## Questions to Consider

- O que ancora a coluna esquerda — uma linha "4 missões · 16 aulas · 6h · Ensino Fundamental" logo abaixo da descrição daria base ao bloco?
- O herói precisa ter essa altura? E se ela viesse do conteúdo, não do card?
- A arte é o mais forte aqui — o gradiente escuro à esquerda é a melhor forma de assentar o texto, ou um painel/scrim sólido só atrás da coluna de texto leria mais limpo?
- "8 habilidades BNCC" é um número sem porta. Deveria abrir um popover listando os códigos?
