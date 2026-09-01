<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import UserMenu from '@/components/UserMenu.vue'
import AccessibilityBar from '@/components/AccessibilityBar.vue'

const auth = useAuthStore()
</script>

<template>
    <div class="min-h-screen bg-[#F8F9F9] text-[#3C3F41] font-[Inter,sans-serif] antialiased flex flex-col">

        <!-- HEADER -->
        <header class="bg-[#14532D] text-white sticky top-0 z-[100] border-b border-white/5" role="banner">
            <div class="max-w-7xl mx-auto px-6 h-[60px] flex items-center justify-between gap-4">
                <RouterLink to="/" class="flex items-center no-underline" aria-label="Portal da Educação de Grajaú – página inicial">
                    <img src="/images/logo-colors.svg" alt="AVA Grajaú" class="h-8" />
                </RouterLink>

                <nav class="hidden md:flex items-center gap-1" aria-label="Navegação principal">
                    <RouterLink to="/trilhas"    class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">Trilhas</RouterLink>
                    <RouterLink to="/eventos"    class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">Eventos</RouterLink>
                    <RouterLink to="/noticias"   class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">Notícias</RouterLink>
                    <RouterLink to="/formadores" class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">Formadores</RouterLink>
                </nav>

                <div class="hidden md:block">
                    <UserMenu v-if="auth.isAuthenticated" />
                    <RouterLink v-else to="/login" class="inline-flex items-center gap-1.5 bg-[#F48024] text-white font-medium text-sm px-4 py-1.5 rounded hover:bg-[#DA6B0F] transition-colors">
                        Entrar
                    </RouterLink>
                </div>
            </div>
        </header>

        <!-- CONTEÚDO -->
        <main class="flex-1 max-w-3xl mx-auto w-full px-6 py-16 flex flex-col items-center text-center" id="main-content">
            <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#F48024" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="mb-6">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="8" x2="12" y2="12"/>
                <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>

            <h1 class="text-6xl font-bold text-[#1A1A2E] mb-2">404</h1>
            <h2 class="text-xl font-semibold text-[#1A1A2E] mb-3">Página não encontrada</h2>
            <p class="text-sm text-[#6A737C] mb-8 max-w-md">
                O endereço que você tentou acessar não existe ou foi movido.
                Verifique o link ou volte para a página inicial.
            </p>

            <RouterLink to="/" class="inline-flex items-center gap-1.5 bg-[#F48024] text-white font-medium text-sm px-5 py-2 rounded hover:bg-[#DA6B0F] transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                Voltar ao início
            </RouterLink>
        </main>

        <!-- FOOTER -->
        <footer class="bg-[#0C0D0E] text-white/55 pt-6 pb-5 mt-8 border-t border-white/5">
            <div class="max-w-7xl mx-auto px-6 flex flex-wrap justify-between gap-4 text-xs text-white/30">
                <span>© 2025 Secretaria Municipal de Educação de Grajaú (MA)</span>
                <span>Desenvolvido para a rede municipal de ensino</span>
            </div>
        </footer>

        <AccessibilityBar />
    </div>
</template>
