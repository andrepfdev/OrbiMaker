---
target: / (MundoOrbis planet map)
total_score: 23
max_score: 40
na_heuristics: 
p0_count: 1
p1_count: 1
timestamp: 2026-09-02T10-49-29Z
slug: src-components-orbis-mundoorbis-vue
---
# Impeccable Critique — `/` (MundoOrbis planet map) + `/ava/trilhas` (AVA catalogue)

**Method: dual-agent (A: affcda7620877996d · B: a1a30787afef18f28)**

Two surfaces, reviewed as one product because a teacher crosses from one to the other in a single click. `/` is an Experience/Persuade surface (an immersive world whose job is to funnel teachers into trilhas); `/ava/trilhas` is an Operate surface (a catalogue to scan and pick from). All ten heuristics were scored — the catalogue makes Flexibility and Help fully applicable to the pair.

## Design Health Score

| # | Heuristic | Score | Key Issue |
|---|-----------|-------|-----------|
| 1 | Visibility of System Status | 2 | Map has no `<h1>`, no "you are here", no cue the planet is interactive. Catalogue progress bar shows 25% while logged out and un-enrolled — status is actively wrong. |
| 2 | Match System / Real World | 3 | pt-BR copy and the region narratives in `regioes.ts` are plain and concrete. "XP / Nível / jornada Maker" gamer vocabulary is unexplained for low-confidence adult learners. |
| 3 | User Control and Freedom | 3 | "Agora não", Escape, and the region-strip back link all exist; Escape correctly returns focus to the originating hotspot. The confirm `.fala` is not really contained for keyboard/SR users. |
| 4 | Consistency and Standards | 1 | Poppins vs `font-[Inter]`; `main.css` tokens vs raw hex + Tailwind `emerald/violet/cyan`; HUD cog dialog vs beige right-edge AccessibilityBar; immersive `position:fixed` stage vs standard scroll shell. The pair does not read as one product. |
| 5 | Error Prevention | 2 | Nothing stops a teacher flying into a region with 0 trilhas. Cookie banner overlays bottom-of-viewport tap targets. |
| 6 | Recognition Rather Than Recall | 2 | Island identities are invisible until hover (no hover on touch), then the area + tagline is repeated verbatim on the confirm bubble. |
| 7 | Flexibility and Efficiency | 3 | Arrow-key roving on hotspots, search + filter, reduced-motion path, "Mapa de Orbis" shortcut. Arrow traversal follows data order, not spatial order; the confirm step can't be skipped. |
| 8 | Aesthetic and Minimalist Design | 2 | Catalogue's 280px empty hero + one card + ~760px of white reads as broken, not minimal. Map's confirm bubble duplicates the tooltip it replaces. |
| 9 | Error Recovery | 3 | Catalogue's manual no-results state is textbook. But region-arrival lands on that same copy telling users to "remova os filtros" they never set. |
| 10 | Help and Documentation | 2 | The only instruction is a 12.5px hover-dependent hint pill. Touch users never see it. Thin for a low-digital-confidence audience. |
| **Total** | | **23/40** | **Acceptable — significant improvements needed before users are happy** |

