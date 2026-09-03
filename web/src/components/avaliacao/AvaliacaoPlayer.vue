<template>
  <!-- Estado: não logado -->
  <div v-if="!logado" class="rounded-xl border border-violet-200 bg-violet-50 p-6 text-center">
    <i class="pi pi-lock text-3xl text-[#6A42C2] mb-3 block" />
    <p class="font-medium text-[var(--foreground)] mb-1">{{ avaliacao.titulo }}</p>
    <p class="text-sm text-[var(--muted-foreground)] mb-4">
      Faça login para responder esta avaliação e salvar seu resultado.
    </p>
    <RouterLink
      :to="{ path: '/login', query: { redirect: currentPath } }"
      class="inline-flex items-center gap-2 rounded-lg bg-[#6A42C2] px-4 py-2 text-sm font-medium text-white hover:bg-[#5A34AD] transition-colors"
    >
      <i class="pi pi-sign-in" /> Fazer login
    </RouterLink>
  </div>

  <!-- Estado: carregando questões -->
  <div v-else-if="carregando" class="flex items-center justify-center py-10">
    <i class="pi pi-spinner pi-spin text-2xl text-[#6A42C2]" />
  </div>

  <!-- Estado: erro -->
  <div v-else-if="erro" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-600">
    {{ erro }}
  </div>

  <!-- Estado: resultado da última tentativa (ou tentativa recém-finalizada) -->
  <div v-else-if="resultado" class="rounded-xl border border-[var(--border)] bg-white p-6 shadow-sm">
    <div class="mb-4 flex items-center gap-3">
      <span
        class="flex h-10 w-10 items-center justify-center rounded-full text-lg font-bold"
        :class="resultado.aprovado ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600'"
      >
        {{ resultado.aprovado ? '✓' : '✗' }}
      </span>
      <div>
        <p class="font-semibold text-[var(--foreground)]">
          {{ resultado.aprovado ? 'Aprovado!' : 'Não atingiu a nota mínima' }}
        </p>
        <p class="text-sm text-[var(--muted-foreground)]">
          Nota: <strong>{{ resultado.nota_obtida.toFixed(1) }}</strong> / 10
          &nbsp;·&nbsp; Mínima: {{ avaliacao.nota_minima.toFixed(1) }}
          &nbsp;·&nbsp; {{ resultado.acertos }}/{{ resultado.total }} acertos
        </p>
      </div>
    </div>

    <!-- Gabarito -->
    <div class="mb-5 space-y-2">
      <p class="text-xs font-medium uppercase tracking-wide text-[var(--muted-foreground)]">Gabarito</p>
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
          <span class="text-[var(--muted-foreground)]"> — <span v-html="safeHtml(r.texto_escolhido)" /></span>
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
      <span v-else class="text-xs text-[var(--muted-foreground)] self-center">
        Tentativas esgotadas ({{ tentativasUsadas }}/{{ avaliacao.tentativas_max }})
      </span>
    </div>
  </div>

  <!-- Estado: pronto para iniciar -->
  <div v-else-if="!tentativaAtiva" class="rounded-xl border border-[var(--border)] bg-white p-6 shadow-sm">
    <div class="mb-4">
      <h4 class="font-semibold text-[var(--foreground)]">{{ avaliacao.titulo }}</h4>
      <p v-if="avaliacao.descricao" class="mt-1 text-sm text-[var(--muted-foreground)]">{{ avaliacao.descricao }}</p>
    </div>
    <div class="mb-5 flex flex-wrap gap-3 text-sm text-[var(--muted-foreground)]">
      <span class="flex items-center gap-1">
        <i class="pi pi-list text-[#6A42C2]" /> {{ avaliacao.total_questoes }} questões
      </span>
      <span class="flex items-center gap-1">
        <i class="pi pi-star text-[#ffc107]" /> Nota mínima: {{ avaliacao.nota_minima.toFixed(1) }}
      </span>
      <span class="flex items-center gap-1">
        <i class="pi pi-replay text-[var(--muted-foreground)]" />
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
  <div v-else class="rounded-xl border border-[var(--border)] bg-white p-6 shadow-sm">
    <!-- Progresso -->
    <div class="mb-5">
      <div class="mb-1 flex items-center justify-between text-xs text-[var(--muted-foreground)]">
        <span>Questão {{ questaoAtualIdx + 1 }} de {{ questoes.length }}</span>
        <span>{{ respostasMap.size }}/{{ questoes.length }} respondidas</span>
      </div>
      <div
        class="h-1.5 w-full overflow-hidden rounded-full bg-[var(--muted)]"
        role="progressbar"
        :aria-valuemin="0"
        :aria-valuemax="questoes.length"
        :aria-valuenow="respostasMap.size"
        aria-label="Questões respondidas"
      >
        <div
          class="h-full rounded-full bg-[#6A42C2] transition-all"
          :style="{ width: `${(respostasMap.size / questoes.length) * 100}%` }"
        />
      </div>
    </div>

    <!-- Questão atual -->
    <div v-if="questaoAtual" class="mb-6">
      <p :id="`q-${questaoAtual.hash}`" class="mb-4 font-medium text-[var(--foreground)]">
        <span class="mr-2 text-[#6A42C2]">{{ questaoAtualIdx + 1 }}.</span><span v-html="safeHtml(questaoAtual.enunciado)" />
      </p>

      <!-- Alternativas (radiogroup nativo: setas do teclado + leitor de tela) -->
      <div
        role="radiogroup"
        :aria-labelledby="`q-${questaoAtual.hash}`"
        :class="questaoAtual.tipo === 'multipla_escolha' ? 'space-y-2' : 'flex gap-3'"
      >
        <label
          v-for="alt in questaoAtual.alternativas"
          :key="alt.hash"
          class="group cursor-pointer rounded-lg border p-3 text-sm transition-colors"
          :class="[
            questaoAtual.tipo === 'multipla_escolha'
              ? 'flex items-center gap-3'
              : 'flex-1 text-center font-medium',
            respostasMap.get(questaoAtual.hash) === alt.hash
              ? 'border-[#6A42C2] bg-violet-50 text-[#4B2E8A]'
              : 'border-[var(--border)] text-[var(--foreground)] hover:bg-[var(--muted)]',
            'has-[:focus-visible]:outline has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-[#6A42C2]',
          ]"
        >
          <input
            type="radio"
            class="sr-only"
            :name="questaoAtual.hash"
            :value="alt.hash"
            :checked="respostasMap.get(questaoAtual.hash) === alt.hash"
            @change="responder(questaoAtual.hash, alt.hash)"
          />
          <span
            v-if="questaoAtual.tipo === 'multipla_escolha'"
            aria-hidden="true"
            class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 transition-colors"
            :class="respostasMap.get(questaoAtual.hash) === alt.hash
              ? 'border-[#6A42C2] bg-[#6A42C2]'
              : 'border-[var(--input)] group-hover:border-[#6A42C2]'"
          >
            <span v-if="respostasMap.get(questaoAtual.hash) === alt.hash" class="h-2 w-2 rounded-full bg-white" />
          </span>
          <span v-html="safeHtml(alt.texto)" />
        </label>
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
import { safeHtml } from '@/composables/useSafeHtml'
import type { AvaliacaoResumo } from '@/stores/jornadas'
import { useAvaliacoesStore } from '@/stores/avaliacoes'
import type { Questao, ResultadoTentativa } from '@/stores/avaliacoes'

const props = defineProps<{ avaliacao: AvaliacaoResumo }>()
// `fresh` = aprovação recém-conquistada nesta tentativa (dispara comemoração);
// `false` = já estava aprovada ao abrir a tela (só re-sincroniza a conclusão).
const emit = defineEmits<{ aprovado: [fresh: boolean] }>()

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
      // Missão com quiz já aprovado numa sessão anterior: re-sincroniza a conclusão
      // (sem comemorar de novo).
      if (resultado.value?.aprovado) emit('aprovado', false)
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
    // Só agora a missão está de fato encerrada — avisa a tela para comemorar.
    if (resultado.value?.aprovado) emit('aprovado', true)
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
