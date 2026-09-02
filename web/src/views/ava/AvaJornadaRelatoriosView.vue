<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRoute, RouterLink } from 'vue-router'
import { useJornadasStore } from '@/stores/jornadas'
import { api } from '@/services/api'

const route = useRoute()
const store = useJornadasStore()

interface JornadaInfo { hash: string; titulo: string }
interface AlunoProgresso {
  hash: string; nome: string; escola: string; progresso: number
  aulasConcluidas: number; totalAulas: number; ultimoAcesso: string | null
}

// Inicializa da store; se vazia (navegação direta), será preenchido via API no onMounted
const jornada = ref<JornadaInfo | null>(
  (store.getJornadaBySlug(route.params.hash as string) ??
   store.jornadas.find(t => t.hash === route.params.hash)) ?? null
)

const alunos     = ref<AlunoProgresso[]>([])
const carregando = ref(false)
const erro       = ref('')

onMounted(async () => {
  // Busca dados da jornada se não estava na store (navegação direta pela URL)
  if (!jornada.value) {
    try {
      const t = await api.get<JornadaInfo>(`/jornadas/${route.params.hash}`)
      jornada.value = { hash: t.hash, titulo: t.titulo }
    } catch { /* mantém null; página renderiza sem título */ }
  }

  carregando.value = true
  erro.value = ''
  try {
    const data = await api.get<AlunoProgresso[]>(
      `/jornadas/${route.params.hash}/relatorio-progresso`
    )
    alunos.value = data
  } catch (e: unknown) {
    erro.value = e instanceof Error ? e.message : 'Erro ao carregar relatório.'
  } finally {
    carregando.value = false
  }
})

const totalMatriculados  = computed(() => alunos.value.length)
const concluiram         = computed(() => alunos.value.filter(a => a.progresso === 100).length)
const emAndamento        = computed(() => alunos.value.filter(a => a.progresso > 0 && a.progresso < 100).length)
const naoIniciaram       = computed(() => alunos.value.filter(a => a.progresso === 0).length)
const mediaPct           = computed(() =>
  alunos.value.length
    ? Math.round(alunos.value.reduce((acc, a) => acc + a.progresso, 0) / alunos.value.length)
    : 0
)

const filtro = ref('')
const ordenacao = ref<'nome' | 'progresso' | 'acesso'>('progresso')

const alunosFiltrados = computed(() => {
  let lista = alunos.value
  if (filtro.value.trim()) {
    const t = filtro.value.toLowerCase()
    lista = lista.filter(a => a.nome.toLowerCase().includes(t) || a.escola.toLowerCase().includes(t))
  }
  return [...lista].sort((a, b) => {
    if (ordenacao.value === 'nome')   return a.nome.localeCompare(b.nome)
    if (ordenacao.value === 'acesso') return (b.ultimoAcesso ?? '').localeCompare(a.ultimoAcesso ?? '')
    return b.progresso - a.progresso
  })
})

function barColor(p: number) {
  if (p === 100) return '#22c55e'
  if (p >= 50)   return '#6A42C2'
  if (p > 0)     return '#f59e0b'
  return '#E3E6E8'
}

function statusClass(p: number) {
  if (p === 100) return 'bg-emerald-50 text-emerald-700 border border-emerald-200'
  if (p > 0)     return 'bg-amber-50 text-amber-700 border border-amber-200'
  return 'bg-gray-50 text-[#9199A1] border border-[#E3E6E8]'
}

function statusLabel(p: number) {
  if (p === 100) return 'Concluído'
  if (p > 0)     return `${p}%`
  return 'Não iniciou'
}

function formatarData(data: string | null) {
  if (!data) return '—'
  return new Date(data).toLocaleDateString('pt-BR', { day: '2-digit', month: 'short' })
}

function iniciais(nome: string) {
  return nome.split(' ').map(n => n[0]).slice(0, 2).join('')
}
</script>

