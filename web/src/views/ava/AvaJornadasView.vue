<script setup lang="ts">
import { ref, computed, onMounted, onBeforeUnmount } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { DynamicScroller, DynamicScrollerItem } from 'vue-virtual-scroller'
import { useJornadasStore } from '@/stores/jornadas'
import { useAuthStore } from '@/stores/auth'
import { useCatalogosStore } from '@/stores/catalogos'
import type { Jornada } from '@/stores/jornadas'
import { getRegiao } from '@/data/regioes'

const store = useJornadasStore()
const authStore = useAuthStore()
const catalogos = useCatalogosStore()
const route = useRoute()
const isFormador = computed(() => authStore.user?.role === 'formador')

const regiao = computed(() => {
  const slug = route.query.regiao
  return typeof slug === 'string' ? getRegiao(slug) ?? null : null
})

onMounted(async () => {
  if (isFormador.value) {
    await store.carregarMinhasJornadas()
  } else {
    await store.carregarJornadas(regiao.value ? { regiao: regiao.value.slug } : {})
  }
  await Promise.all([
    catalogos.areas.length === 0 ? catalogos.carregarAreas() : Promise.resolve(),
    catalogos.carregarEtapas(),
  ])
  updateCols()
  window.addEventListener('resize', updateCols)
})

onBeforeUnmount(() => {
  window.removeEventListener('resize', updateCols)
})

// ── Filtros ────────────────────────────────────────────────────────────────

const termoBusca = ref('')
const etapaSelecionada = ref('')
const etapas = computed(() => catalogos.etapasAtivas())

const jornadasBase = computed(() =>
  isFormador.value ? store.jornadasDoFormador : store.jornadasPublicadas
)

const jornadasFiltradas = computed(() => {
  const termo = termoBusca.value.toLowerCase().trim()
  const etapa = etapaSelecionada.value
  return jornadasBase.value.filter(t => {
    const bateTexto = !termo || t.titulo.toLowerCase().includes(termo) || t.area.toLowerCase().includes(termo) || t.descricao.toLowerCase().includes(termo)
    const bateEtapa = !etapa || t.etapa === etapa
    return bateTexto && bateEtapa
  })
})

// ── Virtual scrolling ──────────────────────────────────────────────────────

const cols = ref(3)

function updateCols() {
  const w = window.innerWidth
  cols.value = w >= 1024 ? 3 : w >= 768 ? 2 : 1
}

interface Row { key: number; items: Jornada[] }

const rows = computed<Row[]>(() => {
  const c = cols.value
  const items = jornadasFiltradas.value
  const result: Row[] = []
  for (let i = 0; i < items.length; i += c) {
    result.push({ key: i, items: items.slice(i, i + c) })
  }
  return result
})

// ── Aparência ──────────────────────────────────────────────────────────────

const coverMap: Record<string, string> = {
  green: 'from-emerald-50 to-emerald-100', blue: 'from-blue-50 to-blue-100',
  teal: 'from-teal-50 to-teal-100', amber: 'from-amber-50 to-amber-100',
  red: 'from-red-50 to-red-100', purple: 'from-purple-50 to-purple-100',
}
const COVER_FALLBACK = 'from-slate-50 to-slate-100'
function coverClass(areaColor: string) {
  return coverMap[areaColor] ?? COVER_FALLBACK
}

// Região pedida na URL que ainda não tem nenhuma jornada publicada (não é filtro).
const regiaoSemConteudo = computed(
  () => !!regiao.value && !isFormador.value && jornadasBase.value.length === 0,
)
const nivelLabel: Record<string, string> = {
  iniciante: 'Iniciante', intermediario: 'Intermediário', avancado: 'Avançado',
}
const nivelBadge: Record<string, string> = {
  iniciante: 'bg-emerald-50 text-emerald-700 border border-emerald-200',
  intermediario: 'bg-amber-50 text-amber-700 border border-amber-200',
  avancado: 'bg-rose-50 text-rose-700 border border-rose-200',
}

</script>

