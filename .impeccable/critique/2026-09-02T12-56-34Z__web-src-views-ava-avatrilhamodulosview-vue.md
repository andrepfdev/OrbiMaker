---
target: "/ava/trilhas/:hash/modulos (player de missões)"
total_score: 19
max_score: 40
na_heuristics: 
p0_count: 2
p1_count: 4
timestamp: 2026-09-02T12-56-34Z
slug: web-src-views-ava-avatrilhamodulosview-vue
---
# Impeccable Critique — `/ava/trilhas/:hash/modulos` (player de missões da trilha)

**Método: dual-agent — dois sub-agentes isolados (A: revisão de design · B: detector + evidência de navegador), sintetizados.** Alvo avaliado com a trilha **"OrbiFarm · Parte 1 — Água na medida certa"** (2 missões, 8 aulas, 2 quizzes), no estado deslogado (a rota renderiza sem login porque `/api/trilhas/:hash` é público), com raciocínio a partir do código sobre os estados professor-autenticado e formador.

Modo: **Operate** — uma professora concluindo um módulo de formação. As 10 heurísticas se aplicam.

---

## Nota de saúde de design

| # | Heurística | Nota | Problema principal |
|---|---|---|---|
| 1 | Visibilidade do status | 2 | "0%" sem explicação no estado deslogado; módulo bloqueado sinalizado só por `opacity-55` + ícone de 11px + `title` no hover; emissão do certificado 100% invisível; spinner pelado no load. |
| 2 | Correspondência com o mundo real | 3 | "Leitura/Vídeo" ok, mas "Misto" é jargão; o `title` do cadeado diz "missão" enquanto todo rótulo visível diz "módulo/aula" — dois vocabulários para o mesmo conceito. |
| 3 | Controle e liberdade | 2 | `POST /api/trilhas/:hash/ingressar` dispara **no load, para visitante deslogado** (confirmado na aba de rede); "Marcar como concluída" é irreversível (`:disabled`, sem desfazer); sidebar do desktop não recolhe. |
| 4 | Consistência e padrões | 1 | Quatro dialetos visuais em três cliques: shell roxo → página cinza-carvão → quiz **azul** (`bg-blue-600`) → editor **laranja** (`#FFF4EC`, sombra `rgba(244,128,36,…)`). Nenhuma superfície usa os tokens do `main.css`. |
| 5 | Prevenção de erro | 2 | Bom `ConfirmDialog` headless nos deletes do formador; mas "concluída" irreversível não tem confirmação, e o editor do formador faz `v-model` direto em `aulaAtual.*` sem checagem de "sujo" ao trocar de aula → perda silenciosa de texto rico. |
| 6 | Reconhecer em vez de lembrar | 2 | Sidebar precisa ser aberta por módulo; drawer mobile cobre todo o conteúdo ao escolher; **quiz mostra as tags HTML `<code>`/`<strong>` como texto literal**; quiz reprovado nunca mostra a resposta certa. |
| 7 | Flexibilidade e eficiência | 2 | Sem atalhos de teclado; drag-reorder só com mouse; sem "pular para a próxima incompleta entre módulos". |
| 8 | Estético e minimalista | 2 | Linha da sidebar empilha alça de arraste + chip de cor do tipo + título + duração + check + delete no hover a 10–12px numa coluna de 300px; 4 cores de tipo sem sinal que a professora precise. |
| 9 | Recuperação de erro | 2 | Erro do quiz = `e.message` cru; erro da trilha = `store.erro` cru; save do formador sem confirmação de sucesso; "Tentativas esgotadas" é beco sem saída. |
| 10 | Ajuda e documentação | 1 | Nenhuma. Sem onboarding da 1ª missão, sem explicar o modelo de trava linear, sem "o que é XP", sem pista de que vem um certificado. |
| **Total** | | **19/40 — Ruim (precisa de trabalho significativo)** |

---

## Veredito de especificidade

