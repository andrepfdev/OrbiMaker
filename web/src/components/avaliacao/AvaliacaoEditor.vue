<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <h3 class="text-base font-semibold text-[var(--foreground)]">
        {{ avaliacaoId ? 'Editar avaliação' : 'Criar avaliação' }}
      </h3>
      <div class="flex gap-2 flex-wrap">
        <Button
          v-if="avaliacaoId"
          label="Excluir"
          icon="pi pi-trash"
          severity="danger"
          size="small"
          outlined
          :loading="excluindo"
          @click="excluir"
        />
        <Button label="Cancelar" severity="secondary" size="small" class="flex-1 sm:flex-none" @click="emit('cancelar')" />
        <Button label="Salvar" icon="pi pi-check" size="small" class="flex-1 sm:flex-none" :loading="salvando" @click="salvar" />
      </div>
    </div>

    <!-- Metadados da avaliação -->
    <div class="grid gap-4 md:grid-cols-2">
      <div class="md:col-span-2">
        <label class="mb-1 block text-xs font-medium text-[var(--muted-foreground)]">Título *</label>
        <InputText v-model="form.titulo" placeholder="Ex: Avaliação da Missão 1" class="w-full" />
      </div>
      <div class="md:col-span-2">
        <label class="mb-1 block text-xs font-medium text-[var(--muted-foreground)]">Descrição</label>
        <Textarea v-model="form.descricao" rows="2" class="w-full" placeholder="Instruções para o aluno..." />
      </div>
      <div>
        <label class="mb-1 block text-xs font-medium text-[var(--muted-foreground)]">Nota mínima (0–10) *</label>
        <InputNumber v-model="form.nota_minima" :min="0" :max="10" :minFractionDigits="1" :maxFractionDigits="1" class="w-full" />
      </div>
      <div>
        <label class="mb-1 block text-xs font-medium text-[var(--muted-foreground)]">Tentativas máximas *</label>
        <InputNumber v-model="form.tentativas_max" :min="1" :max="10" class="w-full" />
      </div>
      <div>
        <label class="mb-1 block text-xs font-medium text-[var(--muted-foreground)]">Tipo *</label>
        <Select v-model="form.tipo" :options="tiposAvaliacao" optionLabel="label" optionValue="value" class="w-full" />
        <p class="mt-1 text-[11px] text-[var(--muted-foreground)] leading-snug">
          <span v-if="form.tipo === 'quiz'"><i class="pi pi-info-circle mr-1" />Quiz: atividade de fixação, sem peso formal no progresso.</span>
          <span v-else><i class="pi pi-info-circle mr-1" />Prova: avaliação formal. O aluno precisa atingir a nota mínima para concluir a missão.</span>
        </p>
      </div>
    </div>

    <!-- Questões -->
    <div>
      <div class="mb-3 flex items-center justify-between">
        <p class="text-sm font-medium text-[var(--foreground)]">Questões ({{ questoes.length }})</p>
        <Button label="Adicionar questão" icon="pi pi-plus" severity="secondary" size="small" @click="adicionarQuestao" />
      </div>

      <div v-if="questoes.length === 0" class="rounded-lg border border-dashed border-[var(--border)] p-6 text-center text-sm text-[var(--muted-foreground)]">
        Nenhuma questão adicionada ainda.
      </div>

      <div v-else class="space-y-4">
        <div
          v-for="(q, qi) in questoes"
          :key="qi"
          class="rounded-xl border border-[var(--border)] p-3 sm:p-4"
        >
          <!-- Questão header -->
          <div class="mb-3 flex items-start gap-2">
            <span class="mt-1 text-sm font-semibold text-[var(--muted-foreground)]">{{ qi + 1 }}.</span>
            <div class="flex-1 space-y-2">
              <InputText v-model="q.enunciado" placeholder="Enunciado da questão" class="w-full text-sm" />
              <p
                v-if="q.enunciado.includes('<')"
                class="rounded-md bg-[var(--muted)] px-2.5 py-1.5 text-xs text-[var(--muted-foreground)]"
              >
                Prévia: <span class="text-[var(--foreground)]" v-html="safeHtml(q.enunciado)" />
              </p>
              <Select
                v-model="q.tipo"
                :options="tiposQuestao"
                optionLabel="label"
                optionValue="value"
                class="w-full text-sm"
                @change="ajustarAlternativas(qi)"
              />
            </div>
            <Button icon="pi pi-trash" severity="danger" text size="small" @click="removerQuestao(qi)" />
          </div>

          <!-- Alternativas -->
          <div class="ml-4 sm:ml-6 space-y-2">
            <div
              v-for="(alt, ai) in q.alternativas"
              :key="ai"
              class="flex items-center gap-2 min-w-0"
            >
              <Checkbox v-model="alt.correta" :binary="true" @change="garantirUmaCorreta(qi, ai)" />
              <InputText v-model="alt.texto" :placeholder="`Alternativa ${ai + 1}`" class="flex-1 min-w-0 text-sm" />
              <Button
                v-if="q.tipo === 'multipla_escolha'"
                icon="pi pi-times"
                text
                severity="secondary"
                size="small"
                @click="removerAlternativa(qi, ai)"
              />
            </div>

            <Button
              v-if="q.tipo === 'multipla_escolha'"
              label="+ Alternativa"
              text
              severity="secondary"
              size="small"
              @click="adicionarAlternativa(qi)"
            />
          </div>
        </div>
      </div>
    </div>

    <!-- Erro -->
    <Message v-if="erro" severity="error" :closable="false">{{ erro }}</Message>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import Button from 'primevue/button'
