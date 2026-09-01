<template>
  <!-- Estado: não logado -->
  <div v-if="!logado" class="rounded-xl border border-blue-200 bg-blue-50 p-6 text-center">
    <i class="pi pi-lock text-3xl text-blue-400 mb-3 block" />
    <p class="font-medium text-slate-700 mb-1">{{ avaliacao.titulo }}</p>
    <p class="text-sm text-slate-500 mb-4">
      Faça login para responder esta avaliação e salvar seu resultado.
    </p>
    <RouterLink
      :to="{ path: '/login', query: { redirect: currentPath } }"
      class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
    >
      <i class="pi pi-sign-in" /> Fazer login
    </RouterLink>
  </div>

  <!-- Estado: carregando questões -->
  <div v-else-if="carregando" class="flex items-center justify-center py-10">
    <i class="pi pi-spinner pi-spin text-2xl text-blue-500" />
  </div>

  <!-- Estado: erro -->
  <div v-else-if="erro" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-600">
    {{ erro }}
  </div>

  <!-- Estado: resultado da última tentativa (ou tentativa recém-finalizada) -->
  <div v-else-if="resultado" class="rounded-xl border bg-white p-6 shadow-sm">
    <div class="mb-4 flex items-center gap-3">
      <span
        class="flex h-10 w-10 items-center justify-center rounded-full text-lg font-bold"
        :class="resultado.aprovado ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600'"
      >
        {{ resultado.aprovado ? '✓' : '✗' }}
      </span>
      <div>
        <p class="font-semibold text-slate-800">
          {{ resultado.aprovado ? 'Aprovado!' : 'Não atingiu a nota mínima' }}
        </p>
        <p class="text-sm text-slate-500">
          Nota: <strong>{{ resultado.nota_obtida.toFixed(1) }}</strong> / 10
          &nbsp;·&nbsp; Mínima: {{ avaliacao.nota_minima.toFixed(1) }}
          &nbsp;·&nbsp; {{ resultado.acertos }}/{{ resultado.total }} acertos
        </p>
      </div>
    </div>

    <!-- Gabarito -->
    <div class="mb-5 space-y-2">
      <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Gabarito</p>
      <div
        v-for="(r, i) in resultadoQuestoes"
        :key="r.questaoHash"
        class="flex items-start gap-2 text-sm"
      >
        <span
          class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-xs"
          :class="r.correta ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'"
        >{{ i + 1 }}</span>
        <span :class="r.correta ? 'text-green-700' : 'text-red-600'">
          {{ r.correta ? 'Correta' : 'Incorreta' }}
          <span class="text-slate-400"> — {{ r.texto_escolhido }}</span>
        </span>
      </div>
    </div>

    <div class="flex gap-3">
      <Button
        v-if="podeReiniciar"
        label="Tentar novamente"
        icon="pi pi-refresh"
        severity="secondary"
        size="small"
        @click="reiniciar"
      />
      <span v-else class="text-xs text-slate-400 self-center">
        Tentativas esgotadas ({{ tentativasUsadas }}/{{ avaliacao.tentativas_max }})
      </span>
    </div>
  </div>

  <!-- Estado: pronto para iniciar -->
  <div v-else-if="!tentativaAtiva" class="rounded-xl border bg-white p-6 shadow-sm">
    <div class="mb-4">
      <h4 class="font-semibold text-slate-800">{{ avaliacao.titulo }}</h4>
      <p v-if="avaliacao.descricao" class="mt-1 text-sm text-slate-500">{{ avaliacao.descricao }}</p>
    </div>
    <div class="mb-5 flex flex-wrap gap-3 text-sm text-slate-600">
      <span class="flex items-center gap-1">
        <i class="pi pi-list text-blue-400" /> {{ avaliacao.total_questoes }} questões
      </span>
      <span class="flex items-center gap-1">
        <i class="pi pi-star text-amber-400" /> Nota mínima: {{ avaliacao.nota_minima.toFixed(1) }}
      </span>
      <span class="flex items-center gap-1">
        <i class="pi pi-replay text-slate-400" />
        {{ tentativasUsadas > 0 ? `${tentativasUsadas}/${avaliacao.tentativas_max} tentativas usadas` : `${avaliacao.tentativas_max} tentativa(s)` }}
      </span>
    </div>
    <Button
      :label="tentativasUsadas > 0 ? 'Tentar novamente' : 'Iniciar avaliação'"
      icon="pi pi-play"
      :loading="salvando"
      :disabled="!podeReiniciar && tentativasUsadas > 0"
      @click="iniciar"
    />
  </div>

  <!-- Estado: respondendo questões -->
  <div v-else class="rounded-xl border bg-white p-6 shadow-sm">
    <!-- Progresso -->
    <div class="mb-5">
      <div class="mb-1 flex items-center justify-between text-xs text-slate-500">
        <span>Questão {{ questaoAtualIdx + 1 }} de {{ questoes.length }}</span>
        <span>{{ respostasMap.size }}/{{ questoes.length }} respondidas</span>
      </div>
      <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
        <div
          class="h-full rounded-full bg-blue-500 transition-all"
          :style="{ width: `${(respostasMap.size / questoes.length) * 100}%` }"
        />
      </div>
    </div>

    <!-- Questão atual -->
    <div v-if="questaoAtual" class="mb-6">
      <p class="mb-4 font-medium text-slate-800">
        <span class="mr-2 text-blue-500">{{ questaoAtualIdx + 1 }}.</span>{{ questaoAtual.enunciado }}
      </p>

      <!-- Múltipla escolha -->
      <div v-if="questaoAtual.tipo === 'multipla_escolha'" class="space-y-2">
        <label
          v-for="alt in questaoAtual.alternativas"
          :key="alt.hash"
          class="flex cursor-pointer items-center gap-3 rounded-lg border p-3 text-sm transition-colors"
          :class="respostasMap.get(questaoAtual.hash) === alt.hash
            ? 'border-blue-400 bg-blue-50 text-blue-800'
            : 'border-slate-200 hover:bg-slate-50'"
          @click="responder(questaoAtual.hash, alt.hash)"
        >
          <span
            class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 text-xs font-bold"
            :class="respostasMap.get(questaoAtual.hash) === alt.hash
              ? 'border-blue-500 bg-blue-500 text-white'
              : 'border-slate-300'"
          />
          {{ alt.texto }}
        </label>
      </div>

      <!-- Verdadeiro / Falso -->
      <div v-else class="flex gap-3">
        <button
          v-for="alt in questaoAtual.alternativas"
          :key="alt.hash"
          class="flex-1 rounded-lg border px-4 py-3 text-sm font-medium transition-colors"
          :class="respostasMap.get(questaoAtual.hash) === alt.hash
            ? 'border-blue-400 bg-blue-500 text-white'
            : 'border-slate-200 text-slate-700 hover:bg-slate-50'"
          @click="responder(questaoAtual.hash, alt.hash)"
        >
          {{ alt.texto }}
        </button>
      </div>
    </div>

    <!-- Navegação -->
    <div class="flex items-center justify-between">
      <Button
        label="Anterior"
        icon="pi pi-chevron-left"
        severity="secondary"
        size="small"
        :disabled="questaoAtualIdx === 0"
        @click="questaoAtualIdx--"
      />

      <Button
        v-if="questaoAtualIdx < questoes.length - 1"
        label="Próxima"
        iconPos="right"
        icon="pi pi-chevron-right"
        size="small"
        :disabled="!respostasMap.has(questaoAtual?.hash ?? '')"
        @click="questaoAtualIdx++"
      />

      <Button
        v-else
        label="Finalizar"
        icon="pi pi-check"
        size="small"
        severity="success"
        :loading="salvando"
        :disabled="respostasMap.size < questoes.length"
        @click="finalizar"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { RouterLink } from 'vue-router'