**É um player de curso de LMS genérico com dois adesivos da marca por cima.** A composição é o padrão Udemy/Moodle: árvore de módulos em acordeão à esquerda (300px), painel de conteúdo à direita, barra de progresso no topo. Nada no layout, no modelo de interação ou na linguagem visual foi autorado para um "player de missões do Método Orbi Maker".

Evidências de que a premissa do produto está ausente da UI:
- A palavra **"missão" nunca aparece como rótulo visível**. O cabeçalho da sidebar é `Módulos`, o toggle mobile é `Módulos`, o estado vazio é "Selecione uma aula". "Missão" sobrevive só num `title` de hover no cadeado e em comentários de código.
- **Nenhuma linguagem das fases do Método Orbi Maker** (Descobrir · Planejar · Construir · Testar · Compartilhar) em lugar nenhum.
- **Sem enquadramento de chegada à missão.** O `watch(trilha)` te joga silenciosamente na "primeira aula incompleta" — sem "Missão 1 de 2", sem objetivo, sem XP em jogo no topo do painel. O bloco `objetivo` + BNCC + XP fica enterrado dentro do acordeão da sidebar, a 9,5–11px.
- **O certificado — o pagamento da trilha inteira — não tem UI.** Aos 100% dispara um `toast` (vida de 8s) e chama `emitirCertificadoTrilha` + `downloadCertificado` dentro de um `try/catch {}` que engole a falha.

Os únicos toques realmente do produto são o **chip de XP** (estilo copiado do `AvaLayout`) e os **chips de habilidade BNCC**. O tratamento de bloco de código do `ConteudoAula` (barra com nome do arquivo, copiar, "Baixar .ino", tema Arduino em roxo/ciano) é craft de verdade e específico do currículo — mas é um componente-filho, não a composição desta página.

**Combina com o shell do AVA (`AvaLayout`)?** Não. O `AvaLayout` usa `font-[Inter]`, texto em navy `#1b1b4b` e `violet-50 / #6A42C2` para o ativo. Esta página usa uma **rampa de cinza-carvão** (`#3C3F41`, `#6A737C`, `#9199A1`, `#BABFC4`) que não é nem o navy do shell nem o `--foreground` do `main.css`, e ignora todos os tokens (`--primary`, `--border`, `--muted-foreground`, `--radius`), com hex cravado em todo lugar.

**A incoerência entre superfícies não só continua aqui — ela se multiplica.** "As duas telas não são um produto" vira **"uma tela não é um produto"**: página cinza-carvão + `#6A42C2` cravado + chips de tipo multicoloridos (`blue/emerald/amber/purple`); quiz (`AvaliacaoPlayer`) inteiro em `slate-*` + `blue-600`; editor de quiz (`AvaliacaoEditor`) em `slate-*` + PrimeVue cru; `RichTextEditor` com botão ativo `#FFF4EC`/`#6A42C2` e foco `rgba(244,128,36,0.1)` — **laranja de tema antigo**, não o amarelo `#ffc107` da marca.

### Detector (`detect.mjs`, exit 2, 3 achados)
| Arquivo · linha | Achado | Veredito |
|---|---|---|
| `AvaTrilhaModulosView.vue:1077` | `border-left: 3px solid #6A42C2` em `blockquote` | **Limítrofe.** Régua à esquerda de citação é convenção tipográfica; o detector não distingue blockquote de card. O estranho é o par roxo + fundo âmbar (`#fff7ed`). |
| `ConteudoAula.vue:101` | `border-left: 3px solid var(--orbi-purple)` em `blockquote` | **Falso positivo brando.** Fundo e texto são da família roxa — internamente coerente. |
| `AvaLayout.vue:179` | `bg-gradient-to-br from-indigo-500 to-violet-600` (avatar) | **Verdadeiro.** É exatamente o gradiente indigo→violet que o brief marca como "tell"; `indigo` não é o roxo da marca. Só renderiza autenticado; é o mesmo achado do critique de `/ava/trilhas`. |

**Ponto cego do detector:** varreu os arquivos `avaliacao/*` limpos, mas em runtime o player de quiz é inteiro `blue` do Tailwind (`border-blue-400 bg-blue-50 text-blue-*` na alternativa selecionada) — fora do sistema da marca. Escapou porque são utilitários simples, sem gradiente nem hex.

