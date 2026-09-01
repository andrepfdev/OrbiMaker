<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Paginator from 'primevue/paginator'
import { useEventosStore } from '@/stores/eventos'
import { useAuthStore } from '@/stores/auth'
import UserMenu from '@/components/UserMenu.vue'
import AccessibilityBar from '@/components/AccessibilityBar.vue'

const store = useEventosStore()
const auth = useAuthStore()
onMounted(() => store.carregarEventos())

const busca = ref('')
const primeiroItem = ref(0)
const POR_PAGINA = 9
const menuAberto = ref(false)

const opcoesModalidade = [
  { label: 'Todas as modalidades', value: '' },
  { label: 'Presencial', value: 'presencial' },
  { label: 'Online', value: 'online' },
  { label: 'Híbrido', value: 'hibrido' },
]

const opcoesPeriodo = [
  { label: 'Todos os períodos', value: '' },
  { label: 'Próximos', value: 'proximos' },
  { label: 'Passados', value: 'passados' },
]

const filtroModalidade = ref(opcoesModalidade[0])
const filtroPeriodo = ref(opcoesPeriodo[0])

const modalidadeConfig: Record<string, { label: string; color: string; bg: string; stripe: string }> = {
  presencial: { label: 'Presencial', color: '#065F46', bg: '#D1FAE5', stripe: '#10B981' },
  online: { label: 'Online', color: '#1D4ED8', bg: '#EFF6FF', stripe: '#3B82F6' },
  hibrido: { label: 'Híbrido', color: '#92400E', bg: '#FEF3C7', stripe: '#F59E0B' },
}

function formatarData(dt: string | null): string {
  if (!dt) return '—'
  return new Date(dt).toLocaleDateString('pt-BR', { day: '2-digit', month: 'long', year: 'numeric' })
}

function vagasRestantes(e: { vagas: number | null; inscritos?: number }): string {
  if (!e.vagas) return 'Vagas ilimitadas'
  const r = e.vagas - (e.inscritos ?? 0)
  if (r <= 0) return 'Vagas esgotadas'
  return `${r} vaga${r !== 1 ? 's' : ''} disponível`
}

function esgotado(e: { vagas: number | null; inscritos?: number }): boolean {
  if (!e.vagas) return false
  return (e.inscritos ?? 0) >= e.vagas
}

const eventosFiltrados = computed(() => {
  const q = busca.value.toLowerCase().trim()
  const agora = new Date()

  const modalidade = filtroModalidade.value?.value
  const periodo = filtroPeriodo.value?.value

  return store.eventos.filter((e) => {
    const matchBusca = !q || e.titulo.toLowerCase().includes(q) || (e.local ?? '').toLowerCase().includes(q)
    const matchModalidade = !modalidade || e.modalidade === modalidade
    let matchPeriodo = true
    if (periodo === 'proximos') matchPeriodo = !e.data_inicio || new Date(e.data_inicio) >= agora
    else if (periodo === 'passados') matchPeriodo = !!e.data_fim && new Date(e.data_fim) < agora
    return matchBusca && matchModalidade && matchPeriodo
  })
})

const eventosPagina = computed(() =>
  eventosFiltrados.value.slice(primeiroItem.value, primeiroItem.value + POR_PAGINA)
)

function onFiltrar() { primeiroItem.value = 0 }

function onPaginar(event: { first: number }) {
  primeiroItem.value = event.first
  window.scrollTo({ top: 0, behavior: 'smooth' })
}
</script>