<template>
  <div class="min-h-[calc(100vh-58px)] bg-[#F8F9F9]">

    <!-- Page header -->
    <div class="h-[280px] bg-gradient-to-br from-violet-50 to-cyan-50 px-0 py-10 relative overflow-hidden">
      <div class="absolute right-0 top-0 bottom-0 w-full md:w-1/3 opacity-10 md:opacity-30 mix-blend-multiply pointer-events-none" style="background-image: url('/orbi/pattern-orbit.svg'); background-size: cover; background-position: center; -webkit-mask-image: linear-gradient(to right, transparent, black);"></div>

      <div class="max-w-[1100px] mx-auto py-7 px-7 flex items-end justify-between gap-5 flex-wrap relative z-10">
        <div>
          <p class="flex items-center gap-1.5 text-[11px] font-bold text-[#6A42C2] uppercase tracking-widest mb-1.5">
            <i class="pi pi-bookmark" />
            {{ isFormador ? 'Gerenciar Jornadas' : regiao ? `Região ${regiao.nome}` : 'Jornadas de Formação' }}
          </p>
          <h1 class="text-[28px] font-extrabold text-gray-700 mb-1.5">
            {{ isFormador ? 'Minhas Jornadas' : regiao ? `Missões de ${regiao.nome}` : 'Jornadas disponíveis' }}
          </h1>
          <p class="text-base text-black/50 max-w-lg">
            {{ isFormador
              ? 'Crie, edite e publique jornadas de formação para os professores.'
              : regiao
                ? `${regiao.area} — jornada de formação docente da região ${regiao.nome}.`
                : 'Jornadas de formação em Computação e Robótica, por etapa de ensino.' }}
          </p>
        </div>
        <RouterLink v-if="isFormador" to="/ava/jornadas/nova" class="inline-flex items-center gap-1.5 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[13px] font-semibold px-5 py-2.5 rounded-xl no-underline transition-colors shrink-0">
          <i class="pi pi-plus" /> Nova jornada
        </RouterLink>
      </div>
    </div>

    <!-- Barra de filtros -->
    <div class="bg-white border-b border-[#E3E6E8] sticky top-[58px] z-10">
      <div class="max-w-[1100px] mx-auto px-7 py-3 flex items-center gap-3 flex-wrap">
        <div class="relative w-60 shrink-0">
          <i class="pi pi-search absolute left-2.5 top-1/2 -translate-y-1/2 text-[#9199A1] text-[13px] pointer-events-none" />
          <input
            v-model="termoBusca"
            type="search"
            aria-label="Buscar jornadas por título"
            placeholder="Buscar por título..."
            class="w-full h-9 pl-8 pr-3 border border-[#E3E6E8] rounded-lg text-[13px] bg-[#F8F9F9] text-[#3C3F41] outline-none focus:border-[#6A42C2] focus:bg-white transition-colors"
          />
        </div>

        <div class="flex gap-1 flex-wrap">
          <button
            class="px-3 py-1 rounded-full text-[12px] font-medium transition-all border cursor-pointer"
            :class="etapaSelecionada === ''
              ? 'bg-violet-50 border-violet-200 text-[#6A42C2] font-semibold'
              : 'bg-transparent border-transparent text-[#6A737C] hover:bg-gray-50 hover:border-[#E3E6E8]'"
            @click="etapaSelecionada = ''"
          >
            Todas
          </button>
          <button
            v-for="etapa in etapas"
            :key="etapa.hash"
            class="px-3 py-1 rounded-full text-[12px] font-medium transition-all border cursor-pointer"
            :class="etapaSelecionada === etapa.label
              ? 'bg-violet-50 border-violet-200 text-[#6A42C2] font-semibold'
              : 'bg-transparent border-transparent text-[#6A737C] hover:bg-gray-50 hover:border-[#E3E6E8]'"
            @click="etapaSelecionada = etapa.label"
          >
            {{ etapa.label }}
          </button>
        </div>

        <span class="ml-auto text-[12px] text-[#9199A1] hidden sm:block">
          {{ jornadasFiltradas.length }} resultado{{ jornadasFiltradas.length !== 1 ? 's' : '' }}
        </span>
      </div>
    </div>

    <!-- Conteúdo -->
    <main class="max-w-[1100px] mx-auto px-7 py-8 pb-16">

      <!-- Carregando -->
      <div v-if="store.carregando" class="flex flex-col items-center justify-center py-16 gap-3 text-[#9199A1]">
        <i class="pi pi-spin pi-spinner text-[28px]" />
        <p class="text-[14px] m-0">Carregando jornadas...</p>
      </div>

      <!-- Região pedida ainda sem jornada publicada (não é filtro do usuário) -->
      <div v-else-if="regiaoSemConteudo" class="flex flex-col items-center justify-center py-16 text-center gap-4">
        <div class="w-16 h-16 bg-violet-50 rounded-full flex items-center justify-center text-[22px] text-[#6A42C2]">
          <i class="pi pi-compass" />
        </div>
        <p class="text-[16px] font-semibold text-[#3C3F41] m-0">
          As missões de {{ regiao!.nome }} estão sendo preparadas
        </p>
        <p class="text-[13px] text-[#9199A1] m-0 max-w-sm">
          {{ regiao!.area }} chega em breve. Enquanto isso, comece pelas jornadas que já estão no ar.
        </p>
        <RouterLink
          to="/ava/jornadas"
          class="px-4 py-2 rounded-lg bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[13px] font-semibold no-underline transition-colors"
        >
          Ver todas as jornadas
        </RouterLink>
      </div>

      <!-- Sem resultados (filtros do usuário) -->
      <div v-else-if="jornadasFiltradas.length === 0" class="flex flex-col items-center justify-center py-16 text-center gap-4">
        <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center text-[22px] text-[#BABFC4]">
          <i class="pi pi-search" />
        </div>
        <p class="text-[16px] font-semibold text-[#3C3F41] m-0">Nenhuma jornada encontrada</p>
        <p class="text-[13px] text-[#9199A1] m-0">Tente outros termos ou remova os filtros.</p>
        <button
          class="px-4 py-2 border border-[#E3E6E8] rounded-lg bg-white text-[13px] text-[#6A737C] cursor-pointer hover:border-[#BABFC4] hover:text-[#3C3F41] transition-all"
          @click="termoBusca = ''; etapaSelecionada = ''"
        >
          Limpar filtros
        </button>
      </div>

      <!-- Grid virtualizado -->
      <DynamicScroller
        v-else
        :items="rows"
        :min-item-size="260"
        key-field="key"
        page-mode
        class="!overflow-visible"
      >
        <template #default="{ item: row, active }">
          <DynamicScrollerItem
            :item="row"
            :active="active"
            :size-dependencies="[cols, row.items.length]"
          >
            <div class="grid gap-5 pb-5" :style="`grid-template-columns: repeat(${cols}, minmax(0, 1fr))`">
              <RouterLink
                v-for="jornada in row.items"
                :key="jornada.hash"
                :to="`/ava/jornadas/${jornada.hash}`"
                class="jornada-card bg-white border border-[#E3E6E8] rounded-xl overflow-hidden no-underline flex flex-col"
              >
                <!-- Capa -->
                <div class="h-24 flex items-center justify-center bg-gradient-to-br relative overflow-hidden" :class="coverClass(jornada.areaColor)">
                  <img v-if="jornada.capa" :src="jornada.capa" loading="lazy" decoding="async" class="absolute inset-0 w-full h-full object-cover" alt="" />
                  <i v-else class="pi pi-bookmark text-[28px] opacity-20 text-[#0C0D0E]" />
                  <span v-if="isFormador" class="absolute top-2.5 right-2.5 text-[10px] font-bold px-2 py-0.5 rounded-full z-10"
                    :class="jornada.publicada ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-gray-50 text-[#9199A1] border border-[#E3E6E8]'">
                    {{ jornada.publicada ? 'Publicada' : 'Rascunho' }}
                  </span>
                  <span
                    class="absolute bottom-2 left-2 flex items-center gap-1 text-[10px] font-semibold px-2 py-0.5 rounded-full z-10"
                    :class="jornada.restrita
                      ? 'bg-amber-50 text-amber-700 border border-amber-200'
                      : 'bg-emerald-50 text-emerald-700 border border-emerald-200'"
                  >
                    <i :class="jornada.restrita ? 'pi pi-lock' : 'pi pi-lock-open'" class="text-[10px]" />
                    {{ jornada.restrita ? 'Restrito' : 'Livre' }}
                  </span>
                </div>

                <!-- Body -->
                <div class="p-4 flex flex-col gap-2 flex-1">
                  <div class="flex gap-1.5 flex-wrap">
                    <span v-if="jornada.nivel" class="text-[10px] font-bold uppercase tracking-wide px-2 py-0.5 rounded-full" :class="nivelBadge[jornada.nivel] || 'bg-gray-100 text-gray-600'">
                      {{ nivelLabel[jornada.nivel] || jornada.nivel }}
                    </span>
                    <span class="text-[10px] text-[#9199A1] border border-[#E3E6E8] px-2 py-0.5 rounded-full">{{ jornada.etapa }}</span>
                  </div>

                  <h2 class="text-[14px] font-bold text-[#0C0D0E] leading-snug m-0">{{ jornada.titulo }}</h2>
                  <p class="text-[12px] text-[#6A737C] leading-relaxed line-clamp-2 m-0 flex-1">{{ jornada.descricao }}</p>

                  <!-- Progresso: só para professor autenticado e já iniciado -->
                  <div
                    v-if="!isFormador && authStore.isAuthenticated && store.getProgresso(jornada.hash) > 0"
                    class="flex items-center gap-2"
                  >
                    <div
                      class="flex-1 h-[5px] bg-[#E3E6E8] rounded-full overflow-hidden"
                      role="progressbar"
                      aria-label="Progresso na jornada"
                      aria-valuemin="0"
                      aria-valuemax="100"
                      :aria-valuenow="store.getProgresso(jornada.hash)"
                    >
                      <div class="h-full bg-[#6A42C2] rounded-full transition-all duration-500" :style="{ width: `${store.getProgresso(jornada.hash)}%` }" />
                    </div>
                    <span class="text-[11px] font-bold text-[#6A42C2] min-w-[28px]">{{ store.getProgresso(jornada.hash) }}%</span>
                  </div>

                  <!-- Footer -->
                  <div class="flex gap-3 flex-wrap pt-1 border-t border-gray-50 mt-auto">
                    <span class="flex items-center gap-1 text-[11px] text-[#9199A1]"><i class="pi pi-layers text-[11px]" /> {{ jornada.totalMissoes ?? jornada.missoes.length }} missões</span>
                    <span class="flex items-center gap-1 text-[11px] text-[#9199A1]"><i class="pi pi-clock text-[11px]" /> {{ jornada.duracao }}</span>
                  </div>

                  <!-- Ações rápidas (formador) -->
                  <div v-if="isFormador" class="flex gap-2 pt-1">
                    <RouterLink :to="`/ava/jornadas/${jornada.hash}/missoes`" class="inline-flex items-center gap-1.5 text-[11px] font-semibold px-2.5 py-1.5 rounded-md no-underline bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100 transition-colors" @click.stop>
                      <i class="pi pi-pencil" /> Missões
                    </RouterLink>
                    <RouterLink :to="`/ava/jornadas/${jornada.hash}/relatorios`" class="inline-flex items-center gap-1.5 text-[11px] font-semibold px-2.5 py-1.5 rounded-md no-underline bg-purple-50 text-purple-700 border border-purple-200 hover:bg-purple-100 transition-colors" @click.stop>
                      <i class="pi pi-chart-bar" /> Relatórios
                    </RouterLink>
                  </div>
                </div>
              </RouterLink>

              <!-- Placeholders para completar a última linha -->
              <div v-for="n in (cols - row.items.length)" :key="`pad-${n}`" />
            </div>
          </DynamicScrollerItem>
        </template>
      </DynamicScroller>

    </main>
  </div>
</template>

<style scoped>
.jornada-card {
  /* `translate` (não `transform`) evita o bug de recorte de cantos arredondados
     do Chrome quando o card está dentro do virtual scroller. */
  transition: box-shadow 0.16s ease, border-color 0.16s ease, translate 0.16s ease;
}
.jornada-card:hover {
  border-color: #cfc4ef;
  box-shadow: 0 14px 30px -8px rgba(106, 66, 194, 0.22), 0 4px 10px rgba(20, 20, 60, 0.06);
  translate: 0 -3px;
}
@media (prefers-reduced-motion: reduce) {
  .jornada-card { transition: none; }
  .jornada-card:hover { translate: none; }
}
</style>
