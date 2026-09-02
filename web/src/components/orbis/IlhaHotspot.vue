<script setup lang="ts">
import { computed } from 'vue'
import type { Regiao } from '@/data/regioes'

const props = defineProps<{
  regiao: Regiao
  index: number
  active?: boolean
}>()

const emit = defineEmits<{ (e: 'select', regiao: Regiao): void }>()

const style = computed(() => ({
  left: `${props.regiao.pos.x}%`,
  top: `${props.regiao.pos.y}%`,
  '--c': props.regiao.corVar,
}))
</script>

<template>
  <button
    class="ilha-hotspot"
    :class="{ 'is-active': active, 'is-soon': !regiao.disponivel }"
    :style="style"
    type="button"
    :aria-label="regiao.disponivel
      ? `Entrar em ${regiao.nome} — ${regiao.area}`
      : `${regiao.nome} — ${regiao.area} · em breve`"
    @click="emit('select', regiao)"
  >
    <span class="ilha-hotspot__pulse" aria-hidden="true" />
    <span class="ilha-hotspot__dot" aria-hidden="true" />
    <span v-if="!regiao.disponivel" class="ilha-hotspot__soon" aria-hidden="true">Em breve</span>
    <span class="ilha-hotspot__label">
      <span class="ilha-hotspot__nome">{{ regiao.nome }}</span>
      <span class="ilha-hotspot__area">{{ regiao.area }}</span>
      <span class="ilha-hotspot__tag">{{ regiao.disponivel ? regiao.tagline : 'Missões desta região chegam em breve.' }}</span>
    </span>
  </button>
</template>

<style scoped>
.ilha-hotspot {
  position: absolute;
  transform: translate(-50%, -50%);
  width: clamp(64px, 12%, 128px);
  aspect-ratio: 1;
  border: 0;
  background: transparent;
  padding: 0;
  cursor: pointer;
  border-radius: 999px;
  color: var(--c);
  -webkit-tap-highlight-color: transparent;
}

.ilha-hotspot__dot {
  position: absolute;
  inset: 34%;
  border-radius: 999px;
  background: color-mix(in srgb, var(--c) 85%, white);
  box-shadow:
    0 0 0 3px color-mix(in srgb, var(--c) 40%, transparent),
    0 6px 18px color-mix(in srgb, var(--c) 55%, transparent);
  opacity: 0;
  transform: scale(0.6);
  transition: opacity 0.25s ease, transform 0.25s ease;
}

.ilha-hotspot__pulse {
  position: absolute;
  inset: 20%;
  border-radius: 999px;
  border: 2px solid var(--c);
  opacity: 0;
  transition: opacity 0.25s ease;
}

/* Repouso: regiões abertas já mostram um farol discreto — é o único sinal de
   que a ilha é clicável e destaca onde dá pra ir agora. Núcleo branco para
   ler sobre qualquer ilha (inclusive as douradas). */
.ilha-hotspot:not(.is-soon) .ilha-hotspot__dot {
  opacity: 1;
  transform: scale(0.7);
  background: #fff;
  box-shadow:
    0 0 0 3px color-mix(in srgb, var(--c) 70%, transparent),
    0 6px 18px rgba(0, 0, 0, 0.35);
}
.ilha-hotspot:not(.is-soon) .ilha-hotspot__pulse {
  opacity: 0.55;
  border-color: #fff;
  animation: ilha-ping 2.6s ease-out infinite;
}

.ilha-hotspot:hover .ilha-hotspot__dot,
.ilha-hotspot:focus-visible .ilha-hotspot__dot,
.ilha-hotspot.is-active .ilha-hotspot__dot {
  opacity: 1;
  transform: scale(1);
}

.ilha-hotspot:hover .ilha-hotspot__pulse,
.ilha-hotspot:focus-visible .ilha-hotspot__pulse {
  opacity: 1;
  animation: ilha-ping 1.4s ease-out infinite;
}

.ilha-hotspot:focus-visible {
  outline: 3px solid #fff;
  outline-offset: 3px;
  box-shadow: 0 0 0 6px color-mix(in srgb, var(--c) 70%, transparent);
}

/* Regiões ainda sem jornada: marcador permanente para não prometer viagem vazia */
.ilha-hotspot.is-soon {
  cursor: default;
}
.ilha-hotspot.is-soon .ilha-hotspot__dot {
  opacity: 0.5;
  transform: scale(0.7);
  background: color-mix(in srgb, var(--c) 30%, #9aa4b2);
  box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.35);
}
.ilha-hotspot.is-soon:hover .ilha-hotspot__pulse,
.ilha-hotspot.is-soon:focus-visible .ilha-hotspot__pulse {
  animation: none;
  opacity: 0.4;
}
.ilha-hotspot__soon {
  position: absolute;
  left: 50%;
  top: calc(50% + clamp(22px, 4vmin, 40px));
  transform: translateX(-50%);
  padding: 3px 9px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.12);
  border: 1px solid rgba(255, 255, 255, 0.2);
  color: rgba(255, 255, 255, 0.9);
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 0.3px;
  white-space: nowrap;
  backdrop-filter: blur(6px);
  pointer-events: none;
}

.ilha-hotspot__label {
  position: absolute;
  left: 50%;
  bottom: calc(100% + 6px);
  transform: translate(-50%, 6px);
  width: max-content;
  max-width: 220px;
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 10px 14px;
  border-radius: 14px;
  background: var(--card);
  color: var(--card-foreground);
  box-shadow: 0 12px 30px rgba(20, 20, 60, 0.22);
  border: 2px solid var(--c);
  opacity: 0;
  pointer-events: none;
  transition: opacity 0.2s ease, transform 0.2s ease;
  text-align: left;
}

.ilha-hotspot:hover .ilha-hotspot__label,
.ilha-hotspot:focus-visible .ilha-hotspot__label {
  opacity: 1;
  transform: translate(-50%, 0);
}

.ilha-hotspot__nome {
  font-family: 'Poppins', sans-serif;
  font-weight: 800;
  font-size: 15px;
  color: var(--c);
  line-height: 1.1;
}

.ilha-hotspot__area {
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: var(--muted-foreground);
}

.ilha-hotspot__tag {
  font-size: 12.5px;
  line-height: 1.35;
  color: var(--card-foreground);
  margin-top: 2px;
}

@keyframes ilha-ping {
  from { transform: scale(0.7); opacity: 0.9; }
  to { transform: scale(1.6); opacity: 0; }
}

@media (prefers-reduced-motion: reduce) {
  .ilha-hotspot__pulse { animation: none !important; }
  .ilha-hotspot__dot,
  .ilha-hotspot__label { transition: none; }
}
</style>
