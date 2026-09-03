<script setup lang="ts">
import { onMounted, ref, computed, watch } from 'vue'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import { useRankingStore } from '@/stores/ranking'
import { anosEscolares } from '@/data/anosEscolares'
import { getAvatarPreset } from '@/data/avatares'

const store = useRankingStore()

const busca = ref('')
const fMunicipio = ref<string>('todos')
const fEscola = ref<string>('todas')
const fAno = ref<string>('todos')

const opcoesMunicipio = computed(() => [
  { hash: 'todos', rotulo: 'Todos os municípios' },
  ...store.municipios.map((m) => ({ hash: m.hash, rotulo: `${m.nome} — ${m.uf}` })),
])

const opcoesEscola = computed(() => {
  const base =
    fMunicipio.value !== 'todos'
      ? store.escolas.filter((e) => e.municipio_hash === fMunicipio.value)
      : store.escolas
  return [
    { hash: 'todas', rotulo: 'Todas as escolas' },
    ...base.map((e) => ({ hash: e.hash, rotulo: e.nome })),
  ]
})

const opcoesAno = [{ code: 'todos', label: 'Todos os anos' }, ...anosEscolares]

watch(fMunicipio, () => {
  if (!opcoesEscola.value.some((e) => e.hash === fEscola.value)) {
    fEscola.value = 'todas'
  }
})

const filtrados = computed(() => {
  const t = busca.value.trim().toLowerCase()
  return store.dados.filter((a) => {
    if (fMunicipio.value !== 'todos' && a.municipio_hash !== fMunicipio.value) return false
    if (fEscola.value !== 'todas' && a.escola_hash !== fEscola.value) return false
    if (fAno.value !== 'todos' && a.ano !== fAno.value) return false
    if (t && !a.nome.toLowerCase().includes(t)) return false
    return true
  })
})

const temFiltro = computed(
  () =>
    !!busca.value.trim() ||
    fMunicipio.value !== 'todos' ||
    fEscola.value !== 'todas' ||
    fAno.value !== 'todos',
)
function limparFiltros() {
  busca.value = ''
  fMunicipio.value = 'todos'
  fEscola.value = 'todas'
  fAno.value = 'todos'
}

const minhaLinha = computed(() => store.dados.find((a) => a.eu) ?? null)

const corMedalha = ['#e8a400', '#98a2b3', '#c17a45'] // ouro · prata · bronze

function fmt(n: number): string {
  return n.toLocaleString('pt-BR')
}
function personagemThumb(id: string | null): string | null {
  return id ? (getAvatarPreset(id)?.thumb ?? null) : null
}
function iniciais(nome: string): string {
  return (
    nome
      .split(' ')
      .filter(Boolean)
      .map((p) => p[0])
      .slice(0, 2)
      .join('')
      .toUpperCase() || '?'
  )
}
function irParaMinhaLinha() {
  if (!minhaLinha.value) return
  document
    .getElementById(`aluno-${minhaLinha.value.hash}`)
    ?.scrollIntoView({ behavior: 'smooth', block: 'center' })
}

onMounted(() => store.carregar())
</script>

