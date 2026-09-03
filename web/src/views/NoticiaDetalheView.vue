<script setup lang="ts">
import { computed, ref, watch, onMounted } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import UserMenu from '@/components/UserMenu.vue'
import { useNoticiasStore, tipoNoticiaColor, formatarDataNoticia } from '@/stores/noticias'
import { safeHtml } from '@/composables/useSafeHtml'
import { api } from '@/services/api'

const route = useRoute()
const auth = useAuthStore()
const store = useNoticiasStore()

interface JornadaCard { hash: string; titulo: string; area_color: string }
const jornadasRelacionadas = ref<JornadaCard[]>([])

const noticiaId = computed(() => route.params.hash as string)
const noticia = computed(() => store.noticiaAtual)

async function carregar(id: string) {
    await store.carregarNoticia(id)
    if (store.noticias.length === 0) await store.carregarNoticias({ per_page: 100 })
    window.scrollTo({ top: 0, behavior: 'smooth' })
}

onMounted(async () => {
  carregar(noticiaId.value)
  try {
    jornadasRelacionadas.value = await api.get<JornadaCard[]>('/jornadas?per_page=3')
  } catch { /* bloco omitido silenciosamente se a API falhar */ }
})

watch(noticiaId, (id) => carregar(id))

const maisDestaques = computed(() =>
    store.noticias
        .filter((n) => n.hash !== noticiaId.value)
        .slice(0, 3)
)

// ── Helpers de cor ─────────────────────────────────────────────────────────
const tipoStyleMap: Record<string, { badge: string; dot: string; border: string }> = {
    orange: { badge: 'text-[#6A42C2] bg-[#FFF4EC] border border-[#6A42C2]/20', dot: 'bg-[#6A42C2]', border: 'border-[#6A42C2]' },
    green:  { badge: 'text-emerald-700 bg-emerald-50 border border-emerald-200', dot: 'bg-emerald-500', border: 'border-emerald-500' },
    amber:  { badge: 'text-amber-700 bg-amber-50 border border-amber-200',       dot: 'bg-amber-500',   border: 'border-amber-500' },
    blue:   { badge: 'text-blue-700 bg-blue-50 border border-blue-200',          dot: 'bg-blue-500',    border: 'border-blue-500' },
    purple: { badge: 'text-purple-700 bg-purple-50 border border-purple-200',    dot: 'bg-purple-500',  border: 'border-purple-500' },
}
function tipoBadge(tipo: string) { return tipoStyleMap[tipoNoticiaColor(tipo)]?.badge ?? '' }
function tipoDot(tipo: string)   { return tipoStyleMap[tipoNoticiaColor(tipo)]?.dot   ?? '' }
function tipoBorder(tipo: string){ return tipoStyleMap[tipoNoticiaColor(tipo)]?.border ?? 'border-[#E3E6E8]' }

// ── Menu mobile ─────────────────────────────────────────────────────────────
const menuAberto = ref(false)

// ── Compartilhar ───────────────────────────────────────────────────────────
const copiado = ref(false)
const urlAtual = computed(() => window.location.href)
function copiarLink() {
    navigator.clipboard.writeText(window.location.href).then(() => {
        copiado.value = true
        setTimeout(() => (copiado.value = false), 2000)
    })
}
</script>

