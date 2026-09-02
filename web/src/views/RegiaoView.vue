<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { getRegiao } from '@/data/regioes'
import { useRegioesStore, type ResumoRegiao } from '@/stores/regioes'
import { useAuthStore } from '@/stores/auth'
import { useAmbiente } from '@/composables/useAmbiente'

const route = useRoute()
const router = useRouter()
const regioesStore = useRegioesStore()
const auth = useAuthStore()
const { ligado: somLigado, alternar: alternarSom, armarAutoInicio } = useAmbiente()

const slug = computed(() => String(route.params.slug ?? ''))
const regiao = computed(() => getRegiao(slug.value))
const resumo = ref<ResumoRegiao | null>(null)
const carregado = ref(false)

const nivelLabel: Record<string, string> = {
  iniciante: 'Iniciante', intermediario: 'Intermediário', avancado: 'Avançado',
}

async function carregar() {
  if (!regiao.value) { router.replace('/'); return }
  carregado.value = false
  if (auth.isAuthenticated) auth.carregarMe()
  resumo.value = await regioesStore.carregarResumo(slug.value, true)
  carregado.value = true
}

onMounted(() => { carregar(); armarAutoInicio() })
watch(slug, carregar)

/** Regiões cujo tom é claro o bastante para exigir texto escuro no botão. */
const REGIOES_CLARAS = new Set(['orbicity', 'orbifarm', 'orbiwater', 'orbistation'])
const ctaFg = computed(() => (REGIOES_CLARAS.has(slug.value) ? '#14143a' : '#ffffff'))

const percentual = computed(() => resumo.value?.percentual ?? 0)
const totalMissoes = computed(() => resumo.value?.totalMissoes ?? 0)
const missoesFeitas = computed(() => resumo.value?.missoesConcluidas ?? 0)
const xpDisponivel = computed(() => resumo.value?.xpDisponivel ?? 0)
const xpFeito = computed(() => resumo.value?.xpConquistadoRegiao ?? 0)
const temJornadas = computed(() => (resumo.value?.totalJornadas ?? 0) > 0)

function entrar() {
  if (regiao.value) router.push(regiao.value.destino)
}

function irLogin() {
  router.push({ path: '/login', query: { redirect: route.fullPath } })
}
function sairDaConta() {
  auth.logout()
}
</script>

