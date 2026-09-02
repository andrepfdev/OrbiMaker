<script setup lang="ts">
import { ref, reactive, nextTick, onMounted, onBeforeUnmount } from 'vue'
import { regioes, type Regiao } from '@/data/regioes'
import IlhaHotspot from './IlhaHotspot.vue'

const emit = defineEmits<{ (e: 'enter', regiao: Regiao): void }>()

const activeIndex = ref(-1)
const simpleMode = ref(false)
const par = reactive({ x: 0, y: 0 })
const stageEl = ref<HTMLElement | null>(null)

/** região aguardando confirmação no balão do robô */
const pending = ref<Regiao | null>(null)
const confirmBtn = ref<HTMLButtonElement | null>(null)

let mqReduce: MediaQueryList | null = null
let mqSmall: MediaQueryList | null = null

function refreshMode() {
  simpleMode.value = Boolean(mqReduce?.matches || mqSmall?.matches)
}

let parallaxRaf = 0

function onPointerMove(e: PointerEvent) {
  if (simpleMode.value || pending.value) return
  // Respeita "Reduzir animações" (classe global do HUD, além do prefers-reduced-motion):
  // sem isto o planeta continua deslizando sob o cursor.
  if (document.documentElement.classList.contains('reduzir-animacoes')) return
  // Coalesce em um frame: sem isto, cada pointermove dispara update reativo +
  // recálculo de estilo + composite nas camadas do parallax.
  if (parallaxRaf) return
  const { clientX, clientY } = e
  parallaxRaf = requestAnimationFrame(() => {
    parallaxRaf = 0
    par.x = (clientX / window.innerWidth - 0.5) * 2
    par.y = (clientY / window.innerHeight - 0.5) * 2
  })
}

function onPointerLeave() {
  if (parallaxRaf) {
    cancelAnimationFrame(parallaxRaf)
    parallaxRaf = 0
  }
  par.x = 0
  par.y = 0
}

function focusHotspot(i: number) {
  const total = regioes.length
  activeIndex.value = ((i % total) + total) % total
  const btns = stageEl.value?.querySelectorAll<HTMLButtonElement>('.ilha-hotspot')
  btns?.[activeIndex.value]?.focus()
}

function askConfirm(regiao: Regiao) {
  pending.value = regiao
  activeIndex.value = regioes.findIndex((r) => r.slug === regiao.slug)
  par.x = 0
  par.y = 0
  nextTick(() => confirmBtn.value?.focus())
}

function confirmEnter() {
  if (pending.value) emit('enter', pending.value)
}

function cancelEnter() {
  const i = activeIndex.value
  pending.value = null
  nextTick(() => {
    const btns = stageEl.value?.querySelectorAll<HTMLButtonElement>('.ilha-hotspot')
    btns?.[i]?.focus()
  })
}

function onKeydown(e: KeyboardEvent) {
  if (pending.value) {
    if (e.key === 'Escape') {
      e.preventDefault()
      cancelEnter()
    }
    return
  }
  if (simpleMode.value) return
  if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
    e.preventDefault()
    focusHotspot(activeIndex.value < 0 ? 0 : activeIndex.value + 1)
  } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
    e.preventDefault()
    focusHotspot(activeIndex.value < 0 ? 0 : activeIndex.value - 1)
  }
}

onMounted(() => {
  mqReduce = window.matchMedia('(prefers-reduced-motion: reduce)')
  mqSmall = window.matchMedia('(max-width: 640px)')
  mqReduce.addEventListener('change', refreshMode)
  mqSmall.addEventListener('change', refreshMode)
  refreshMode()
  window.addEventListener('keydown', onKeydown)
})

onBeforeUnmount(() => {
  mqReduce?.removeEventListener('change', refreshMode)
  mqSmall?.removeEventListener('change', refreshMode)
  window.removeEventListener('keydown', onKeydown)
})
</script>