Per-surface: the map scores higher on match-to-world, control, and aesthetic intent; the catalogue scores higher on status and error-recovery. Both collapse on Consistency (#4) and Help (#10).

## Design Specificity Verdict

**The world is authored, the catalogue is a template, and they don't feel like the same software.**

LLM assessment: the planet map has high concept specificity — 8 named regions each with a concrete narrative stake, custom art, a 720ms clip-path flythrough that hands off into a region-coloured context strip in the AVA, per-region focus colours, ambient audio. But the interaction layer under the bespoke skin is generic and unfinished — invisible transparent hotspots with no resting state, hover-only tooltips that fire over empty ocean, a confirm bubble that re-reads the tooltip, and no `<h1>` or CTA in map mode at all. The AVA catalogue has low specificity: remove the purple and it is a stock LMS grid. The one product-specific idea (region-filtered "Missões de {Região}" + the coloured context strip in AvaLayout) is real but invisible while the seed holds one trilha. As one product: no. Different type systems, colour sources, accessibility UIs, spatial models. The seam shows exactly at the crossover.

Deterministic scan: `detect.mjs` exited 2 with 4 warnings, all corroborating the design review:
- `MundoOrbis.vue:429` `border-left: 6px solid var(--c)` side-tab — true positive, low impact (`.orbis-card` in the ≤640px / reduced-motion fallback only). A independently flagged the same border.
- `AvaTrilhasView.vue:103` `bg-gradient-to-br from-violet-50 to-cyan-50` header — true positive, matters. Canonical AI-gradient tell, and cyan is not in the stated brand palette (purple + yellow). Concrete evidence under heuristic #4.
- `AvaLayout.vue:179` `from-indigo-500 to-violet-600` avatar — true positive, low surface area (36px fallback avatar in the mobile drawer only); indigo is off-brand vs `#6a42c2`.
- `AvaTrilhasView.vue:86` `purple: 'from-purple-50 to-purple-100'` in `coverMap` — mostly false positive (one key in a 6-colour categorical tint set, purple = brand hue). But `coverMap` has 6 keys for 8 region colours, so `station`/`control` trilhas fall through to `undefined` → plain gradient. Real bug, wrong rule.

Visual overlays: not available — the shared browser force-closed injected tabs between turns and would not resize, so no `[Human]` overlay tab and no true-mobile pass. Findings are from source + desktop inspection at 1440–1920px + the Performance API.

## Overall Impression

The flythrough hand-off (`onEnter` → 720ms radial zoom → `?regiao=<slug>` deep link → region-coloured "Explorando OrbiWater" strip in AvaLayout) is genuinely delightful and product-specific — the best thing here. But it fires the user into a dead end: with one trilha in the system, 7 of 8 regions land on "Nenhuma trilha encontrada / remova os filtros" — an error state that blames the user for filters they never set, at the highest emotional moment of the visit. Biggest opportunity: make every hotspot click land on something real, and make the catalogue look like it belongs to the same world.

## What's Working

1. The map → AVA spatial hand-off. Flythrough + deep link + region-coloured context band in AvaLayout is a real continuity device. The reduced-motion branch (`prefersReduced` → immediate `router.push`, no flash) is handled correctly, and Escape on the confirm bubble returns focus to the exact hotspot that opened it (verified live).
2. The writing in `regioes.ts`. Every region has a concrete, plain-language stake in a consistent narrative grammar, each tied to a real curriculum area. Strongest authored asset.
3. The manual no-results state on the catalogue. Icon + message + subtext + a "Limpar filtros" button that resets both filters, plus a calm loading state. The problem is the region-arrival dead end reuses this copy for a case the user didn't cause.

## Priority Issues

### [P0] Flying into an empty region is a celebratory dead end
- What: hotspot → flythrough → `/ava/trilhas?regiao=<slug>` filters the catalogue. With 1 trilha total, 7/8 regions land on "Nenhuma trilha encontrada / Tente outros termos ou remova os filtros."
- Why it matters: the map exists solely to funnel teachers into trilhas. The peak-end moment (arrival) is spent on an error that blames the user, killing trust and any reason to try the other 7 regions.
- Fix: (a) mark regions with 0 published trilhas as "Em breve" on the hotspot (dimmed / lock glyph), and either suppress the flythrough or fly into a purpose-built "Esta região está sendo construída" screen that links to what is available. (b) When `?regiao=` yields nothing, show region-specific copy ("As missões de OrbiWater ainda estão em preparação. Comece por OrbiCity.") — never "remova os filtros".
- Suggested command: `$impeccable onboard`

### [P1] The two surfaces are not one product
- What: Poppins vs `font-[Inter,sans-serif]`; `main.css` tokens vs raw hex + Tailwind `emerald/violet/cyan/rose`; HUD cog dialog vs fixed beige right-edge AccessibilityBar; `position:fixed` immersive stage vs conventional scroll shell. Detector pins the colour half at `AvaTrilhasView.vue:103` (violet→cyan) and `AvaLayout.vue:179` (indigo→violet).
- Why it matters: the map sells an original world; the catalogue delivers a stock LMS, and the seam is exactly at the crossover.
- Fix: one type pairing; route the catalogue's greys and accents through the existing tokens (kill the violet→cyan header gradient and the indigo avatar); one accessibility component in the same screen position on both surfaces; carry one map-native motif into the card — region colour as a cover wash or left border keyed to `?regiao=`. Fix `coverMap` to cover all 8 region colours.
- Suggested command: `$impeccable colorize` (then `$impeccable typeset`)

### [P2] Desktop map doesn't tell a first-timer what to do, and hides itself on touch
- What: map mode has no `<h1>`, no intro, no CTA — only the 12.5px bottom hint pill (contrast ≈3.6:1, fails AA). Hotspots are transparent `<button>`s with no resting affordance. Tooltips are hover-only, invisible on touch. Confirmed: `querySelectorAll('h1..h6')` returns `[]` on `/`.
- Why it matters: audience includes low-digital-confidence teachers on Android / Chromebook. Non-obvious unlabelled interface with no heading is the worst case, plus SEO and screen-reader gap.
- Fix: add a visible heading + one-line CTA in map mode; give hotspots a persistent pin/label that strengthens on hover; show a short region label under each pin at all times on touch; guarantee a real `<h1>` regardless of `simpleMode`.
- Suggested command: `$impeccable onboard` (with `$impeccable clarify` for copy)

### [P2] The catalogue reads as broken / abandoned
- What: 280px pale hero → one card pinned top-left of a 3-col grid with ~760px empty beside it → blank gradient cover with a faint `pi-bookmark` glyph → a purple 25% progress bar that renders regardless of enrolment or auth (`isLoggedOut` true, bar still filled) → detail page says "Continuar trilha".
- Why it matters: first impression of the actual learning content is "unfinished, or I've already half-done a course I never opened." Adoption risk for a portal launching with little content.
- Fix: shrink the hero to ~120–150px (or fold the intro into the filter bar); when trilhas ≤ a handful, use a left-aligned single column or a "catálogo em construção" note; give covers a region-colour wash + title instead of a lone icon; render the progress bar only when `getProgresso() > 0` and authenticated, and show "Começar" not "Continuar" at 0%.
- Suggested command: `$impeccable harden` + `$impeccable layout`

### [P3] Redundant confirm bubble that isn't a real dialog
- What: `.fala` repeats the tooltip's area + tagline plus "Vamos para X? / Vamos! 🚀 / Agora não". `role="dialog" aria-modal="true"` is declared and focus is moved to the primary button (good), but no focus trap, no `inert`/`aria-hidden` on the background, no scrim — Tab past "Agora não" walks straight out into the HUD. The hover tooltip can stay visible at the same time.
- Why it matters: double-reading the same copy at the moment of action feels distrustful; the announced-but-unenforced modal misleads screen-reader users.
- Fix: either drop the confirm step (single tap enters; flythrough + browser back is the undo), or hide the tooltip while pending, drop the tagline repeat, add a real backdrop + focus trap + `inert` on `.mundo`, keep the working Escape/focus-return.
- Suggested command: `$impeccable harden`

## Persona Red Flags

Jordan (Confused First-Timer, desktop): sees a planet, not a UI — no heading, no instruction except a faint bottom-edge pill. Mouse-move fires a tooltip over empty ocean nowhere near an island. Ambient music can auto-arm on first `pointerdown`. Clicks an island → "Vamos para X?" repeats what was just read. Picks any region except OrbiCity → "Nenhuma trilha encontrada, remova os filtros" → concludes the site is broken. No "start here" among 8 equal blobs.

Sam (Accessibility-Dependent): `/` has zero headings. Confirm bubble announces as a modal but Tab escapes it. Cookie-banner "Política de Privacidade" link is `#6a42c2` on `#1a1a2e` = 2.58:1, fails AA. Catalogue `<input type="search">` has no label / `aria-label` / `aria-labelledby` (`AvaTrilhasView.vue:134–139`). Progress bars are plain `<div>`s with inline `width` — no `role="progressbar"`, no `aria-valuenow`; value lives only in a sibling `<span>`. Mobile drawer hamburger has static `aria-label="Abrir menu"`, no `aria-expanded`, no focus trap, no Escape. No skip link; `<main>` has no `id`/`tabindex`. `target="_blank"` links have no `rel="noopener"`.

Casey (Distracted Mobile / simple mode): cookie banner overlays the bottom cards and the confirm bubble. Tapping a card opens a centered confirm bubble over the still-scrolling list with no dimmed backdrop. The "1 resultado" count is `hidden sm:block` — invisible on mobile. On `/ava/trilhas` the fixed AccessibilityBar strip sits on the card's top-right corner at narrow widths.

Project persona — 50-something teacher, low digital confidence, managed Chromebook / mid-range Android: if the device has reduce-motion on (common managed-fleet default), they never see the planet the training was sold on. On a low-power Chromebook with motion on: planet-bob + mascot-bob + parallax + pulse rings + 720ms zoom = jank, and the un-throttled parallax makes the click target drift under the cursor. Two different places to change text size; "Reduzir animações" only in the HUD panel, not the AVA strip. Ambient audio auto-arming in front of a class is a public-embarrassment risk.

## Minor Observations

- Map nav buttons are in `regioes` data order, not spatial order — Tab and Arrow traversal jump around the planet; `activeIndex` starts at −1 with no visible "start" state.
- Region colours reuse the brand: `city #fbc02d` ≈ brand yellow, `station #00bcd4` = brand cyan, `control #3f51b5` ≈ brand purple.
- Card title "OrbiCity — Energia e iluminação" duplicates the area/etapa chips directly below it.
- "Mapa de Orbis" in the AVA topbar opens `target="_blank"` — teacher ends up with two tabs and no route back into the AVA.
- `.fala` in simple mode overlaps sibling cards with no backdrop; in map mode it is pinned bottom-right near the mascot, far from where the user clicked.
- Console is clean on both routes — no errors, no Vue warnings.
- Performance: `planeta_orbis.png` is a 1.31 MB PNG (889×878, rendered ~655px), LCP on `/`; `robo.png` is a 694 KB PNG for a 150px decorative mascot; `logo_orbi_maker.png` is 142 KB for a 70px render. `onPointerMove` writes reactive state on every `pointermove` with no rAF/throttle, driving 3 permanently `will-change: transform` layers. `DynamicScroller` virtualizes a single row, and every `.trilha-card` carries unconditional `will-change: transform` + `translateZ(0)`. `vite.config.ts` has no image-optimization plugin.

## Questions to Consider

- Should regions with no content be on the map at all yet — or should Orbis launch with 1–2 "lit" regions and the rest visibly "under construction", so every click lands on something?
- The world and the LMS are built from different type, colour, and component systems. Which one is Orbi Maker — and what does it cost to make the other match it?
- For the real target user (managed Chromebook, reduce-motion on) the entire Orbis concept degrades to a bulleted list. Is the planet core to the pedagogy, or an expensive splash screen most of them will bypass?
