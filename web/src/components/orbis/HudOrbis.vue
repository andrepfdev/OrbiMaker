<script setup lang="ts">
import { ref, onBeforeUnmount } from 'vue'
import { RouterLink } from 'vue-router'
import { useAccessibility } from '@/composables/useAccessibility'

const { textLevel, highContrast, increaseTextSize, decreaseTextSize, resetTextSize, toggleHighContrast } =
  useAccessibility()

const configAberto = ref(false)
const somLigado = ref(false)
const reduzirAnim = ref(document.documentElement.classList.contains('reduzir-animacoes'))

let audio: HTMLAudioElement | null = null

function toggleSom() {
  somLigado.value = !somLigado.value
  if (somLigado.value) {
    if (!audio) {
      audio = new Audio('/orbi/ambiente.mp3')
      audio.loop = true
      audio.volume = 0.35
    }
    audio.play().catch(() => {
      // Sem arquivo de trilha ou bloqueado pelo autoplay — mantém o estado desligado
      somLigado.value = false
    })
  } else {
    audio?.pause()
  }
}

function toggleReduzirAnim() {
  reduzirAnim.value = !reduzirAnim.value
  document.documentElement.classList.toggle('reduzir-animacoes', reduzirAnim.value)
}

onBeforeUnmount(() => {
  audio?.pause()
  audio = null
})
</script>

<template>
  <div class="hud">
    <RouterLink to="/" class="hud__logo" aria-label="Orbi Maker — início">
      <img src="/orbi/logo_orbi_maker.png" alt="Orbi Maker" />
    </RouterLink>

    <div class="hud__actions">
      <RouterLink to="/portal" class="hud__btn hud__btn--text">Sobre</RouterLink>
      <RouterLink to="/login" class="hud__btn hud__btn--text">Entrar</RouterLink>

      <button
        type="button"
        class="hud__btn"
        :aria-pressed="somLigado"
        :title="somLigado ? 'Desligar som ambiente' : 'Ligar som ambiente'"
        @click="toggleSom"
      >
        <i :class="somLigado ? 'pi pi-volume-up' : 'pi pi-volume-off'" />
      </button>

      <button
        type="button"
        class="hud__btn"
        :aria-expanded="configAberto"
        aria-haspopup="dialog"
        title="Acessibilidade e preferências"
        @click="configAberto = !configAberto"
      >
        <i class="pi pi-cog" />
      </button>
    </div>

    <div v-if="configAberto" class="hud__panel" role="dialog" aria-label="Preferências">
      <p class="hud__panel-title">Tamanho do texto</p>
      <div class="hud__row">
        <button type="button" class="hud__pill" :disabled="textLevel <= -3" @click="decreaseTextSize">A−</button>
        <button type="button" class="hud__pill" @click="resetTextSize">A</button>
        <button type="button" class="hud__pill" :disabled="textLevel >= 3" @click="increaseTextSize">A+</button>
      </div>

      <label class="hud__check">
        <input type="checkbox" :checked="highContrast" @change="toggleHighContrast" />
        Alto contraste
      </label>
      <label class="hud__check">
        <input type="checkbox" :checked="reduzirAnim" @change="toggleReduzirAnim" />
        Reduzir animações
      </label>
    </div>
  </div>
</template>

<style scoped>
.hud {
  position: fixed;
  inset: 0;
  pointer-events: none;
  z-index: 40;
}
.hud > * { pointer-events: auto; }

.hud__logo {
  position: absolute;
  top: 18px;
  left: 20px;
}
.hud__logo img {
  height: 40px;
  width: auto;
  filter: drop-shadow(0 4px 10px rgba(20, 20, 60, 0.25));
}

@media (max-width: 640px) {
  .hud__logo { top: 14px; left: 14px; }
  .hud__logo img { height: 30px; }
  .hud__actions { top: 12px; right: 12px; gap: 6px; }
  .hud__btn { min-width: 34px; height: 34px; padding: 0 9px; font-size: 12px; }
}

.hud__actions {
  position: absolute;
  right: 18px;
  top: 18px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.hud__btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-width: 38px;
  height: 38px;
  padding: 0 12px;
  border-radius: 999px;
  border: 0;
  background: rgba(20, 20, 60, 0.4);
  color: #fff;
  font-weight: 700;
  font-size: 13px;
  text-decoration: none;
  cursor: pointer;
  backdrop-filter: blur(6px);
  transition: background 0.15s ease;
}
.hud__btn:hover { background: rgba(20, 20, 60, 0.6); }
.hud__btn:focus-visible { outline: 3px solid var(--orbi-yellow); outline-offset: 2px; }

.hud__panel {
  position: absolute;
  right: 18px;
  top: 66px;
  width: 240px;
  padding: 14px 16px;
  border-radius: 16px;
  background: var(--card);
  color: var(--card-foreground);
  box-shadow: 0 16px 40px rgba(20, 20, 60, 0.3);
  border: 1px solid var(--border);
}
.hud__panel-title {
  margin: 0 0 8px;
  font-weight: 800;
  font-size: 13px;
}
.hud__row {
  display: flex;
  gap: 6px;
  margin-bottom: 12px;
}
.hud__pill {
  flex: 1;
  height: 34px;
  border-radius: 10px;
  border: 1px solid var(--border);
  background: var(--muted);
  color: var(--card-foreground);
  font-weight: 800;
  cursor: pointer;
}
.hud__pill:disabled { opacity: 0.4; cursor: not-allowed; }
.hud__check {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  font-weight: 600;
  margin-top: 6px;
  cursor: pointer;
}
</style>