<template>
  <!-- ================= Modo simples: grade de regiões ================= -->
  <div v-if="simpleMode" class="orbis-grid">
    <h1 class="orbis-grid__title">Explore o planeta <span>Orbis</span></h1>
    <p class="orbis-grid__lead">Escolha uma região para começar a jornada Maker.</p>
    <ul class="orbis-grid__list">
      <li v-for="r in regioes" :key="r.slug">
        <button
          type="button"
          class="orbis-card"
          :style="{ '--c': r.corVar }"
          @click="askConfirm(r)"
        >
          <span class="orbis-card__nome">{{ r.nome }}</span>
          <span class="orbis-card__area">{{ r.area }}</span>
          <span class="orbis-card__tag">{{ r.tagline }}</span>
        </button>
      </li>
    </ul>
  </div>

  <!-- ================= Mapa 2.5D ================= -->
  <div
    v-else
    class="mundo"
    :style="{ '--par-x': par.x, '--par-y': par.y }"
    @pointermove="onPointerMove"
    @pointerleave="onPointerLeave"
  >
    <h1 class="sr-only">Explore o planeta Orbis — escolha uma região para começar a jornada Maker</h1>
    <div class="mundo__sky" aria-hidden="true" />
    <div class="mundo__stars" aria-hidden="true" />

    <div ref="stageEl" class="mundo__stage">
      <div class="mundo__planet-wrap">
        <img
          class="mundo__planet"
          src="/orbi/planeta_orbis.webp"
          width="889"
          height="878"
          alt="Planeta Orbis com suas oito regiões flutuantes"
          draggable="false"
        />
        <IlhaHotspot
          v-for="(r, i) in regioes"
          :key="r.slug"
          :regiao="r"
          :index="i"
          :active="i === activeIndex"
          @select="askConfirm($event)"
        />
      </div>

      <img
        class="mundo__mascote"
        :class="{ 'is-talking': pending }"
        src="/orbi/robo.webp"
        width="440"
        height="638"
        alt=""
        aria-hidden="true"
        draggable="false"
      />
    </div>

    <p v-if="!pending" class="mundo__hint">
      Toque em uma ilha para explorar · ou use as setas do teclado
    </p>
  </div>

  <!-- ================= Balão de fala do robô ================= -->
  <div
    v-if="pending"
    class="fala"
    :class="{ 'fala--grid': simpleMode }"
    role="dialog"
    aria-modal="true"
    :aria-label="'Confirmar viagem a ' + pending.nome"
    :style="{ '--c': pending.corVar }"
  >
    <p class="fala__title">
      <template v-if="pending.disponivel">Vamos para <strong>{{ pending.nome }}</strong>?</template>
      <template v-else><strong>{{ pending.nome }}</strong> está chegando</template>
    </p>
    <p class="fala__area">{{ pending.area }}</p>
    <p class="fala__tag">
      {{ pending.disponivel
        ? pending.tagline
        : 'As missões desta região ainda estão em preparação. Você pode dar uma espiada no que vem por aí.' }}
    </p>
    <div class="fala__actions">
      <button ref="confirmBtn" type="button" class="fala__go" @click="confirmEnter">
        {{ pending.disponivel ? 'Vamos! 🚀' : 'Espiar' }}
      </button>
      <button type="button" class="fala__cancel" @click="cancelEnter">
        {{ pending.disponivel ? 'Agora não' : 'Voltar ao mapa' }}
      </button>
    </div>
  </div>
</template>

