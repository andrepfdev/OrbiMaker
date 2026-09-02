<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { avatares } from '@/data/avatares'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const escolhido = ref<string | null>(null)
const salvando = ref(false)
const erro = ref('')

/** Tom de fundo suave por personagem, para as 4 opções não se confundirem. */
const tints: Record<string, string> = {
  menina_acenando: '#f2edfc',
  menino_arduino: '#e7f4f2',
  professor_bracos_cruzados: '#fbf2e2',
  professora_tablet: '#fbecf2',
}

onMounted(async () => {
  // Garante que o preset mais recente está no store (refresh direto nesta rota)
  if (!auth.user) await auth.carregarMe()
  if (auth.user?.avatarPreset) {
    router.replace((route.query.redirect as string) || '/ava')
  }
})

function selecionar(id: string) {
  escolhido.value = id
  erro.value = ''
}

/** Setas ←/→ movem a seleção pela lista. */
function navegar(e: KeyboardEvent) {
  if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return
  e.preventDefault()
  const i = avatares.findIndex((a) => a.id === escolhido.value)
  const base = i === -1 ? 0 : i
  const next = e.key === 'ArrowRight'
    ? (base + 1) % avatares.length
    : (base - 1 + avatares.length) % avatares.length
  escolhido.value = avatares[next]!.id
}

async function confirmar() {
  if (!escolhido.value || salvando.value) return
  salvando.value = true
  erro.value = ''
  try {
    await api.put('/me', { avatar_preset: escolhido.value })
    auth.setAvatarPreset(escolhido.value)
    router.replace((route.query.redirect as string) || '/ava')
  } catch {
    erro.value = 'Não foi possível salvar agora. Tente de novo.'
  } finally {
    salvando.value = false
  }
}

function sair() {
  auth.logout()
  router.replace('/login')
}
</script>

<template>
  <div class="bv">
    <div class="bv__glow" aria-hidden="true" />

    <header class="bv__top">
      <img src="/images/logo-orbi.png" alt="Orbi Maker" class="bv__logo" />
      <button type="button" class="bv__sair" @click="sair">Sair da conta</button>
    </header>

    <main class="bv__main">
      <div class="bv__intro">
        <p class="bv__eyebrow">Vamos começar</p>
        <h1 class="bv__titulo">Escolha quem vai te representar</h1>
        <p class="bv__narrativa">
          Sem pressa — dá pra trocar quando quiser no seu perfil. Seu personagem
          aparece nas suas jornadas e no seu certificado.
        </p>
      </div>

      <div
        class="bv__grid"
        role="radiogroup"
        aria-label="Personagens disponíveis"
        @keydown="navegar"
      >
        <button
          v-for="(a, i) in avatares"
          :key="a.id"
          type="button"
          role="radio"
          :aria-checked="escolhido === a.id"
          :tabindex="escolhido === a.id || (!escolhido && i === 0) ? 0 : -1"
          class="bv__card"
          :class="{ 'is-sel': escolhido === a.id, 'is-dim': escolhido && escolhido !== a.id }"
          :style="{ background: tints[a.id] }"
          @click="selecionar(a.id)"
        >
          <span class="bv__radio" aria-hidden="true">
            <svg viewBox="0 0 20 20" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"><path d="m4 10 4 4 8-9" /></svg>
          </span>
          <span class="bv__art-wrap">
            <img
              :src="a.body"
              :alt="a.label"
              draggable="false"
              class="bv__art"
              :style="{ animationDelay: `${i * 0.4}s` }"
            />
          </span>
          <span class="bv__label">{{ a.label }}</span>
          <span class="bv__vibe">{{ a.vibe }}</span>
        </button>
      </div>

      <p v-if="erro" class="bv__erro" role="alert">{{ erro }}</p>

      <button type="button" class="bv__cta" :disabled="!escolhido || salvando" @click="confirmar">
        {{ salvando ? 'Salvando…' : 'Começar minha jornada' }}
        <svg v-if="!salvando" viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h11M10 4l6 6-6 6" /></svg>
      </button>
    </main>
  </div>
