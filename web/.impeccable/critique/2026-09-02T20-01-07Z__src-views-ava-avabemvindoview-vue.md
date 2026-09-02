---
target: /bem-vindo (AvaBemVindoView.vue) — onboarding de personagem
total_score: 28
max_score: 36
na_heuristics: 10
p0_count: 0
p1_count: 1
timestamp: 2026-09-02T20-01-07Z
slug: src-views-ava-avabemvindoview-vue
---
## Escopo

Crítica da tela de onboarding `/bem-vindo` (`src/views/ava/AvaBemVindoView.vue`) — escolha obrigatória de personagem no 1º acesso ao AVA. Inspeção ao vivo (professor sem `avatar_preset`, redirecionado de `/ava`). Modo: **Onboard** (ativação de primeiro uso; sucesso = escolher um personagem e seguir, sentindo-se acolhido e entendendo o porquê).

## Design Health Score

| # | Heurística | Nota | Problema-chave |
|---|-----------|------|----------------|
| 1 | Visibilidade do status | 3 | CTA desabilitado→habilitado comunica "escolha um"; "Salvando…" existe; sem "passo 1 de 1" (mas é etapa única) |
| 2 | Correspondência com o mundo real | 4 | "personagem", "jornadas", "certificado", "seu perfil" — linguagem simples e honesta |
| 3 | Controle e liberdade | 2 | Etapa obrigatória; única saída é "Sair" (logout); sem "decidir depois", sem voltar |
| 4 | Consistência e padrões | 4 | Fiel ao mundo do `RegiaoView` — glow, Poppins 900, `.bv__cta`, animações escalonadas |
| 5 | Prevenção de erro | 3 | CTA travado até escolher; whitelist no backend; erro inline no save |
| 6 | Reconhecer em vez de lembrar | 3 | Os 4 estão visíveis, mas parecem quase iguais — "qual é o meu?" exige comparar detalhes minúsculos |
| 7 | Flexibilidade e eficiência | 3 | Setas ←/→ navegam a seleção (acelerador simples) |
| 8 | Estético e minimalista | 3 | Limpo, mas 4 jalecos brancos quase idênticos + card-dentro-de-card + coluna estreita no meio de muito branco |
| 9 | Recuperação de erro | 3 | "Não foi possível salvar agora. Tente de novo." — claro e acionável; sem botão de retry (reclica o CTA) |
| 10 | Ajuda e documentação | n/a | Nada a documentar; a linha de narrativa já é a ajuda |
| **Total** | | **28/36 (78%)** | **Bom — a base a11y e a fidelidade ao mundo seguram; a diferenciação das opções puxa pra baixo** |

## Design Specificity Verdict

**Avaliação:** É genuinamente Orbi Maker. Reusa o sistema visual do `RegiaoView` com fidelidade (glow radial roxo, Poppins 900 no display, forma do `.bv__cta`, `bv-up` escalonado, `prefers-reduced-motion`) — isso é o mundo incumbente sendo honrado, não preguiça. As 4 ilustrações são assets próprios do produto. **Não** é intercambiável de categoria. A fraqueza é *dentro* do mundo: (a) as 4 opções não são visualmente distintas o bastante para uma escolha de identidade, e (b) a composição é uma pilha centrada e estreita que não usa a riqueza de 2 colunas do `RegiaoView`.

**Varredura determinística:** `detect.mjs` em `AvaBemVindoView.vue` → **limpo** (exit 0, zero achados). Sem `side-tab`, sem paleta-IA, sem card genérico. O detector não pega a sub-diferenciação das opções nem o container aninhado — vieram do browser.

**Overlays:** não injetados (execução single-context).

## Overall Impression

A tela cumpre o papel: tarefa única, CTA único, microcopy que responde "por quê" (jornadas + certificado) e baixa o risco ("dá pra trocar depois"). Mas é um **momento de escolher quem é você** e as 4 opções se borram: jaleco branco + azul + óculos + pose frontal, em card quase branco, sobre página quase branca. Maior oportunidade: **separar as 4 identidades** (uma linha de "vibe" sob o nome, e/ou um tom de fundo por card) para que a pessoa forme uma preferência em 1 segundo.

## What's Working

1. **Fidelidade ao mundo do `RegiaoView`** — mesmo glow, mesma tipografia de display, mesma forma de CTA, mesma coreografia de entrada. Parece parte do produto, não um enxerto.
2. **Fundação de acessibilidade sólida** — `role="radiogroup"` + `role="radio"`, roving `tabindex`, setas ←/→, e sinais de seleção redundantes (anel + elevação + check + os outros esmaecem). Detector limpo.
3. **Tarefa e copy limpas** — um objetivo, um CTA, texto que explica o uso e reduz o peso da decisão. O estado desabilitado do CTA é legível (usa cor, não opacity).

## Priority Issues