---

## Impressão geral

O que funciona é a leitura de estado feito/ativo/bloqueado **para a professora já matriculada** (chevron vira `pi-check-circle` esmeralda; aula ativa ganha trilho roxo de 3px; aulas feitas esmaecem com check). Fora disso, é um acordeão de Moodle. A maior oportunidade é decidir se esta tela é um **player de missões do Método Orbi Maker** (e então mostrar missão, objetivo, XP, fase, certificado) ou vai continuar sendo um player de curso genérico com a marca por cima. Hoje é o segundo.

Dois defeitos travam tarefa e precisam vir antes de qualquer design: **o quiz não é respondível por teclado nem leitor de tela**, e **os quizzes mostram as tags HTML como texto** (bug que eu propaguei no seeder — o conteúdo das questões usa `<code>`/`<strong>` e o player renderiza `{{ }}` sem `v-html`).

---

## O que está funcionando

1. **A leitura de estado para a professora matriculada é limpa.** Módulo concluído troca o chevron por `pi-check-circle` esmeralda; aula ativa ganha `border-r-[3px] border-r-[#6A42C2]`; aulas feitas vão para `#9199A1` com check ao final. Num relance dá pra saber onde você está.
2. **As ações destrutivas do formador têm cuidado.** `excluirModulo` / `excluirAula` passam por um `ConfirmDialog` headless bem-feito e consistente entre si — melhor que um `confirm()` nativo.
3. **O bloco de código do `ConteudoAula` é craft real e específico do produto** — barra com nome do arquivo + ponto de status ciano, "Copiar" + "Baixar .ino", highlight.js com tema Arduino em roxo/ciano da marca. É o único lugar onde o currículo (Arduino na sala) aparece na UI.
4. **O módulo bloqueado É um controle semântico** (`<button aria-disabled="true">`, `cursor: not-allowed`, continua focável) — padrão aceitável, não "só esmaecido". (correção a uma suspeita comum)

---

## Problemas prioritários

### [P0] O quiz não é respondível por teclado nem por leitor de tela
Cada opção é `<label>` com **nenhum `<input>`**, `tabIndex = -1`, `role = null`, sem `aria-checked`; `input[type=radio]` no player = **0**; sem `fieldset`/`role="radiogroup"`/`role="radio"`. Seleção só com clique do mouse. Botões V/F sem `aria-pressed`. **Uma pessoa que usa teclado ou leitor de tela não consegue fazer a avaliação** — e o público inclui exatamente esse perfil.
**Correção:** `<fieldset>` + `<legend>` por questão; opções como `<input type="radio">` reais (com `name` por questão) ou `role="radio"` num `role="radiogroup"` com roving `tabindex`, setas do teclado e `aria-checked`; V/F com `aria-pressed`; estado selecionado sinalizado por mais que a cor.
**Comando sugerido:** `$impeccable harden quiz-a11y`

### [P0] Questões e alternativas mostram as tags HTML como texto literal
O player renderiza `{{ questaoAtual.enunciado }}` (`AvaliacaoPlayer.vue:128`) e as alternativas como texto. O conteúdo dos quizzes tem HTML (`<code>analogRead(A0)</code>`, `<strong>…</strong>`) — que aparece **escapado** para o usuário. Atinge **todos** os quizzes com HTML: os que eu semeei agora e os que já existiam na trilha OrbiCity.
**Correção:** renderizar `enunciado` e `alternativa.texto` com `v-html` sanitizado (o projeto já tem `useSafeHtml`) — resolve tudo de uma vez. Alternativa pior: tirar o HTML do seeder e usar texto puro (perde `<code>` inline no enunciado).
**Comando sugerido:** `$impeccable harden` (com um fix de renderização em `AvaliacaoPlayer` + `AvaliacaoEditor`)

