---
name: Orbi Maker
description: Portal de formação docente em Computação e Robótica, gamificado como o planeta Orbis e suas 8 regiões.
colors:
  roxo-orbi: "#6a42c2"
  roxo-orbi-hover: "#5a34ad"
  roxo-orbi-ativo: "#4b2e8a"
  roxo-orbi-claro: "#f2effc"
  amarelo-xp: "#ffc107"
  amarelo-xp-fundo: "#fff6d6"
  amarelo-xp-texto: "#8a6d00"
  ciano-orbi: "#00bcd4"
  navy-orbis: "#1b1b4b"
  navy-orbis-card: "#222542"
  rosa-alerta: "#e91e63"
  branco: "#ffffff"
  papel-frio: "#fbfaff"
  cinza-ava: "#f8f9f9"
  texto-suave: "#5a607f"
  borda-token: "#eceef5"
  borda-card: "#e3e6e8"
  mapa-cosmico: "#14123a"
  mapa-cosmico-fundo: "#0c0a24"
  regiao-city: "#fbc02d"
  regiao-water: "#03a9f4"
  regiao-factory: "#ff9800"
  regiao-station: "#00bcd4"
  regiao-control: "#3f51b5"
  regiao-home: "#e91e63"
  regiao-lab: "#9c27b0"
  regiao-farm: "#8bc34a"
typography:
  display:
    fontFamily: "Poppins, Nunito, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(30px, 5vw, 68px)"
    fontWeight: 900
    lineHeight: 1
    letterSpacing: "-0.03em"
  headline:
    fontFamily: "Poppins, Nunito, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(18px, 3vw, 28px)"
    fontWeight: 800
    lineHeight: 1.15
    letterSpacing: "-0.02em"
  title:
    fontFamily: "Poppins, Nunito, ui-sans-serif, system-ui, sans-serif"
    fontSize: "15.5px"
    fontWeight: 700
    lineHeight: 1.3
    letterSpacing: "-0.01em"
  body:
    fontFamily: "Nunito, ui-sans-serif, system-ui, sans-serif"
    fontSize: "15px"
    fontWeight: 400
    lineHeight: 1.6
    letterSpacing: "normal"
  label:
    fontFamily: "Poppins, Nunito, ui-sans-serif, system-ui, sans-serif"
    fontSize: "11px"
    fontWeight: 800
    lineHeight: 1.2
    letterSpacing: "0.16em"
rounded:
  pill: "999px"
  sm: "8px"
  md: "12px"
  lg: "0.9rem"
  xl: "16px"
  cta: "14px"
  card-grande: "20px"
spacing:
  xs: "4px"
  sm: "8px"
  md: "16px"
  lg: "24px"
  xl: "40px"
components:
  button-primary:
    backgroundColor: "{colors.roxo-orbi}"
    textColor: "{colors.branco}"
    rounded: "{rounded.lg}"
    padding: "12px 24px"
    typography: "{typography.title}"
  button-primary-hover:
    backgroundColor: "{colors.roxo-orbi-hover}"
    textColor: "{colors.branco}"
  button-primary-active:
    backgroundColor: "{colors.roxo-orbi-ativo}"
    textColor: "{colors.branco}"
  button-cta:
    backgroundColor: "{colors.roxo-orbi}"
    textColor: "{colors.branco}"
    rounded: "{rounded.cta}"
    padding: "15px 30px"
    typography: "{typography.title}"
  button-ghost:
    backgroundColor: "{colors.branco}"
    textColor: "{colors.texto-suave}"
    rounded: "{rounded.pill}"
    padding: "8px 16px"
  chip:
    backgroundColor: "{colors.roxo-orbi-claro}"
    textColor: "{colors.roxo-orbi}"
    rounded: "{rounded.sm}"
    padding: "4px 8px"
  xp-pill:
    backgroundColor: "{colors.amarelo-xp-fundo}"
    textColor: "{colors.amarelo-xp-texto}"
    rounded: "{rounded.pill}"
    padding: "6px 13px"
  card:
    backgroundColor: "{colors.branco}"
    textColor: "{colors.navy-orbis}"
    rounded: "{rounded.xl}"
    padding: "20px"
  input:
    backgroundColor: "{colors.branco}"
    textColor: "{colors.navy-orbis}"
    rounded: "{rounded.md}"
    padding: "10px 14px"
