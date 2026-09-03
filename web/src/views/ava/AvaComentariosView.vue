<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import InputText from 'primevue/inputtext'
import Select from 'primevue/select'
import Textarea from 'primevue/textarea'
import Dialog from 'primevue/dialog'
import Paginator from 'primevue/paginator'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import { useComentariosStore, type ComentarioPainelDetalhe } from '@/stores/comentarios'
import { useJornadasStore } from '@/stores/jornadas'
import { useAlunosStore } from '@/stores/alunos'
import { anosEscolares, labelAno } from '@/data/anosEscolares'
import { getAvatarPreset } from '@/data/avatares'

const router = useRouter()
const store = useComentariosStore()
const jornadasStore = useJornadasStore()
const alunosStore = useAlunosStore()
const toast = useToast()
const confirm = useConfirm()

const filtros = ref({
  jornada: '',
  missao: '',
  ano: '',
  aluno: '',
  status: 'pendente' as '' | 'pendente' | 'respondido',
  de: '',
  ate: '',
})
const page = ref(1)
const perPage = 20

const total = computed(() => store.painelMeta?.total ?? store.painel.length)
const heroFrase = computed(() => {
  const n = total.value
  if (filtros.value.status === 'pendente') {
    return n === 1 ? 'dúvida esperando resposta' : 'dúvidas esperando resposta'
  }
  if (filtros.value.status === 'respondido') {
    return n === 1 ? 'comentário já respondido' : 'comentários já respondidos'
  }
  return n === 1 ? 'comentário no total' : 'comentários no total'
})

const opcoesJornada = computed(() => [
  { label: 'Todas as jornadas', value: '' },
  ...jornadasStore.jornadas.map((j) => ({ label: j.titulo, value: j.hash })),
])
const jornadaSelecionada = computed(() =>
  jornadasStore.jornadas.find((j) => j.hash === filtros.value.jornada) ?? null,
)
const opcoesMissao = computed(() => [
  { label: 'Todas as missões', value: '' },
  ...(jornadaSelecionada.value?.missoes ?? []).map((m) => ({ label: m.titulo, value: m.hash })),
])
const opcoesAno = computed(() => [
  { label: 'Todos os anos', value: '' },
  ...anosEscolares.map((a) => ({ label: a.label, value: a.code })),
])
const opcoesAluno = computed(() => [
  { label: 'Todos os alunos', value: '' },
  ...[...alunosStore.alunos]
    .sort((a, b) => a.name.localeCompare(b.name))
    .map((a) => ({ label: a.name, value: a.hash })),
])
const opcoesStatus = [
  { label: 'Todos', value: '' },
  { label: 'Pendentes', value: 'pendente' },
  { label: 'Respondidos', value: 'respondido' },
]

const temFiltro = computed(() => {
  const f = filtros.value
  return !!(f.jornada || f.missao || f.ano || f.aluno || f.de || f.ate) || f.status !== 'pendente'
})
function limpar() {
  filtros.value = { jornada: '', missao: '', ano: '', aluno: '', status: 'pendente', de: '', ate: '' }
}

function carregar() {
  store.carregarPainel({ ...filtros.value, page: page.value, per_page: perPage })
}

let debounce: ReturnType<typeof setTimeout> | undefined
watch(
  filtros,
  (novo, antigo) => {
    if (novo.jornada !== antigo.jornada) {
      filtros.value.missao = ''
      if (novo.jornada) jornadasStore.carregarJornada(novo.jornada)
    }
    clearTimeout(debounce)
    debounce = setTimeout(() => {
      page.value = 1
      carregar()
    }, 300)
  },
  { deep: true },
)

onMounted(() => {
  jornadasStore.carregarJornadas()
  alunosStore.carregar()
  carregar()
})

/* ---------- drawer ---------- */
const drawerAberto = ref(false)
const detalhe = ref<ComentarioPainelDetalhe | null>(null)
const carregandoDetalhe = ref(false)
const respostaTexto = ref('')
const respostaEnviando = ref(false)

async function abrirDrawer(hash: string) {
  drawerAberto.value = true
  carregandoDetalhe.value = true
  detalhe.value = null
  respostaTexto.value = ''
  try {
    detalhe.value = await store.carregarThreadPainel(hash)
  } catch (e: unknown) {
    toast.add({ severity: 'error', summary: (e as { message?: string })?.message ?? 'Erro ao abrir a conversa.', life: 4000 })
    drawerAberto.value = false
  } finally {
    carregandoDetalhe.value = false
  }
}