import InputText from 'primevue/inputtext'
import InputNumber from 'primevue/inputnumber'
import Textarea from 'primevue/textarea'
import Select from 'primevue/select'
import Checkbox from 'primevue/checkbox'
import Message from 'primevue/message'
import { useConfirm } from 'primevue/useconfirm'
import { safeHtml } from '@/composables/useSafeHtml'
import { useAvaliacoesStore } from '@/stores/avaliacoes'

const props = defineProps<{
  missaoId: string
  avaliacaoId?: string
}>()

const emit = defineEmits<{
  (e: 'salvo', avaliacao: any): void
  (e: 'cancelar'): void
  (e: 'excluida'): void
}>()

const avaliacoesStore = useAvaliacoesStore()
const confirm = useConfirm()
const salvando = ref(false)
const excluindo = ref(false)
const erro = ref<string | null>(null)

const tiposAvaliacao = [
  { label: 'Quiz', value: 'quiz' },
  { label: 'Prova', value: 'prova' },
]

const tiposQuestao = [
  { label: 'Múltipla escolha', value: 'multipla_escolha' },
  { label: 'Verdadeiro / Falso', value: 'verdadeiro_falso' },
]

interface AltForm    { hash?: string; texto: string; correta: boolean }
interface QuestaoForm { hash?: string; enunciado: string; tipo: 'multipla_escolha' | 'verdadeiro_falso'; alternativas: AltForm[] }

const form = ref({
  titulo: '',
  descricao: '',
  nota_minima: 6.0,
  tentativas_max: 1,
  tipo: 'quiz' as 'quiz' | 'prova',
})

const questoes = ref<QuestaoForm[]>([])
const questoesOriginaisHashes    = ref<string[]>([])
const altsOriginaisPorQuestao = ref<Record<string, string[]>>({})

onMounted(async () => {
  if (!props.avaliacaoId) return
  const av = await avaliacoesStore.carregarAvaliacaoParaEditar(props.avaliacaoId)
  if (!av) return
  form.value = {
    titulo: av.titulo,
    descricao: av.descricao ?? '',
    nota_minima: av.nota_minima,
    tentativas_max: av.tentativas_max,
    tipo: av.tipo,
  }
  questoesOriginaisHashes.value    = av.questoes.map(q => q.hash)
  altsOriginaisPorQuestao.value = {}
  questoes.value = av.questoes.map(q => {
    altsOriginaisPorQuestao.value[q.hash] = (q.alternativas as any[]).map((a: any) => String(a.hash))
    return {
      hash: q.hash,
      enunciado: q.enunciado,
      tipo: q.tipo,
      alternativas: (q.alternativas as any[]).map((a: any) => ({
        hash:   String(a.hash),
        texto:  a.texto,
        correta: Number(a.correta) === 1,
      })),
    }
  })
})