<style scoped>
.mundo {
  position: fixed;
  inset: 0;
  overflow: hidden;
  /* O planeta Orbis flutua no espaço, não sob um céu diurno: fundo cósmico
     na família do roxo da marca, com nebulosa no topo e vinheta que assenta
     o planeta no centro do quadro. */
  background:
    radial-gradient(circle at 50% 46%, transparent 38%, rgba(5, 4, 18, 0.62) 100%),
    radial-gradient(120% 75% at 50% 4%, #2a1e5c 0%, transparent 58%),
    radial-gradient(90% 65% at 50% 116%, #07071c 0%, transparent 55%),
    linear-gradient(180deg, #14123a 0%, #191541 48%, #0c0a24 100%);
}

.mundo__sky,
.mundo__stars {
  position: absolute;
  inset: -6%;
  pointer-events: none;
}
/* Nebulosa: nuvens de gás em roxo da marca + um calor de amarelo ao fundo. */
.mundo__sky {
  background:
    radial-gradient(52% 40% at 20% 14%, color-mix(in srgb, var(--orbi-purple) 55%, transparent), transparent 72%),
    radial-gradient(46% 36% at 84% 20%, color-mix(in srgb, #4834a6 60%, transparent), transparent 74%),
    radial-gradient(42% 32% at 66% 82%, color-mix(in srgb, var(--orbi-yellow) 14%, transparent), transparent 72%);
  opacity: 0.6;
  mix-blend-mode: screen;
  transform: translate3d(calc(var(--par-x) * -14px), calc(var(--par-y) * -14px), 0);
}
.mundo__stars {
  /* Campo de estrelas: um tile SVG de pontinhos brancos espalhados (a poeira
     distante) + algumas estrelas maiores por cima, com o brilho amarelo da
     marca em uma delas, para dar profundidade. */
  background-image:
    radial-gradient(2.5px 2.5px at 12% 30%, #fff, transparent),
    radial-gradient(2px 2px at 68% 13%, rgba(255, 255, 255, 0.92), transparent),
    radial-gradient(2px 2px at 25% 84%, rgba(255, 255, 255, 0.9), transparent),
    radial-gradient(1.8px 1.8px at 85% 62%, rgba(255, 255, 255, 0.85), transparent),
    radial-gradient(3px 3px at 78% 84%, color-mix(in srgb, var(--orbi-yellow) 55%, #fff), transparent),
    url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='320' height='320' viewBox='0 0 320 320'%3E%3Ccircle cx='103.6' cy='48.3' r='0.5' fill='%23fff' opacity='0.39'/%3E%3Ccircle cx='171.5' cy='117.0' r='0.5' fill='%23fff' opacity='0.9'/%3E%3Ccircle cx='68.7' cy='27.5' r='1.1' fill='%23fff' opacity='0.39'/%3E%3Ccircle cx='29.0' cy='135.8' r='0.6' fill='%23fff' opacity='0.92'/%3E%3Ccircle cx='201.8' cy='186.6' r='0.5' fill='%23fff' opacity='0.7'/%3E%3Ccircle cx='126.9' cy='312.4' r='0.5' fill='%23fff' opacity='0.68'/%3E%3Ccircle cx='42.6' cy='134.1' r='0.6' fill='%23fff' opacity='0.69'/%3E%3Ccircle cx='179.3' cy='218.2' r='0.6' fill='%23fff' opacity='0.7'/%3E%3Ccircle cx='204.5' cy='119.2' r='0.6' fill='%23fff' opacity='0.69'/%3E%3Ccircle cx='198.1' cy='158.9' r='1.1' fill='%23fff' opacity='0.82'/%3E%3Ccircle cx='149.0' cy='295.5' r='1.0' fill='%23fff' opacity='0.53'/%3E%3Ccircle cx='254.2' cy='223.7' r='0.8' fill='%23fff' opacity='0.4'/%3E%3Ccircle cx='96.1' cy='158.4' r='1.0' fill='%23fff' opacity='0.79'/%3E%3Ccircle cx='92.1' cy='313.7' r='0.6' fill='%23fff' opacity='0.66'/%3E%3Ccircle cx='52.8' cy='109.5' r='1.3' fill='%23fff' opacity='0.6'/%3E%3Ccircle cx='307.8' cy='24.8' r='1.0' fill='%23fff' opacity='0.55'/%3E%3Ccircle cx='112.1' cy='158.9' r='1.3' fill='%23fff' opacity='0.39'/%3E%3Ccircle cx='30.0' cy='86.4' r='0.6' fill='%23fff' opacity='0.39'/%3E%3Ccircle cx='224.5' cy='207.1' r='1.3' fill='%23fff' opacity='0.52'/%3E%3Ccircle cx='123.5' cy='214.0' r='0.5' fill='%23fff' opacity='0.91'/%3E%3Ccircle cx='113.7' cy='195.5' r='1.3' fill='%23fff' opacity='0.39'/%3E%3Ccircle cx='245.8' cy='41.4' r='0.8' fill='%23fff' opacity='0.59'/%3E%3Ccircle cx='293.4' cy='158.9' r='0.7' fill='%23fff' opacity='0.62'/%3E%3Ccircle cx='175.8' cy='282.7' r='1.1' fill='%23fff' opacity='0.87'/%3E%3Ccircle cx='89.1' cy='132.9' r='1.0' fill='%23fff' opacity='0.76'/%3E%3Ccircle cx='121.7' cy='73.8' r='0.6' fill='%23fff' opacity='0.46'/%3E%3C/svg%3E");
  background-repeat: no-repeat, no-repeat, no-repeat, no-repeat, no-repeat, repeat;
  opacity: 0.9;
  transform: translate3d(calc(var(--par-x) * -26px), calc(var(--par-y) * -26px), 0);
}

.mundo__stage {
  position: absolute;
  inset: 0;
  display: grid;
  place-items: center;
  will-change: transform;
  transform: translate3d(calc(var(--par-x) * 10px), calc(var(--par-y) * 10px), 0);
}

.mundo__planet-wrap {
  position: relative;
  width: min(86vmin, 780px);
  aspect-ratio: 889 / 878;
  animation: planet-bob 9s ease-in-out infinite;
}

.mundo__planet {
  width: 100%;
  height: 100%;
  object-fit: contain;
  /* No espaço o planeta é a única fonte de luz: sombra funda + um halo de marca. */
  filter:
    drop-shadow(0 34px 70px rgba(0, 0, 8, 0.55))
    drop-shadow(0 0 60px color-mix(in srgb, var(--orbi-purple) 45%, transparent));
  user-select: none;
}

.mundo__mascote {
  position: absolute;
  right: clamp(12px, 8vw, 140px);
  bottom: clamp(12px, 10vh, 120px);
  width: clamp(80px, 12vw, 150px);
  filter: drop-shadow(0 18px 30px rgba(0, 0, 6, 0.55));
  animation: mascote-bob 5s ease-in-out infinite;
  user-select: none;
  transform-origin: bottom center;
}
.mundo__mascote.is-talking {
  animation: mascote-talk 0.6s ease-in-out infinite;
}

.mundo__hint {
  position: absolute;
  left: 50%;
  bottom: 64px;
  transform: translateX(-50%);
  margin: 0;
  padding: 7px 16px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.09);
  border: 1px solid rgba(255, 255, 255, 0.16);
  color: rgba(255, 255, 255, 0.92);
  font-size: 12.5px;
  font-weight: 600;
  backdrop-filter: blur(8px);
  white-space: nowrap;
}

.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}

/* ---------------- balão de fala ---------------- */
.fala {
  position: fixed;
  z-index: 50;
  right: clamp(96px, 22vw, 300px);
  bottom: clamp(96px, 18vh, 210px);
  width: min(280px, calc(100vw - 32px));
  padding: 16px 18px;
  border-radius: 20px;
  background: var(--card);
  color: var(--card-foreground);
  border: 2px solid var(--c);
  box-shadow: 0 20px 44px rgba(20, 20, 60, 0.28);
  animation: fala-in 0.22s ease-out;
}
.fala::after {
  /* seta apontando para o robô (canto inferior direito) */
  content: '';
  position: absolute;
  right: 26px;
  bottom: -12px;
  width: 22px;
  height: 22px;
  background: var(--card);
  border-right: 2px solid var(--c);
  border-bottom: 2px solid var(--c);
  transform: rotate(45deg);
}
.fala--grid {
  right: 50%;
  bottom: auto;
  top: 50%;
  transform: translate(50%, -50%);
}
.fala--grid::after { display: none; }

.fala__title {
  margin: 0;
  font-family: 'Poppins', sans-serif;
  font-size: 16px;
  font-weight: 700;
}
.fala__title strong { color: var(--c); }
.fala__area {
  margin: 2px 0 0;
  font-size: 10.5px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.6px;
  color: var(--c);
}
.fala__tag {
  margin: 4px 0 0;
  font-size: 13px;
  line-height: 1.4;
  color: var(--muted-foreground);
}
.fala__actions {
  display: flex;
  gap: 8px;
  margin-top: 14px;
}
.fala__go {
  flex: 1;
  border: 0;
  border-radius: 12px;
  padding: 10px 12px;
  font-weight: 800;
  font-size: 14px;
  color: #fff;
  background: var(--c);
  cursor: pointer;
}
.fala__go:focus-visible { outline: 3px solid var(--c); outline-offset: 3px; }
.fala__cancel {
  border: 1px solid var(--border);
  border-radius: 12px;
  padding: 10px 12px;
  font-weight: 700;
  font-size: 13px;
  color: var(--muted-foreground);
  background: transparent;
  cursor: pointer;
}

@keyframes planet-bob {
  0%, 100% { transform: translateY(0) rotate(-0.4deg); }
  50% { transform: translateY(-14px) rotate(0.4deg); }
}
@keyframes mascote-bob {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-10px); }
}
@keyframes mascote-talk {
  0%, 100% { transform: translateY(0) rotate(-3deg); }
  50% { transform: translateY(-6px) rotate(3deg); }
}
@keyframes fala-in {
  from { opacity: 0; transform: translateY(8px) scale(0.96); }
  to { opacity: 1; transform: translateY(0) scale(1); }
}
.fala--grid { animation: none; }

@media (prefers-reduced-motion: reduce) {
  .mundo__planet-wrap,
  .mundo__mascote { animation: none; }
  .mundo__sky,
  .mundo__stars,
  .mundo__stage { transform: none; }
  .fala { animation: none; }
}

/* ---------------- modo simples ---------------- */
.orbis-grid {
  min-height: 100dvh;
  padding: 92px 20px 56px;
  /* mesmo cosmos do mapa, para as duas versões contarem a mesma história */
  background:
    radial-gradient(120% 60% at 50% 0%, #2a1e5c 0%, transparent 60%),
    linear-gradient(180deg, #14123a 0%, #100d2e 60%, #0c0a24 100%);
}

.orbis-grid__title {
  font-size: 26px;
  font-weight: 900;
  color: #fff;
  text-align: center;
  margin: 4px 0;
  text-shadow: 0 3px 14px rgba(20, 20, 60, 0.35);
}
.orbis-grid__title span { color: var(--orbi-yellow); }
.orbis-grid__lead {
  text-align: center;
  color: #fff;
  margin: 0 0 22px;
  font-weight: 700;
  text-shadow: 0 2px 10px rgba(20, 20, 60, 0.3);
}
.orbis-grid__list {
  list-style: none;
  margin: 0 auto;
  padding: 0;
  max-width: 520px;
  display: grid;
  gap: 12px;
}
.orbis-card {
  width: 100%;
  text-align: left;
  display: flex;
  flex-direction: column;
  gap: 3px;
  padding: 16px 18px;
  border-radius: 18px;
  border: 0;
  background: var(--card);
  color: var(--card-foreground);
  box-shadow: 0 10px 24px rgba(20, 20, 60, 0.16);
  cursor: pointer;
}
.orbis-card__nome {
  display: flex;
  align-items: center;
  gap: 9px;
  font-family: 'Poppins', sans-serif;
  font-weight: 800;
  font-size: 17px;
  color: var(--c);
}
/* identidade de cor da região sem a barra lateral de "card genérico" */
.orbis-card__nome::before {
  content: '';
  flex: none;
  width: 10px;
  height: 10px;
  border-radius: 999px;
  background: var(--c);
  box-shadow: 0 0 0 3px color-mix(in srgb, var(--c) 22%, transparent);
}
.orbis-card__area {
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: var(--muted-foreground);
}
.orbis-card__tag {
  font-size: 13.5px;
  line-height: 1.4;
  margin-top: 2px;
}
</style>