### [P1] As 4 personagens são pouco diferenciadas para uma escolha de identidade
- **Por que importa:** todas têm jaleco branco, detalhes azuis, óculos redondos, pose frontal; card `color-mix(var(--c) 4%, #fff)` (quase branco) sobre página `#fbfaff`. A única diferença real é criança (Nina/Téo) × adulto (Rui/Ada) + cabelo. Para "escolha quem é você", as opções se confundem e a pessoa não forma preferência.
- **Correção:** dar a cada card um **sinal de identidade** além do nome — uma linha de uma palavra sob o nome (ex.: "curiosa", "põe a mão na massa", "orienta", "domina"), e/ou um **tom de fundo por card** (4 matizes suaves da paleta das regiões de Orbis), e/ou um ícone-adereço temático. Só variar o fundo dos 4 cards já separa à primeira vista.
- **Comando:** `$impeccable colorize` (+ `clarify` para as linhas de vibe)

### [P2] Os cards não parecem "escolhíveis" no estado de repouso
- **Por que importa:** são retângulos com borda e uma imagem; nenhum sinal de que são o mecanismo de escolha até passar o mouse/clicar. Um primeiro-acesso pode não registrar que ali se decide.
- **Correção:** afordância discreta e persistente — um **anel/rádio vazio** que preenche ao selecionar (hoje o check só aparece *depois*), borda de repouso um pouco mais viva, e o "levantar" do hover sempre ativo no toque. Opcional: um "Escolher" fantasma no hover.
- **Comando:** `$impeccable delight` / `polish`

### [P2] Container aninhado (card dentro de card)
- **Por que importa:** as ilustrações trazem um pedestal/sombra branca embutida; isso fica dentro de `.bv__art-wrap` dentro de `.bv__card` (fundo quase branco). Três camadas quase brancas — o `craft-floor` chama card-dentro-de-card de sempre errado.
- **Correção:** ou o card vira `#fff` puro com borda de verdade e a arte "flutua", ou o card ganha uma superfície claramente distinta (o tom por card do P1) para a arte ler *sobre* ele, não *dentro* de outra caixa. Conferir se os PNGs de origem não têm fundo embutido — se tiverem, esse halo briga com qualquer layout.
- **Comando:** `$impeccable layout` / `polish`

### [P2] Etapa obrigatória com "Sair" como única saída
- **Por que importa:** o único jeito de deixar a tela sem escolher é fazer logout. Para quem quer um instante pra pensar, ou está confuso, é um penhasco. (Foi decidido "obrigatório, sem pular" — então é por design, mas a válvula de escape é dura.)
- **Correção:** manter obrigatório, mas suavizar — "Sair" → "Sair da conta"; e dar mais destaque à parte da narrativa que já diz "dá pra trocar depois", para não parecer permanente.
- **Comando:** `$impeccable clarify`

### [P3] Contraste do rodapé + quebra do h1
- `.bv__rodape` (~rgb 138,138,157 sobre `#fbfaff`) ≈ 3.3:1 — abaixo do AA para a linha de 12,5px. Subir para ~`var(--ink) 60%`.
- O `<h1>` equilibra em "Escolha quem vai / te representar" — corta a locução "vai te representar". `text-wrap: balance` fez o possível; tentar medida um pouco mais larga ou aceitar.
- **Comando:** `$impeccable typeset`

## Persona Red Flags

**Jordan (professor(a) recém-chegado):** loga esperando o AVA, cai num seletor de personagem. "Preciso? Qual sou eu?" Os 4 parecem iguais → escolhe meio no acaso. Baixo risco, mas o momento poderia ser mais quente e claro sobre o porquê (a narrativa ajuda).

**Sam (leitor de tela / teclado):** radiogroup + roving tabindex + setas + foco visível — bem feito. Seleção tem sinal redundante (não só o ícone). Conferir só o contraste do rodapé.

**Casey (mobile):** em ≤ 520px o grid vira 1 coluna (`max-width: 320px`) → 4 cards altos empilhados (~1400px) + intro + CTA no fim, **sem** barra fixa. Escolher no celular = rolar por 4 imagens de corpo inteiro até achar o "Começar". Considerar 2 colunas até ~360px, ou CTA fixo, ou card mais baixo no mobile.

## Minor Observations

- Ritmo vertical no desktop está ok (113 px acima / 109 px abaixo) — não é vazio, é layout centrado-estreito de propósito; manter.
- Glow quase imperceptível — o do `RegiaoView` é mais presente; dá pra empurrar um pouco pra criar atmosfera.
- "PRIMEIRO ACESSO" cumpre a função; "Bem-vindo(a) ao Orbi Maker" seria mais caloroso num momento de boas-vindas.
- 4 imagens com `bv-float` ao mesmo tempo (delays escalonados) — aceitável, mas 4 coisas balançando pode ficar levemente inquieto.

## Questions to Consider

- O que faz a pessoa *querer* um personagem específico? Uma linha de "quem é esse" resolve mais do que a arte sozinha?
- A tela precisa ser uma pilha centrada, ou merece o layout de 2 colunas do `/regiao/*` (texto de um lado, personagens do outro)?
- Se "dá pra trocar depois" é verdade, a escolha é de baixo risco — a tela transmite isso ou parece um compromisso?
- No mobile, escolher entre 4 corpos inteiros empilhados é o gesto certo, ou um carrossel/2-col seria mais rápido?