<template>
  <div class="min-h-[calc(100vh-58px)] bg-[#F8F9F9]">

    <!-- Header -->
    <div class="bg-[#0C0D0E] py-7 px-0">
      <div class="max-w-[1100px] mx-auto px-7">
        <!-- Breadcrumb -->
        <nav class="flex items-center gap-1.5 mb-4">
          <RouterLink to="/ava" class="text-[12px] text-white/45 no-underline hover:text-white/85 transition-colors">AVA</RouterLink>
          <i class="pi pi-chevron-right text-[9px] text-white/20" />
          <RouterLink to="/ava/jornadas" class="text-[12px] text-white/45 no-underline hover:text-white/85 transition-colors">Jornadas</RouterLink>
          <i class="pi pi-chevron-right text-[9px] text-white/20" />
          <RouterLink v-if="jornada" :to="`/ava/jornadas/${jornada.hash}`" class="text-[12px] text-white/45 no-underline hover:text-white/85 transition-colors">{{ jornada.titulo }}</RouterLink>
          <span v-else class="text-[12px] text-white/45">...</span>
          <i class="pi pi-chevron-right text-[9px] text-white/20" />
          <span class="text-[12px] text-white/65 font-medium">Relatórios</span>
        </nav>

        <div class="flex items-end justify-between gap-4 flex-wrap">
          <div>
            <h1 class="flex items-center gap-2.5 text-[24px] font-extrabold text-white mb-1">
              <i class="pi pi-chart-bar text-[#6A42C2] text-[20px]" />
              Relatório de Progresso
            </h1>
            <p class="text-[13px] text-white/45 m-0">{{ jornada?.titulo ?? '...' }}</p>
          </div>
          <RouterLink
            v-if="jornada"
            :to="`/ava/jornadas/${jornada.hash}/missoes`"
            class="inline-flex items-center gap-1.5 bg-white/8 border border-white/12 hover:bg-white/14 hover:border-white/25 text-white/70 hover:text-white text-[13px] font-semibold px-4 py-2.5 rounded-lg no-underline transition-all shrink-0"
          >
            <i class="pi pi-pencil" /> Editar jornada
          </RouterLink>
        </div>
      </div>
    </div>

    <div class="max-w-[1100px] mx-auto px-7 py-8 pb-16 flex flex-col gap-9">

      <!-- Estado de carregamento -->
      <div v-if="carregando" class="flex flex-col items-center justify-center py-24 gap-4 text-[#9199A1]">
        <i class="pi pi-spin pi-spinner text-3xl text-[#6A42C2]" />
        <p class="text-[14px] m-0">Carregando relatório...</p>
      </div>

      <!-- Estado de erro -->
      <div v-else-if="erro" class="bg-red-50 border border-red-200 rounded-xl p-6 flex items-center gap-3 text-red-700">
        <i class="pi pi-exclamation-triangle text-xl shrink-0" />
        <p class="text-[14px] m-0">{{ erro }}</p>
      </div>

      <template v-else>

        <!-- Stats -->
        <section class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
          <div class="bg-white border border-[#E3E6E8] rounded-xl p-5 flex items-center gap-3.5 hover:shadow-md transition-shadow">
            <div class="w-10 h-10 rounded-[9px] bg-blue-50 flex items-center justify-center text-blue-500 text-[17px] shrink-0"><i class="pi pi-users" /></div>
            <div><p class="text-[26px] font-extrabold text-[#0C0D0E] leading-none m-0">{{ totalMatriculados }}</p><p class="text-[12px] text-[#9199A1] mt-1 m-0">Matriculados</p></div>
          </div>
          <div class="bg-white border border-[#E3E6E8] rounded-xl p-5 flex items-center gap-3.5 hover:shadow-md transition-shadow">
            <div class="w-10 h-10 rounded-[9px] bg-emerald-50 flex items-center justify-center text-emerald-500 text-[17px] shrink-0"><i class="pi pi-check-circle" /></div>
            <div><p class="text-[26px] font-extrabold text-[#0C0D0E] leading-none m-0">{{ concluiram }}</p><p class="text-[12px] text-[#9199A1] mt-1 m-0">Concluíram</p></div>
          </div>
          <div class="bg-white border border-[#E3E6E8] rounded-xl p-5 flex items-center gap-3.5 hover:shadow-md transition-shadow">
            <div class="w-10 h-10 rounded-[9px] bg-violet-50 flex items-center justify-center text-[#6A42C2] text-[17px] shrink-0"><i class="pi pi-sync" /></div>
            <div><p class="text-[26px] font-extrabold text-[#0C0D0E] leading-none m-0">{{ emAndamento }}</p><p class="text-[12px] text-[#9199A1] mt-1 m-0">Em andamento</p></div>
          </div>
          <div class="bg-white border border-[#E3E6E8] rounded-xl p-5 flex items-center gap-3.5 hover:shadow-md transition-shadow">
            <div class="w-10 h-10 rounded-[9px] bg-gray-100 flex items-center justify-center text-[#9199A1] text-[17px] shrink-0"><i class="pi pi-ban" /></div>
            <div><p class="text-[26px] font-extrabold text-[#0C0D0E] leading-none m-0">{{ naoIniciaram }}</p><p class="text-[12px] text-[#9199A1] mt-1 m-0">Não iniciaram</p></div>
          </div>
          <div class="bg-white border border-[#E3E6E8] rounded-xl p-5 flex flex-col gap-2 hover:shadow-md transition-shadow col-span-2 sm:col-span-1">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-[9px] bg-purple-50 flex items-center justify-center text-purple-500 text-[17px] shrink-0"><i class="pi pi-percentage" /></div>
              <div><p class="text-[26px] font-extrabold text-[#0C0D0E] leading-none m-0">{{ mediaPct }}%</p><p class="text-[12px] text-[#9199A1] mt-1 m-0">Média de conclusão</p></div>
            </div>
            <div class="h-1 bg-[#E3E6E8] rounded-full overflow-hidden">
              <div class="h-full bg-purple-500 rounded-full transition-all duration-500" :style="{ width: `${mediaPct}%` }" />
            </div>
          </div>
        </section>

        <!-- Distribuição -->
        <section class="bg-white border border-[#E3E6E8] rounded-xl p-6">
          <h2 class="text-[16px] font-bold text-[#0C0D0E] mb-4">Distribuição de progresso</h2>
          <div class="flex flex-col gap-3.5">
            <div class="flex items-center gap-3">
              <span class="text-[13px] text-[#6A737C] w-40 shrink-0">Concluído (100%)</span>
              <div class="flex-1 h-2.5 bg-gray-100 rounded-full overflow-hidden">
                <div class="h-full bg-emerald-500 rounded-full transition-all duration-500" :style="{ width: totalMatriculados ? `${(concluiram / totalMatriculados) * 100}%` : '0%' }" />
              </div>
              <span class="text-[13px] font-bold text-[#3C3F41] w-7 text-right">{{ concluiram }}</span>
            </div>
            <div class="flex items-center gap-3">
              <span class="text-[13px] text-[#6A737C] w-40 shrink-0">Em andamento</span>
              <div class="flex-1 h-2.5 bg-gray-100 rounded-full overflow-hidden">
                <div class="h-full bg-[#6A42C2] rounded-full transition-all duration-500" :style="{ width: totalMatriculados ? `${(emAndamento / totalMatriculados) * 100}%` : '0%' }" />
              </div>
              <span class="text-[13px] font-bold text-[#3C3F41] w-7 text-right">{{ emAndamento }}</span>
            </div>
            <div class="flex items-center gap-3">
              <span class="text-[13px] text-[#6A737C] w-40 shrink-0">Não iniciaram</span>
              <div class="flex-1 h-2.5 bg-gray-100 rounded-full overflow-hidden">
                <div class="h-full bg-gray-300 rounded-full transition-all duration-500" :style="{ width: totalMatriculados ? `${(naoIniciaram / totalMatriculados) * 100}%` : '0%' }" />
              </div>
              <span class="text-[13px] font-bold text-[#3C3F41] w-7 text-right">{{ naoIniciaram }}</span>
            </div>
          </div>
        </section>

        <!-- Tabela -->
        <section class="bg-white border border-[#E3E6E8] rounded-xl overflow-hidden">
          <div class="flex items-center justify-between px-6 py-5 border-b border-gray-100 flex-wrap gap-3">
            <h2 class="text-[16px] font-bold text-[#0C0D0E] m-0">Progresso por professor</h2>
            <div class="flex items-center gap-2.5 flex-wrap">
              <div class="flex items-center gap-2 border border-[#E3E6E8] rounded-lg px-3 bg-[#F8F9F9] text-[#9199A1] text-[13px]">
                <i class="pi pi-search" />
                <input v-model="filtro" class="border-none bg-transparent outline-none py-2 text-[13px] text-[#3C3F41] w-48" placeholder="Buscar por nome ou escola..." />
              </div>
              <select v-model="ordenacao" class="border border-[#E3E6E8] rounded-lg px-3 py-2 text-[13px] text-[#3C3F41] bg-[#F8F9F9] outline-none cursor-pointer">
                <option value="progresso">Ordenar por progresso</option>
                <option value="nome">Ordenar por nome</option>
                <option value="acesso">Ordenar por último acesso</option>
              </select>
            </div>
          </div>

          <!-- Estado vazio -->
          <div v-if="alunos.length === 0" class="flex flex-col items-center justify-center py-16 gap-3 text-[#9199A1]">
            <i class="pi pi-users text-3xl" />
            <p class="text-[14px] m-0">Nenhum professor inscrito nesta jornada ainda.</p>
          </div>

          <div v-else class="overflow-x-auto">
            <table class="w-full border-collapse min-w-[640px]">
              <thead>
                <tr>
                  <th class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider text-[#9199A1] text-left bg-gray-50 border-b border-gray-100">Professor(a)</th>
                  <th class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider text-[#9199A1] text-left bg-gray-50 border-b border-gray-100">Escola</th>
                  <th class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider text-[#9199A1] text-left bg-gray-50 border-b border-gray-100">Progresso</th>
                  <th class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider text-[#9199A1] text-left bg-gray-50 border-b border-gray-100">Aulas</th>
                  <th class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider text-[#9199A1] text-left bg-gray-50 border-b border-gray-100">Status</th>
                  <th class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider text-[#9199A1] text-left bg-gray-50 border-b border-gray-100">Último acesso</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="aluno in alunosFiltrados" :key="aluno.hash" class="border-b border-gray-50 last:border-b-0 hover:bg-[#F8F9F9] transition-colors">
                  <td class="px-4 py-3">
                    <div class="flex items-center gap-2.5">
                      <div class="w-8 h-8 rounded-full bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center text-white text-[11px] font-bold shrink-0">{{ iniciais(aluno.nome) }}</div>
                      <span class="text-[13px] font-medium text-[#0C0D0E]">{{ aluno.nome }}</span>
                    </div>
                  </td>
                  <td class="px-4 py-3 text-[12px] text-[#6A737C]">{{ aluno.escola || '—' }}</td>
                  <td class="px-4 py-3">
                    <div class="flex items-center gap-2 min-w-[120px]">
                      <div class="flex-1 h-1.5 bg-[#E3E6E8] rounded-full overflow-hidden">
                        <div class="h-full rounded-full transition-all duration-500" :style="{ width: `${aluno.progresso}%`, background: barColor(aluno.progresso) }" />
                      </div>
                      <span class="text-[12px] font-semibold text-[#6A737C] min-w-[32px]">{{ aluno.progresso }}%</span>
                    </div>
                  </td>
                  <td class="px-4 py-3 text-[12px] text-[#9199A1]">{{ aluno.aulasConcluidas }}/{{ aluno.totalAulas }}</td>
                  <td class="px-4 py-3">
                    <span class="inline-block text-[11px] font-semibold px-2.5 py-0.5 rounded-full whitespace-nowrap" :class="statusClass(aluno.progresso)">
                      {{ statusLabel(aluno.progresso) }}
                    </span>
                  </td>
                  <td class="px-4 py-3 text-[12px] text-[#9199A1]">{{ formatarData(aluno.ultimoAcesso) }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <p v-if="alunos.length > 0" class="px-6 py-3 text-[12px] text-[#9199A1] border-t border-gray-100 m-0">
            {{ alunosFiltrados.length }} de {{ totalMatriculados }} professores
          </p>
        </section>

      </template>
    </div>
  </div>
</template>
