<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Paginator from 'primevue/paginator'
import { useTrilhasStore } from '@/stores/trilhas'
import { useAuthStore } from '@/stores/auth'
import UserMenu from '@/components/UserMenu.vue'
import AccessibilityBar from '@/components/AccessibilityBar.vue'

const store = useTrilhasStore()
const auth = useAuthStore()

onMounted(() => {
    store.carregarTrilhas()
})

// ── Filtros ────────────────────────────────────────────────────────────────
const etapas = [
    { label: 'Todas as etapas',   value: '' },
    { label: 'Educação Infantil', value: 'Educação Infantil' },
    { label: 'Ens. Fundamental',  value: 'Ensino Fundamental' },
    { label: 'Ensino Médio',      value: 'Ensino Médio' },
    { label: 'EJA',               value: 'EJA' },
]

const termoBusca  = ref('')
const etapaSelecionada = ref(etapas[0])

// ── Paginação ──────────────────────────────────────────────────────────────
const POR_PAGINA = 9
const primeiroItem = ref(0)

const trilhasFiltradas = computed(() => {
    const termo = termoBusca.value.toLowerCase().trim()
    const etapa = etapaSelecionada.value?.value

    return store.trilhasPublicadas.filter((t) => {
        const bateTexto = !termo || t.titulo.toLowerCase().includes(termo) || t.area.toLowerCase().includes(termo) || t.descricao.toLowerCase().includes(termo)
        const bateEtapa = !etapa || t.etapa === etapa
        return bateTexto && bateEtapa
    })
})

const trilhasPagina = computed(() =>
    trilhasFiltradas.value.slice(primeiroItem.value, primeiroItem.value + POR_PAGINA)
)

function onPaginar(event: { first: number }) {
    primeiroItem.value = event.first
    window.scrollTo({ top: 0, behavior: 'smooth' })
}

function onFiltrar() {
    primeiroItem.value = 0
}

