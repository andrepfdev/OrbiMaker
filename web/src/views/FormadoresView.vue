<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import Dialog from 'primevue/dialog'
import { useTrilhasStore } from '@/stores/trilhas'
import { useAuthStore } from '@/stores/auth'
import UserMenu from '@/components/UserMenu.vue'
import AccessibilityBar from '@/components/AccessibilityBar.vue'

const auth = useAuthStore()
const store = useTrilhasStore()
const menuAberto = ref(false)

interface FormadorPublico {
  hash: string
  nome: string
  avatar: string | null
  formacao: string | null
  instituicao: string | null
  bio: string | null
  especialidades: string[]
  totalTrilhas: number
  areas: string[]
}

const formadores = ref<FormadorPublico[]>([])
const carregando = ref(false)

async function carregarFormadores() {
  carregando.value = true
  try {
    const res = await fetch('/api/formadores')
    formadores.value = await res.json()
  } finally {
    carregando.value = false
  }
}

onMounted(async () => {
  await Promise.all([carregarFormadores(), store.carregarTrilhas()])
})

// ── Modal ──────────────────────────────────────────────────────────────────
const formadorSelecionado = ref<FormadorPublico | null>(null)
const modalAberto = ref(false)

function abrirModal(formador: FormadorPublico) {
  formadorSelecionado.value = formador
  modalAberto.value = true
}

const trilhasDoFormadorAtual = computed(() =>
  formadorSelecionado.value
    ? store.getTrilhasDoFormador(formadorSelecionado.value.hash)
    : []
)

// ── Cores (mesmo padrão de AvaHomeView) ───────────────────────────────────

const badgeMap: Record<string, string> = {
  green: 'bg-emerald-50 text-emerald-700 border border-emerald-200',
  blue: 'bg-blue-50 text-blue-700 border border-blue-200',
  teal: 'bg-teal-50 text-teal-700 border border-teal-200',
  amber: 'bg-amber-50 text-amber-700 border border-amber-200',
  red: 'bg-red-50 text-red-700 border border-red-200',
  purple: 'bg-purple-50 text-purple-700 border border-purple-200',
}

const barColorMap: Record<string, string> = {
  green: '#10b981',
  blue: '#3b82f6',
  teal: '#14b8a6',
  amber: '#f59e0b',
  red: '#ef4444',
  purple: '#a855f7',
}

const gradientes = [
  'from-emerald-400 to-teal-500',
  'from-blue-400 to-indigo-500',
  'from-violet-400 to-purple-500',
  'from-amber-400 to-orange-500',
  'from-rose-400 to-pink-500',
  'from-cyan-400 to-blue-500',
]

function iniciais(nome: string): string {
  const partes = nome.trim().split(' ')
  if (partes.length === 1) return (partes[0] ?? '').slice(0, 2).toUpperCase()
  return ((partes[0]?.[0] ?? '') + (partes[partes.length - 1]?.[0] ?? '')).toUpperCase()
}