function adicionarQuestao() {
  questoes.value.push({
    enunciado: '',
    tipo: 'multipla_escolha',
    alternativas: [
      { texto: '', correta: true },
      { texto: '', correta: false },
    ],
  })
}

function removerQuestao(idx: number) {
  questoes.value.splice(idx, 1)
}

function adicionarAlternativa(qi: number) {
  const q = questoes.value[qi]
  if (q) q.alternativas.push({ texto: '', correta: false })
}

function removerAlternativa(qi: number, ai: number) {
  const q = questoes.value[qi]
  if (q) q.alternativas.splice(ai, 1)
}

function ajustarAlternativas(qi: number) {
  const q = questoes.value[qi]
  if (!q) return
  if (q.tipo === 'verdadeiro_falso') {
    q.alternativas = [
      { texto: 'Verdadeiro', correta: true },
      { texto: 'Falso', correta: false },
    ]
  } else if (q.alternativas.length < 2) {
    q.alternativas = [{ texto: '', correta: true }, { texto: '', correta: false }]
  }
}

function garantirUmaCorreta(qi: number, ai: number) {
  const q = questoes.value[qi]
  if (!q) return
  if (q.alternativas[ai]?.correta) {
    q.alternativas.forEach((a, i) => {
      if (i !== ai) a.correta = false
    })
  }
}

function excluir() {
  if (!props.avaliacaoId) return
  confirm.require({
    group: 'headless',
    message: 'Tem certeza que deseja excluir esta avaliação? As questões e respostas dos alunos também serão removidas.',
    header: 'Excluir avaliação',
    icon: 'pi pi-trash',
    acceptLabel: 'Excluir',
    rejectLabel: 'Cancelar',
    accept: async () => {
      excluindo.value = true
      try {
        await avaliacoesStore.remover(props.avaliacaoId!)
        emit('excluida')
      } catch (e: any) {
        erro.value = e.message
      } finally {
        excluindo.value = false
      }
    },
  })
}

async function salvar() {
  erro.value = null
  salvando.value = true
  try {
    let av
    if (props.avaliacaoId) {
      await avaliacoesStore.atualizar(props.avaliacaoId, form.value)

      // Excluir questões removidas
      const hashesAtuais = questoes.value.filter(q => q.hash).map(q => q.hash!)
      for (const qhash of questoesOriginaisHashes.value) {
        if (!hashesAtuais.includes(qhash)) await avaliacoesStore.removerQuestao(qhash)
      }

      // Atualizar/criar questões
      for (const q of questoes.value) {
        if (q.hash) {
          await avaliacoesStore.atualizarQuestao(q.hash, { enunciado: q.enunciado, tipo: q.tipo })
          const origAlts     = altsOriginaisPorQuestao.value[q.hash] ?? []
          const altHashesAtuais = q.alternativas.filter(a => a.hash).map(a => a.hash!)
          for (const ahash of origAlts) {
            if (!altHashesAtuais.includes(ahash)) await avaliacoesStore.removerAlternativa(ahash, q.hash)
          }
          for (const a of q.alternativas) {
            if (a.hash) {
              await avaliacoesStore.atualizarAlternativa(a.hash, { texto: a.texto, correta: a.correta })
            } else {
              await avaliacoesStore.adicionarAlternativa(q.hash, { texto: a.texto, correta: a.correta })
            }
          }
        } else {
          await avaliacoesStore.adicionarQuestao(props.avaliacaoId, {
            enunciado: q.enunciado,
            tipo: q.tipo,
            alternativas: q.alternativas.map(a => ({ texto: a.texto, correta: a.correta })),
          })
        }
      }

      av = { hash: props.avaliacaoId, ...form.value }
    } else {
      av = await avaliacoesStore.criar(props.missaoId, {
        ...form.value,
        questoes: questoes.value,
      })
    }
    emit('salvo', av)
  } catch (e: any) {
    erro.value = e.message
  } finally {
    salvando.value = false
  }
}
</script>
