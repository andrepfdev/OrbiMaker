<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { RouterLink } from 'vue-router'
import Textarea from 'primevue/textarea'
import Paginator from 'primevue/paginator'
import { useToast } from 'primevue/usetoast'
import { useConfirm } from 'primevue/useconfirm'
import { useComentariosStore, type OrdenarThread, type Comentario, type Resposta } from '@/stores/comentarios'
import { useAuthStore } from '@/stores/auth'
import { getAvatarPreset } from '@/data/avatares'

const props = defineProps<{ aulaHash: string }>()

const store = useComentariosStore()
const auth = useAuthStore()
const toast = useToast()
const confirm = useConfirm()

const MAX = 5000

const ordenar = ref<OrdenarThread>('recentes')
const recarregando = ref(false)
const novoTexto = ref('')
const enviando = ref(false)
const respostaAbertaHash = ref<string | null>(null)
const respostaTexto = ref('')
const respostaEnviando = ref(false)
const editandoHash = ref<string | null>(null)
const editTexto = ref('')
const editEnviando = ref(false)
const respostasExpandidas = ref<Set<string>>(new Set())

const anonimo = computed(() => !auth.isAuthenticated)
const role = computed(() => auth.user?.role ?? '')
const podeComentar = computed(() => role.value === 'aluno')

const comentarios = computed<Comentario[]>(() => store.porAula[props.aulaHash] ?? [])
const meta = computed(() => store.metaPorAula[props.aulaHash] ?? null)
const total = computed(() => meta.value?.total ?? comentarios.value.length)

/**
 * "Não respondidos" filtra (só os sem resposta do professor); "Mais recentes"
 * mostra tudo. Filtro no cliente responde na hora; o refetch corrige a paginação.
 */
const comentariosOrdenados = computed<Comentario[]>(() => {
  let arr = [...comentarios.value]
  if (ordenar.value === 'nao_respondidos') {
    arr = arr.filter((c) => !c.respondido)
  }
  arr.sort((a, b) => b.criadoEm.localeCompare(a.criadoEm))
  return arr
})

/** Todos já foram respondidos e o filtro "Não respondidos" está ativo. */
const tudoRespondido = computed(
  () => ordenar.value === 'nao_respondidos' && comentarios.value.length > 0 && !comentariosOrdenados.value.length,
)

async function carregar(page = 1) {
  recarregando.value = true
  try {
    await store.carregarThread(props.aulaHash, { page, ordenar: ordenar.value })
  } finally {
    recarregando.value = false
  }
}

/** Spinner cheio só na 1ª carga; toggle de ordem/paginação só esmaece a lista. */
const carregandoPrimeiraVez = computed(() => recarregando.value && !comentarios.value.length)

watch(
  () => props.aulaHash,
  () => {
    respostaAbertaHash.value = null
    editandoHash.value = null
    respostasExpandidas.value = new Set()
    if (!anonimo.value) carregar(1)
  },
  { immediate: true },
)
// O toggle "Mais recentes" / "Não respondidos" é 100% client-side (filtra + ordena
// a lista já carregada) — sem refetch, sem piscar.

/* -------- publicar comentário (aluno) -------- */
async function publicar() {
  const corpo = novoTexto.value.trim()
  if (!corpo || enviando.value) return
  enviando.value = true
  try {
    await store.comentar(props.aulaHash, corpo)
    novoTexto.value = ''
  } catch (e: unknown) {
    toast.add({ severity: 'error', summary: (e as { message?: string })?.message ?? 'Não foi possível publicar.', life: 4000 })
  } finally {
    enviando.value = false
  }
}