function gradiente(hash: string): string {
  let num = 0
  for (let i = 0; i < hash.length; i++) num = ((num << 5) - num + hash.charCodeAt(i)) | 0
  return gradientes[Math.abs(num) % gradientes.length]!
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
          <RouterLink to="/eventos"
            class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">Eventos</RouterLink>
          <RouterLink to="/noticias"
            class="text-white/70 text-sm px-3 py-1.5 rounded hover:bg-white/8 hover:text-white transition-colors">Notícias
          </RouterLink>
          <RouterLink to="/formadores"
            class="text-white text-sm px-3 py-1.5 rounded bg-white/10">Formadores
          </RouterLink>
        </nav>

        <div class="hidden md:block">
          <UserMenu v-if="auth.isAuthenticated" />
          <RouterLink v-else to="/login"
            class="inline-flex items-center gap-1.5 bg-[#F48024] text-white font-medium text-sm px-4 py-1.5 rounded hover:bg-[#DA6B0F] transition-colors">
            Entrar
          </RouterLink>
        </div>

        <button class="md:hidden flex border border-white/20 rounded px-2.5 py-1.5 text-white/80 text-sm"
          :aria-expanded="menuAberto" aria-label="Abrir menu" @click="menuAberto = !menuAberto">
          ☰
        </button>
      </div>

      <div v-if="menuAberto" class="md:hidden bg-[#1A1B1E] border-t border-white/8 px-6 py-4 flex flex-col gap-1">
        <RouterLink to="/trilhas" class="text-white/70 text-sm py-2.5 border-b border-white/8 hover:text-white"
          @click="menuAberto = false">Trilhas</RouterLink>
        <RouterLink to="/eventos" class="text-white/70 text-sm py-2.5 border-b border-white/8 hover:text-white"
          @click="menuAberto = false">Eventos</RouterLink>
        <RouterLink to="/noticias" class="text-white/70 text-sm py-2.5 border-b border-white/8 hover:text-white"
          @click="menuAberto = false">Notícias</RouterLink>
        <RouterLink to="/formadores" class="text-white text-sm py-2.5 border-b border-white/8"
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
    <div class="h-[320px] text-white px-6 pt-20 pb-12 relative overflow-hidden bg-[#02643A]">
      <div class="absolute inset-0 opacity-10 pointer-events-none"
        style="background-image: url('/images/bg-humanas.png'); background-size: cover; background-position: center; mix-blend-mode: multiply;" />
      <div class="max-w-7xl mx-auto relative z-10 pl-6">
        <p class="text-[#F48024] text-xs uppercase tracking-widest font-bold mb-2">Portal AVA</p>
        <h1 class="font-['Fraunces',serif] font-black text-3xl md:text-4xl mb-3">
          Equipe de Formadores
        </h1>
        <p class="text-white/70 text-base max-w-xl">
          Profissionais responsáveis pelas trilhas de aprendizagem da rede municipal de Grajaú.
        </p>
      </div>
    </div>

    <!-- CONTEÚDO -->
    <main class="max-w-7xl mx-auto px-6 py-12 flex-1 w-full">

      <!-- Skeleton -->
      <div v-if="carregando" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5">
        <div v-for="n in 8" :key="n" class="bg-white rounded-xl border border-[#E3E6E8] overflow-hidden animate-pulse">
          <div class="h-20 bg-[#F0F2F3]" />
          <div class="p-4 text-center space-y-2">
            <div class="h-4 bg-[#E3E6E8] rounded w-3/4 mx-auto" />
            <div class="h-3 bg-[#E3E6E8] rounded w-1/2 mx-auto" />
          </div>
        </div>
      </div>

      <!-- Sem resultados -->
      <div v-else-if="formadores.length === 0" class="flex flex-col items-center justify-center py-24 text-center">
        <svg class="w-12 h-12 text-[#BABFC4] mb-4" fill="none" stroke="currentColor" stroke-width="1.5"
          viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round"
            d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
        </svg>
        <p class="text-[#6A737C] font-medium">Nenhum formador encontrado.</p>
      </div>

      <!-- Grid de formadores -->
      <div v-else class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5" role="list">
        <button v-for="formador in formadores" :key="formador.hash"
          class="bg-white border border-[#E3E6E8] rounded-xl overflow-hidden hover:border-[#BABFC4] hover:shadow-lg hover:-translate-y-0.5 transition-all text-left w-full cursor-pointer"
          role="listitem" @click="abrirModal(formador)">
          <!-- Topo com avatar -->
          <div class="h-20 bg-gradient-to-br from-slate-100 to-slate-200 flex items-end justify-center pb-0 relative">
            <div
              class="absolute bottom-0 translate-y-1/2 w-14 h-14 rounded-full overflow-hidden ring-4 ring-white shadow-md">
              <img v-if="formador.avatar" :src="formador.avatar" :alt="formador.nome"
                class="w-full h-full object-cover" />
              <div v-else
                class="w-full h-full flex items-center justify-center bg-gradient-to-br text-white text-base font-bold"
                :class="gradiente(formador.hash)">
                {{ iniciais(formador.nome) }}
              </div>
            </div>
          </div>

          <!-- Corpo -->
          <div class="pt-9 px-4 pb-4 text-center">
            <p class="font-semibold text-[14px] text-[#0C0D0E] mb-2 leading-snug">{{ formador.nome }}</p>

            <div v-if="formador.areas.length" class="flex flex-wrap justify-center gap-1 mb-2.5">
              <span v-for="area in formador.areas.slice(0, 2)" :key="area"
                class="text-[10px] font-medium px-2 py-0.5 bg-[#F0F2F3] text-[#6A737C] rounded-full">
                {{ area }}
              </span>
              <span v-if="formador.areas.length > 2"
                class="text-[10px] font-medium px-2 py-0.5 bg-[#F0F2F3] text-[#6A737C] rounded-full">
                +{{ formador.areas.length - 2 }}
              </span>
            </div>
            <p v-else class="text-[11px] text-[#BABFC4] italic mb-2.5">Sem trilhas publicadas</p>

            <p class="text-[11px] text-[#9199A1]">
              {{ formador.totalTrilhas }} trilha{{ formador.totalTrilhas !== 1 ? 's' : '' }}
            </p>
          </div>
        </button>
      </div>
    </main>

    <!-- MODAL -->
    <Dialog v-model:visible="modalAberto" modal :closable="true" :style="{ width: '760px', maxWidth: '95vw' }" :pt="{
      root: { class: 'rounded-2xl overflow-hidden' },
      header: { class: 'px-6 pt-6 pb-4 border-b border-[#E3E6E8]' },
      content: { class: 'px-6 py-5' },
    }">
      <template #header>
        <div class="flex items-center gap-4">
          <!-- Avatar -->
          <div class="w-14 h-14 rounded-full overflow-hidden shrink-0 shadow-md">
            <img v-if="formadorSelecionado?.avatar" :src="formadorSelecionado.avatar" :alt="formadorSelecionado.nome"
              class="w-full h-full object-cover" />
            <div v-else
              class="w-full h-full flex items-center justify-center bg-gradient-to-br text-white text-lg font-bold"
              :class="formadorSelecionado ? gradiente(formadorSelecionado.hash) : ''">
              {{ formadorSelecionado ? iniciais(formadorSelecionado.nome) : '' }}
            </div>
          </div>
          <!-- Info -->
          <div>
            <h2 class="text-[18px] font-bold text-[#0C0D0E] m-0">{{ formadorSelecionado?.nome }}</h2>
            <div class="flex flex-wrap gap-1 mt-1.5">
              <span v-for="area in formadorSelecionado?.areas" :key="area"
                class="text-[10px] font-medium px-2 py-0.5 bg-[#F0F2F3] text-[#6A737C] rounded-full">
                {{ area }}
              </span>
              <span v-if="!formadorSelecionado?.areas.length" class="text-[12px] text-[#9199A1]">
                Sem áreas cadastradas
              </span>
            </div>
          </div>
        </div>
      </template>

      <!-- Bio -->
      <p v-if="formadorSelecionado?.bio"
         class="text-[13px] text-[#3C3F41] leading-relaxed mb-4 mt-3">
        {{ formadorSelecionado.bio }}
      </p>

      <!-- Formação + Instituição -->
      <div v-if="formadorSelecionado?.formacao || formadorSelecionado?.instituicao"
           class="flex flex-wrap gap-5 mb-4">
        <div v-if="formadorSelecionado?.formacao" class="flex items-start gap-2">
          <i class="pi pi-book text-[#02643A] text-[13px] mt-0.5 shrink-0" />
          <div>
            <p class="text-[10px] font-semibold text-[#9199A1] uppercase tracking-wide m-0">Formação</p>
            <p class="text-[13px] text-[#0C0D0E] font-medium m-0">{{ formadorSelecionado.formacao }}</p>
          </div>
        </div>
        <div v-if="formadorSelecionado?.instituicao" class="flex items-start gap-2">
          <i class="pi pi-building text-[#02643A] text-[13px] mt-0.5 shrink-0" />
          <div>
            <p class="text-[10px] font-semibold text-[#9199A1] uppercase tracking-wide m-0">Instituição</p>
            <p class="text-[13px] text-[#0C0D0E] font-medium m-0">{{ formadorSelecionado.instituicao }}</p>
          </div>
        </div>
      </div>

      <!-- Especialidades -->
      <div v-if="formadorSelecionado?.especialidades?.length" class="flex flex-wrap gap-1.5 mb-4">
        <span class="text-[13px]">Especialidades: </span>
        <span v-for="esp in formadorSelecionado.especialidades" :key="esp"
              class="text-[11px] font-medium px-2.5 py-0.5 rounded-full bg-[#02643A]/10 text-[#02643A] border border-[#02643A]/15">
          {{ esp }}
        </span>
      </div>

      <!-- Divider antes das trilhas -->
      <div v-if="trilhasDoFormadorAtual.length &&
                 (formadorSelecionado?.bio || formadorSelecionado?.formacao ||
                  formadorSelecionado?.instituicao || formadorSelecionado?.especialidades?.length)"
           class="h-px bg-[#E3E6E8] mb-4" />

      <!-- Trilhas -->
      <div v-if="trilhasDoFormadorAtual.length === 0" class="py-10 text-center">
        <i class="pi pi-bookmark text-[32px] text-[#BABFC4] mb-3 block" />
        <p class="text-[#9199A1] text-sm">Nenhuma trilha publicada ainda.</p>
      </div>

      <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-1.5 mt-1 pt-3">
        <RouterLink v-for="trilha in trilhasDoFormadorAtual" :key="trilha.hash" :to="`/ava/trilhas/${trilha.hash}`"
          class="flex items-center gap-3 px-3 py-2.5 rounded-lg border border-[#E3E6E8] no-underline hover:bg-[#F8F9F9] hover:border-[#BABFC4] transition-colors group w-full"
          :style="{ borderLeftWidth: '4px', borderLeftColor: barColorMap[trilha.areaColor] || '#9199A1' }"
          @click="modalAberto = false">
          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 mb-0.5">
              <span class="text-[10px] font-bold uppercase tracking-wide px-1.5 py-0.5 rounded-full shrink-0"
                :class="badgeMap[trilha.areaColor] || 'bg-gray-50 text-gray-700 border border-gray-200'">
                {{ trilha.area }}
              </span>
            </div>
            <p class="text-[13px] font-semibold text-[#0C0D0E] m-0 leading-snug truncate">{{ trilha.titulo }}</p>
          </div>
          <p class="text-[11px] text-[#9199A1] shrink-0 m-0">{{ trilha.duracao }} · {{ trilha.totalAulas ?? 0 }} aulas
          </p>
          <i
            class="pi pi-arrow-right text-[11px] text-[#BABFC4] group-hover:text-[#F48024] transition-colors shrink-0" />
        </RouterLink>
      </div>
    </Dialog>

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