### [P1] A missão é invisível — isto é um acordeão de Moodle, não um player do Método Orbi Maker
O enquadramento de missão, a progressão linear, as 5 fases do método, o XP e o certificado são a razão de uma professora ocupada acreditar que vale a noite dela. A UI não mostra nada disso.
**Correção:** cabeçalho de missão no painel de conteúdo, acima da 1ª aula — "Missão N de M", o objetivo, o XP de recompensa, chips BNCC e uma tag de fase do método por módulo; renomear "Módulos" → "Missões" (sidebar + toggle mobile); trocar o toast de conclusão por uma **tela de conclusão** (recap + CTA do certificado + "voltar à trilha").
**Comando sugerido:** `$impeccable shape mission-player`

### [P1] Quatro dialetos visuais em três cliques
Shell roxo → página cinza-carvão → quiz azul (`bg-blue-600`) → editor laranja (`#FFF4EC`). Cada um lê como um app diferente para quem já não tem certeza de que está no lugar certo.
**Correção:** (a) trocar os cinzas/hues cravados desta view pelos tokens do `main.css` (`--primary`, `--border`, `--muted-foreground`, `--foreground`, `--radius`); (b) repintar `AvaliacaoPlayer` e `AvaliacaoEditor` do `slate/blue` para os tokens; (c) apagar o laranja do `RichTextEditor` (`#FFF4EC` → `var(--secondary)`, sombra laranja → `--ring`); (d) adotar a convenção `violet-50 / #6A42C2` do `AvaLayout`; (e) uma rampa neutra, um acento, amarelo só para XP. Some o gradiente indigo→violet do `AvaLayout:179`.
**Comando sugerido:** `$impeccable colorize --system` (depois `$impeccable polish`)

### [P1] Um quiz reprovado é um beco sem saída desmoralizante
O perfil-alvo (55 anos, pouca confiança digital) é exatamente quem reprova num quiz de tentativa única, vê **quais respostas errou mas não a certa**, bate em "Tentativas esgotadas (1/1)" e abandona.
**Correção:** mostrar a alternativa correta no gabarito; enquanto houver tentativa, destacar "Rever aula" ao lado de "Tentar novamente"; ao esgotar, link de volta às aulas do módulo; subir o `tentativas_max` padrão para 2–3; avisar antes da última tentativa.
**Comando sugerido:** `$impeccable shape quiz-recovery`

### [P2] Cluster de acessibilidade estrutural
- **Dois `<main>` aninhados** (`AvaLayout` renderiza um, `AvaTrilhaModulosView` outro dentro) — violação de landmark.
- **Sem skip link.**
- **Hierarquia de headings quebrada:** aula de leitura vai de `<h1>` direto para `<h3>` (sem `<h2>`); a tela de início do quiz não tem `<h1>` (começa em `<h4>`); o player do quiz não tem **nenhum** heading. (o conteúdo das aulas que eu semeei começa em `<h3>` — parte da causa é convenção de conteúdo)
- **Contraste do texto meta FALHA:** "10 min / 25 min" no cabeçalho e em toda linha da sidebar = `#9199A1` sobre `#F8F9F9` = **2,74:1** (AA pede 4,5).
- **Drawer mobile não é um dialog de verdade:** sem `role`/`aria-modal`/`aria-label`, foco não entra, sem focus trap, **sem travar o scroll do body**, toggle sem `aria-expanded`, **Esc não fecha** (só o backdrop).
**Comando sugerido:** `$impeccable harden a11y` + `$impeccable adapt` (drawer)

### [P2] Escrita irreversível no load + código de edição no bundle do leitor
`POST /ingressar` dispara no primeiro paint para visitante deslogado (rede confirmou); e `vuedraggable` (~224KB dev), tiptap (~74KB), `RichTextEditor`, `AvaliacaoEditor` (~52KB) entram no grafo da rota para um leitor não-formador.
**Correção:** só `ingressarTrilha` com token; `defineAsyncComponent` / split de rota para todo o caminho de autoria do formador.
**Comando sugerido:** `$impeccable optimize`

---

## Alertas por persona