<template>
  <div class="min-h-[calc(100vh-58px)] bg-[#F8F9F9]">
    <div class="max-w-[1100px] mx-auto px-6 py-8 flex flex-col gap-6">
      <!-- Cabeçalho -->
      <div class="flex items-center gap-3">
        <img src="/orbi/estrela_sm.png" alt="" class="w-8 h-8 shrink-0 -translate-y-1.5" />
        <div>
          <h1 class="text-[26px] font-extrabold text-[#1b1b4b] m-0 tracking-tight">Ranking Orbi Maker</h1>
          <p class="text-[14px] text-[#5b6470] mt-1 m-0">
            Todos os Makers, do maior XP para o menor. {{ store.total }} aluno{{ store.total === 1 ? '' : 's' }} no placar.
          </p>
        </div>
      </div>

      <!-- Sua posição -->
      <div
        v-if="minhaLinha"
        class="flex flex-wrap items-center gap-x-4 gap-y-1 bg-[#f2effc] border border-[#e3d9fb] rounded-2xl px-5 py-4"
      >
        <span class="text-[12px] font-bold uppercase tracking-wide text-[#6a42c2]">Sua posição</span>
        <span class="text-[20px] font-extrabold text-[#1b1b4b] tabular-nums">{{ minhaLinha.posicao }}º</span>
        <span class="inline-flex items-center gap-1.5 text-[14px] font-bold text-[#1b1b4b]">
          <img src="/orbi/estrela_sm.png" alt="" class="w-4 h-4" />
          {{ fmt(minhaLinha.xp) }} XP
        </span>
        <button
          class="ml-auto text-[13px] font-semibold text-[#6a42c2] hover:underline cursor-pointer bg-transparent border-none p-0"
          @click="irParaMinhaLinha"
        >
          Ver na tabela
        </button>
      </div>

      <!-- Filtros -->
      <div class="flex flex-wrap items-center gap-3">
        <InputText v-model="busca" placeholder="Buscar aluno pelo nome" class="flex-1 min-w-[200px]" />
        <Select
          v-model="fMunicipio"
          :options="opcoesMunicipio"
          option-label="rotulo"
          option-value="hash"
          class="w-[190px]"
        />
        <Select
          v-model="fEscola"
          :options="opcoesEscola"
          option-label="rotulo"
          option-value="hash"
          filter
          class="w-[190px]"
        />
        <Select
          v-model="fAno"
          :options="opcoesAno"
          option-label="label"
          option-value="code"
          class="w-[170px]"
        />
        <button
          v-if="temFiltro"
          class="text-[13px] font-semibold text-[#6A737C] hover:text-[#1b1b4b] cursor-pointer bg-transparent border-none"
          @click="limparFiltros"
        >
          Limpar
        </button>
      </div>

      <!-- Estados -->
      <div v-if="store.carregando" class="flex items-center gap-2 text-[13px] text-[#6A737C] px-1">
        <i class="pi pi-spin pi-spinner" /> Carregando ranking…
      </div>
      <div v-else-if="store.erro" class="text-[13px] text-red-600 px-1">{{ store.erro }}</div>
      <div
        v-else-if="!filtrados.length"
        class="bg-white border border-[#EAECF0] rounded-2xl px-6 py-14 text-center"
      >
        <i class="pi pi-users text-[28px] text-[#C9CED4]" />
        <p class="text-[14px] font-semibold text-[#1b1b4b] mt-3 mb-1">
          {{ temFiltro ? 'Nenhum aluno com esses filtros' : 'Ainda não há alunos no placar' }}
        </p>
        <p class="text-[13px] text-[#9199A1] m-0">
          {{ temFiltro ? 'Ajuste ou limpe os filtros para ver mais.' : 'O placar aparece assim que os alunos começarem a ganhar XP nas jornadas.' }}
        </p>
      </div>

      <!-- Tabela -->
      <div v-else class="bg-white border border-[#EAECF0] rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-[13px] min-w-[640px]">
            <thead class="bg-[#F8F9F9] text-left text-[#6A737C]">
              <tr>
                <th class="px-5 py-3 font-semibold w-[64px]">#</th>
                <th class="px-5 py-3 font-semibold">Maker</th>
                <th class="px-5 py-3 font-semibold">Escola</th>
                <th class="px-5 py-3 font-semibold">Ano / série</th>
                <th class="px-5 py-3 font-semibold text-right w-[130px]">XP</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="a in filtrados"
                :id="`aluno-${a.hash}`"
                :key="a.hash"
                class="border-t border-[#EAECF0]"
                :class="a.eu ? 'bg-[#f2effc]' : ''"
              >
                <!-- Posição -->
                <td class="px-5 py-3">
                  <span
                    v-if="a.posicao <= 3"
                    class="inline-flex items-center justify-center w-7 h-7 rounded-full text-white text-[12px] font-extrabold tabular-nums"
                    :style="{ background: corMedalha[a.posicao - 1] }"
                  >
                    {{ a.posicao }}
                  </span>
                  <span v-else class="text-[13px] font-bold text-[#9199A1] tabular-nums pl-1.5">
                    {{ a.posicao }}
                  </span>
                </td>

                <!-- Maker -->
                <td class="px-5 py-3">
                  <div class="flex items-center gap-2.5">
                    <img
                      v-if="personagemThumb(a.personagem)"
                      :src="personagemThumb(a.personagem)!"
                      alt=""
                      class="w-8 h-8 rounded-full object-cover bg-[#F1F0F7] shrink-0"
                    />
                    <span
                      v-else
                      class="w-8 h-8 rounded-full bg-[#F1F0F7] text-[#6a42c2] text-[11px] font-bold flex items-center justify-center shrink-0"
                    >
                      {{ iniciais(a.nome) }}
                    </span>
                    <span class="font-semibold text-[#1b1b4b]">{{ a.nome }}</span>
                    <span
                      v-if="a.eu"
                      class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#6a42c2] text-white"
                    >
                      VOCÊ
                    </span>
                  </div>
                </td>

                <td class="px-5 py-3 text-[#5b6470]">{{ a.escola || '—' }}</td>
                <td class="px-5 py-3 text-[#5b6470]">{{ a.ano_label || '—' }}</td>

                <!-- XP -->
                <td class="px-5 py-3 text-right">
                  <span class="inline-flex items-center gap-1.5 font-extrabold text-[#1b1b4b] tabular-nums">
                    <img src="/orbi/estrela_sm.png" alt="" class="w-4 h-4" />
                    {{ fmt(a.xp) }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>
