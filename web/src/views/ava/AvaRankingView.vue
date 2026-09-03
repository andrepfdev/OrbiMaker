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

// ouro (amarelo XP) · prata · bronze
const medalhas = [
  { bg: '#ffc107', fg: '#1b1b4b' },
  { bg: '#98a2b3', fg: '#ffffff' },
  { bg: '#c17a45', fg: '#ffffff' },
]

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
      <!-- Hero -->
      <header class="flex items-start gap-4 sm:gap-6 pt-1">
        <img
          src="/orbi/trofeu.webp"
          alt=""
          width="80"
          height="80"
          decoding="async"
          class="orbi-trofeu w-14 h-14 sm:w-20 sm:h-20 shrink-0 select-none"
        />
        <div class="min-w-0">
          <h1 class="font-black text-[#1b1b4b] m-0 leading-[1.05] tracking-[-0.03em] text-[clamp(27px,6vw,44px)]">
            Ranking Orbi&nbsp;Maker
          </h1>
          <p
            v-if="minhaLinha"
            class="flex flex-wrap items-baseline gap-x-2 gap-y-1 mt-2 m-0 text-[15px] text-[#5b6470]"
          >
            Você está em
            <span class="text-[#1b1b4b] font-black text-[22px] tabular-nums leading-none">{{ minhaLinha.posicao }}º</span>
            de {{ store.total }} Makers
            <span class="inline-flex items-center gap-1.5 bg-[#fff6d6] border border-[#ffd873] text-[#8a6d00] font-extrabold text-[13px] px-3 py-1 rounded-full">
              <i class="pi pi-bolt text-[#b26b00] text-[12px]" /> {{ fmt(minhaLinha.xp) }} XP
            </span>
            <button
              class="text-[13px] font-semibold text-[#6a42c2] hover:underline cursor-pointer bg-transparent border-none p-0"
              @click="irParaMinhaLinha"
            >Ver na tabela</button>
          </p>
          <p v-else class="text-[15px] text-[#5b6470] mt-2 m-0">
            Todos os Makers, do maior XP para o menor.
            <span class="text-[#1b1b4b] font-bold">{{ store.total }}</span> no placar.
          </p>
        </div>
      </header>

      <!-- Filtros -->
      <div class="bg-white border border-[#EAECF0] rounded-2xl p-4 flex flex-wrap items-center gap-3">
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
        <i class="pi pi-trophy text-[28px] text-[#C9CED4]" />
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
                    class="inline-flex items-center justify-center w-7 h-7 rounded-full text-[12px] font-extrabold tabular-nums"
                    :style="{ background: medalhas[a.posicao - 1].bg, color: medalhas[a.posicao - 1].fg }"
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
                      width="32"
                      height="32"
                      loading="lazy"
                      decoding="async"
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
                    <i class="pi pi-bolt text-[#ffc107] text-[13px]" />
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

<style scoped>
.orbi-trofeu {
  filter: drop-shadow(0 10px 22px rgba(255, 193, 7, 0.32));
  animation: orbi-trofeu-float 6s ease-in-out infinite;
  will-change: transform;
}
@keyframes orbi-trofeu-float {
  0%,
  100% {
    transform: translateY(0);
  }
  50% {
    transform: translateY(-7px);
  }
}
</style>