async function enviarResposta() {
  const corpo = respostaTexto.value.trim()
  if (!corpo || respostaEnviando.value || !detalhe.value) return
  respostaEnviando.value = true
  try {
    await store.responderPainel(detalhe.value.hash, corpo)
    detalhe.value = await store.carregarThreadPainel(detalhe.value.hash)
    respostaTexto.value = ''
    toast.add({ severity: 'success', summary: 'Resposta enviada.', life: 3000 })
  } catch (e: unknown) {
    toast.add({ severity: 'error', summary: (e as { message?: string })?.message ?? 'Não foi possível responder.', life: 4000 })
  } finally {
    respostaEnviando.value = false
  }
}

function confirmarExclusao(hash: string, ehResposta: boolean) {
  confirm.require({
    header: ehResposta ? 'Excluir resposta' : 'Excluir comentário',
    message: ehResposta ? 'A resposta será removida.' : 'O comentário e suas respostas serão removidos.',
    icon: 'pi pi-exclamation-triangle',
    acceptLabel: 'Excluir',
    rejectLabel: 'Cancelar',
    acceptClass: 'p-button-danger',
    accept: async () => {
      try {
        await store.excluir(hash, detalhe.value?.aula.hash ?? '')
        if (!ehResposta) {
          drawerAberto.value = false
        } else if (detalhe.value) {
          detalhe.value = await store.carregarThreadPainel(detalhe.value.hash)
        }
        carregar()
      } catch (e: unknown) {
        toast.add({ severity: 'error', summary: (e as { message?: string })?.message ?? 'Erro ao excluir.', life: 4000 })
      }
    },
  })
}

/* ---------- helpers ---------- */
function thumb(personagem: string | null): string | null {
  return personagem ? (getAvatarPreset(personagem)?.thumb ?? null) : null
}
function iniciais(nome: string): string {
  return nome.split(' ').filter(Boolean).map((p) => p[0]).slice(0, 2).join('').toUpperCase() || '?'
}
function dataCurta(iso: string | null): string {
  if (!iso) return '—'
  return new Date(iso.replace(' ', 'T')).toLocaleDateString('pt-BR', { day: '2-digit', month: 'short' })
}
function irParaAula(d: ComentarioPainelDetalhe) {
  router.push(`/ava/jornadas/${d.jornada.hash}/missoes?aula=${d.aula.hash}&comentario=${d.hash}`)
}
</script>