// ── Helpers de cor ─────────────────────────────────────────────────────────
const areaColorMap: Record<string, { badge: string; bar: string; cover: string }> = {
    green:  { badge: 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200', bar: 'bg-emerald-500', cover: 'from-emerald-50 to-emerald-100' },
    blue:   { badge: 'bg-blue-50 text-blue-700 ring-1 ring-blue-200',          bar: 'bg-blue-500',    cover: 'from-blue-50 to-blue-100' },
    teal:   { badge: 'bg-teal-50 text-teal-700 ring-1 ring-teal-200',          bar: 'bg-teal-500',    cover: 'from-teal-50 to-teal-100' },
    amber:  { badge: 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',       bar: 'bg-amber-500',   cover: 'from-amber-50 to-amber-100' },
    red:    { badge: 'bg-red-50 text-red-700 ring-1 ring-red-200',             bar: 'bg-red-500',     cover: 'from-red-50 to-red-100' },
    purple: { badge: 'bg-purple-50 text-purple-700 ring-1 ring-purple-200',    bar: 'bg-purple-500',  cover: 'from-purple-50 to-purple-100' },
}

function areaClass(color: string, key: 'badge' | 'bar' | 'cover'): string {
    return areaColorMap[color]?.[key] ?? ''
}

function progressoLabel(p: number): string {
    return p === 0 ? 'Não iniciado' : `${p}% concluído`
}

// ── Menu mobile ────────────────────────────────────────────────────────────
const menuAberto = ref(false)
</script>

<template>
    <div class="min-h-screen bg-[#F8F9F9] text-[#3C3F41] font-[Inter,sans-serif] antialiased flex flex-col">

        <!-- HEADER -->
        <header class="bg-[#14532D] text-white sticky top-0 z-[100] border-b border-white/5" role="banner">
            <div class="max-w-7xl mx-auto px-6 h-[60px] flex items-center justify-between gap-4">
                <RouterLink
                    to="/"
                    class="flex items-center gap-2 text-white font-semibold text-lg no-underline"
                    aria-label="Portal da Educação de Grajaú – página inicial"
                >
                    <img src="/images/logo-colors.svg" alt="AVA Grajaú" class="h-8" />
                </RouterLink>

                <nav class="hidden md:flex gap-0.5" role="navigation" aria-label="Menu principal">
                    <RouterLink to="/trilhas" class="text-white text-sm px-3 py-1.5 rounded bg-white/10">Trilhas</RouterLink>
                    <RouterLink to="/eventos" class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">Eventos</RouterLink>

                    <RouterLink to="/noticias" class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">Notícias</RouterLink>
                    <RouterLink to="/formadores" class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">Formadores</RouterLink>
                </nav>

                <div class="hidden md:block">
                    <UserMenu v-if="auth.isAuthenticated" />
                    <RouterLink
                        v-else
                        to="/login"
                        class="inline-flex items-center gap-1.5 bg-[#F48024] text-white font-medium text-sm px-4 py-1.5 rounded hover:bg-[#DA6B0F] transition-colors"
                    >
                        Entrar
                    </RouterLink>
                </div>

                <button
                    class="md:hidden flex border border-white/20 rounded px-2.5 py-1.5 text-white/80 text-sm"
                    :aria-expanded="menuAberto"
                    aria-label="Abrir menu"
                    @click="menuAberto = !menuAberto"
                >
                    ☰
                </button>
            </div>

            <div v-if="menuAberto" class="md:hidden bg-[#1A1B1E] border-t border-white/8 px-6 py-4 flex flex-col gap-1">
                <RouterLink to="/trilhas" class="text-white text-sm py-2.5 border-b border-white/8" @click="menuAberto = false">Trilhas</RouterLink>
                <RouterLink to="/eventos" class="text-white/70 text-sm py-2.5 border-b border-white/8 hover:text-white" @click="menuAberto = false">Eventos</RouterLink>
                <RouterLink to="/noticias" class="text-white/70 text-sm py-2.5 border-b border-white/8 hover:text-white" @click="menuAberto = false">Notícias</RouterLink>
                <RouterLink to="/formadores" class="text-white/70 text-sm py-2.5 border-b border-white/8 hover:text-white" @click="menuAberto = false">Formadores</RouterLink>
                <RouterLink v-if="auth.isAuthenticated" to="/ava" class="mt-3 bg-[#02643A] text-white font-medium text-sm px-4 py-2.5 rounded text-center hover:bg-[#024d2d] transition-colors" @click="menuAberto = false">
                    Ir para o AVA
                </RouterLink>
                <RouterLink v-else to="/login" class="mt-3 bg-[#F48024] text-white font-medium text-sm px-4 py-2.5 rounded text-center hover:bg-[#DA6B0F] transition-colors" @click="menuAberto = false">
                    Entrar
                </RouterLink>
            </div>
        </header>

        <!-- PAGE TITLE -->
        <div class="h-[320px] text-white pt-25 pb-12 px-6 relative overflow-hidden" style="background-image: url('/images/eventos-hero.jpg'); background-size: cover; background-position: center;">
            <div class="absolute inset-0 bg-gradient-to-r from-green-900/95 to-green-900/30"></div>
            <div class="max-w-7xl mx-auto relative z-10 pl-6">
                <p class="text-[#F48024] text-xs uppercase tracking-widest font-bold mb-2 drop-shadow-lg">Portal AVA</p>
                <h1 class="font-['Fraunces',serif] font-black text-3xl md:text-4xl mb-3 drop-shadow-lg">
                    Trilhas de Aprendizagem
                </h1>
                <p class="text-white text-base max-w-xl drop-shadow-lg">
                    Percursos formativos organizados por etapa e área do conhecimento para os profissionais da rede municipal de Grajaú.
                </p>
            </div>
        </div>

        <!-- BARRA DE BUSCA E FILTROS -->
        <div class="bg-white border-b border-[#E3E6E8] sticky top-[60px] z-10">
            <div class="max-w-7xl mx-auto px-6 py-4 flex flex-wrap gap-3 items-center">

                <!-- Search -->
                <div class="flex items-center gap-2.5 border border-[#BABFC4] rounded px-3 bg-white flex-1 min-w-[200px] max-w-sm h-10">
                    <svg width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true" class="shrink-0">
                        <circle cx="6.5" cy="6.5" r="5" stroke="#9199A1" stroke-width="1.5"/>
                        <path d="M10.5 10.5L14 14" stroke="#9199A1" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                    <InputText
                        v-model="termoBusca"
                        type="search"
                        placeholder="Buscar por título ou área…"
                        aria-label="Buscar trilhas"
                        class="border-none shadow-none bg-transparent outline-none py-0 text-sm text-[#3C3F41] w-full placeholder:text-[#9199A1]"
                        @input="onFiltrar"
                        :pt="{ root: { style: 'box-shadow:none; border:none; padding:0; background:transparent' } }"
                    />
                </div>

                <!-- Filtro etapa -->
                <Select
                    v-model="etapaSelecionada"
                    :options="etapas"
                    option-label="label"
                    aria-label="Filtrar por etapa"
                    class="min-w-[180px] text-sm h-10"
                    @change="onFiltrar"
                />

                <!-- Contador -->
                <span class="text-xs text-[#9199A1] ml-auto hidden sm:block">
                    {{ trilhasFiltradas.length }} trilha{{ trilhasFiltradas.length !== 1 ? 's' : '' }} encontrada{{ trilhasFiltradas.length !== 1 ? 's' : '' }}
                </span>
            </div>
        </div>

        <!-- CONTEÚDO -->
        <main class="max-w-7xl mx-auto px-6 py-10 flex-1">

            <!-- Skeleton de carregamento -->
            <div v-if="store.carregando" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <div v-for="n in 9" :key="n" class="bg-white rounded-lg border border-[#E3E6E8] overflow-hidden animate-pulse">
                    <div class="h-28 bg-[#F0F2F3]" />
                    <div class="p-5 space-y-3">
                        <div class="flex gap-2">
                            <div class="h-5 w-20 bg-[#E3E6E8] rounded-full" />
                            <div class="h-5 w-24 bg-[#E3E6E8] rounded-full" />
                        </div>
                        <div class="h-4 bg-[#E3E6E8] rounded w-4/5" />
                        <div class="h-3 bg-[#E3E6E8] rounded w-full" />
                        <div class="h-3 bg-[#E3E6E8] rounded w-3/4" />
                        <div class="h-1 bg-[#E3E6E8] rounded-full mt-4" />
                    </div>
                </div>
            </div>

            <template v-else>
                <!-- Sem resultados -->
                <div
                    v-if="trilhasFiltradas.length === 0"
                    class="flex flex-col items-center justify-center py-24 text-center"
                >
                    <svg class="w-12 h-12 text-[#BABFC4] mb-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 1 1 5 11a6 6 0 0 1 12 0z"/>
                    </svg>
                    <p class="text-[#6A737C] font-medium mb-1">Nenhuma trilha encontrada</p>
                    <p class="text-sm text-[#9199A1]">Tente outros termos ou remova os filtros.</p>
                </div>

                <!-- Grid de trilhas -->
                <div v-else>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5" role="list">
                        <RouterLink
                            v-for="trilha in trilhasPagina"
                            :key="trilha.hash"
                            :to="`/ava/trilhas/${trilha.hash}`"
                            class="bg-white rounded-lg border border-[#E3E6E8] overflow-hidden hover:border-[#BABFC4] hover:shadow-md hover:-translate-y-0.5 transition-all cursor-pointer block no-underline"
                            role="listitem"
                        >
                            <!-- Capa -->
                            <div
                                class="h-28 w-full relative flex items-center justify-center bg-gradient-to-br overflow-hidden"
                                :class="areaClass(trilha.areaColor, 'cover')"
                                aria-hidden="true"
                            >
                                <img v-if="trilha.capa" :src="trilha.capa" loading="lazy" decoding="async" class="absolute inset-0 w-full h-full object-cover" alt="" />
                                <svg v-else class="w-10 h-10 opacity-20 text-[#3C3F41]" fill="none" stroke="currentColor" stroke-width="1" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/>
                                </svg>
                                <span
                                    class="absolute bottom-2 left-2 flex items-center gap-1 text-[10px] font-semibold px-2 py-0.5 rounded-full"
                                    :class="trilha.restrita
                                        ? 'bg-amber-50 text-amber-700 border border-amber-200'
                                        : 'bg-emerald-50 text-emerald-700 border border-emerald-200'"
                                >
                                    <i :class="trilha.restrita ? 'pi pi-lock' : 'pi pi-lock-open'" class="text-[10px]" />
                                    {{ trilha.restrita ? 'Restrito' : 'Livre' }}
                                </span>
                            </div>

                            <div class="p-5">
                                <!-- Badges -->
                                <div class="flex items-center gap-2 flex-wrap mb-2.5">
                                    <span
                                        class="text-xs font-medium uppercase tracking-wide px-2 py-0.5 rounded-full"
                                        :class="areaClass(trilha.areaColor, 'badge')"
                                    >
                                        {{ trilha.area }}
                                    </span>
                                    <span v-if="trilha.etapa" class="text-xs text-[#9199A1] border border-[#E3E6E8] px-2 py-0.5 rounded-full">
                                        {{ trilha.etapa }}
                                    </span>
                                </div>

                                <h3 class="font-semibold text-sm mb-1.5 text-[#0C0D0E] leading-snug">
                                    {{ trilha.titulo }}
                                </h3>
                                <p class="text-xs text-[#6A737C] mb-4 leading-relaxed line-clamp-2">
                                    {{ trilha.descricao }}
                                </p>

                                <!-- Progresso -->
                                <div class="h-1 bg-[#E3E6E8] rounded-full mb-1.5 overflow-hidden">
                                    <div
                                        class="h-full rounded-full transition-all duration-500"
                                        :class="areaClass(trilha.areaColor, 'bar')"
                                        :style="{ width: `${trilha.progresso ?? 0}%` }"
                                        role="progressbar"
                                        :aria-valuenow="trilha.progresso ?? 0"
                                        aria-valuemin="0"
                                        aria-valuemax="100"
                                    />
                                </div>
                                <div class="flex items-center justify-between text-xs text-[#9199A1]">
                                    <span>{{ progressoLabel(trilha.progresso ?? 0) }}</span>
                                    <span>{{ trilha.totalModulos ?? 0 }} módulos</span>
                                </div>
                            </div>
                        </RouterLink>
                    </div>

                    <!-- Paginação -->
                    <div v-if="trilhasFiltradas.length > POR_PAGINA" class="mt-10 flex justify-center">
                        <Paginator
                            :rows="POR_PAGINA"
                            :total-records="trilhasFiltradas.length"
                            :first="primeiroItem"
                            @page="onPaginar"
                            :pt="{
                                root: { class: 'bg-transparent border-none p-0' },
                            }"
                        />
                    </div>
                </div>
            </template>
        </main>

        <!-- FOOTER -->
        <footer class="bg-[#0C0D0E] text-white/55 pt-8 pb-5 mt-8 border-t border-white/5">
            <div class="max-w-7xl mx-auto px-6 flex flex-wrap justify-between gap-4 text-xs text-white/30">
                <span>© 2026 Secretaria Municipal de Educação de Grajaú (MA)</span>
                <span>Desenvolvido para a rede municipal de ensino</span>
            </div>
        </footer>

        <AccessibilityBar />
    </div>
</template>

<style scoped>
/* Remove o estilo padrão do InputText dentro da barra de busca customizada */
:deep(.p-inputtext) {
    box-shadow: none !important;
    border: none !important;
    padding: 0 !important;
    background: transparent !important;
}
</style>
