<script setup lang="ts">
import { RouterLink } from 'vue-router'

withDefaults(defineProps<{ maxWidth?: number; frase?: string }>(), {
  maxWidth: 420,
  frase: '',
})
</script>

<template>
  <div class="min-h-screen flex flex-col lg:flex-row bg-[#F8F9F9]">
    <!-- ── Painel cósmico: a porta da frente do planeta ── -->
    <div
      class="auth-ceu relative shrink-0 overflow-hidden text-white
             lg:w-[42%] lg:max-w-[600px] lg:h-screen lg:sticky lg:top-0 lg:self-start"
    >
      <div class="auth-ceu__estrelas" aria-hidden="true" />
      <img
        src="/orbi/planeta_orbis.webp"
        alt=""
        aria-hidden="true"
        width="340"
        height="336"
        class="auth-planeta absolute select-none pointer-events-none"
      />
      <div
        class="relative flex flex-col justify-center gap-4
               h-[60px] sm:h-[190px] lg:h-full lg:justify-start lg:pt-16
               px-6 sm:px-8 lg:px-12
               max-w-[1100px] lg:max-w-none mx-auto"
      >
        <RouterLink
          to="/"
          class="inline-flex items-center gap-2 no-underline w-fit"
          aria-label="Voltar à página inicial"
        >
          <img src="/images/logo-orbi-white.png" alt="Orbi Maker" class="h-8" />
        </RouterLink>
        <p
          v-if="frase"
          class="hidden sm:block font-display font-black text-white tracking-[-0.02em] leading-[1.05]
                 text-[clamp(22px,3vw,30px)] lg:text-[clamp(30px,3.4vw,46px)] lg:max-w-[11ch]"
        >
          {{ frase }}
        </p>
      </div>
    </div>

    <!-- ── Coluna do formulário: o mundo lit ── -->
    <div class="flex-1 flex flex-col">
      <main class="flex-1 flex items-start lg:items-center justify-center px-4 py-10 lg:py-14">
        <div class="w-full" :style="{ maxWidth: maxWidth + 'px' }">
          <slot />
          <div v-if="$slots.rodape">
            <slot name="rodape" />
          </div>
        </div>
      </main>

      <footer class="text-center text-xs text-[#9199A1] py-5 border-t border-[#E3E6E8]">
        © {{ new Date().getFullYear() }} Orbi Maker · OrbiHub Sistemas
      </footer>
    </div>
  </div>
</template>

<style scoped>
/* Terreno cósmico — mesma receita do MundoOrbis. */
.auth-ceu {
  background:
    radial-gradient(120% 90% at 50% 0%, #2a1e5c 0%, transparent 60%),
    radial-gradient(80% 55% at 78% 92%, color-mix(in srgb, #ffc107 12%, transparent), transparent 72%),
    linear-gradient(180deg, #14123a 0%, #191541 52%, #0c0a24 100%);
}
@media (min-width: 1024px) {
  .auth-ceu {
    background:
      radial-gradient(85% 55% at 22% 6%, #2a1e5c 0%, transparent 62%),
      radial-gradient(70% 48% at 58% 96%, color-mix(in srgb, #ffc107 14%, transparent), transparent 74%),
      linear-gradient(158deg, #14123a 0%, #191541 55%, #0c0a24 100%);
  }
}

.auth-ceu__estrelas {
  position: absolute;
  inset: 0;
  pointer-events: none;
  background-repeat: no-repeat;
  background-image:
    radial-gradient(2px 2px at 12% 34%, #fff, transparent),
    radial-gradient(1.6px 1.6px at 68% 18%, rgba(255, 255, 255, 0.9), transparent),
    radial-gradient(1.6px 1.6px at 26% 78%, rgba(255, 255, 255, 0.85), transparent),
    radial-gradient(1.4px 1.4px at 84% 60%, rgba(255, 255, 255, 0.8), transparent),
    radial-gradient(2.6px 2.6px at 78% 82%, color-mix(in srgb, #ffc107 55%, #fff), transparent),
    radial-gradient(1.4px 1.4px at 44% 12%, rgba(255, 255, 255, 0.7), transparent),
    radial-gradient(1.4px 1.4px at 90% 30%, rgba(255, 255, 255, 0.7), transparent),
    radial-gradient(1.2px 1.2px at 8% 62%, rgba(255, 255, 255, 0.6), transparent);
}

/* Planeta: canto direito semi-cortado no mobile/tablet; centralizado embaixo no split. */
.auth-planeta {
  right: -2rem;
  bottom: -3.5rem;
  width: 11rem;
  opacity: 0.95;
  animation: auth-float 9s ease-in-out infinite;
}
@media (min-width: 640px) {
  .auth-planeta {
    right: 1.5rem;
    bottom: -3rem;
    width: 12rem;
  }
}
@media (min-width: 1024px) {
  .auth-planeta {
    right: auto;
    left: 50%;
    bottom: 10%;
    width: min(72%, 340px);
    transform: translateX(-50%);
  }
}
@keyframes auth-float {
  0%,
  100% {
    translate: 0 0;
  }
  50% {
    translate: 0 -8px;
  }
}
</style>