---

# Design System: Orbi Maker

## Overview

**Creative North Star: "O Planeta Explorável"**

Orbi Maker é um planeta. O professor pousa nele pela porta da frente — um mapa 2.5D estilo Interland, céu cósmico com poeira de estrelas — e viaja pelas 8 regiões de Orbis, cada uma com sua cor, sua ilha isométrica e seus desafios. Tudo o que ele *faz* depois (escolher um personagem, ler o que uma jornada oferece, cumprir missões, ganhar XP) acontece num mundo iluminado: fundos quase brancos e quentes, cantos generosos, roxo e amarelo. O sistema tem, portanto, dois terrenos deliberados — o **mapa cósmico** (escuro, vidro, brilho) e o **mundo lit** (claro, plano, tátil) — e a viagem entre eles é a experiência.

O tom é **acolhedor e brincalhão, mas com credibilidade docente**. As fontes são humanistas e arredondadas (Poppins para gritar, Nunito para falar), o raio base é 0,9rem, a recompensa (XP, nível, selo BNCC) é sempre visível. Não é uma "escolinha": é lúdico o suficiente para convidar e sério o suficiente para um professor adulto confiar. A cor primária — **Roxo Orbi (#6a42c2)** — é uma voz única: aparece na ação principal e no estado ativo, quase nunca como decoração. O amarelo é reservado para energia e progresso.

O sistema rejeita explicitamente três coisas: o **LMS corporativo genérico** (cinza, denso, sem personalidade); os **tells de UI gerada por IA** (borda colorida grossa na lateral de cards, gradiente roxo→ciano decorativo, texto em gradiente); e o **tema antigo SEMED** (laranja `#F48024` / verde `#02643A`) do qual este projeto é um fork já rebrandizado.

**Key Characteristics:**
- Dois terrenos: mapa cósmico escuro (vidro + brilho) vs. mundo lit claro (plano + tátil). Nunca misture.
- Roxo Orbi é a voz única da ação; amarelo é progresso/energia; cada região tem sua própria cor de acento.
- Poppins 700–900 (títulos, tracking negativo) + Nunito 400–800 (leitura). Ambas arredondadas.
- Cantos generosos: pílulas para chips e badges, 12–20px para cards, círculo total para hotspots.
- Plano com borda 1px em repouso; sombra colorida suave só como resposta a hover/seleção.
- Acessibilidade é tema de primeira classe: `.dark`, `html.high-contrast` (P&B + amarelo) e `html.reduzir-animacoes` são modos shipados.

## Colors

Uma paleta roxo-e-amarelo sobre grounds quase brancos, com um sistema paralelo de 8 cores de região que dá identidade a cada lugar de Orbis.

### Primary
- **Roxo Orbi** (#6a42c2): a voz única da marca. Ação principal (botões primários, CTA), estado ativo na navegação, anel de foco (`--ring`), barra de progresso, chips de habilidade. Hover escurece para **Roxo Orbi Hover** (#5a34ad); pressionado, **Roxo Orbi Ativo** (#4b2e8a). **Roxo Orbi Claro** (#f2effc) é a superfície secundária (chip de fundo, item de nav ativo, `--secondary`).

### Secondary
- **Amarelo XP** (#ffc107): energia e progresso — nunca ação. Aparece na pílula de XP (fundo **#fff6d6**, texto **#8a6d00**), no selo de nível, no ícone de raio, e como o brilho quente no céu do mapa. É também a cor da região OrbiCity.
- **Ciano Orbi** (#00bcd4): acento frio de apoio (`--accent` = `#e6f9fb` com texto `#0f5f6b`). Usado em detalhes informativos e como cor da região OrbiStation. Não é uma segunda voz de ação.

### Tertiary
- **Rosa Alerta** (#e91e63): destrutivo/erro (`--destructive`). Também a cor da região OrbiHome.

### Neutral
- **Navy Orbis** (#1b1b4b): a cor do texto (`--foreground`). Títulos e corpo sobre fundo claro. `#222542` para texto sobre `card`.
- **Texto Suave** (#5a607f): texto secundário (`--muted-foreground`), metadados, legendas.
- **Branco** (#ffffff): `--background` e `--card`. Superfície de card e input.
- **Papel Frio** (#fbfaff): o ground das páginas de região (`RegiaoView`) e do onboarding (`AvaBemVindoView`) — branco com um toque de azul.
- **Cinza AVA** (#f8f9f9): o ground do ambiente de aprendizagem (`/ava/*`).
- **Borda** (#eceef5 token `--border`; **#e3e6e8** no uso real dos componentes do AVA): traços de 1px em cards, inputs, divisores.
- **Mapa Cósmico** (#14123a → #191541 → #0c0a24): o degradê de fundo do planeta. Só no mapa.

### As 8 Cores de Região
Cada região de Orbis tem um `--regiao-<slug>` (`src/assets/main.css`) e uma rota `/regiao/<slug>`:
- **OrbiCity** `#fbc02d` · **OrbiWater** `#03a9f4` · **OrbiFactory** `#ff9800` · **OrbiStation** `#00bcd4` · **OrbiControl** `#3f51b5` · **OrbiHome** `#e91e63` · **OrbiLab** `#9c27b0` · **OrbiFarm** `#8bc34a`.

### Named Rules
**A Regra da Voz Única.** Roxo Orbi aparece na ação principal e no estado ativo — nunca como enfeite. Se um botão não é *a* ação da tela, ele não é roxo sólido (é fantasma, contorno, ou texto).

**A Regra da Cor de Região.** Dentro de um contexto de região (`/regiao/*`, hotspots do mapa, AVA com `?regiao=`), *todos* os acentos derivam da cor daquela região via `color-mix(in srgb, var(--c) N%, …)`. Nunca um segundo mati­z hardcoded. Para texto legível sobre fundo claro, a variante é `color-mix(in srgb, var(--c) 50%, #14143a)` (garante ≥ 4,5:1).

**A Regra dos Dois Terrenos.** O que você explora é escuro e cósmico; o que você faz é claro e quente. UI de aplicação nunca vai sobre o fundo do mapa, e o mapa nunca ganha o ground claro.

## Typography

**Display Font:** Poppins (com Nunito, depois system-ui, sans-serif) — carregada do Google Fonts, pesos 500–900.
**Body Font:** Nunito (com system-ui, sans-serif) — pesos 400–800.

**Character:** Duas humanistas arredondadas. Poppins em peso alto e tracking negativo (-0.02 a -0.03em) dá títulos compactos e confiantes; Nunito é a leitura calorosa, um pouco mais aberta que uma grotesk neutra. Juntas soam "feito por gente, para gente", não "documento institucional".

### Hierarchy
- **Display** (Poppins 900, `clamp(30px, 5vw, 68px)`, line-height ~1, tracking -0.03em): nome de região (`.rv__nome`), título de onboarding, herói de página. Um por tela.
- **Headline** (Poppins 800, `clamp(18px, 3vw, 28px)`, tracking -0.02em): título de jornada, `h1` do AVA, cabeçalho de seção grande.
- **Title** (Poppins 700, ~15,5px): rótulo de CTA, nome de card, título de missão, `h2`/`h3`.
- **Body** (Nunito 400, 15px, line-height 1.6): descrições, narrativa de região, conteúdo de aula. Medida confortável ~46–65ch nas páginas de região/onboarding.
- **Label** (Poppins/Nunito 700–800, 11–12px, UPPERCASE, tracking 0.14–0.16em): sobrancelhas ("PRIMEIRO ACESSO", "ENERGIA E ILUMINAÇÃO"), rótulos de metadado, nível de dificuldade.

### Named Rules
**Poppins Grita, Nunito Fala.** Poppins só em títulos e rótulos de ação. Todo texto que se *lê* (parágrafo, item de lista, corpo de card) é Nunito. Não use Poppins em corpo — o peso e o tracking cansam.

## Layout

Container central de largura fixa (`max-w-[1100px]` no AVA e no portal; `max-w-[1120px]` nas páginas de região; `max-w-[860px]` para conteúdo de leitura longo), centralizado com `mx-auto` e `px` de 16–28px. As páginas de região e o onboarding são **full-height** (`min-height: 100dvh`), fora do chrome do AVA, com um `.glow` radial no topo derivado da cor de contexto. O AVA tem topbar fixa (58px) + nav central; abaixo, seções empilhadas com `gap` de ~40px.

Densidade média-baixa: respiro generoso entre blocos, `gap` de sibling em vez de margens soltas, `clamp()` para o ritmo vertical nas páginas de vitrine. O hero de região usa grid de 2 colunas (`minmax(0,1fr) minmax(0,0.92fr)` — texto + arte) que colapsa para 1 coluna com a arte em cima aos 820px.

Breakpoints observados: **460px** (header vira ícones), **520px** (cards compactam), **820px** (hero de região empilha), **900px** (grids 4→2 colunas), mais os padrões Tailwind `sm:640 / md:768 / lg:1024`. Responsividade é estrutural: reordena, colapsa e reflui — não só encolhe.

## Elevation & Depth

**Plano até tocar, com vidro reservado ao mapa.** No mundo lit (AVA, regiões, portal, onboarding) as superfícies são planas, definidas por uma borda de 1px (`--border` / `#e3e6e8`). Profundidade só aparece como *resposta a estado*: uma sombra colorida e suave no hover de card, um anel roxo na seleção, um drop-shadow grande e translúcido sob o CTA principal. No mapa cósmico, e só nele, valem o `backdrop-filter: blur(8px)` (painéis de vidro sobre o céu) e os halos de brilho `color-mix` ao redor dos hotspots.

### Shadow Vocabulary
- **Elevação de hover** (`box-shadow: 0 14px 30px -8px rgba(106,66,194,0.22), 0 4px 10px rgba(20,20,60,0.06)`): card de jornada ao passar o mouse. Deslocada, borrada, tingida de roxo.
- **Brilho de CTA** (`box-shadow: 0 16px 34px -14px color-mix(in srgb, var(--c) 78%, transparent)`): sob o botão primário grande das páginas de região e do onboarding. A cor é a do contexto.
- **Anel de seleção** (`box-shadow: 0 0 0 3px var(--primary)`): estado escolhido em cards de personagem, opções de tipo de aula, chips.
- **Halo de hotspot** (`0 0 0 3px color-mix(in srgb, var(--c) 40%, transparent), 0 6px 18px color-mix(in srgb, var(--c) 55%, transparent)`): ao redor do ponto de região no mapa. Pulsa.
- **Vidro do mapa** (`background: rgba(255,255,255,0.09); backdrop-filter: blur(8px)`): painéis de informação sobre o céu cósmico.

### Named Rules
**A Regra do Plano-Até-Tocar.** Nada tem sombra em repouso no mundo lit. A sombra é feedback: hover, seleção, elevação de foco. Um card parado é uma borda de 1px e nada mais.

**A Regra do Vidro no Mapa.** `backdrop-filter` e halos de brilho existem só sobre o fundo cósmico. Num fundo claro, vidro é decoração — proibido.

## Shapes

Linguagem inteiramente arredondada, sem cantos vivos. Raio base `--radius: 0.9rem` (~14px), com a escala Tailwind derivada (`--radius-sm/md/lg`). Na prática: **pílula** (`999px`) para chips, badges, XP, itens de nav e o toggle de som; **12–16px** (`rounded-xl`) para cards de conteúdo; **14px** para o CTA grande; **20px** para os cards de personagem do onboarding; **círculo total** para hotspots do mapa e avatares. Bordas são sempre 1px e da cor `--border`; nunca uma borda lateral colorida e grossa (é tell de IA). Sem clipping geométrico, sem máscara poligonal — a arte isométrica das ilhas e os personagens vêm como PNG/webp com fundo transparente e sombra própria.

## Components

### Buttons
- **Shape:** arredondado — `0.9rem` (~14px) nos botões de app, `14px` no CTA grande, `999px` nos botões-pílula utilitários.
- **Primary:** fundo Roxo Orbi (`#6a42c2`), texto branco, `padding` ~`12px 24px`, `font-weight` 700 (Poppins nos CTAs de vitrine, Nunito bold no app). É *a* ação da tela.
- **CTA de vitrine** (`.rv__cta` / `.bv__cta`): maior (`padding: 15px 30px`), Poppins 800, com o **Brilho de CTA** por baixo; nas páginas de região a cor de fundo é a `--c` da região, com `--cta-fg` (`#14143a` nas regiões claras, branco nas escuras) para contraste.
- **Hover / Focus:** hover escurece o roxo (`#5a34ad`) e/ou `translateY(-2px)`; ativo volta a `translateY(0)`. Foco: `focus-visible:ring-2` roxo (`ring-[#6A42C2]/40–60`). Transições curtas (~0.15s).
- **Ghost / Pílula:** fundo branco, borda 1px `--border`, texto `--muted-foreground` ou tingido da cor de contexto; hover troca a borda e o texto para o roxo/cor-ink. Usado em "Sair da conta", "Editar informações", toggles.
- **Disabled:** cor sólida esmaecida (`#c7bfe0` no CTA de onboarding) — **não** `opacity`, porque a animação de entrada (`fill: both`) prende a opacidade.

### Chips
- **Style:** fundo `roxo-orbi-claro` (`#f2effc` / `bg-violet-50`), texto Roxo Orbi, borda 1px `violet-200`, `rounded` ~8px, `padding` `4px 8px`, `font-weight` 700–800, tamanho 11px. Habilidades BNCC, tags de tipo de aula.
- **State:** selecionado ganha `border-[#6A42C2] bg-violet-50`; não-selecionado é `border-transparent` com hover em `border-[#E3E6E8]`.

### Cards / Containers
- **Corner Style:** `rounded-xl` (~12–16px); `20px` nos cards de personagem.
- **Background:** branco no AVA; nos cards de personagem do onboarding, um tom pastel único por card (violeta, menta, creme, rosa) para as 4 opções não se confundirem.
- **Shadow Strategy:** nenhuma em repouso; **Elevação de hover** ao passar o mouse (ver Elevation). Cards de jornada usam `translate: 0 -3px` (a propriedade `translate`, não `transform`) para evitar o bug de recorte de cantos do Chrome dentro de virtual scrollers.
- **Border:** 1px `#e3e6e8` sempre.
- **Internal Padding:** 16–20px.

### Inputs / Fields
- **Style:** fundo branco, borda 1px `--border`, `rounded-md/lg`, `outline: none`, texto Navy Orbis.
- **Focus:** `focus:border-[#6A42C2]` (a borda vira roxa) — sem glow. Foco de teclado adiciona o ring roxo do sistema (`outline-ring/50` em `main.css`).
- **Error:** mensagem em `Rosa Alerta` próxima ao campo; a linha de erro do onboarding fica inline (a tela não tem `<Toast>`).

### Navigation
- **Style:** topbar branca fixa (58px), borda inferior `#eceef5`. Itens de nav são pílulas `rounded-md`, Nunito 500, 13px.
- **States:** ativo = `bg-violet-50 text-[#6A42C2]`; repouso = `text-[#1b1b4b]/55`; hover = `bg-[#1b1b4b]/5`.
- **Mobile:** drawer que desce do topo com backdrop; o menu principal e a barra de acessibilidade colapsam para ícones aos 460px.

### Signature: Hotspot de Região (mapa)
Ponto circular posicionado em `%` sobre `planeta_orbis.png`. Núcleo `color-mix(in srgb, var(--c) 85%, white)` com anel pulsante e halo duplo `color-mix` na cor da região. Ao passar o mouse, o núcleo cresce (`scale(1)`) e um rótulo de vidro (`rgba(255,255,255,0.12)` + `blur(6px)`) surge abaixo. Regiões sem conteúdo aparecem em cinza-dessaturado e não prometem uma viagem sem destino.

### Signature: Página de Região (`/regiao/*`)
Full-height, `--c` = cor da região, `--glow` radial no topo. Hero em 2 colunas: à esquerda nome em Display + área em Label + narrativa em Body + medidor de XP/missões + `.rv__cta`; à direita a ilha isométrica flutuando (`animation: float 7s`, drop-shadow tingido). Abaixo, a lista "Desafios que você vai encontrar" com linhas que abrem a jornada. A tela de onboarding (`/bem-vindo`) é uma variante desta linguagem (`--c` = Roxo Orbi, prefixo `.bv`).

### Signature: Tabela de Placar (`/ava/ranking`)
Herói **fora de card**: troféu 3D transparente (`/orbi/trofeu.webp`, ~28 KB) flutuando (`translateY` ±7px, 6s `ease-in-out`) com drop-shadow amarelo (`rgba(255,193,7,0.32)`), ao lado do título em Display. "Sua posição" é uma **frase**, não um card de KPI: o número em Display + a pílula de XP (`amarelo-xp-fundo` / `amarelo-xp-texto`, `pi pi-bolt`). A tabela fica calma (é para escanear): `min-width` com scroll horizontal no mobile, cabeçalho `cinza-ava`, linhas com borda-topo 1px `#EAECF0`, filtros no mesmo card branco do resto do AVA. Colocação 1–3 = disco de 28px (1º `amarelo-xp` com número navy; 2º prata `#98a2b3`, 3º bronze `#c17a45`, número branco); da 4ª em diante só o número em `texto-suave`. XP por linha = ícone `pi pi-bolt` amarelo + número tabular. A linha do próprio usuário recebe fundo `roxo-orbi-claro` + chip "VOCÊ" roxo sólido — nunca só a cor.

### Signature: Thread de Comentários (`ComentariosAula.vue`, embaixo da aula)
Comentários de aluno, cada um em card branco 1px. **A resposta do professor é um bloco `roxo-orbi-claro`** (`#f2effc` + borda `#e3d9fb`, `rounded-xl`), indentado, com o selo "PROFESSOR" roxo sólido em Label — nunca um recuo cinza com trilho lateral. Texto secundário no bloco tingido do roxo (`#6b5e93`), nunca cinza. O composer só aparece para aluno; visitante anônimo vê um card de login. Alternar a ordenação ("Mais recentes" / "Não respondidos") reordena no cliente na hora e só **esmaece** a lista (`opacity-50`, 150ms) durante o refetch — a lista nunca é desmontada por um estado de carregamento. O painel do professor (`/ava/comentarios`) abre por padrão em "Pendentes" e marca as linhas não respondidas com o wash `amarelo-xp-fundo`.

### Signature: Sino de Notificações (topbar do AVA)
Botão `pi pi-bell` antes do menu de usuário, com badge circular `rosa-alerta` ("9+" no teto). Dropdown branco 1px; item não lido com fundo `roxo-orbi-claro`; ícone por tipo (`pi pi-comment` para comentário). Contagem por polling de 60s. No mobile, entra como item da nav do drawer com a lista inline.

## Do's and Don'ts

### Do:
- **Do** derivar todo acento de uma página de região da `--c` daquela região via `color-mix` — inclusive o texto legível: `color-mix(in srgb, var(--c) 50%, #14143a)`.
- **Do** deixar superfícies planas com borda de 1px `#e3e6e8` em repouso; a sombra colorida é feedback de hover/seleção, não estado padrão.
- **Do** usar Poppins 700–900 com tracking `-0.02…-0.03em` em títulos e rótulos de ação; Nunito para tudo que se lê.
- **Do** reservar Roxo Orbi para *a* ação da tela e o estado ativo; usar amarelo só para XP/nível/energia.
- **Do** testar cada componente novo em `.dark`, `html.high-contrast` (P&B + amarelo) e `html.reduzir-animacoes` — são modos shipados.
- **Do** usar `translate: 0 -3px` (não `transform: translateY`) no hover-lift de cards que vivem em virtual scrollers.
- **Do** entregar personagens e ilhas como PNG/webp transparente com sombra própria; derivados `-full.webp` leves (~30–60 KB) para a UI, PNG alta-res só para o certificado.

### Don't:
- **Don't** pôr UI de aplicação sobre o fundo cósmico do mapa, nem o degradê cósmico atrás de telas de tarefa. São dois terrenos.
- **Don't** usar `backdrop-filter` / vidro ou halos de brilho fora do mapa — em fundo claro é decoração.
- **Don't** colocar borda lateral colorida e grossa em cards/alertas, gradiente roxo→ciano decorativo, ou texto em gradiente. São tells de UI gerada por IA.
- **Don't** ressuscitar o laranja `#F48024` / verde `#02643A` do tema SEMED antigo.
- **Don't** deixar o sistema virar um LMS cinza genérico: cada lugar de Orbis tem cor, a recompensa é sempre visível, os cantos são generosos.
- **Don't** usar `opacity` para o estado `:disabled` de um botão que também tem animação de entrada com `fill: both` — a opacidade fica presa; use uma cor sólida esmaecida.
- **Don't** cortar a arte com máscara geométrica (círculo/polígono) — usa o recorte transparente real do asset.