/* -------- responder (professor) -------- */
function abrirResposta(c: Comentario) {
  respostaAbertaHash.value = respostaAbertaHash.value === c.hash ? null : c.hash
  respostaTexto.value = ''
}
async function enviarResposta(c: Comentario) {
  const corpo = respostaTexto.value.trim()
  if (!corpo || respostaEnviando.value) return
  respostaEnviando.value = true
  try {
    await store.responder(c.hash, corpo, props.aulaHash)
    respostaAbertaHash.value = null
    respostaTexto.value = ''
    respostasExpandidas.value.add(c.hash)
  } catch (e: unknown) {
    toast.add({ severity: 'error', summary: (e as { message?: string })?.message ?? 'Não foi possível responder.', life: 4000 })
  } finally {
    respostaEnviando.value = false
  }
}

/* -------- editar (aluno, janela de 15 min) -------- */
function iniciarEdicao(c: Comentario) {
  editandoHash.value = c.hash
  editTexto.value = c.corpo
}
async function salvarEdicao(c: Comentario) {
  const corpo = editTexto.value.trim()
  if (!corpo || editEnviando.value) return
  editEnviando.value = true
  try {
    await store.editar(c.hash, corpo, props.aulaHash)
    editandoHash.value = null
  } catch (e: unknown) {
    toast.add({ severity: 'error', summary: (e as { message?: string })?.message ?? 'Não foi possível editar.', life: 4000 })
  } finally {
    editEnviando.value = false
  }
}

/* -------- excluir -------- */
function confirmarExclusao(hash: string, ehResposta: boolean) {
  confirm.require({
    header: ehResposta ? 'Excluir resposta' : 'Excluir comentário',
    message: ehResposta
      ? 'A resposta será removida da conversa.'
      : 'O comentário e todas as respostas dele serão removidos.',
    icon: 'pi pi-exclamation-triangle',
    acceptLabel: 'Excluir',
    rejectLabel: 'Cancelar',
    acceptClass: 'p-button-danger',
    accept: async () => {
      try {
        await store.excluir(hash, props.aulaHash)
      } catch (e: unknown) {
        toast.add({ severity: 'error', summary: (e as { message?: string })?.message ?? 'Não foi possível excluir.', life: 4000 })
      }
    },
  })
}

/* -------- helpers de apresentação -------- */
function thumb(personagem: string | null): string | null {
  return personagem ? (getAvatarPreset(personagem)?.thumb ?? null) : null
}
function iniciais(nome: string): string {
  return (
    nome.split(' ').filter(Boolean).map((p) => p[0]).slice(0, 2).join('').toUpperCase() || '?'
  )
}
const rotuloPapel: Record<string, string> = {
  aluno: 'Aluno',
  professor: 'Professor',
  formador: 'Equipe Orbi Maker',
  admin: 'Equipe Orbi Maker',
}
function tempoRelativo(iso: string): string {
  const d = new Date(iso.replace(' ', 'T'))
  const s = Math.floor((Date.now() - d.getTime()) / 1000)
  if (s < 60) return 'agora'
  const min = Math.floor(s / 60)
  if (min < 60) return `há ${min} min`
  const h = Math.floor(min / 60)
  if (h < 24) return `há ${h} h`
  const dias = Math.floor(h / 24)
  if (dias < 30) return `há ${dias} d`
  const meses = Math.floor(dias / 30)
  if (meses < 12) return `há ${meses} ${meses === 1 ? 'mês' : 'meses'}`
  return d.toLocaleDateString('pt-BR')
}

const COLAPSO = 3
function respostasVisiveis(c: Comentario): Resposta[] {
  if (c.respostas.length <= COLAPSO + 2 || respostasExpandidas.value.has(c.hash)) return c.respostas
  return c.respostas.slice(0, COLAPSO)
}
function expandir(c: Comentario) {
  respostasExpandidas.value.add(c.hash)
}
</script>

