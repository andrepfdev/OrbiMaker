<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { useCookieConsent } from '@/composables/useCookieConsent'

const { consentGiven, acceptConsent } = useCookieConsent()
</script>

<template>
    <Transition name="cookie-banner">
        <div
            v-if="!consentGiven"
            class="fixed bottom-0 left-0 right-0 z-[90] bg-[#1A1A2E] border-t border-white/10 shadow-2xl"
            role="region"
            aria-label="Aviso de cookies e privacidade"
        >
            <div class="max-w-7xl mx-auto px-4 py-3 flex flex-col sm:flex-row items-start sm:items-center gap-3">
                <!-- Ícone + texto -->
                <div class="flex items-start gap-3 flex-1 min-w-0">
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        width="20"
                        height="20"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        class="text-[#F48024] shrink-0 mt-0.5"
                        aria-hidden="true"
                    >
                        <path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5" />
                        <path d="M8.5 8.5v.01" />
                        <path d="M16 15.5v.01" />
                        <path d="M12 12v.01" />
                    </svg>

                    <p class="text-sm text-white/80 leading-relaxed">
                        Este site utiliza <strong class="text-white">armazenamento local</strong> exclusivamente para
                        funcionalidades essenciais: manter sua sessão autenticada e salvar preferências de acessibilidade.
                        Nenhum dado é usado para rastreamento ou compartilhado com terceiros.
                        <RouterLink
                            to="/politica-de-privacidade"
                            class="text-[#F48024] hover:text-[#DA6B0F] underline underline-offset-2 transition-colors whitespace-nowrap ml-0.5"
                        >
                            Política de Privacidade
                        </RouterLink>
                    </p>
                </div>

                <!-- Botão de aceite -->
                <button
                    class="shrink-0 bg-[#F48024] hover:bg-[#DA6B0F] active:bg-[#C4600D] text-white text-sm font-medium px-4 py-2 rounded transition-colors cursor-pointer border-none whitespace-nowrap"
                    @click="acceptConsent"
                    aria-label="Aceitar e fechar aviso de cookies"
                >
                    Entendi e aceito
                </button>
            </div>
        </div>
    </Transition>
</template>

<style scoped>
.cookie-banner-enter-active,
.cookie-banner-leave-active {
    transition: transform 0.3s ease, opacity 0.3s ease;
}

.cookie-banner-enter-from,
.cookie-banner-leave-to {
    transform: translateY(100%);
    opacity: 0;
}
</style>