<template>
  <div class="min-h-[calc(100vh-58px)] bg-[#F8F9F9]">
    <div class="max-w-[1100px] mx-auto px-6 py-8 flex flex-col gap-6">
      <header>
        <h1 class="font-black text-[#1b1b4b] m-0 leading-[1.05] tracking-[-0.03em] text-[clamp(27px,6vw,44px)]">
          Comentários
        </h1>
        <p class="flex flex-wrap items-baseline gap-x-2 mt-2 m-0 text-[15px] text-[#5b6470]">
          <span
            class="font-black text-[22px] tabular-nums leading-none"
            :class="filtros.status === 'pendente' && total ? 'text-[#b26b00]' : 'text-[#1b1b4b]'"
          >{{ total }}</span>
          {{ heroFrase }}
        </p>
      </header>

      <!-- Filtros -->
      <div class="bg-white border border-[#EAECF0] rounded-2xl p-4 flex flex-wrap gap-3 items-center">
        <Select v-model="filtros.jornada" :options="opcoesJornada" option-label="label" option-value="value" placeholder="Todas as jornadas" class="min-w-[200px]" />
        <Select v-model="filtros.missao" :options="opcoesMissao" option-label="label" option-value="value" :disabled="!filtros.jornada" placeholder="Todas as missões" class="min-w-[180px]" />
        <Select v-model="filtros.ano" :options="opcoesAno" option-label="label" option-value="value" placeholder="Todos os anos" class="min-w-[150px]" />
        <Select v-model="filtros.aluno" :options="opcoesAluno" option-label="label" option-value="value" filter placeholder="Todos os alunos" class="min-w-[170px]" />
        <Select v-model="filtros.status" :options="opcoesStatus" option-label="label" option-value="value" placeholder="Status: todos" class="min-w-[130px]" />
        <div class="flex items-center gap-1.5 text-[12px] text-[#6A737C]">
          <input v-model="filtros.de" type="date" class="border border-[#E3E6E8] rounded-lg h-9 px-2 text-[13px] text-[#3C3F41] bg-white" />
          <span>até</span>
          <input v-model="filtros.ate" type="date" class="border border-[#E3E6E8] rounded-lg h-9 px-2 text-[13px] text-[#3C3F41] bg-white" />
        </div>
        <button
          v-if="temFiltro"
          class="text-[13px] font-semibold text-[#6A737C] hover:text-[#1b1b4b] cursor-pointer bg-transparent border-none"
          @click="limpar"
        >Limpar</button>
      </div>

      <!-- Lista -->
      <div v-if="store.painelCarregando && !store.painel.length" class="flex items-center gap-2 text-[13px] text-[#6A737C] px-1">
        <i class="pi pi-spin pi-spinner" /> Carregando…
      </div>
      <div v-else-if="store.painelErro && !store.painel.length" class="text-[13px] text-red-600 px-1">{{ store.painelErro }}</div>
      <div
        v-else-if="!store.painel.length"
        class="bg-white border border-[#EAECF0] rounded-2xl px-6 py-14 text-center"
      >
        <i
          class="text-[30px]"
          :class="filtros.status === 'pendente' ? 'pi pi-check-circle text-emerald-500' : 'pi pi-comments text-[#C9CED4]'"
        />
        <p class="text-[15px] font-bold text-[#1b1b4b] mt-3 mb-1">
          {{ filtros.status === 'pendente' ? 'Nenhuma dúvida na fila' : 'Nenhum comentário para os filtros selecionados' }}
        </p>
        <p class="text-[13px] text-[#9199A1] m-0">
          {{ filtros.status === 'pendente'
            ? 'Todas as dúvidas dos seus alunos já foram respondidas.'
            : 'Ajuste ou limpe os filtros para ver mais.' }}
        </p>
        <button
          v-if="temFiltro"
          class="mt-4 text-[13px] font-semibold text-[#6a42c2] hover:underline cursor-pointer bg-transparent border-none"
          @click="limpar"
        >Ver a fila de pendentes</button>
      </div>

      <ul
        v-else
        class="flex flex-col gap-3 list-none p-0 m-0 transition-opacity duration-150"
        :class="{ 'opacity-50 pointer-events-none': store.painelCarregando }"
      >
        <li
          v-for="c in store.painel"
          :key="c.hash"
          class="border rounded-2xl p-4 sm:p-5 hover:border-[#d9cffa] transition-colors cursor-pointer"
          :class="c.respondido ? 'bg-white border-[#EAECF0]' : 'bg-[#fffaf0] border-[#f2e4bd]'"
          @click="abrirDrawer(c.hash)"
        >
          <div class="flex items-start justify-between gap-4">
            <div class="min-w-0 flex-1">
              <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[12px] text-[#9199A1]">
                <span class="font-bold text-[#1b1b4b] text-[13px]">{{ c.aluno.nome }}</span>
                <span v-if="c.aluno.anoEscolar">· {{ labelAno(c.aluno.anoEscolar) }}</span>
                <span v-if="c.aluno.escolaNome">· {{ c.aluno.escolaNome }}</span>
                <span>· {{ dataCurta(c.criadoEm) }}</span>
              </div>
              <p class="text-[13px] text-[#3C3F41] leading-relaxed mt-1.5 mb-2 line-clamp-2">{{ c.corpo }}</p>
              <p class="text-[11px] text-[#9199A1] m-0">
                {{ c.jornada.titulo }} <span class="mx-1">›</span> {{ c.missao.titulo }} <span class="mx-1">›</span> {{ c.aula.titulo }}
              </p>
            </div>
            <span
              v-if="c.respondido"
              class="shrink-0 inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200"
            >
              <i class="pi pi-check text-[10px]" />
              {{ c.totalRespostas }} resposta{{ c.totalRespostas === 1 ? '' : 's' }}
            </span>
            <span
              v-else
              class="shrink-0 text-[11px] font-extrabold px-2.5 py-1 rounded-full bg-[#ffc107] text-[#1b1b4b]"
            >
              Pendente
            </span>
          </div>
        </li>
      </ul>

      <Paginator
        v-if="store.painelMeta && store.painelMeta.lastPage > 1"
        :rows="perPage"
        :total-records="store.painelMeta.total"
        :first="(page - 1) * perPage"
        @page="page = $event.page + 1; carregar()"
      />
    </div>

    <!-- Drawer -->
    <Dialog v-model:visible="drawerAberto" modal :style="{ width: '40rem' }" :dismissable-mask="true" header="Conversa">
      <div v-if="carregandoDetalhe" class="py-8 text-center text-[13px] text-[#6A737C]">
        <i class="pi pi-spin pi-spinner" /> Carregando…
      </div>
      <div v-else-if="detalhe" class="flex flex-col gap-4">
        <p class="text-[11px] text-[#9199A1] m-0">
          {{ detalhe.jornada.titulo }} › {{ detalhe.missao.titulo }} ›
          <button class="text-[#6A42C2] font-semibold underline cursor-pointer bg-transparent border-none p-0" @click="irParaAula(detalhe)">
            {{ detalhe.aula.titulo }}
          </button>
        </p>

        <!-- comentário raiz -->
        <div class="flex items-start gap-3">
          <img v-if="thumb(detalhe.autor.personagem)" :src="thumb(detalhe.autor.personagem)!" alt="" width="36" height="36" loading="lazy" decoding="async" class="w-9 h-9 rounded-full object-cover bg-[#F1F0F7] shrink-0" />
          <span v-else class="w-9 h-9 rounded-full bg-rose-50 text-rose-600 text-[12px] font-bold flex items-center justify-center shrink-0">{{ iniciais(detalhe.autor.nome) }}</span>
          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2">
              <span class="font-semibold text-[#1b1b4b] text-[14px]">{{ detalhe.autor.nome }}</span>
              <span class="text-[11px] text-[#9199A1]">{{ dataCurta(detalhe.criadoEm) }}</span>
            </div>
            <p class="text-[14px] text-[#3C3F41] leading-relaxed whitespace-pre-line mt-1 mb-0">{{ detalhe.corpo }}</p>
            <button
              v-if="detalhe.podeExcluir"
              class="text-[11px] font-semibold text-[#c0392b] cursor-pointer bg-transparent border-none p-0 mt-1 hover:underline"
              @click="confirmarExclusao(detalhe.hash, false)"
            >Excluir comentário</button>
          </div>
        </div>

        <!-- respostas -->
        <div v-if="detalhe.respostas.length" class="ml-4 sm:ml-12 pl-4 border-l-2 border-[#E3E6E8] flex flex-col gap-3">
          <div v-for="r in detalhe.respostas" :key="r.hash" class="flex items-start gap-2.5">
            <img v-if="thumb(r.autor.personagem)" :src="thumb(r.autor.personagem)!" alt="" width="28" height="28" loading="lazy" decoding="async" class="w-7 h-7 rounded-full object-cover bg-[#F1F0F7] shrink-0" />
            <span v-else class="w-7 h-7 rounded-full bg-violet-50 text-[#6A42C2] text-[10px] font-bold flex items-center justify-center shrink-0">{{ iniciais(r.autor.nome) }}</span>
            <div class="flex-1 min-w-0">
              <div class="flex items-center gap-2">
                <span class="font-semibold text-[#1b1b4b] text-[13px]">{{ r.autor.nome }}</span>
                <span class="text-[11px] text-[#9199A1]">{{ dataCurta(r.criadoEm) }}</span>
              </div>
              <p class="text-[13px] text-[#3C3F41] leading-relaxed whitespace-pre-line mt-1 mb-0">{{ r.corpo }}</p>
              <button
                v-if="r.podeExcluir"
                class="text-[11px] font-semibold text-[#c0392b] cursor-pointer bg-transparent border-none p-0 mt-1 hover:underline"
                @click="confirmarExclusao(r.hash, true)"
              >Excluir</button>
            </div>
          </div>
        </div>

        <!-- responder -->
        <div class="border-t border-[#E3E6E8] pt-4">
          <Textarea v-model="respostaTexto" auto-resize rows="3" :maxlength="5000" placeholder="Escreva a resposta ao aluno…" class="w-full text-[14px]" />
          <div class="flex justify-end mt-2">
            <button
              class="inline-flex items-center gap-2 bg-[#6A42C2] hover:bg-[#5A34AD] disabled:opacity-50 text-white text-[13px] font-semibold px-4 py-2 rounded-lg cursor-pointer border-none"
              :disabled="!respostaTexto.trim() || respostaEnviando"
              @click="enviarResposta"
            >
              <i class="pi pi-send text-[12px]" />
              {{ respostaEnviando ? 'Enviando…' : 'Enviar resposta' }}
            </button>
          </div>
        </div>
      </div>
    </Dialog>
  </div>
</template>
