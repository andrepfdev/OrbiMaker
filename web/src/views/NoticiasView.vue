<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import Select from 'primevue/select'
import Paginator from 'primevue/paginator'
import { useAuthStore } from '@/stores/auth'
import UserMenu from '@/components/UserMenu.vue'
import AccessibilityBar from '@/components/AccessibilityBar.vue'
import { useNoticiasStore, tipoNoticiaColor, formatarDataNoticia } from '@/stores/noticias'

const auth = useAuthStore()
const store = useNoticiasStore()

onMounted(async () => {
    await store.carregarNoticias({ per_page: 100 })
})

// ── Filtros ────────────────────────────────────────────────────────────────
interface TipoOption { label: string; value: string }

const tipos: TipoOption[] = [
    { label: 'Todos os tipos',  value: '' },
    { label: 'Evento',          value: 'Evento' },
    { label: 'Material novo',   value: 'Material novo' },
    { label: 'Webinar gravado', value: 'Webinar gravado' },
    { label: 'Aviso',           value: 'Aviso' },
    { label: 'Resultado',       value: 'Resultado' },
]

const tipoSelecionado = ref<TipoOption | undefined>(tipos[0])

// ── Paginação ──────────────────────────────────────────────────────────────
const POR_PAGINA = 9
const primeiroItem = ref(0)

const destaqueFixo = computed(() => store.noticias.find((n) => n.destaque) ?? null)

const listaFiltrada = computed(() => {
    const tipo = tipoSelecionado.value?.value ?? ''
    return store.noticias
        .filter((n) => !n.destaque)
        .filter((n) => !tipo || n.tipo === tipo)
})

const listaPagina = computed(() =>
    listaFiltrada.value.slice(primeiroItem.value, primeiroItem.value + POR_PAGINA)
)

function onFiltrar() { primeiroItem.value = 0 }

function onPaginar(event: { first: number }) {
    primeiroItem.value = event.first
    window.scrollTo({ top: 0, behavior: 'smooth' })
}

// ── Helpers de cor ─────────────────────────────────────────────────────────
const tipoStyleMap: Record<string, { badge: string; dot: string }> = {
    orange: { badge: 'text-[#F48024] bg-[#FFF4EC] border border-[#F48024]/20', dot: 'bg-[#F48024]' },
    green:  { badge: 'text-emerald-700 bg-emerald-50 border border-emerald-200', dot: 'bg-emerald-500' },
    amber:  { badge: 'text-amber-700 bg-amber-50 border border-amber-200',       dot: 'bg-amber-500' },
    blue:   { badge: 'text-blue-700 bg-blue-50 border border-blue-200',          dot: 'bg-blue-500' },
    purple: { badge: 'text-purple-700 bg-purple-50 border border-purple-200',    dot: 'bg-purple-500' },
}