<template>
  <div v-if="regiao" class="rv" :style="{ '--c': regiao.corVar, '--cta-fg': ctaFg }">
    <div class="rv__glow" aria-hidden="true" />

    <header class="rv__top">
      <RouterLink to="/" class="rv__home" aria-label="Voltar ao mapa de Orbis">
        <img src="/images/logo-orbi.png" alt="Orbi Maker" />
      </RouterLink>
      <RouterLink to="/" class="rv__back">
        <svg viewBox="0 0 20 20" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4 6 10l6 6" /></svg>
        Mapa de Orbis
      </RouterLink>
      <span v-if="auth.isAuthenticated" class="rv__xp">
        <svg viewBox="0 0 24 24" width="13" height="13" fill="currentColor"><path d="M13 2 4.5 13.5H11L10 22l8.5-11.5H12z" /></svg>
        {{ auth.xp }} XP<span class="rv__nivel-txt"> · {{ auth.nivel }}</span>
      </span>
      <button
        type="button"
        class="rv__som"
        :class="{ 'is-on': somLigado }"
        :aria-pressed="somLigado"
        :title="somLigado ? 'Desligar música' : 'Ligar música'"
        @click="alternarSom"
      >
        <svg v-if="somLigado" viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M5 9v6h4l5 4V5L9 9zm11.5 3a4 4 0 0 0-2-3.5v7a4 4 0 0 0 2-3.5zm0-8v2a6 6 0 0 1 0 12v2a8 8 0 0 0 0-16z" /></svg>
        <svg v-else viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M5 9v6h4l5 4V5L9 9zm13.6 3L21 9.6 19.4 8 17 10.4 14.6 8 13 9.6 15.4 12 13 14.4 14.6 16 17 13.6 19.4 16 21 14.4z" /></svg>
      </button>
      <button
        v-if="auth.isAuthenticated"
        type="button"
        class="rv__auth"
        @click="sairDaConta"
      >
        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l5-5-5-5M15 12H3" /></svg>
        <span class="rv__auth-txt">Sair</span>
      </button>
      <button
        v-else
        type="button"
        class="rv__auth"
        @click="irLogin"
      >
        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h3M14 17l5-5-5-5M19 12H7" /></svg>
        <span class="rv__auth-txt">Entrar</span>
      </button>
    </header>

    <section class="rv__hero">
      <div class="rv__intro">
        <h1 class="rv__nome">{{ regiao.nome }}</h1>
        <p class="rv__area">{{ regiao.area }}</p>
        <p class="rv__narrativa">{{ regiao.narrativa }}</p>

        <!-- Medidor da região -->
        <div class="rv__meter" v-if="carregado">
          <div class="rv__meter-row">
            <span class="rv__meter-lead">
              <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M13 2 4.5 13.5H11L10 22l8.5-11.5H12z" /></svg>
              {{ xpDisponivel }} XP em jogo nesta região
            </span>
            <span v-if="auth.isAuthenticated && xpFeito > 0" class="rv__meter-sub">{{ xpFeito }} conquistados</span>
          </div>
          <div v-if="temJornadas" class="rv__meter-row">
            <span class="rv__meter-lead">{{ missoesFeitas }} de {{ totalMissoes }} missões concluídas</span>
            <span class="rv__meter-pct">{{ percentual }}%</span>
          </div>
          <div v-if="temJornadas" class="rv__track"><div class="rv__track-fill" :style="{ transform: `scaleX(${percentual / 100})` }" /></div>
        </div>

        <button v-if="temJornadas" type="button" class="rv__cta" @click="entrar">
          {{ percentual > 0 ? 'Continuar em' : 'Entrar em' }} {{ regiao.nome }}
          <svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h11M10 4l6 6-6 6" /></svg>
        </button>
      </div>

      <div class="rv__art">
        <img :src="regiao.imagem" :alt="`A ilha de ${regiao.nome}`" draggable="false" />
      </div>
    </section>

    <section class="rv__missoes">
      <h2>Desafios que você vai encontrar</h2>

      <p v-if="!carregado" class="rv__status">
        <svg class="rv__spin" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M12 3a9 9 0 1 0 9 9" /></svg>
        Carregando…
      </p>

      <ol v-else-if="temJornadas" class="rv__lista">
        <li v-for="t in resumo!.jornadas" :key="t.hash">
          <RouterLink :to="`/ava/jornadas/${t.hash}/missoes`" class="rv__linha">
            <div class="rv__linha-main">
              <div class="rv__linha-head">
                <span v-if="t.nivel" class="rv__nivel">{{ nivelLabel[t.nivel] || t.nivel }}</span>
                <span class="rv__linha-meta">{{ t.totalMissoes }} missões · {{ t.duracao }}</span>
              </div>
              <p class="rv__linha-titulo">{{ t.titulo }}</p>
            </div>
            <span class="rv__linha-xp">
              <svg viewBox="0 0 24 24" width="11" height="11" fill="currentColor"><path d="M13 2 4.5 13.5H11L10 22l8.5-11.5H12z" /></svg>
              {{ t.xpJornada }} XP
            </span>
            <span class="rv__linha-go" :aria-label="t.progresso > 0 ? 'Continuar' : 'Começar'">
              <svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h11M10 4l6 6-6 6" /></svg>
            </span>
            <span class="rv__linha-progress" :style="{ transform: `scaleX(${t.progresso / 100})` }" aria-hidden="true" />
          </RouterLink>
        </li>
      </ol>

      <div v-else class="rv__breve">
        <p>As missões de <strong>{{ regiao.nome }}</strong> estão sendo construídas.</p>
        <RouterLink to="/" class="rv__breve-link">Explorar outras regiões</RouterLink>
      </div>
    </section>
  </div>
