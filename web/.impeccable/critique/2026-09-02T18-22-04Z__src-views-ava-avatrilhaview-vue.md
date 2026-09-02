---
target: /ava/trilhas/Y0zatnJmdTQUI8uAdm8i (AvaTrilhaView.vue)
total_score: 26
max_score: 40
na_heuristics: 
p0_count: 0
p1_count: 2
timestamp: 2026-09-02T18-22-04Z
slug: src-views-ava-avatrilhaview-vue
---
## Design Health Score

| # | Heuristic | Score | Key Issue |
|---|-----------|-------|-----------|
| 1 | Visibility of System Status | 3 | Progress bar + load/error states are clear; no "you are here / next up" once inside the list |
| 2 | Match System / Real World | 3 | "Missão", "trilha", "Leitura" read naturally; card says "5 módulos" while the list says "Missão 1…5" |
| 3 | User Control and Freedom | 3 | Breadcrumb + back exist; the 50-row list can't be collapsed and has no jump-to-module |
| 4 | Consistency and Standards | 2 | módulos/missões split; "Trilhas" appears twice in the header stack; same action labelled "Começar trilha" / "Começar agora" / "Iniciar trilha" |
| 5 | Error Prevention | 3 | Small surface; the anonymous "progresso não será salvo" warning is a good guardrail |
| 6 | Recognition Rather Than Recall | 3 | Everything is on screen — arguably too much of it at once |
| 7 | Flexibility and Efficiency | 2 | No collapse/expand-all, no table of contents, no sticky CTA; ~3500px of scroll between the two identical CTAs |
| 8 | Aesthetic and Minimalist Design | 2 | 47 of 50 lesson rows read "Leitura · 8 min" — a wall of identical noise below a well-art-directed hero |
| 9 | Error Recovery | 3 | Error view with "Tentar novamente" + toast on certificate failure |
| 10 | Help and Documentation | 2 | No "what is a trilha / how this works" for first-timers; module objetivo + BNCC skills are hidden on the page built to sell the trilha |
| **Total** | | **26/40** | **Acceptable — significant improvements needed** |

## Design Specificity Verdict

**LLM assessment:** This page is two designs stitched at the fold. The hero is genuinely *Orbi Maker*: the cosmic cover art with the maker-cat-and-Arduino, the roxo `#6A42C2`, the glass info card floating on a directional dark gradient, "no ritmo do Método Orbi Maker" in the copy. Strong hierarchy, clear POV. Then "Conteúdo da trilha" begins and every trace of that world evaporates: flat white cards, gray `01`–`05` number chips, hairline dividers, a green document icon repeated 47 times. That lower half is category-interchangeable — swap the logo and it's any Udemy/Coursera/Hotmart course page. The most content-heavy, decision-critical part of the screen carries none of the brand.

**Deterministic scan:** `detect.mjs` on `src/views/ava/AvaTrilhaView.vue` returned exit 2, one `warning`: `ai-color-palette` at line 136 (`from-purple-950` in `heroBgMap`). Partial false positive — roxo is the real brand color, so purple here is intentional, not a tell. But the finding still points at something real: `heroBgMap` is a generic teal/purple/blue/amber/red gradient lookup, and the fallback world only shows when there's no cover image. No `side-tab` or spacing findings on this file. The detector did not catch the flat content list, the duplicated CTA, or the identical-duration noise — those are the bigger problems and they came from browser review.

**Visual overlays:** Not injected. Browser inspection was screenshot + DOM/console read only (single-context run); no user-visible overlay was placed in the page.

## Overall Impression

The hero does its job — a teacher landing here understands what the trilha is and feels the brand. Everything below it works against the decision it's supposed to support. The lesson list is ~3,726px tall at desktop width (roughly four viewports), 50 near-identical rows, no collapse, no rhythm, and the metadata column is 94% the same three characters. The single biggest opportunity: treat "Conteúdo da trilha" as a **scannable module summary** (collapsed by default) that answers "what will my students be able to do," not a full lesson dump.

## What's Working

1. **The hero composition.** Cover image + `from-black/80 via-black/70 to-black/30` directional overlay + `backdrop-blur` glass card is a real, on-brand piece of art direction with a clean title → description → stats → CTA flow.
2. **The info card as an at-a-glance panel.** Módulos, aulas, duração, formador, progress, and the primary action, stacked in the one place the eye lands. Right facts, right spot.
3. **Honest, state-aware CTAs.** Anonymous / logged-in / formador each get a tailored button and copy ("Sem login — progresso não será salvo", "Gerenciar módulos", certificate button at 100%). Thoughtful.

## Priority Issues

### [P1] The content list is an undifferentiated wall of 50 rows
- **Why it matters:** This is the main body of the page and it's exhausting to read. Five modules, ~11 rows each, all the same green icon, no collapsing, no visual hierarchy between "Descobrir" framing lessons and "Construir" build lessons. A teacher evaluating the trilha can't scan it, so they either bounce or click "Começar" blind. Miller's working-memory limit (~4) is exceeded roughly twelvefold.
- **Fix:** Make each module a collapsed accordion by default (like the `/modulos` sidebar already does), showing title + one-line description + "10 aulas · 1 quiz" + total time. Expand on click. Optionally an "expandir tudo" toggle. If lessons must stay visible, group them under the module's phase labels (Descobrir / Construir / Testar) so the list has rhythm.
- **Suggested command:** `$impeccable layout`

