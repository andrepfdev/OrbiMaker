<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import { useJornadasStore } from '@/stores/jornadas'
import { useAuthStore } from '@/stores/auth'

const store = useJornadasStore()
const authStore = useAuthStore()

const primeiroNomeUsuario = computed(() => authStore.user?.name.split(" ").slice(0, 2).join(" ") || 'Professor(a)')
const isFormador = computed(() => authStore.user?.role === 'formador')

onMounted(async () => {
  if (isFormador.value) {
    await store.carregarMinhasJornadas()
  } else {
    await store.carregarJornadas()
  }
})

const jornadasDisponiveis = computed(() => store.jornadasPublicadas.length)
const jornadasEmAndamento = computed(() =>
  store.jornadasPublicadas.filter(t => { const p = store.getProgresso(t.hash); return p > 0 && p < 100 }).length
)
const jornadasConcluidas = computed(() =>
  store.jornadasPublicadas.filter(t => store.getProgresso(t.hash) === 100).length
)

const emAndamento = computed(() =>
  store.jornadasPublicadas.filter(t => { const p = store.getProgresso(t.hash); return p > 0 && p < 100 }).slice(0, 3)
)
const jornadasConcluidasList = computed(() =>
  store.jornadasPublicadas.filter(t => store.getProgresso(t.hash) === 100).slice(0, 3)
)
const paraIniciar = computed(() =>
  store.jornadasPublicadas.filter(t => store.getProgresso(t.hash) === 0).slice(0, 3)
)

const termoBusca = ref('')
const minhasJornadas = computed(() => {
  const termo = termoBusca.value.toLowerCase().trim()
  if (!termo) return store.jornadasDoFormador
  return store.jornadasDoFormador.filter(t =>
    t.titulo.toLowerCase().includes(termo) ||
    t.area.toLowerCase().includes(termo) ||
    t.etapa.toLowerCase().includes(termo)
  )
})
const jornadasPublicadasFormador = computed(() => store.jornadasDoFormador.filter(t => t.publicada).length)
const jornadasRascunho = computed(() => store.jornadasDoFormador.filter(t => !t.publicada).length)

const coverMap: Record<string, string> = {
  green:  'from-emerald-50 to-emerald-100',
  blue:   'from-blue-50 to-blue-100',
  teal:   'from-teal-50 to-teal-100',
  amber:  'from-amber-50 to-amber-100',
  red:    'from-red-50 to-red-100',
  purple: 'from-purple-50 to-purple-100',
}

const badgeMap: Record<string, string> = {
  green:  'bg-emerald-50 text-emerald-700 border border-emerald-200',
  blue:   'bg-blue-50 text-blue-700 border border-blue-200',
  teal:   'bg-teal-50 text-teal-700 border border-teal-200',
  amber:  'bg-amber-50 text-amber-700 border border-amber-200',
  red:    'bg-red-50 text-red-700 border border-red-200',
  purple: 'bg-purple-50 text-purple-700 border border-purple-200',
}


</script>