<template>
  <div class="min-h-screen bg-[#F8F9F9] text-[#3C3F41] font-[Inter,sans-serif] antialiased flex flex-col">

    <!-- HEADER -->
    <header class="bg-[#14532D] text-white sticky top-0 z-[100] border-b border-white/5" role="banner">
      <div class="max-w-7xl mx-auto px-6 h-[60px] flex items-center justify-between gap-4">
        <RouterLink to="/" class="flex items-center gap-2 text-white font-semibold text-lg no-underline"
          aria-label="Portal da Educação de Grajaú – página inicial">
          <img src="/images/logo-colors.svg" alt="AVA Grajaú" class="h-8" />
        </RouterLink>

        <nav class="hidden md:flex gap-0.5" role="navigation" aria-label="Menu principal">
          <RouterLink to="/trilhas"
            class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">
            Trilhas</RouterLink>
          <RouterLink to="/eventos" class="text-white text-sm px-3 py-1.5 rounded bg-white/10">Eventos</RouterLink>
          <RouterLink to="/noticias"
            class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">
            Notícias</RouterLink>
          <RouterLink to="/formadores"
            class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">
            Formadores</RouterLink>
        </nav>

        <div class="hidden md:block">
          <UserMenu v-if="auth.isAuthenticated" />
          <RouterLink v-else to="/login"
            class="inline-flex items-center gap-1.5 bg-[#F48024] text-white font-medium text-sm px-4 py-1.5 rounded hover:bg-[#DA6B0F] transition-colors">
            Entrar
          </RouterLink>
        </div>

        <button class="md:hidden flex border border-white/20 rounded px-2.5 py-1.5 text-white/80 text-sm"
          :aria-expanded="menuAberto" aria-label="Abrir menu" @click="menuAberto = !menuAberto">☰</button>
      </div>

      <div v-if="menuAberto" class="md:hidden bg-[#1A1B1E] border-t border-white/8 px-6 py-4 flex flex-col gap-1">
        <RouterLink to="/trilhas" class="text-white/70 text-sm py-2.5 border-b border-white/8 hover:text-white"
          @click="menuAberto = false">Trilhas</RouterLink>
        <RouterLink to="/eventos" class="text-white text-sm py-2.5 border-b border-white/8 font-medium"
          @click="menuAberto = false">Eventos</RouterLink>
        <RouterLink to="/noticias" class="text-white/70 text-sm py-2.5 border-b border-white/8 hover:text-white"
          @click="menuAberto = false">Notícias</RouterLink>
        <RouterLink to="/formadores" class="text-white/70 text-sm py-2.5 border-b border-white/8 hover:text-white"
          @click="menuAberto = false">Formadores</RouterLink>
        <RouterLink v-if="auth.isAuthenticated" to="/ava"
          class="mt-3 bg-[#02643A] text-white font-medium text-sm px-4 py-2.5 rounded text-center hover:bg-[#024d2d] transition-colors"
          @click="menuAberto = false">
          Ir para o AVA
        </RouterLink>
        <RouterLink v-else to="/login"
          class="mt-3 bg-[#F48024] text-white font-medium text-sm px-4 py-2.5 rounded text-center hover:bg-[#DA6B0F] transition-colors"
          @click="menuAberto = false">
          Entrar
        </RouterLink>
      </div>
    </header>

    <!-- HERO -->
    <div class="h-[320px] text-white pt-16 pb-10 px-6 relative overflow-hidden"
      style="background-image: url('/images/eventos-hero.jpg'); background-size: cover; background-position: center;">
      <div class="absolute inset-0 bg-gradient-to-r from-[#1f2633]/95 to-[#1f2633]/30" />
      <div class="max-w-7xl mx-auto relative z-10 pl-6">
        <p class="text-[#FED7AA] text-xs uppercase tracking-widest font-bold mb-2 flex items-center gap-1.5">
          <i class="pi pi-calendar" /> Formação Continuada
        </p>
        <h1 class="font-['Fraunces',serif] font-black text-3xl md:text-4xl mb-3 drop-shadow-lg">
          Eventos
        </h1>
        <p class="text-white/70 text-base max-w-xl drop-shadow-lg">
          Seminários, workshops e webinars para os profissionais da rede municipal de Grajaú.
        </p>
      </div>
    </div>

    <!-- FILTROS -->
    <div class="bg-white border-b border-[#E3E6E8] sticky top-[60px] z-10">
      <div class="max-w-7xl mx-auto px-6 py-4 flex flex-wrap gap-3 items-center">
        <div
          class="flex items-center gap-2.5 border border-[#BABFC4] rounded px-3 bg-white flex-1 min-w-[200px] max-w-sm h-10">
          <svg width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true" class="shrink-0">
            <circle cx="6.5" cy="6.5" r="5" stroke="#9199A1" stroke-width="1.5" />
            <path d="M10.5 10.5L14 14" stroke="#9199A1" stroke-width="1.5" stroke-linecap="round" />
          </svg>
          <InputText v-model="busca" type="search" placeholder="Buscar por título ou local…" aria-label="Buscar eventos"
            class="border-none shadow-none bg-transparent outline-none py-0 text-sm text-[#3C3F41] w-full placeholder:text-[#9199A1]"
            @input="onFiltrar"
            :pt="{ root: { style: 'box-shadow:none; border:none; padding:0; background:transparent' } }" />
        </div>
        <Select v-model="filtroModalidade" :options="opcoesModalidade" option-label="label"
          aria-label="Filtrar por modalidade" class="min-w-[200px] text-sm h-10" @change="onFiltrar" />
        <Select v-model="filtroPeriodo" :options="opcoesPeriodo" option-label="label" aria-label="Filtrar por período"
          class="min-w-[170px] text-sm h-10" @change="onFiltrar" />
        <span class="text-xs text-[#9199A1] ml-auto hidden sm:block">
          {{ eventosFiltrados.length }} evento{{ eventosFiltrados.length !== 1 ? 's' : '' }} encontrado{{
            eventosFiltrados.length !== 1 ? 's' : '' }}
        </span>
      </div>
    </div>

    <!-- CONTEÚDO -->
    <main class="max-w-7xl mx-auto px-6 py-10 flex-1">

      <!-- Loading -->
      <div v-if="store.carregando" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        <div v-for="n in 6" :key="n" class="bg-white rounded-xl border border-[#E3E6E8] overflow-hidden animate-pulse">
          <div class="h-[160px] bg-[#F0F2F3]" />
          <div class="p-5 space-y-3">
            <div class="h-4 w-20 bg-[#E3E6E8] rounded-full" />
            <div class="h-4 bg-[#E3E6E8] rounded w-4/5" />
            <div class="h-3 bg-[#E3E6E8] rounded w-3/5" />
          </div>
        </div>
      </div>

      <!-- Empty state -->
      <div v-else-if="eventosFiltrados.length === 0" class="flex flex-col items-center justify-center py-24 gap-3">
        <i class="pi pi-calendar text-5xl text-[#E3E6E8]" />
        <p class="text-[#9199A1] text-base">Nenhum evento encontrado.</p>
        <button v-if="busca || filtroModalidade?.value || filtroPeriodo?.value"
          class="text-sm text-[#F48024] font-semibold bg-transparent border-none cursor-pointer hover:underline"
          @click="busca = ''; filtroModalidade = opcoesModalidade[0]; filtroPeriodo = opcoesPeriodo[0]; onFiltrar()">
          Limpar filtros
        </button>
      </div>

      <!-- Grid de cards -->
      <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        <RouterLink v-for="evento in eventosPagina" :key="evento.hash" :to="`/eventos/${evento.hash}`"
          class="bg-white rounded-xl border border-[#E3E6E8] overflow-hidden hover:shadow-md hover:-translate-y-0.5 transition-all duration-200 flex flex-col no-underline">
          <!-- Capa ou placeholder colorido -->
          <img v-if="evento.capa_url_publica" :src="evento.capa_url_publica" :alt="evento.titulo"
            class="w-full h-[160px] object-cover" />
          <div v-else class="h-[140px] flex items-center justify-center" :style="{
            background: `linear-gradient(135deg, ${modalidadeConfig[evento.modalidade]?.bg ?? '#F3F4F6'}, ${modalidadeConfig[evento.modalidade]?.bg ?? '#F3F4F6'}cc)`,
          }">
            <i class="pi pi-calendar text-[40px] opacity-30"
              :style="{ color: modalidadeConfig[evento.modalidade]?.color ?? '#9CA3AF' }" />
          </div>

          <div class="p-5 flex flex-col gap-3 flex-1">
            <!-- Badges -->
            <div class="flex items-center gap-2 flex-wrap">
              <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold" :style="{
                color: modalidadeConfig[evento.modalidade]?.color,
                background: modalidadeConfig[evento.modalidade]?.bg,
              }">
                {{ modalidadeConfig[evento.modalidade]?.label ?? evento.modalidade }}
              </span>
              <span v-if="evento.carga_horaria"
                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#F3F4F6] text-[#6B7280]">
                <i class="pi pi-clock text-[9px]" /> {{ evento.carga_horaria }}h
              </span>
              <span v-if="evento.certificado"
                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700">
                <i class="pi pi-star text-[9px]" /> Certificado
              </span>
            </div>

            <!-- Título e descrição -->
            <div class="flex-1">
              <h3 class="text-[14px] font-semibold text-[#0C0D0E] leading-snug line-clamp-2 m-0">{{ evento.titulo }}
              </h3>
              <p v-if="evento.descricao" class="text-[12px] text-[#9199A1] mt-1.5 m-0 line-clamp-2">{{ evento.descricao
                }}</p>
            </div>

            <!-- Info -->
            <div class="flex flex-col gap-1 text-[11px] text-[#9199A1]">
              <div v-if="evento.data_inicio" class="flex items-center gap-1.5">
                <i class="pi pi-calendar" /> {{ formatarData(evento.data_inicio) }}
              </div>
              <div v-if="evento.local" class="flex items-center gap-1.5 line-clamp-1">
                <i class="pi pi-map-marker" /> {{ evento.local }}
              </div>
            </div>

            <!-- Vagas + botão -->
            <div class="flex items-center justify-between pt-3 border-t border-[#F3F4F6]">
              <span :class="['text-[11px] font-semibold', esgotado(evento) ? 'text-red-500' : 'text-[#9199A1]']">
                {{ vagasRestantes(evento) }}
              </span>
              <span class="text-[12px] font-semibold text-[#F48024]">Ver detalhes →</span>
            </div>
          </div>
        </RouterLink>
      </div>

      <!-- Paginação -->
      <Paginator v-if="eventosFiltrados.length > POR_PAGINA" :rows="POR_PAGINA" :totalRecords="eventosFiltrados.length"
        :first="primeiroItem" class="mt-8 bg-transparent border-none p-0" @page="onPaginar" />

    </main>

    <!-- FOOTER -->
    <footer class="bg-[#0C0D0E] text-white/55 pt-10 pb-6 mt-6 border-t border-white/5">
      <div class="max-w-7xl mx-auto px-6 grid grid-cols-1 md:grid-cols-[2fr_1fr_1fr] gap-8 mb-8">
        <div>
          <img src="/images/logo-footer.png" alt="AVA Grajaú" class="h-32 -mb-2" />
          <p class="text-sm leading-relaxed">
            Secretaria Municipal de Educação de Grajaú, comprometida com a formação continuada e a valorização
            dos profissionais da educação da rede pública municipal.
          </p>
        </div>
        <div>
          <h4 class="text-[#F48024] text-xs uppercase tracking-wider font-medium mb-4">Acesso rápido</h4>
          <ul class="space-y-2 list-none p-0 m-0">
            <li>
              <RouterLink to="/trilhas" class="text-white/50 text-sm hover:text-white transition-colors">Trilhas de
                aprendizagem</RouterLink>
            </li>
            <li>
              <RouterLink to="/eventos" class="text-white/50 text-sm hover:text-white transition-colors">Eventos de
                formação</RouterLink>
            </li>
            <li>
              <RouterLink to="/noticias" class="text-white/50 text-sm hover:text-white transition-colors">Notícias e
                avisos</RouterLink>
            </li>
            <li>
              <RouterLink to="/formadores" class="text-white/50 text-sm hover:text-white transition-colors">Equipe de
                formadores</RouterLink>
            </li>
          </ul>
        </div>
        <div>
          <h4 class="text-[#F48024] text-xs uppercase tracking-wider font-medium mb-4">Institucional</h4>
          <ul class="space-y-2 list-none p-0 m-0">
            <li><a href="https://www.grajau.ma.gov.br" target="_blank" rel="noopener noreferrer"
                class="text-white/50 text-sm hover:text-white transition-colors">Prefeitura de Grajaú</a></li>
            <li><a href="#" class="text-white/50 text-sm hover:text-white transition-colors">SEMED – Secretaria</a></li>
            <li><a href="#" class="text-white/50 text-sm hover:text-white transition-colors">Política de privacidade</a>
            </li>
            <li><a href="#" class="text-white/50 text-sm hover:text-white transition-colors">Fale conosco</a></li>
          </ul>
        </div>
      </div>
      <div
        class="max-w-7xl mx-auto px-6 border-t border-white/8 pt-5 flex flex-wrap justify-between gap-4 text-xs text-white/30">
        <span>© 2025 Secretaria Municipal de Educação de Grajaú (MA)</span>
        <span>Desenvolvido para a rede municipal de ensino</span>
      </div>
    </footer>

    <AccessibilityBar />
  </div>
</template>
