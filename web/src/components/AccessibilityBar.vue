<script setup lang="ts">
import { ref } from 'vue'
import { useAccessibility } from '@/composables/useAccessibility';

const { textLevel, highContrast, increaseTextSize, decreaseTextSize, resetTextSize, toggleHighContrast } = useAccessibility();

const expandido = ref(false)
</script>

<template>
    <!-- BARRA DE ACESSIBILIDADE GLOBAL -->
    <div
        class="bg-[#F5F0E8] border border-r-0 border-[#DDD8CC] dark:bg-zinc-900 dark:border-zinc-800 py-2 px-2 flex flex-col items-center gap-2 fixed right-0 top-1/2 -translate-y-1/2 z-[100] rounded-l-lg shadow-lg transition-all duration-200"
        role="toolbar"
        aria-label="Ferramentas de acessibilidade"
    >
        <!-- Botão toggle (só mobile) -->
        <button
            class="md:hidden w-7 h-7 flex items-center justify-center rounded text-[#4A4842] dark:text-zinc-300 hover:bg-[#E8E3D8] dark:hover:bg-zinc-800 transition-colors border-none bg-transparent cursor-pointer"
            :title="expandido ? 'Recolher acessibilidade' : 'Acessibilidade'"
            :aria-expanded="expandido"
            @click="expandido = !expandido"
        >
            <svg v-if="!expandido" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10" />
                <path d="M12 2a10 10 0 0 0 0 20z" fill="currentColor" />
            </svg>
            <svg v-else xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="9 18 15 12 9 6" />
            </svg>
        </button>

        <!-- Controles: sempre visíveis no desktop, ocultos/visíveis no mobile -->
        <div
            class="flex flex-col items-center gap-2 overflow-hidden transition-all duration-200"
            :class="expandido ? 'max-h-40 opacity-100 py-1' : 'max-h-0 opacity-0 md:max-h-40 md:opacity-100 md:py-1'"
        >
            <button
                class="border border-[#BDB8AD] dark:border-zinc-700 rounded px-2.5 py-1 text-xs text-[#4A4842] dark:text-zinc-300 hover:bg-[#E8E3D8] dark:hover:bg-zinc-800 transition-colors"
                title="Aumentar fonte"
                @click="increaseTextSize"
                :aria-pressed="textLevel > 0"
                :class="{ 'bg-[#E8E3D8] dark:bg-zinc-800 font-semibold': textLevel > 0 }"
            >
                A+
            </button>
            <button
                class="border border-[#BDB8AD] dark:border-zinc-700 rounded px-2.5 py-1 text-xs text-[#4A4842] dark:text-zinc-300 hover:bg-[#E8E3D8] dark:hover:bg-zinc-800 transition-colors"
                title="Tamanho padrão"
                @click="resetTextSize"
                :aria-pressed="textLevel === 0"
                :class="{ 'bg-[#E8E3D8] dark:bg-zinc-800 font-semibold': textLevel === 0 }"
            >
                A
            </button>
            <button
                class="border border-[#BDB8AD] dark:border-zinc-700 rounded px-2.5 py-1 text-xs text-[#4A4842] dark:text-zinc-300 hover:bg-[#E8E3D8] dark:hover:bg-zinc-800 transition-colors"
                title="Diminuir fonte"
                @click="decreaseTextSize"
                :aria-pressed="textLevel < 0"
                :class="{ 'bg-[#E8E3D8] dark:bg-zinc-800 font-semibold': textLevel < 0 }"
            >
                A-
            </button>
            <button
                class="border border-[#BDB8AD] dark:border-zinc-700 rounded px-2.5 py-1 text-xs text-[#4A4842] dark:text-zinc-300 hover:bg-[#E8E3D8] dark:hover:bg-zinc-800 transition-colors"
                title="Alto contraste"
                aria-label="Alto contraste"
                @click="toggleHighContrast"
                :aria-pressed="highContrast"
                :class="[highContrast ? 'bg-[#E8E3D8] dark:bg-zinc-800 font-semibold' : '']"
            >
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    width="18"
                    height="18"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    class="opacity-80 group-hover:opacity-100"
                >
                    <circle cx="12" cy="12" r="10" />
                    <path d="M12 2a10 10 0 0 0 0 20z" fill="currentColor" />
                </svg>
            </button>
        </div>
    </div>
</template>