**Jordan — primeira vez, deslogado (o estado avaliado):** cai já rolado até "a primeira aula incompleta" **sem orientação** — sem título de missão, sem "1 de 2", sidebar diz "Módulos". Clica "Marcar como concluída" → só **agora** aparece o dialog de "você precisa de uma conta". Abre a Missão 2 → linha cinza, cadeado minúsculo, clique não faz nada. Abre o quiz → card azul "Faça login" — a **terceira identidade visual em três telas**.

**Sam — a11y / teclado / leitor de tela:** **não consegue responder o quiz** (opções sem `<input>`, `tabIndex -1`); módulo bloqueado explica-se só por `title=`; drag-reorder do formador é só mouse, sem alternativa de teclado nem ARIA; drawer mobile sem `role`/foco/trap, Esc não fecha; inputs com `outline-none` + `focus:border` só de cor; certificado em PDF baixa **sem gesto do usuário** (pode ser bloqueado pelo navegador e não é anunciado).

**Persona do projeto — 55 anos, rede municipal, pouca confiança digital, Chromebook gerenciado:** texto minúsculo (sidebar 10–12px, chips BNCC **9,5px**, duração 10px com contraste 2,74:1) e nada escala isso; quatro cores de tipo sem sentido competem com o único sinal que importa (feito × não feito); o quiz de tentativa única sem revelar a resposta certa é o momento exato da desistência; o certificado ganho cai numa pasta de Downloads que ela pode não saber abrir, o toast some em 8s, e a tela continua mostrando a última aula em "modo revisão" — sem sensação de chegada.

**Casey — mobile distraída:** o drawer cobre 85vw do conteúdo enquanto ela escolhe; não trava o scroll do body atrás; Esc não fecha; sem `aria-expanded` no botão.

---

## Observações menores

- **Deriva de rótulo:** `typeLabel.texto = 'Leitura'` mas `tiposAula` chama o mesmo tipo de "Texto"; `labelProximoPasso` diz "Avaliação do módulo" enquanto a sidebar e o player mostram o `titulo` próprio da avaliação.
- Chip do tipo `misto` é `purple` ao lado do `violet` da marca — roxo vs violeta lado a lado.
- Ícone do estado vazio é `pi pi-bookmark` — o mesmo do item "Trilhas" na nav do `AvaLayout`. Colisão semântica.
- **Dois "voltar" na mesma tela:** `←` do topo vai para `/ava/trilhas/:hash`; "← Voltar" no conteúdo só limpa `avaliacaoAtual`. Mecânicas e destinos diferentes.
- View do formador **não tem `<h1>`** — cinco `<h2>` de 11px em caixa alta.
- Barra de progresso sem `role="progressbar"` / `aria-valuenow` (a da trilha e a "0/3 respondidas" do quiz).
- `getEmbedUrl` faz `return url` para qualquer coisa que não seja YouTube/Vimeo → URL arbitrária vira `<iframe>`.
- `role` lido uma vez do `localStorage` no load do módulo, não reativo.
- `catch {}` do certificado engole todo erro — a emissão pode falhar com a professora vendo o toast de sucesso.
- Sidebar `Transition` com `max-h-[1000px]` — clipa um módulo com muitos títulos longos.
- Console **limpo** nas duas telas (sem erro, sem warning do Vue/PrimeVue). LCP não obtível neste ambiente.

---

## Perguntas para considerar

1. Se um "módulo" é mesmo uma "missão", por que todo rótulo visível, o cabeçalho da sidebar, o toggle mobile e o estado vazio dizem "módulo/aula" — com "missão" vivendo só em comentário de código e um tooltip? O que quebra se a UI assumir de vez o vocabulário de missão / Método Orbi Maker?
2. O pagamento emocional da trilha — um certificado — é emitido e baixado com **zero UI**, com a falha engolida por um `catch` vazio. Conclusão é um evento que merece uma tela, ou o time decidiu que o certificado não importa para o professor? O código lê como o segundo.
3. Três sistemas de acento (página cinza-roxo → quiz azul → editor laranja) aparecem em três cliques, e **nenhuma superfície do produto usa os tokens do `main.css`** que foram feitos exatamente para isto. Qual é o produto — e o que está impedindo a adoção dos tokens?