function tipoBadgeClass(tipo: string): string {
    return tipoStyleMap[tipoNoticiaColor(tipo)]?.badge ?? 'text-[#6A737C] bg-[#F8F9F9] border border-[#E3E6E8]'
}
function tipoDotClass(tipo: string): string {
    return tipoStyleMap[tipoNoticiaColor(tipo)]?.dot ?? 'bg-[#9199A1]'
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
                    <RouterLink to="/trilhas"   class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">Trilhas</RouterLink>
                    <RouterLink to="/eventos"  class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">Eventos</RouterLink>

                    <RouterLink to="/noticias" class="text-white text-sm px-3 py-1.5 rounded bg-white/10">Notícias</RouterLink>
                    <RouterLink to="/formadores"      class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">Formadores</RouterLink>
                </nav>

                <div class="hidden md:block">
                    <UserMenu v-if="auth.isAuthenticated" />
                    <RouterLink v-else to="/login" class="inline-flex items-center gap-1.5 bg-[#F48024] text-white font-medium text-sm px-4 py-1.5 rounded hover:bg-[#DA6B0F] transition-colors">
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
                <RouterLink to="/trilhas" class="text-white/70 text-sm py-2.5 border-b border-white/8 hover:text-white" @click="menuAberto = false">Trilhas</RouterLink>
                <RouterLink to="/eventos" class="text-white/70 text-sm py-2.5 border-b border-white/8 hover:text-white" @click="menuAberto = false">Eventos</RouterLink>
                <RouterLink to="/noticias" class="text-white text-sm py-2.5 border-b border-white/8" @click="menuAberto = false">Notícias</RouterLink>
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
        <div
            class="relative h-[320px] overflow-hidden bg-[#0C0D0E] px-6 pt-20 pb-12 text-white"
            style="background-image: url('/images/eventos-hero.jpg'); background-size: cover; background-position: center;"
        >
            <div class="absolute inset-0 bg-gradient-to-r from-cyan-950/95 to-cyan-950/60" aria-hidden="true"></div>

            <div class="relative z-10 max-w-7xl mx-auto pl-6">
            <p class="text-write text-xs uppercase tracking-widest font-medium mb-2">Portal AVA</p>
            <h1 class="font-['Fraunces',serif] font-bold text-3xl md:text-4xl mb-2">Notícias</h1>
            <p class="text-white/80 text-base max-w-xl">
                Novidades, avisos, materiais e eventos da Secretaria Municipal de Educação de Grajaú.
            </p>
            </div>
        </div>

        <!-- BARRA DE FILTRO -->
        <div class="bg-white border-b border-[#E3E6E8] sticky top-[60px] z-10">
            <div class="max-w-7xl mx-auto px-6 py-4 flex flex-wrap gap-3 items-center">
                <Select
                    v-model="tipoSelecionado"
                    :options="tipos"
                    optionLabel="label"
                    aria-label="Filtrar por tipo"
                    class="min-w-[200px] text-sm h-10"
                    @change="onFiltrar"
                />
                <span class="text-xs text-[#9199A1] ml-auto hidden sm:block">
                    {{ store.carregando ? '…' : `${listaFiltrada.length} item${listaFiltrada.length !== 1 ? 's' : ''}` }}
                </span>
            </div>
        </div>

        <main class="max-w-7xl mx-auto px-6 py-10 flex-1 w-full">

            <!-- Loading -->
            <div v-if="store.carregando" class="flex justify-center py-20">
                <i class="pi pi-spin pi-spinner text-3xl text-gray-300" />
            </div>

            <template v-else>

            <!-- DESTAQUE PRINCIPAL -->
            <section v-if="destaqueFixo" class="mb-12" aria-label="Destaque em evidência">
                <div
                    class="bg-[#1A1B1E] text-white rounded-xl overflow-hidden border border-white/5 grid grid-cols-1 lg:grid-cols-[1fr_2fr]"
                    role="article"
                >
                    <!-- Imagem / placeholder -->
                    <div class="h-52 lg:h-auto bg-gradient-to-br from-[#2A2B2E] to-[#1A1B1E] flex items-center justify-center overflow-hidden" aria-hidden="true">
                        <img
                            v-if="destaqueFixo.capa_url_publica"
                            :src="destaqueFixo.capa_url_publica"
                            :alt="destaqueFixo.titulo"
                            class="w-full h-full object-cover"
                        />
                        <svg v-else class="w-16 h-16 text-white/10" fill="none" stroke="currentColor" stroke-width="1" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/>
                        </svg>
                    </div>

                    <!-- Conteúdo -->
                    <div class="p-8 flex flex-col justify-between gap-6">
                        <div>
                            <span
                                class="inline-flex items-center gap-1.5 text-xs font-medium uppercase tracking-wider px-2.5 py-1 rounded-full mb-4"
                                :class="tipoBadgeClass(destaqueFixo.tipo)"
                            >
                                <span class="w-1.5 h-1.5 rounded-full" :class="tipoDotClass(destaqueFixo.tipo)" />
                                {{ destaqueFixo.tipo }}
                            </span>

                            <h2 class="font-['Fraunces',serif] font-semibold text-2xl leading-snug mb-3">
                                {{ destaqueFixo.titulo }}
                            </h2>
                            <p class="text-white/55 text-sm leading-relaxed">
                                {{ destaqueFixo.descricao }}
                            </p>
                        </div>

                        <div class="flex items-center justify-between flex-wrap gap-3">
                            <span class="text-xs text-white/35">{{ formatarDataNoticia(destaqueFixo.data_publicacao) }}</span>
                            <RouterLink
                                :to="`/noticia/${destaqueFixo.hash}`"
                                class="bg-[#F48024] text-white text-sm font-medium px-5 py-2 rounded hover:bg-[#DA6B0F] transition-colors"
                            >
                                Ver publicação
                            </RouterLink>
                        </div>
                    </div>
                </div>
            </section>

            <!-- LISTA DE NOTÍCIAS -->
            <section aria-labelledby="sec-lista">
                <div class="flex items-center justify-between mb-6 flex-wrap gap-2">
                    <h2 id="sec-lista" class="font-['Fraunces',serif] font-semibold text-xl text-[#0C0D0E]">
                        Todas as publicações
                    </h2>
                </div>

                <!-- Sem resultados -->
                <div
                    v-if="listaFiltrada.length === 0"
                    class="flex flex-col items-center justify-center py-20 text-center"
                >
                    <svg class="w-10 h-10 text-[#BABFC4] mb-3" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/>
                    </svg>
                    <p class="text-[#6A737C] font-medium mb-1">Nenhuma publicação encontrada</p>
                    <p class="text-sm text-[#9199A1]">Tente remover o filtro de tipo.</p>
                </div>

                <!-- Grid -->
                <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5" role="list">
                    <RouterLink
                        v-for="item in listaPagina"
                        :key="item.hash"
                        :to="`/noticia/${item.hash}`"
                        class="bg-white rounded-lg border border-[#E3E6E8] p-6 hover:border-[#BABFC4] hover:shadow-md hover:-translate-y-0.5 transition-all flex flex-col gap-3 no-underline"
                        role="listitem"
                    >
                        <span
                            class="self-start inline-flex items-center gap-1.5 text-xs font-medium uppercase tracking-wider px-2.5 py-1 rounded-full"
                            :class="tipoBadgeClass(item.tipo)"
                        >
                            <span class="w-1.5 h-1.5 rounded-full" :class="tipoDotClass(item.tipo)" />
                            {{ item.tipo }}
                        </span>

                        <h3 class="font-semibold text-sm text-[#0C0D0E] leading-snug">
                            {{ item.titulo }}
                        </h3>

                        <p class="text-xs text-[#6A737C] leading-relaxed line-clamp-3 flex-1">
                            {{ item.descricao }}
                        </p>

                        <p class="text-xs text-[#9199A1] pt-1 border-t border-[#F3F4F5]">
                            {{ formatarDataNoticia(item.data_publicacao) }}
                        </p>
                    </RouterLink>
                </div>

                <!-- Paginação -->
                <div v-if="listaFiltrada.length > POR_PAGINA" class="mt-10 flex justify-center">
                    <Paginator
                        :rows="POR_PAGINA"
                        :totalRecords="listaFiltrada.length"
                        :first="primeiroItem"
                        @page="onPaginar"
                    />
                </div>
            </section>
            </template><!-- v-else carregando -->

        </main>

        <!-- FOOTER -->
        <footer class="bg-[#0C0D0E] text-white/55 pt-8 pb-5 mt-8 border-t border-white/5">
            <div class="max-w-7xl mx-auto px-6 flex flex-wrap justify-between gap-4 text-xs text-white/30">
                <span>© 2025 Secretaria Municipal de Educação de Grajaú (MA)</span>
                <span>Desenvolvido para a rede municipal de ensino</span>
            </div>
        </footer>

        <AccessibilityBar />
    </div>
</template>