import Button from 'primevue/button'
import type { AvaliacaoResumo } from '@/stores/trilhas'
import { useAvaliacoesStore } from '@/stores/avaliacoes'
import type { Questao, ResultadoTentativa } from '@/stores/avaliacoes'

const props = defineProps<{ avaliacao: AvaliacaoResumo }>()

const route = useRoute()
const currentPath = computed(() => route.fullPath)
const logado = computed(() => !!localStorage.getItem('token'))

const avaliacoesStore = useAvaliacoesStore()

const carregando = ref(false)
const salvando = ref(false)
const erro = ref<string | null>(null)
const questoes = ref<Questao[]>([])
const tentativaAtiva = ref<{ hash: string; numero: number } | null>(null)
const questaoAtualIdx = ref(0)
const respostasMap = ref<Map<string, string>>(new Map())
const resultado = ref<ResultadoTentativa | null>(null)
const tentativasUsadas = ref(0)

const questaoAtual = computed(() => questoes.value[questaoAtualIdx.value] ?? null)
const podeReiniciar = computed(() => tentativasUsadas.value < props.avaliacao.tentativas_max)

const resultadoQuestoes = computed(() => {
  if (!resultado.value) return []
  return resultado.value.respostas.map(r => {
    const q = questoes.value.find(q => q.hash === r.questaoHash)
    const alt = q?.alternativas.find(a => a.hash === r.alternativaHash)
    return { questaoHash: r.questaoHash, correta: r.correta, texto_escolhido: alt?.texto ?? '' }
  })
})

onMounted(async () => {
  if (!logado.value) return

  carregando.value = true
  try {
    const av = await avaliacoesStore.carregarAvaliacao(props.avaliacao.hash)
    if (av) questoes.value = av.questoes

    const res = await avaliacoesStore.buscarResultado(props.avaliacao.hash)
    if (res.tentativa) {
      resultado.value = res.tentativa as unknown as ResultadoTentativa
      // Conta tentativas usadas a partir da última
      tentativasUsadas.value = (res.tentativa as any).tentativa_numero ?? 1
    }
  } catch (e: any) {
    erro.value = e.message
  } finally {
    carregando.value = false
  }
})

function responder(questaoHash: string, altHash: string) {
  respostasMap.value = new Map(respostasMap.value).set(questaoHash, altHash)
}

async function iniciar() {
  salvando.value = true
  erro.value = null
  try {
    const t = await avaliacoesStore.iniciarTentativa(props.avaliacao.hash)
    tentativaAtiva.value = { hash: t.tentativa_hash, numero: t.tentativa_numero }
    resultado.value = null
    respostasMap.value = new Map()
    questaoAtualIdx.value = 0
  } catch (e: any) {
    erro.value = e.message
  } finally {
    salvando.value = false
  }
}

async function finalizar() {
  if (!tentativaAtiva.value) return
  salvando.value = true
  erro.value = null
  try {
    const respostas = Array.from(respostasMap.value.entries()).map(([questaoHash, alternativaHash]) => ({
      questaoHash,
      alternativaHash,
    }))
    resultado.value = await avaliacoesStore.submeterRespostas(
      props.avaliacao.hash,
      tentativaAtiva.value.hash,
      respostas
    )
    tentativasUsadas.value = tentativaAtiva.value.numero
    tentativaAtiva.value = null
  } catch (e: any) {
    erro.value = e.message
  } finally {
    salvando.value = false
  }
}

function reiniciar() {
  resultado.value = null
  tentativaAtiva.value = null
  respostasMap.value = new Map()
  questaoAtualIdx.value = 0
  iniciar()
}
</script>