<template>
    <div class="min-h-screen bg-[#F8F9F9] text-[#3C3F41] font-[Inter,sans-serif] antialiased flex flex-col">

        <!-- HEADER -->
        <header class="bg-[#1B1B4B] text-white sticky top-0 z-[100] border-b border-white/5" role="banner">
            <div class="max-w-7xl mx-auto px-6 h-[60px] flex items-center justify-between gap-4">
                <RouterLink
                    to="/"
                    class="flex items-center gap-2 text-white font-semibold text-lg no-underline"
                    aria-label="Portal Orbi Maker – página inicial"
                >
                    <img src="/images/logo-orbi-white.png" alt="Orbi Maker" class="h-8" />
                </RouterLink>

                <nav class="hidden md:flex gap-0.5" role="navigation" aria-label="Menu principal">
                    <RouterLink to="/jornadas" class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">Jornadas</RouterLink>
                    <RouterLink to="/eventos" class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">Eventos</RouterLink>
                    <RouterLink to="/noticias" class="text-white text-sm px-3 py-1.5 rounded bg-white/10">Notícias</RouterLink>
                    <RouterLink to="/formadores" class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">Formadores</RouterLink>
                </nav>

                <div class="hidden md:block">
                    <UserMenu v-if="auth.isAuthenticated" />
                    <RouterLink v-else to="/login" class="inline-flex items-center gap-1.5 bg-[#6A42C2] text-white font-medium text-sm px-4 py-1.5 rounded hover:bg-[#5A34AD] transition-colors">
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
                <RouterLink to="/jornadas" class="text-white/70 text-sm py-2.5 border-b border-white/8 hover:text-white" @click="menuAberto = false">Jornadas</RouterLink>
                <RouterLink to="/eventos" class="text-white/70 text-sm py-2.5 border-b border-white/8 hover:text-white" @click="menuAberto = false">Eventos</RouterLink>
                <RouterLink to="/noticias" class="text-white text-sm py-2.5 border-b border-white/8" @click="menuAberto = false">Notícias</RouterLink>
                <RouterLink to="/formadores" class="text-white/70 text-sm py-2.5 border-b border-white/8 hover:text-white" @click="menuAberto = false">Formadores</RouterLink>
                <RouterLink v-if="auth.isAuthenticated" to="/ava" class="mt-3 bg-[#1B1B4B] text-white font-medium text-sm px-4 py-2.5 rounded text-center hover:bg-[#024d2d] transition-colors" @click="menuAberto = false">
                    Ir para o AVA
                </RouterLink>
                <RouterLink v-else to="/login" class="mt-3 bg-[#6A42C2] text-white font-medium text-sm px-4 py-2.5 rounded text-center hover:bg-[#5A34AD] transition-colors" @click="menuAberto = false">
                    Entrar
                </RouterLink>
            </div>
        </header>

        <!-- CONTEÚDO -->
        <main class="flex-1 max-w-5xl mx-auto w-full px-4 sm:px-6 py-8 md:py-12">

            <!-- Loading -->
            <div v-if="store.carregando" class="flex justify-center py-20">
                <i class="pi pi-spin pi-spinner text-3xl text-gray-300" />
            </div>

            <!-- 404 -->
            <div v-else-if="!noticia" class="flex flex-col items-center justify-center py-20 gap-3">
                <p class="text-gray-400 text-[15px]">Notícia não encontrada.</p>
                <RouterLink to="/noticias" class="text-[#6A42C2] text-sm font-semibold">← Voltar para notícias</RouterLink>
            </div>

            <template v-else>

            <!-- Breadcrumb -->
            <nav class="text-xs text-[#9199A1] mb-6 flex flex-wrap items-center gap-1" aria-label="Caminho de navegação">
                <RouterLink to="/"          class="hover:text-[#6A42C2] transition-colors">Início</RouterLink>
                <span class="text-[#BABFC4]">/</span>
                <RouterLink to="/noticias" class="hover:text-[#6A42C2] transition-colors">Notícias</RouterLink>
                <span class="text-[#BABFC4]">/</span>
                <span class="text-[#6A737C] line-clamp-1">{{ noticia.titulo }}</span>
            </nav>

            <div class="grid grid-cols-1 lg:grid-cols-[1fr_256px] gap-10 items-start">

                <!-- ARTIGO -->
                <article>

                    <!-- Tipo + data -->
                    <div class="flex flex-wrap items-center gap-3 mb-4">
                        <span
                            class="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wider px-3 py-1 rounded-full"
                            :class="tipoBadge(noticia.tipo)"
                        >
                            <span class="w-1.5 h-1.5 rounded-full" :class="tipoDot(noticia.tipo)" />
                            {{ noticia.tipo }}
                        </span>
                        <span class="text-xs text-[#9199A1]">Publicado em {{ formatarDataNoticia(noticia.data_publicacao) }}</span>
                    </div>

                    <!-- Título -->
                    <h1 class="font-semibold text-2xl sm:text-3xl md:text-[2rem] text-[#0C0D0E] leading-tight mb-4">
                        {{ noticia.titulo }}
                    </h1>

                    <!-- Lead / descricao -->
                    <p
                        v-if="noticia.descricao"
                        class="text-[0.9375rem] text-[#6A737C] leading-relaxed mb-7 pl-4 border-l-4"
                        :class="tipoBorder(noticia.tipo)"
                    >
                        {{ noticia.descricao }}
                    </p>

                    <!-- Capa -->
                    <figure v-if="noticia.capa_url_publica" class="mb-8 rounded-xl overflow-hidden">
                        <img :src="noticia.capa_url_publica" :alt="noticia.titulo" class="w-full h-56 sm:h-72 object-cover" />
                    </figure>

                    <!-- Corpo do artigo -->
                    <div v-if="noticia.corpo" class="article-body" v-html="safeHtml(noticia.corpo)" />

                    <!-- Compartilhar -->
                    <div class="mt-8 pt-6 border-t border-[#E3E6E8] flex flex-wrap items-center justify-between gap-4">
                        <p class="text-xs text-[#9199A1] font-medium uppercase tracking-wider">Compartilhar</p>
                        <div class="flex gap-2">
                            <a
                                :href="`https://wa.me/?text=${encodeURIComponent(noticia.titulo + ' ' + urlAtual)}`"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="px-3 py-2 text-xs border border-[#E3E6E8] rounded-lg text-[#3C3F41] hover:bg-white hover:shadow-sm transition-all flex items-center gap-1.5"
                            >
                                <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/>
                                </svg>
                                WhatsApp
                            </a>
                            <button
                                @click="copiarLink"
                                class="px-3 py-2 text-xs border border-[#E3E6E8] rounded-lg text-[#3C3F41] hover:bg-white hover:shadow-sm transition-all flex items-center gap-1.5"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 0 0-5.656 0l-4 4a4 4 0 1 0 5.656 5.656l1.102-1.101m-.758-4.899a4 4 0 0 0 5.656 0l4-4a4 4 0 0 0-5.656-5.656l-1.1 1.1"/>
                                </svg>
                                {{ copiado ? 'Copiado!' : 'Copiar link' }}
                            </button>
                        </div>
                    </div>

                    <!-- Anterior / Próxima -->
                    <nav class="mt-6 grid grid-cols-2 gap-4" aria-label="Navegação entre publicações">
                        <RouterLink
                            v-if="noticia.anterior"
                            :to="`/noticia/${noticia.anterior.hash}`"
                            class="group p-4 border border-[#E3E6E8] bg-white rounded-xl hover:border-[#BABFC4] hover:shadow-sm transition-all"
                        >
                            <p class="text-xs text-[#9199A1] mb-1 flex items-center gap-1">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                                Anterior
                            </p>
                            <p class="text-xs font-medium text-[#0C0D0E] group-hover:text-[#6A42C2] leading-snug transition-colors">
                                {{ noticia.anterior.titulo }}
                            </p>
                        </RouterLink>
                        <div v-else />

                        <RouterLink
                            v-if="noticia.proximo"
                            :to="`/noticia/${noticia.proximo.hash}`"
                            class="group p-4 border border-[#E3E6E8] bg-white rounded-xl hover:border-[#BABFC4] hover:shadow-sm transition-all text-right"
                        >
                            <p class="text-xs text-[#9199A1] mb-1 flex items-center gap-1 justify-end">
                                Próxima
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                            </p>
                            <p class="text-xs font-medium text-[#0C0D0E] group-hover:text-[#6A42C2] leading-snug transition-colors">
                                {{ noticia.proximo.titulo }}
                            </p>
                        </RouterLink>
                    </nav>
                </article>

                <!-- SIDEBAR -->
                <aside class="space-y-5 lg:sticky lg:top-24">

                    <!-- Mais publicações -->
                    <div class="bg-white border border-[#E3E6E8] rounded-xl overflow-hidden">
                        <div class="px-4 py-3 border-b border-[#E3E6E8]">
                            <h2 class="text-xs font-semibold uppercase tracking-widest text-[#6A42C2]">Mais publicações</h2>
                        </div>
                        <div class="divide-y divide-[#F3F4F5]">
                            <RouterLink
                                v-for="item in maisDestaques"
                                :key="item.hash"
                                :to="`/noticia/${item.hash}`"
                                class="flex gap-3 px-4 py-3 hover:bg-[#F8F9F9] group transition-colors"
                            >
                                <div
                                    class="shrink-0 w-10 h-10 rounded-lg flex items-center justify-center bg-gray-50"
                                >
                                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/>
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-xs font-medium text-[#0C0D0E] group-hover:text-[#6A42C2] leading-snug transition-colors">{{ item.titulo }}</p>
                                    <p class="text-[0.68rem] text-[#9199A1] mt-0.5">{{ formatarDataNoticia(item.data_publicacao) }}</p>
                                </div>
                            </RouterLink>
                        </div>
                        <div class="px-4 py-3 border-t border-[#E3E6E8]">
                            <RouterLink to="/noticias" class="text-[#6A42C2] text-xs font-medium hover:underline underline-offset-2">
                                Ver todos →
                            </RouterLink>
                        </div>
                    </div>

                    <!-- Jornadas relacionadas -->
                    <div v-if="jornadasRelacionadas.length" class="bg-white border border-[#E3E6E8] rounded-xl overflow-hidden">
                        <div class="px-4 py-3 border-b border-[#E3E6E8]">
                            <h2 class="text-xs font-semibold uppercase tracking-widest text-[#6A42C2]">Jornadas disponíveis</h2>
                        </div>
                        <div class="divide-y divide-[#F3F4F5]">
                            <RouterLink
                                v-for="t in jornadasRelacionadas"
                                :key="t.hash"
                                :to="`/ava/jornadas/${t.hash}`"
                                class="flex items-center gap-3 px-4 py-3 hover:bg-[#F8F9F9] group transition-colors"
                            >
                                <div
                                    class="w-8 h-8 rounded-lg bg-violet-50 flex items-center justify-center shrink-0"
                                >
                                    <svg
                                        class="w-3.5 h-3.5 text-[#6A42C2]"
                                        fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/>
                                    </svg>
                                </div>
                                <p class="text-xs font-medium text-[#0C0D0E] group-hover:text-[#6A42C2] transition-colors">{{ t.titulo }}</p>
                            </RouterLink>
                        </div>
                    </div>

                </aside>
            </div>

            </template><!-- v-else noticia -->

        </main>

        <!-- FOOTER -->
        <footer class="bg-[#0C0D0E] text-white/55 pt-8 pb-5 mt-8 border-t border-white/5">
            <div class="max-w-7xl mx-auto px-6 flex flex-wrap justify-between gap-4 text-xs text-white/30">
                <span>© 2025 Orbi Maker · OrbiHub Sistemas</span>
                <span>Orbi Maker · OrbiHub Sistemas</span>
            </div>
        </footer>
    </div>
</template>

<style scoped>
/* Estilos tipográficos do corpo do artigo */
.article-body :deep(p) {
    margin-bottom: 1.25rem;
    line-height: 1.8;
    color: #4A4842;
    font-size: 0.9375rem;
}
.article-body :deep(h2) {
    font-family: 'Poppins', 'Nunito', ui-sans-serif, sans-serif;
    font-size: 1.15rem;
    font-weight: 600;
    color: #0C0D0E;
    margin: 2rem 0 0.75rem;
}
.article-body :deep(h3) {
    font-family: 'Poppins', 'Nunito', ui-sans-serif, sans-serif;
    font-size: 1rem;
    font-weight: 600;
    color: #0C0D0E;
    margin: 1.5rem 0 0.5rem;
}
.article-body :deep(ul) {
    padding-left: 1.25rem;
    margin-bottom: 1.25rem;
}
.article-body :deep(ul li) {
    margin-bottom: 0.4rem;
    color: #4A4842;
    line-height: 1.7;
    list-style: disc;
    font-size: 0.9375rem;
}
.article-body :deep(blockquote) {
    border-left: 3px solid #6A42C2;
    padding-left: 1.25rem;
    margin: 1.75rem 0;
}
.article-body :deep(blockquote p) {
    color: #6A737C;
    font-style: italic;
}
.article-body :deep(blockquote cite) {
    display: block;
    font-size: 0.75rem;
    font-weight: 500;
    font-style: normal;
    color: #9199A1;
    margin-top: 0.5rem;
}
.article-body :deep(strong) {
    color: #0C0D0E;
    font-weight: 600;
}
</style>