<template>
  <section id="comentarios">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
      <h2 class="text-[16px] font-bold text-[#1b1b4b] m-0 flex items-center gap-2">
        <i class="pi pi-comments text-[#6A42C2]" />
        Comentários<span v-if="total" class="text-[#9199A1] font-semibold"> · {{ total }}</span>
      </h2>
      <div v-if="comentarios.length" class="inline-flex bg-[#F1F0F7] rounded-lg p-1">
        <button
          v-for="opt in [{ v: 'recentes', l: 'Mais recentes' }, { v: 'nao_respondidos', l: 'Não respondidos' }]"
          :key="opt.v"
          class="px-3 py-1 text-[12px] font-semibold rounded-md transition-colors"
          :class="ordenar === opt.v ? 'bg-white text-[#6A42C2] shadow-sm' : 'text-[#6A737C]'"
          @click="ordenar = opt.v as OrdenarThread"
        >
          {{ opt.l }}
        </button>
      </div>
    </div>

    <!-- Composer (aluno) -->
    <div v-if="podeComentar" class="mb-6">
      <Textarea
        v-model="novoTexto"
        auto-resize
        rows="3"
        :maxlength="MAX"
        placeholder="Tem uma dúvida sobre esta aula? Escreva aqui — um professor responde."
        class="w-full text-[14px]"
      />
      <div class="flex items-center justify-between mt-2">
        <span class="text-[11px] text-[#9199A1] tabular-nums">{{ novoTexto.length }}/{{ MAX }}</span>
        <button
          class="inline-flex items-center gap-2 bg-[#6A42C2] hover:bg-[#5A34AD] disabled:opacity-50 text-white text-[13px] font-semibold px-4 py-2 rounded-lg transition-colors cursor-pointer border-none"
          :disabled="!novoTexto.trim() || enviando"
          @click="publicar"
        >
          <i class="pi pi-send text-[12px]" />
          {{ enviando ? 'Publicando…' : 'Publicar' }}
        </button>
      </div>
    </div>

    <!-- Anônimo -->
    <div
      v-if="anonimo"
      class="bg-white border border-[#E3E6E8] rounded-xl px-5 py-6 text-center"
    >
      <i class="pi pi-lock text-[22px] text-[#C9CED4]" />
      <p class="text-[14px] text-[#5b6470] mt-2 mb-3">Entre na sua conta para ver e participar dos comentários desta aula.</p>
      <RouterLink
        to="/login"
        class="inline-flex items-center gap-2 bg-[#6A42C2] text-white text-[13px] font-semibold px-4 py-2 rounded-lg no-underline"
      >
        <i class="pi pi-sign-in text-[12px]" /> Fazer login
      </RouterLink>
    </div>

    <template v-else>
      <div v-if="carregandoPrimeiraVez" class="flex items-center gap-2 text-[13px] text-[#6A737C] py-4">
        <i class="pi pi-spin pi-spinner" /> Carregando comentários…
      </div>
      <div v-else-if="store.erro && !comentarios.length" class="text-[13px] text-red-600 py-3">
        {{ store.erro }}
        <button class="ml-2 font-semibold text-[#6A42C2] underline cursor-pointer bg-transparent border-none p-0" @click="carregar(1)">tentar de novo</button>
      </div>
      <div
        v-else-if="!comentarios.length"
        class="bg-white border border-[#E3E6E8] rounded-xl px-5 py-8 text-center"
      >
        <i class="pi pi-comment text-[22px] text-[#C9CED4]" />
        <p class="text-[14px] font-semibold text-[#1b1b4b] mt-2 mb-1">Ainda não há comentários nesta aula</p>
        <p v-if="podeComentar" class="text-[13px] text-[#9199A1] m-0">Seja o primeiro a perguntar.</p>
      </div>

      <div
        v-else-if="tudoRespondido"
        class="bg-white border border-[#E3E6E8] rounded-xl px-5 py-8 text-center"
      >
        <i class="pi pi-check-circle text-[22px] text-emerald-500" />
        <p class="text-[14px] font-semibold text-[#1b1b4b] mt-2 mb-1">Todos os comentários já foram respondidos</p>
        <button
          class="text-[13px] font-semibold text-[#6A42C2] hover:underline cursor-pointer bg-transparent border-none p-0"
          @click="ordenar = 'recentes'"
        >Ver todos</button>
      </div>

      <ul
        v-else
        class="flex flex-col gap-5 list-none p-0 m-0 transition-opacity duration-150"
        :class="{ 'opacity-50 pointer-events-none': recarregando }"
      >
        <li
          v-for="c in comentariosOrdenados"
          :id="'comentario-' + c.hash"
          :key="c.hash"
          class="bg-white border border-[#E3E6E8] rounded-xl p-4 sm:p-5"
        >
          <!-- cabeçalho -->
          <div class="flex items-start gap-3">
            <img
              v-if="thumb(c.autor.personagem)"
              :src="thumb(c.autor.personagem)!"
              alt=""
              width="36"
              height="36"
              loading="lazy"
              decoding="async"
              class="w-9 h-9 rounded-full object-cover bg-[#F1F0F7] shrink-0"
            />
            <span
              v-else
              class="w-9 h-9 rounded-full bg-[#F1F0F7] text-[#6A42C2] text-[12px] font-bold flex items-center justify-center shrink-0"
            >{{ iniciais(c.autor.nome) }}</span>

            <div class="flex-1 min-w-0">
              <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                <span class="font-semibold text-[#1b1b4b] text-[14px]">{{ c.autor.nome }}</span>
                <span
                  class="text-[10px] font-bold px-1.5 py-0.5 rounded"
                  :class="c.papelAutor === 'aluno' ? 'bg-rose-50 text-rose-600' : 'bg-violet-50 text-[#6A42C2]'"
                >{{ rotuloPapel[c.papelAutor] ?? c.papelAutor }}</span>
                <span class="text-[11px] text-[#9199A1]">{{ tempoRelativo(c.criadoEm) }}</span>
                <span v-if="c.editadoEm" class="text-[11px] text-[#9199A1]">· editado</span>
              </div>

              <!-- corpo / edição -->
              <div v-if="editandoHash === c.hash" class="mt-2">
                <Textarea v-model="editTexto" auto-resize rows="2" :maxlength="MAX" class="w-full text-[14px]" />
                <div class="flex gap-2 mt-2">
                  <button
                    class="bg-[#6A42C2] hover:bg-[#5A34AD] disabled:opacity-50 text-white text-[12px] font-semibold px-3 py-1.5 rounded-md cursor-pointer border-none"
                    :disabled="!editTexto.trim() || editEnviando"
                    @click="salvarEdicao(c)"
                  >{{ editEnviando ? 'Salvando…' : 'Salvar' }}</button>
                  <button
                    class="text-[12px] font-semibold text-[#6A737C] px-3 py-1.5 rounded-md cursor-pointer bg-transparent border border-[#E3E6E8]"
                    @click="editandoHash = null"
                  >Cancelar</button>
                </div>
              </div>
              <p v-else class="text-[14px] text-[#3C3F41] leading-relaxed whitespace-pre-line mt-1.5 mb-0">{{ c.corpo }}</p>

              <!-- ações -->
              <div v-if="editandoHash !== c.hash" class="flex flex-wrap items-center gap-3 mt-2.5">
                <button
                  v-if="c.podeResponder"
                  class="text-[12px] font-semibold text-[#6A42C2] cursor-pointer bg-transparent border-none p-0 hover:underline"
                  @click="abrirResposta(c)"
                >
                  <i class="pi pi-reply text-[11px]" /> Responder
                </button>
                <button
                  v-if="c.podeEditar"
                  class="text-[12px] font-semibold text-[#6A737C] cursor-pointer bg-transparent border-none p-0 hover:underline"
                  @click="iniciarEdicao(c)"
                >Editar</button>
                <button
                  v-if="c.podeExcluir"
                  class="text-[12px] font-semibold text-[#c0392b] cursor-pointer bg-transparent border-none p-0 hover:underline"
                  @click="confirmarExclusao(c.hash, false)"
                >Excluir</button>
              </div>
            </div>
          </div>

          <!-- respostas do professor: bloco de resposta destacado -->
          <div
            v-if="c.respostas.length"
            class="mt-4 ml-4 sm:ml-12 flex flex-col gap-3"
          >
            <div
              v-for="r in respostasVisiveis(c)"
              :id="'comentario-' + r.hash"
              :key="r.hash"
              class="flex items-start gap-2.5 bg-[#f2effc] border border-[#e3d9fb] rounded-xl p-3"
            >
              <img
                v-if="thumb(r.autor.personagem)"
                :src="thumb(r.autor.personagem)!"
                alt=""
                width="28"
                height="28"
                loading="lazy"
                decoding="async"
                class="w-7 h-7 rounded-full object-cover bg-white shrink-0"
              />
              <span
                v-else
                class="w-7 h-7 rounded-full bg-white text-[#6A42C2] text-[10px] font-bold flex items-center justify-center shrink-0"
              >{{ iniciais(r.autor.nome) }}</span>
              <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                  <span class="font-bold text-[#1b1b4b] text-[13px]">{{ r.autor.nome }}</span>
                  <span class="text-[10px] font-extrabold px-1.5 py-0.5 rounded bg-[#6A42C2] text-white uppercase tracking-wide">
                    {{ rotuloPapel[r.papelAutor] ?? r.papelAutor }}
                  </span>
                  <span class="text-[11px] text-[#6b5e93]">{{ tempoRelativo(r.criadoEm) }}</span>
                </div>
                <p class="text-[13px] text-[#3a3255] leading-relaxed whitespace-pre-line mt-1 mb-0">{{ r.corpo }}</p>
                <button
                  v-if="r.podeExcluir"
                  class="text-[11px] font-semibold text-[#c0392b] cursor-pointer bg-transparent border-none p-0 mt-1 hover:underline"
                  @click="confirmarExclusao(r.hash, true)"
                >Excluir</button>
              </div>
            </div>

            <button
              v-if="c.respostas.length > COLAPSO + 2 && !respostasExpandidas.has(c.hash)"
              class="text-[12px] font-semibold text-[#6A42C2] self-start cursor-pointer bg-transparent border-none p-0 hover:underline"
              @click="expandir(c)"
            >
              ver mais {{ c.respostas.length - COLAPSO }} respostas
            </button>
          </div>

          <!-- composer de resposta -->
          <div v-if="respostaAbertaHash === c.hash" class="mt-4 ml-4 sm:ml-12 pl-4 border-l-2 border-[#6A42C2]/30">
            <Textarea
              v-model="respostaTexto"
              auto-resize
              rows="2"
              :maxlength="MAX"
              placeholder="Escreva a resposta…"
              class="w-full text-[13px]"
            />
            <div class="flex gap-2 mt-2">
              <button
                class="bg-[#6A42C2] hover:bg-[#5A34AD] disabled:opacity-50 text-white text-[12px] font-semibold px-3 py-1.5 rounded-md cursor-pointer border-none"
                :disabled="!respostaTexto.trim() || respostaEnviando"
                @click="enviarResposta(c)"
              >{{ respostaEnviando ? 'Enviando…' : 'Responder' }}</button>
              <button
                class="text-[12px] font-semibold text-[#6A737C] px-3 py-1.5 rounded-md cursor-pointer bg-transparent border border-[#E3E6E8]"
                @click="respostaAbertaHash = null"
              >Cancelar</button>
            </div>
          </div>
        </li>
      </ul>

      <Paginator
        v-if="meta && meta.lastPage > 1"
        :rows="meta.perPage"
        :total-records="meta.total"
        :first="(meta.currentPage - 1) * meta.perPage"
        class="mt-4"
        @page="carregar($event.page + 1)"
      />
    </template>
  </section>
</template>