</template>

<style scoped>
.bv {
  --c: #6a42c2;
  --ink: #16163a;
  --hair: color-mix(in srgb, var(--c) 16%, #e7e4f2);
  position: relative;
  min-height: 100dvh;
  background: #fbfaff;
  color: var(--ink);
  overflow: hidden;
  display: flex;
  flex-direction: column;
}
.bv :focus-visible { outline: 2px solid var(--c); outline-offset: 3px; border-radius: 6px; }

.bv__glow {
  position: absolute;
  inset: -32% -10% auto -10%;
  height: 72vh;
  pointer-events: none;
  background:
    radial-gradient(58% 68% at 74% 16%, color-mix(in srgb, var(--c) 30%, transparent), transparent 72%),
    radial-gradient(52% 60% at 14% 2%, color-mix(in srgb, var(--c) 13%, transparent), transparent 70%);
}

/* ---- header ---- */
.bv__top {
  position: relative;
  display: flex;
  align-items: center;
  justify-content: space-between;
  max-width: 1120px;
  width: 100%;
  margin: 0 auto;
  padding: 22px 28px 0;
}
.bv__logo { height: 32px; width: auto; display: block; }
.bv__sair {
  border: 1px solid var(--hair);
  background: #fff;
  color: color-mix(in srgb, var(--ink) 58%, #fff);
  font-size: 12.5px;
  font-weight: 700;
  padding: 7px 15px;
  border-radius: 999px;
  cursor: pointer;
  transition: color 0.15s ease, border-color 0.15s ease;
}
.bv__sair:hover { color: var(--ink); border-color: color-mix(in srgb, var(--c) 40%, #fff); }

/* ---- main ---- */
.bv__main {
  position: relative;
  flex: 1;
  max-width: 1120px;
  width: 100%;
  margin: 0 auto;
  padding: clamp(28px, 5vw, 56px) 28px clamp(36px, 5vw, 64px);
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
}

.bv__intro { max-width: 620px; }
.bv__eyebrow {
  font-size: 12px;
  font-weight: 800;
  letter-spacing: 0.16em;
  text-transform: uppercase;
  color: color-mix(in srgb, var(--c) 55%, #14143a);
  margin: 0 0 12px;
}
.bv__titulo {
  font-family: 'Poppins', sans-serif;
  font-weight: 900;
  font-size: clamp(30px, 5vw, 52px);
  letter-spacing: -0.03em;
  line-height: 1.02;
  margin: 0;
  color: var(--ink);
  text-wrap: balance;
}
.bv__narrativa {
  font-size: clamp(14.5px, 1.7vw, 16.5px);
  line-height: 1.6;
  color: color-mix(in srgb, var(--ink) 72%, #fff);
  margin: 16px auto 0;
  max-width: 46ch;
  text-wrap: pretty;
}

/* ---- grid de personagens ---- */
.bv__grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: clamp(14px, 2.4vw, 28px);
  width: 100%;
  margin: clamp(32px, 5vw, 52px) 0 clamp(24px, 4vw, 40px);
}
.bv__card {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
  padding: 16px 14px 18px;
  border: 1.5px solid color-mix(in srgb, var(--ink) 12%, #e7e4f2);
  border-radius: 20px;
  background: #fff; /* sobrescrito inline por tints[a.id] */
  cursor: pointer;
  transition: box-shadow 0.18s ease, transform 0.18s ease, border-color 0.18s ease, opacity 0.18s ease, filter 0.18s ease;
}
.bv__card:hover { border-color: color-mix(in srgb, var(--c) 55%, #fff); transform: translateY(-3px); }
.bv__card.is-sel {
  border-color: var(--c);
  box-shadow: 0 0 0 3px var(--c), 0 20px 38px -18px color-mix(in srgb, var(--c) 70%, transparent);
  transform: translateY(-4px);
}
.bv__card.is-dim { opacity: 0.6; filter: grayscale(0.28); }
.bv__card.is-dim:hover { opacity: 0.9; filter: none; }

/* indicador de "escolhível": anel vazio no repouso, preenche ao selecionar */
.bv__radio {
  position: absolute;
  top: 12px;
  left: 12px;
  display: grid;
  place-items: center;
  width: 22px;
  height: 22px;
  border-radius: 50%;
  border: 2px solid color-mix(in srgb, var(--ink) 22%, #fff);
  background: rgba(255, 255, 255, 0.7);
  color: transparent;
  transition: background 0.16s ease, border-color 0.16s ease, color 0.16s ease;
}
.bv__card:hover .bv__radio { border-color: color-mix(in srgb, var(--c) 55%, #fff); }
.bv__card.is-sel .bv__radio { background: var(--c); border-color: var(--c); color: #fff; }

.bv__art-wrap {
  width: 100%;
  aspect-ratio: 3 / 4;
  display: flex;
  align-items: flex-end;
  justify-content: center;
}
.bv__art {
  max-width: 100%;
  max-height: 100%;
  width: auto;
  object-fit: contain;
  filter: drop-shadow(0 22px 30px rgba(20, 20, 60, 0.16));
  animation: bv-float 7s ease-in-out infinite;
}
.bv__label {
  font-family: 'Poppins', sans-serif;
  font-weight: 700;
  font-size: 15px;
  letter-spacing: -0.01em;
  color: var(--ink);
  margin-top: 8px;
}
.bv__vibe {
  font-size: 12px;
  color: color-mix(in srgb, var(--ink) 62%, #fff);
}

/* ---- cta ---- */
.bv__erro {
  font-size: 13.5px;
  font-weight: 600;
  color: #b42318;
  margin: 0 0 14px;
}
.bv__cta {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  border: 0;
  cursor: pointer;
  font-family: 'Poppins', sans-serif;
  font-weight: 800;
  font-size: 15.5px;
  color: #fff;
  background: var(--c);
  padding: 15px 30px;
  border-radius: 14px;
  box-shadow: 0 16px 34px -14px color-mix(in srgb, var(--c) 78%, transparent);
  transition: transform 0.15s ease, box-shadow 0.15s ease, filter 0.15s ease, opacity 0.15s ease;
}
.bv__cta:hover:not(:disabled) { transform: translateY(-2px); filter: saturate(1.08); }
.bv__cta:active:not(:disabled) { transform: translateY(0); }
/* opacity fica "presa" pela animação de entrada (fill both); usa cor p/ o disabled */
.bv__cta:disabled { background: #c7bfe0; color: #f4f1fb; cursor: not-allowed; box-shadow: none; }

/* ---- entrada ---- */
.bv__intro > *, .bv__grid, .bv__cta { animation: bv-up 0.55s cubic-bezier(0.2, 0.7, 0.2, 1) both; }
.bv__intro > :nth-child(2) { animation-delay: 0.05s; }
.bv__intro > :nth-child(3) { animation-delay: 0.1s; }
.bv__grid { animation-delay: 0.16s; }
.bv__cta { animation-delay: 0.24s; }

@keyframes bv-up { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
@keyframes bv-float { 0%, 100% { transform: translateY(0) rotate(-0.4deg); } 50% { transform: translateY(-10px) rotate(0.5deg); } }

@media (max-width: 900px) {
  .bv__grid { grid-template-columns: repeat(2, 1fr); max-width: 560px; margin-inline: auto; }
  .bv__art-wrap { aspect-ratio: 5 / 6; }
}
@media (max-width: 520px) {
  .bv__grid { gap: 12px; }
  .bv__card { padding: 12px 10px 14px; border-radius: 16px; }
  .bv__cta { width: 100%; justify-content: center; }
}
@media (max-width: 360px) {
  .bv__grid { grid-template-columns: 1fr; max-width: 260px; }
}
@media (prefers-reduced-motion: reduce) {
  .bv__intro > *, .bv__grid, .bv__cta, .bv__art { animation: none; }
  .bv__card, .bv__radio, .bv__cta { transition: none; }
}
</style>
