<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import MundoOrbis from '@/components/orbis/MundoOrbis.vue'
import HudOrbis from '@/components/orbis/HudOrbis.vue'
import type { Regiao } from '@/data/regioes'

const router = useRouter()
const flying = ref<Regiao | null>(null)

const prefersReduced =
  typeof window !== 'undefined' &&
  (window.matchMedia('(prefers-reduced-motion: reduce)').matches ||
    document.documentElement.classList.contains('reduzir-animacoes'))

function onEnter(regiao: Regiao) {
  const alvo = `/regiao/${regiao.slug}`
  if (prefersReduced) {
    router.push(alvo)
    return
  }
  flying.value = regiao
  window.setTimeout(() => router.push(alvo), 720)
}
</script>

<template>
  <div class="mundo-view">
    <MundoOrbis @enter="onEnter" />
    <HudOrbis />

    <Transition name="fly">
      <div
        v-if="flying"
        class="flythrough"
        :style="{ '--c': flying.corVar }"
        aria-hidden="true"
      >
        <p class="flythrough__label">Entrando em {{ flying.nome }}…</p>
      </div>
    </Transition>
  </div>
</template>

<style scoped>
.mundo-view {
  position: fixed;
  inset: 0;
  overflow: hidden;
}

.flythrough {
  position: fixed;
  inset: 0;
  z-index: 60;
  display: grid;
  place-items: center;
  background: radial-gradient(circle at 50% 50%, var(--c) 0%, color-mix(in srgb, var(--c) 60%, #10102e) 45%, #10102e 100%);
  animation: fly-zoom 0.72s cubic-bezier(0.5, 0, 0.75, 0) forwards;
}

.flythrough__label {
  font-family: 'Poppins', sans-serif;
  font-weight: 800;
  font-size: clamp(18px, 4vw, 30px);
  color: #fff;
  text-shadow: 0 4px 18px rgba(0, 0, 0, 0.35);
  opacity: 0;
  animation: fly-label 0.72s ease-out 0.12s forwards;
}

@keyframes fly-zoom {
  from { clip-path: circle(0% at 50% 50%); }
  to { clip-path: circle(150% at 50% 50%); }
}
@keyframes fly-label {
  from { opacity: 0; transform: scale(0.9); }
  to { opacity: 1; transform: scale(1); }
}

.fly-leave-active { transition: opacity 0.2s ease; }
.fly-leave-to { opacity: 0; }

@media (prefers-reduced-motion: reduce) {
  .flythrough { animation: none; }
}
</style>