### [P1] Every lesson reads "Leitura · 8 min" — the metadata is noise, not signal
- **Why it matters:** 47 of 50 rows show an identical duration. A column where 94% of values match conveys nothing, adds visual clutter, and makes the content look auto-generated / templated (which undermines trust in a brand-new trilha). The 3 video rows at "9 min" are the only variation.
- **Fix:** Either populate real varied durations, or drop per-lesson duration on this overview and show **module-level total time** only ("Missão 2 · ~1h30"). Keep per-lesson timing in the player where it helps pacing.
- **Suggested command:** `$impeccable distill`

### [P2] "Conteúdo da trilha" has no connection to the Orbis visual world
- **Why it matters:** After a richly art-directed hero, the fold break to plain gray/white cards is jarring and it's exactly where Orbi Maker stops looking like itself. Brand should be strongest where the user spends the most time.
- **Fix:** Carry one or two hero cues down: the roxo accent on the active/hover state, a subtle starfield or planet-tint on the module headers, the phase iconography from the Método. Module number chips can echo the map's node style instead of a gray square.
- **Suggested command:** `$impeccable colorize`

### [P2] Redundant navigation and a stranded primary CTA
- **Why it matters:** "Trilhas" appears twice in the top stack (global nav + page breadcrumb), pointing at the same place — wasteful and mildly confusing for screen-reader users. The primary action sits in the hero card *and* again, identically, ~3,500px down at the page bottom ("Começar agora"), with nothing sticky in between. A user who scrolls the list to decide must scroll a full four viewports back up (or all the way down) to act.
- **Fix:** Drop one "Trilhas" (keep the page breadcrumb, let the global nav highlight state do the rest). Add a sticky/pinned "Começar trilha" bar (or a compact floating button) once the hero card scrolls out of view, especially on mobile.
- **Suggested command:** `$impeccable adapt`

### [P2] The page that sells the trilha hides its objetivo and BNCC skills
- **Why it matters:** The `/modulos` view surfaces each missão's `objetivo` and BNCC habilidades. This overview — the page a teacher uses to decide whether to assign the trilha — shows only the one-line `descricao`. "What will my students be able to do / which BNCC codes does this cover" is the buying question and it's unanswered here.
- **Fix:** In each (collapsed) module row, show the objetivo as the secondary line and render the BNCC chips (the violet chips already exist in the other view). Add the total BNCC coverage to the info card.
- **Suggested command:** `$impeccable clarify`

## Persona Red Flags

**Jordan (Confused First-Timer — a teacher new to the platform):** Reads the hero fine, then hits the 50-row wall. No "how a trilha works" primer. Can't tell the five modules apart at a glance (same icon, same "8 min", descriptions are one terse line). No objetivo, so "what would my class get out of this" is never answered. Likely clicks "Começar trilha" without understanding scope, or leaves.

**Casey (Distracted Mobile User):** Single-column, the list gets *taller* on mobile — well over four screens of scroll. One CTA at the top, one at the very bottom, nothing sticky. Gets interrupted mid-scroll; on return there's no marker for where they were or what the next step is. Thumb has nowhere to act from in the middle of the list.

**Sam (Accessibility-Dependent):** Two "Trilhas" links to different targets in the reading order. The floating A+/A/A−/contrast accessibility widget overlaps the right edge of the content list (sits on the "10 aulas" counts). Level badge is light-on-translucent (`text-emerald-200` on `bg-emerald-500/20`) over a busy photo — contrast is borderline. Hero cover is a CSS `background-image` with no text alternative.

## Minor Observations

- `border-b border-white/8` (line 164) is not a valid Tailwind opacity step — the hero's bottom border is likely not rendering. Use `/10` or `/[0.08]`.
- Info card counts "50 aulas" but the 5 quizzes aren't reflected anywhere in the stats.
- Module number chips `01`–`05` duplicate the titles, which already say "Missão 1…5".
- Three different labels for the same primary action across the page: "Começar trilha", "Começar agora", "Iniciar trilha". Pick one.
- Hero cover has no `<img>` (background-image only) — no lazy-load, no alt.
- "módulos" (info card) vs "Missão" (list + titles) — settle on one noun.

## Questions to Consider

- What if "Conteúdo da trilha" defaulted to five collapsed rows — could the whole page fit in ~1.5 viewports and still answer every question a teacher has?
- What does a confident version of the module row look like — one that shows objetivo, BNCC, and phase rhythm instead of "Leitura · 8 min" fifty times?
- The hero is the only place that looks like Orbi Maker. What's the one cue that could carry the planet metaphor into the list without adding noise?
- Who is this page really for — the teacher deciding, or the enrolled student resuming? Right now it half-serves both and the list serves neither.