<template>
  <div class="min-h-[calc(100vh-58px)] bg-[#F8F9F9]">

    <!-- Hero -->
    <section class="h-[320px] md:h-[280px] bg-gradient-to-br from-[#fffbeb] to-[#fffbeb66] border-b border-gray-800/5 px-0 py-10 relative overflow-hidden">
      <!-- Background image -->
      <div class="absolute right-0 top-0 bottom-0 w-full md:w-1/3 opacity-10 md:opacity-30 mix-blend-multiply pointer-events-none" style="background-image: url('/orbi/pattern-orbit.svg'); background-size: cover; background-position: center; mask-image: linear-gradient(to right, transparent, black); -webkit-mask-image: linear-gradient(to right, transparent, black);"></div>

      <div class="max-w-[1100px] mx-auto py-7 px-7 pb-24 md:pb-7 flex items-end justify-between gap-6 flex-wrap relative z-10">
        <div>
          <p class="flex items-center gap-1.5 text-[11px] font-bold text-[#0005] uppercase tracking-widest mb-2">
            <i class="pi pi-sun" />
            Bem-vindo(a) de volta
          </p>
          <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-600 leading-tight mb-2 ">Olá, <span class="underline decoration-pink-500">{{ primeiroNomeUsuario }}</span>!</h1>
          <p class="text-base text-black/50 max-w-md leading-relaxed ">
            {{ isFormador
              ? 'Gerencie suas jornadas e acompanhe o progresso dos professores.'
              : 'Continue sua jornada de formação. Cada aula é um passo a mais.' }}
          </p>
        </div>
        <RouterLink
          to="/ava/jornadas"
          class="inline-flex items-center gap-2 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[13px] font-semibold px-5 py-2.5 rounded-lg no-underline transition-colors shrink-0"
        >
          <i class="pi pi-bookmark" />
          {{ isFormador ? 'Gerenciar Jornadas' : 'Ver todas as jornadas' }}
        </RouterLink>
      </div>
    </section>

    <div class="max-w-[1100px] mx-auto px-7 py-8 flex flex-col gap-10 pb-16">

      <!-- Stats -->
      <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <template v-if="!isFormador">
          <div class="bg-white border border-[#E3E6E8] rounded-xl p-5 flex items-center gap-4 hover:shadow-md transition-shadow">
            <div class="w-11 h-11 rounded-[10px] bg-blue-50 flex items-center justify-center text-blue-500 text-lg shrink-0"><i class="pi pi-bookmark" /></div>
            <div><p class="text-[26px] font-extrabold text-[#0C0D0E] leading-none">{{ jornadasDisponiveis }}</p><p class="text-[12px] text-[#9199A1] mt-1">Jornadas disponíveis</p></div>
          </div>
          <div class="bg-white border border-[#E3E6E8] rounded-xl p-5 flex items-center gap-4 hover:shadow-md transition-shadow">
            <div class="w-11 h-11 rounded-[10px] bg-violet-50 flex items-center justify-center text-[#6A42C2] text-lg shrink-0"><i class="pi pi-sync" /></div>
            <div><p class="text-[26px] font-extrabold text-[#0C0D0E] leading-none">{{ jornadasEmAndamento }}</p><p class="text-[12px] text-[#9199A1] mt-1">Em andamento</p></div>
          </div>
          <div class="bg-white border border-[#E3E6E8] rounded-xl p-5 flex items-center gap-4 hover:shadow-md transition-shadow">
            <div class="w-11 h-11 rounded-[10px] bg-emerald-50 flex items-center justify-center text-emerald-500 text-lg shrink-0"><i class="pi pi-check-circle" /></div>
            <div><p class="text-[26px] font-extrabold text-[#0C0D0E] leading-none">{{ jornadasConcluidas }}</p><p class="text-[12px] text-[#9199A1] mt-1">Concluídas</p></div>
          </div>
        </template>
        <template v-else>
          <div class="bg-white border border-[#E3E6E8] rounded-xl p-5 flex items-center gap-4 hover:shadow-md transition-shadow">
            <div class="w-11 h-11 rounded-[10px] bg-purple-50 flex items-center justify-center text-purple-500 text-lg shrink-0"><i class="pi pi-list" /></div>
            <div><p class="text-[26px] font-extrabold text-[#0C0D0E] leading-none">{{ minhasJornadas.length }}</p><p class="text-[12px] text-[#9199A1] mt-1">Minhas jornadas</p></div>
          </div>
          <div class="bg-white border border-[#E3E6E8] rounded-xl p-5 flex items-center gap-4 hover:shadow-md transition-shadow">
            <div class="w-11 h-11 rounded-[10px] bg-emerald-50 flex items-center justify-center text-emerald-500 text-lg shrink-0"><i class="pi pi-globe" /></div>
            <div><p class="text-[26px] font-extrabold text-[#0C0D0E] leading-none">{{ jornadasPublicadasFormador }}</p><p class="text-[12px] text-[#9199A1] mt-1">Publicadas</p></div>
          </div>
          <div class="bg-white border border-[#E3E6E8] rounded-xl p-5 flex items-center gap-4 hover:shadow-md transition-shadow">
            <div class="w-11 h-11 rounded-[10px] bg-violet-50 flex items-center justify-center text-[#6A42C2] text-lg shrink-0"><i class="pi pi-file-edit" /></div>
            <div><p class="text-[26px] font-extrabold text-[#0C0D0E] leading-none">{{ jornadasRascunho }}</p><p class="text-[12px] text-[#9199A1] mt-1">Rascunhos</p></div>
          </div>
        </template>
      </section>

      <!-- Professor: continuar estudando -->
      <template v-if="!isFormador">
        <section v-if="emAndamento.length > 0">
          <div class="flex items-center justify-between mb-4">
            <h2 class="text-[17px] font-bold text-[#0C0D0E]">Continuar estudando</h2>
            <RouterLink to="/ava/jornadas" class="flex items-center gap-1.5 text-[13px] text-[#6A42C2] no-underline font-medium hover:opacity-75 transition-opacity">
              Ver todas <i class="pi pi-arrow-right text-[11px]" />
            </RouterLink>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <RouterLink
              v-for="jornada in emAndamento"
              :key="jornada.hash"
              :to="`/ava/jornadas/${jornada.hash}/missoes`"
              class="bg-white border border-[#E3E6E8] rounded-xl overflow-hidden no-underline hover:border-[#BABFC4] hover:shadow-lg hover:-translate-y-0.5 transition-all block"
            >
              <div class="h-24 flex items-center justify-center bg-gradient-to-br relative overflow-hidden" :class="coverMap[jornada.areaColor] || 'from-gray-50 to-gray-100'">
                <img v-if="jornada.capa" :src="jornada.capa" class="absolute inset-0 w-full h-full object-cover" alt="" />
                <i v-else class="pi pi-play-circle text-[30px] opacity-20 text-[#0C0D0E]" />
              </div>
              <div class="p-4">
                <span class="text-[10px] font-bold uppercase tracking-wide px-2 py-0.5 rounded-full" :class="badgeMap[jornada.areaColor] || 'bg-gray-50 text-gray-700 border border-gray-200'">{{ jornada.area }}</span>
                <h3 class="text-[14px] font-semibold text-[#0C0D0E] mt-2 mb-2 leading-snug">{{ jornada.titulo }}</h3>
                <div class="flex items-center gap-2 mb-1.5">
                  <div class="flex-1 h-[5px] bg-[#E3E6E8] rounded-full overflow-hidden">
                    <div class="h-full bg-[#6A42C2] rounded-full transition-all duration-500" :style="{ width: `${store.getProgresso(jornada.hash)}%` }" />
                  </div>
                  <span class="text-[11px] font-bold text-[#6A42C2] min-w-[28px] text-right">{{ store.getProgresso(jornada.hash) }}%</span>
                </div>
                <p class="text-[11px] text-[#9199A1] m-0">{{ store.getTotalAulas(jornada) }} aulas · {{ jornada.duracao }}</p>
              </div>
            </RouterLink>
          </div>
        </section>

        <!-- Concluídas -->
        <section v-if="jornadasConcluidasList.length > 0">
          <div class="flex items-center justify-between mb-4">
            <h2 class="text-[17px] font-bold text-[#0C0D0E]">Concluídas</h2>
            <RouterLink to="/ava/jornadas" class="flex items-center gap-1.5 text-[13px] text-[#6A42C2] no-underline font-medium hover:opacity-75 transition-opacity">
              Ver todas <i class="pi pi-arrow-right text-[11px]" />
            </RouterLink>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <RouterLink
              v-for="jornada in jornadasConcluidasList"
              :key="jornada.hash"
              :to="`/ava/jornadas/${jornada.hash}`"
              class="bg-white border border-[#E3E6E8] rounded-xl overflow-hidden no-underline hover:border-[#BABFC4] hover:shadow-lg hover:-translate-y-0.5 transition-all block"
            >
              <div class="h-24 flex items-center justify-center bg-gradient-to-br relative overflow-hidden" :class="coverMap[jornada.areaColor] || 'from-gray-50 to-gray-100'">
                <img v-if="jornada.capa" :src="jornada.capa" class="absolute inset-0 w-full h-full object-cover" alt="" />
                <i v-else class="pi pi-check-circle text-[30px] opacity-20 text-[#0C0D0E]" />
                <span class="absolute top-2 right-2 text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 z-10">
                  Concluída
                </span>
              </div>
              <div class="p-4">
                <span class="text-[10px] font-bold uppercase tracking-wide px-2 py-0.5 rounded-full" :class="badgeMap[jornada.areaColor] || 'bg-gray-50 text-gray-700 border border-gray-200'">{{ jornada.area }}</span>
                <h3 class="text-[14px] font-semibold text-[#0C0D0E] mt-2 mb-2 leading-snug">{{ jornada.titulo }}</h3>
                <div class="flex items-center gap-2 mb-1.5">
                  <div class="flex-1 h-[5px] bg-[#E3E6E8] rounded-full overflow-hidden">
                    <div class="h-full bg-emerald-500 rounded-full" style="width: 100%" />
                  </div>
                  <span class="text-[11px] font-bold text-emerald-600 min-w-[28px] text-right">100%</span>
                </div>
                <p class="text-[11px] text-[#9199A1] m-0">{{ store.getTotalAulas(jornada) }} aulas · {{ jornada.duracao }}</p>
              </div>
            </RouterLink>
          </div>
        </section>

        <section v-if="paraIniciar.length > 0">
          <div class="flex items-center justify-between mb-4">
            <h2 class="text-[17px] font-bold text-[#0C0D0E]">Começar agora</h2>
            <RouterLink to="/ava/jornadas" class="flex items-center gap-1.5 text-[13px] text-[#6A42C2] no-underline font-medium hover:opacity-75 transition-opacity">
              Ver todas <i class="pi pi-arrow-right text-[11px]" />
            </RouterLink>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <RouterLink
              v-for="jornada in paraIniciar"
              :key="jornada.hash"
              :to="`/ava/jornadas/${jornada.hash}`"
              class="bg-white border border-[#E3E6E8] rounded-xl overflow-hidden no-underline hover:border-[#BABFC4] hover:shadow-lg hover:-translate-y-0.5 transition-all block"
            >
              <div class="h-24 flex items-center justify-center bg-gradient-to-br relative overflow-hidden" :class="coverMap[jornada.areaColor] || 'from-gray-50 to-gray-100'">
                <img v-if="jornada.capa" :src="jornada.capa" class="absolute inset-0 w-full h-full object-cover" alt="" />
                <i v-else class="pi pi-bookmark text-[30px] opacity-20 text-[#0C0D0E]" />
              </div>
              <div class="p-4">
                <span class="text-[10px] font-bold uppercase tracking-wide px-2 py-0.5 rounded-full" :class="badgeMap[jornada.areaColor] || 'bg-gray-50 text-gray-700 border border-gray-200'">{{ jornada.area }}</span>
                <h3 class="text-[14px] font-semibold text-[#0C0D0E] mt-2 mb-1.5 leading-snug">{{ jornada.titulo }}</h3>
                <p class="text-[12px] text-[#6A737C] mb-2 leading-relaxed line-clamp-2">{{ jornada.descricao }}</p>
                <p class="text-[11px] text-[#9199A1] m-0">{{ store.getTotalAulas(jornada) }} aulas · {{ jornada.duracao }} · {{ jornada.formador }}</p>
              </div>
            </RouterLink>
          </div>
        </section>
      </template>

      <!-- Formador: minhas jornadas -->
      <template v-else>
        <section>
          <div class="flex flex-col sm:flex-row sm:items-center gap-3 mb-5">
            <h2 class="text-[17px] font-bold text-[#0C0D0E] shrink-0">Minhas jornadas</h2>
            <!-- Search -->
            <div class="relative flex-1 max-w-xs">
              <i class="pi pi-search absolute left-3 top-1/2 -translate-y-1/2 text-[#9199A1] text-[13px] pointer-events-none" />
              <input
                v-model="termoBusca"
                type="text"
                placeholder="Buscar jornada..."
                class="w-full pl-9 pr-3 py-2 border border-[#E3E6E8] rounded-lg text-[13px] text-[#3C3F41] bg-white outline-none focus:border-[#6A42C2] transition-colors"
              />
            </div>
            <div class="flex items-center gap-3 sm:ml-auto">
              <RouterLink to="/ava/jornadas" class="flex items-center gap-1.5 text-[13px] text-[#6A42C2] no-underline font-medium hover:opacity-75 transition-opacity shrink-0">
                Ver todas <i class="pi pi-arrow-right text-[11px]" />
              </RouterLink>
              <RouterLink to="/ava/jornadas/nova" class="inline-flex items-center gap-1.5 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[13px] font-semibold px-3.5 py-2 rounded-lg no-underline transition-colors shrink-0">
                <i class="pi pi-plus" /> Nova jornada
              </RouterLink>
            </div>
          </div>

          <!-- Cards -->
          <div v-if="minhasJornadas.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <RouterLink
              v-for="jornada in minhasJornadas"
              :key="jornada.hash"
              :to="`/ava/jornadas/${jornada.hash}`"
              class="bg-white border border-[#E3E6E8] rounded-xl overflow-hidden no-underline hover:border-[#BABFC4] hover:shadow-lg hover:-translate-y-0.5 transition-all block"
            >
              <!-- Capa / cover -->
              <div class="h-24 flex items-center justify-center bg-gradient-to-br relative overflow-hidden" :class="coverMap[jornada.areaColor] ?? 'from-gray-50 to-gray-100'">
                <img v-if="jornada.capa" :src="jornada.capa" class="absolute inset-0 w-full h-full object-cover" alt="" />
                <i v-else class="pi pi-bookmark text-[30px] opacity-20 text-[#0C0D0E]" />
                <span class="absolute top-2.5 right-2.5 text-[10px] font-bold px-2 py-0.5 rounded-full z-10"
                  :class="jornada.publicada
                    ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                    : 'bg-gray-100 text-[#9199A1] border border-[#E3E6E8]'">
                  {{ jornada.publicada ? 'Publicada' : 'Rascunho' }}
                </span>
              </div>
              <div class="p-4">
                <span class="text-[10px] font-bold uppercase tracking-wide px-2 py-0.5 rounded-full" :class="badgeMap[jornada.areaColor] ?? 'bg-gray-50 text-gray-700 border border-gray-200'">{{ jornada.area }}</span>
                <h3 class="text-[14px] font-semibold text-[#0C0D0E] mt-2 mb-1.5 leading-snug">{{ jornada.titulo }}</h3>
                <p class="text-[11px] text-[#9199A1] m-0">{{ jornada.etapa }} · {{ jornada.totalMissoes ?? 0 }} missões · {{ store.getTotalAulas(jornada) }} aulas</p>
              </div>
            </RouterLink>
          </div>

          <!-- Empty state -->
          <div v-else class="flex flex-col items-center justify-center py-16 text-[#9199A1] gap-3">
            <i class="pi pi-search text-[32px] text-[#BABFC4]" />
            <p class="m-0 text-[14px]">{{ termoBusca ? 'Nenhuma jornada encontrada.' : 'Você ainda não criou nenhuma jornada.' }}</p>
            <RouterLink v-if="!termoBusca" to="/ava/jornadas/nova" class="inline-flex items-center gap-1.5 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[13px] font-semibold px-4 py-2 rounded-lg no-underline transition-colors mt-1">
              <i class="pi pi-plus" /> Criar primeira jornada
            </RouterLink>
          </div>
        </section>
      </template>

    </div>
  </div>
</template>