</template>

<style scoped>
.rv {
  --ink: #16163a;
  /* versão legível do tom da região para TEXTO sobre fundo claro (≥ 4.5:1) */
  --c-ink: color-mix(in srgb, var(--c) 50%, #14143a);
  --hair: color-mix(in srgb, var(--c) 16%, #e7e4f2);
  position: relative;
  min-height: 100dvh;
  background: #fbfaff;
  color: var(--ink);
  overflow: hidden;
}
.rv ::selection { background: color-mix(in srgb, var(--c) 28%, transparent); }
.rv :focus-visible { outline: 2px solid var(--c); outline-offset: 3px; border-radius: 4px; }

.rv__glow {
  position: absolute;
  inset: -30% -10% auto -10%;
  height: 70vh;
  pointer-events: none;
  background:
    radial-gradient(60% 70% at 78% 18%, color-mix(in srgb, var(--c) 34%, transparent), transparent 72%),
    radial-gradient(50% 60% at 12% 4%, color-mix(in srgb, var(--c) 14%, transparent), transparent 70%);
}

/* ---- header ---- */
.rv__top {
  position: relative;
  display: flex;
  align-items: center;
  gap: 18px;
  max-width: 1120px;
  margin: 0 auto;
  padding: 20px 28px 0;
}
.rv__home img { height: 32px; width: auto; display: block; }
.rv__back {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  font-size: 13px;
  font-weight: 700;
  color: color-mix(in srgb, var(--ink) 62%, var(--c));
  text-decoration: none;
}
.rv__back:hover { color: var(--c-ink); }
.rv__xp {
  margin-left: auto;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  font-weight: 800;
  white-space: nowrap;
  color: #7a5c00;
  background: var(--orbi-yellow);
  padding: 6px 13px;
  border-radius: 999px;
}
.rv__xp .rv__nivel-txt { opacity: 0.75; }
.rv__som {
  margin-left: auto;
  display: grid;
  place-items: center;
  width: 34px;
  height: 34px;
  border-radius: 50%;
  border: 1px solid var(--hair);
  background: #fff;
  color: color-mix(in srgb, var(--ink) 55%, #fff);
  cursor: pointer;
  transition: color 0.15s ease, border-color 0.15s ease, background 0.15s ease;
}
.rv__xp + .rv__som { margin-left: 10px; }
.rv__som:hover { color: var(--c-ink); border-color: var(--c-ink); }
.rv__som.is-on { color: var(--c-ink); border-color: color-mix(in srgb, var(--c) 40%, #fff); background: color-mix(in srgb, var(--c) 8%, #fff); }

.rv__auth {
  margin-left: 10px;
  display: inline-flex;
  align-items: center;
  gap: 7px;
  font-size: 12.5px;
  font-weight: 700;
  padding: 8px 15px;
  border-radius: 999px;
  border: 1px solid var(--hair);
  background: #fff;
  color: color-mix(in srgb, var(--ink) 60%, var(--c));
  cursor: pointer;
  transition: color 0.15s ease, border-color 0.15s ease, background 0.15s ease, filter 0.15s ease;
}
.rv__auth:hover { color: var(--c-ink); border-color: var(--c-ink); background: color-mix(in srgb, var(--c) 6%, #fff); }

/* ---- hero ---- */
.rv__hero {
  position: relative;
  max-width: 1120px;
  margin: 0 auto;
  padding: clamp(24px, 5vw, 56px) 28px clamp(32px, 5vw, 56px);
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 0.92fr);
  gap: clamp(24px, 5vw, 64px);
  align-items: center;
}
.rv__nome {
  font-family: 'Poppins', sans-serif;
  font-weight: 900;
  font-size: clamp(38px, 7vw, 68px);
  letter-spacing: -0.03em;
  line-height: 0.98;
  margin: 0;
  color: var(--ink);
}
.rv__area {
  font-size: clamp(13px, 1.5vw, 15px);
  font-weight: 700;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  color: var(--c-ink);
  margin: 14px 0 18px;
}
.rv__narrativa {
  font-size: clamp(15px, 1.7vw, 17px);
  line-height: 1.62;
  color: color-mix(in srgb, var(--ink) 74%, #ffffff);
  margin: 0 0 26px;
  max-width: 40ch;
}

.rv__meter { display: flex; flex-direction: column; gap: 8px; margin-bottom: 28px; max-width: 400px; }
.rv__meter-row { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; }
.rv__meter-lead {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  font-size: 13.5px;
  font-weight: 600;
  color: color-mix(in srgb, var(--ink) 78%, #ffffff);
}
.rv__meter-lead svg { color: var(--orbi-yellow); }
.rv__meter-sub { font-size: 12px; color: color-mix(in srgb, var(--ink) 55%, #ffffff); }
.rv__meter-pct {
  font-family: 'Poppins', sans-serif;
  font-weight: 800;
  font-size: 16px;
  color: var(--c-ink);
}
.rv__track {
  height: 6px;
  border-radius: 999px;
  background: color-mix(in srgb, var(--c) 14%, #eeebf7);
  overflow: hidden;
  margin-top: 2px;
}
.rv__track-fill {
  height: 100%;
  width: 100%;
  border-radius: 999px;
  background: var(--c);
  transform-origin: left;
  transition: transform 0.7s cubic-bezier(0.2, 0.7, 0.2, 1);
}

.rv__cta {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  border: 0;
  cursor: pointer;
  font-family: 'Poppins', sans-serif;
  font-weight: 800;
  font-size: 15.5px;
  color: var(--cta-fg, #fff);
  background: var(--c);
  padding: 14px 26px;
  border-radius: 14px;
  box-shadow: 0 16px 34px -14px color-mix(in srgb, var(--c) 78%, transparent);
  transition: transform 0.15s ease, box-shadow 0.15s ease, filter 0.15s ease;
}
.rv__cta:hover { transform: translateY(-2px); filter: saturate(1.08); box-shadow: 0 22px 40px -16px color-mix(in srgb, var(--c) 82%, transparent); }
.rv__cta:active { transform: translateY(0); }

.rv__art { position: relative; display: flex; justify-content: center; }
.rv__art img {
  width: 100%;
  max-width: 460px;
  height: auto;
  filter: drop-shadow(0 40px 55px color-mix(in srgb, var(--c) 30%, rgba(20, 20, 60, 0.28)));
  animation: rv-float 7s ease-in-out infinite;
}

/* ---- missões ---- */
.rv__missoes {
  position: relative;
  max-width: 1120px;
  margin: 0 auto;
  padding: 8px 28px 72px;
}
.rv__missoes h2 {
  font-family: 'Poppins', sans-serif;
  font-size: clamp(17px, 2vw, 21px);
  font-weight: 800;
  letter-spacing: -0.02em;
  color: var(--ink);
  margin: 0 0 8px;
}
.rv__status { display: flex; align-items: center; gap: 9px; font-size: 14px; color: color-mix(in srgb, var(--ink) 55%, #fff); }
.rv__spin { animation: rv-spin 0.8s linear infinite; color: var(--c-ink); }

.rv__lista { list-style: none; margin: 12px 0 0; padding: 0; }
.rv__lista li { border-top: 1px solid var(--hair); }
.rv__lista li:last-child { border-bottom: 1px solid var(--hair); }

.rv__linha {
  position: relative;
  display: flex;
  align-items: center;
  gap: 18px;
  padding: 20px 8px;
  border-radius: 12px;
  text-decoration: none;
  color: inherit;
  transition: background 0.15s ease;
}
.rv__linha:hover { background: color-mix(in srgb, var(--c) 7%, transparent); }
.rv__linha-main { flex: 1; min-width: 0; }
.rv__linha-head { display: flex; align-items: center; gap: 10px; margin-bottom: 5px; }
.rv__nivel {
  font-size: 10px;
  font-weight: 800;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--c-ink);
  background: color-mix(in srgb, var(--c) 12%, #fff);
  padding: 3px 9px;
  border-radius: 999px;
}
.rv__linha-meta { font-size: 12px; color: color-mix(in srgb, var(--ink) 52%, #fff); }
.rv__linha-titulo {
  font-family: 'Poppins', sans-serif;
  font-weight: 600;
  font-size: clamp(16px, 2vw, 18px);
  letter-spacing: -0.01em;
  margin: 0;
  color: var(--ink);
}
.rv__linha-xp {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  font-size: 12px;
  font-weight: 800;
  color: #7a5c00;
  background: color-mix(in srgb, var(--orbi-yellow) 26%, #fff);
  padding: 4px 10px;
  border-radius: 999px;
  white-space: nowrap;
}
.rv__linha-xp svg { color: #b26b00; }
.rv__linha-go {
  display: grid;
  place-items: center;
  width: 38px;
  height: 38px;
  border-radius: 50%;
  color: var(--c-ink);
  background: color-mix(in srgb, var(--c) 12%, #fff);
  transition: background 0.15s ease, transform 0.15s ease;
  flex-shrink: 0;
}
.rv__linha:hover .rv__linha-go { background: var(--c-ink); color: #fff; transform: translateX(2px); }
.rv__linha-progress {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  height: 2px;
  background: var(--c);
  transform-origin: left;
  transition: transform 0.7s cubic-bezier(0.2, 0.7, 0.2, 1);
}

.rv__breve {
  margin-top: 14px;
  padding: 26px 0;
  font-size: 15px;
  color: color-mix(in srgb, var(--ink) 62%, #fff);
}
.rv__breve strong { color: var(--ink); }
.rv__breve-link {
  display: inline-block;
  margin-top: 8px;
  font-weight: 700;
  font-size: 13.5px;
  color: var(--c-ink);
  text-decoration: none;
}
.rv__breve-link:hover { text-decoration: underline; text-underline-offset: 3px; }

/* ---- entrada ---- */
.rv__intro > * { animation: rv-up 0.6s cubic-bezier(0.2, 0.7, 0.2, 1) both; }
.rv__intro > :nth-child(2) { animation-delay: 0.05s; }
.rv__intro > :nth-child(3) { animation-delay: 0.1s; }
.rv__intro > :nth-child(4) { animation-delay: 0.16s; }
.rv__intro > :nth-child(5) { animation-delay: 0.22s; }
.rv__art { animation: rv-in 0.8s cubic-bezier(0.2, 0.75, 0.15, 1) both; }

@keyframes rv-up { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
@keyframes rv-in { from { opacity: 0; transform: translateY(26px) scale(0.96); } to { opacity: 1; transform: none; } }
@keyframes rv-float { 0%, 100% { transform: translateY(0) rotate(-0.4deg); } 50% { transform: translateY(-14px) rotate(0.5deg); } }
@keyframes rv-spin { to { transform: rotate(360deg); } }

@media (max-width: 820px) {
  .rv__hero { grid-template-columns: 1fr; gap: 20px; }
  .rv__art { order: -1; }
  .rv__art img { max-width: 320px; }
  .rv__narrativa { max-width: none; }
}
@media (max-width: 460px) {
  .rv__top { gap: 12px; padding-top: 16px; }
  .rv__back { font-size: 0; gap: 0; }
  .rv__back svg { width: 17px; height: 17px; }
  .rv__xp .rv__nivel-txt { display: none; }
  .rv__nome { font-size: 44px; }
  .rv__auth { margin-left: 8px; padding: 8px; gap: 0; }
  .rv__auth-txt { display: none; }
}
@media (prefers-reduced-motion: reduce) {
  .rv__art img, .rv__intro > *, .rv__art, .rv__track-fill, .rv__linha-progress, .rv__cta { animation: none; transition: none; }
}
</style>
