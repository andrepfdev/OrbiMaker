<script setup lang="ts">
import { ref, shallowRef, computed, watch, nextTick, onMounted, onBeforeUnmount, defineAsyncComponent } from 'vue'
import { useRoute, useRouter, RouterLink } from 'vue-router'
import { useJornadasStore } from '@/stores/jornadas'
import { useAuthStore } from '@/stores/auth'
import { useCertificadosStore } from '@/stores/certificados'
import type { Aula, Missao, AulaFormData, AvaliacaoResumo } from '@/stores/jornadas'
// Só o formador edita — carrega o editor rico e o de avaliação sob demanda,
// fora do bundle de quem só está lendo a jornada.
const RichTextEditor = defineAsyncComponent(() => import('@/components/RichTextEditor.vue'))
const AvaliacaoEditor = defineAsyncComponent(() => import('@/components/avaliacao/AvaliacaoEditor.vue'))
import AvaliacaoPlayer from '@/components/avaliacao/AvaliacaoPlayer.vue'
import { useBnccStore, nivelDaEtapa } from '@/stores/bncc'
import ConteudoAula from '@/components/ConteudoAula.vue'
import ComentariosAula from '@/components/comentarios/ComentariosAula.vue'
import { celebrar } from '@/utils/confetti'
import draggable from 'vuedraggable'
import { useConfirm } from 'primevue/useconfirm'
import { useToast } from 'primevue/usetoast'
import ConfirmDialog from 'primevue/confirmdialog'
import Dialog from 'primevue/dialog'
import Button from 'primevue/button'

const confirm = useConfirm()
const toast   = useToast()
const certStore = useCertificadosStore()
const baixandoCertificado = ref(false)

const route = useRoute()
const router = useRouter()
const store = useJornadasStore()
const authStore = useAuthStore()
const bncc = useBnccStore()

const token = localStorage.getItem('token')
const role = (localStorage.getItem('role') as 'professor' | 'formador') || 'professor'
const isFormador = computed(() => role === 'formador')

const showAuthDialog = ref(false)

const arquivoSelecionado = shallowRef<File | null>(null)
const arquivoFileInputRef = ref<HTMLInputElement | null>(null)
const salvandoAula = ref(false)

const jornada = computed(() =>
  store.getJornadaBySlug(route.params.hash as string) ??
  store.jornadas.find(t => t.hash === route.params.hash)
)

// ── Navegação ──────────────────────────────────────────────────────────────
const aulaAtual = ref<Aula | null>(null)
const missaoAtual = ref<Missao | null>(null)
const missoesAbertos = ref<Set<string>>(new Set([jornada.value?.missoes[0]?.hash ?? '']))

// Declarado aqui para estar disponível antes do watch { immediate: true }
const novaAulaMissaoId = ref<string | null>(null)

// Controle do drawer (mobile)
const sidebarAberta = ref(false)
const drawerEl = ref<HTMLElement | null>(null)

// Drawer como diálogo modal no mobile: trava o scroll de fundo e move o foco.
watch(sidebarAberta, (aberta) => {
  document.body.style.overflow = aberta ? 'hidden' : ''
  if (aberta) nextTick(() => drawerEl.value?.focus())
})
onBeforeUnmount(() => { document.body.style.overflow = '' })

function selecionarAula(missao: Missao, aula: Aula) {
  missaoAtual.value = missao
  aulaAtual.value = aula
  missoesAbertos.value.add(missao.hash)
  novaAulaMissaoId.value = null
  avaliacaoAtual.value = null
}

function selecionarAulaEFechar(missao: Missao, aula: Aula) {
  selecionarAula(missao, aula)
  sidebarAberta.value = false
}

/** Missão N+1 só abre quando a missão N está concluída (não vale para formador). */
function missaoBloqueado(mod: Missao): boolean {
  if (isFormador.value) return false
  const mods = jornada.value?.missoes ?? []
  const i = mods.findIndex((m) => m.hash === mod.hash)
  return i > 0 && !mods[i - 1]?.concluido
}

function habilidadesDoMissao(mod: Missao) {
  return (mod.bnccCodigos ?? []).map((codigo) => ({ codigo, info: bncc.getHabilidade(codigo) }))
}

function toggleMissao(missaoHash: string) {
  const mod = jornada.value?.missoes.find((m) => m.hash === missaoHash)
  if (mod && missaoBloqueado(mod)) return
  if (missoesAbertos.value.has(missaoHash)) missoesAbertos.value.delete(missaoHash)
  else missoesAbertos.value.add(missaoHash)
}

watch(jornada, (t) => {
  if (!t || aulaAtual.value) return

  for (const missao of t.missoes) {
    const incompleta = missao.aulas.find((a) => !a.concluida)
    if (incompleta) {
      selecionarAula(missao, incompleta)
      return
    }
  }

  // Todas concluídas → abre a última aula (modo revisão)
  const ultimoMissao = t.missoes[t.missoes.length - 1]
  const ultimaAula = ultimoMissao?.aulas[ultimoMissao.aulas.length - 1]
  if (ultimoMissao && ultimaAula) selecionarAula(ultimoMissao, ultimaAula)
})

watch(aulaAtual, () => { arquivoSelecionado.value = null })

onMounted(async () => {
  await store.carregarJornada(route.params.hash as string)
  if (token && jornada.value) {
    store.ingressarJornada(jornada.value.hash)
    authStore.carregarMe()
  }
  if (isFormador.value) bncc.carregar()

  // Deep-link do sino: ?aula=<hash> abre a aula e rola até os comentários
  const alvo = route.query.aula
  if (typeof alvo === 'string' && jornada.value) {
    for (const m of jornada.value.missoes) {
      const a = m.aulas.find((x) => x.hash === alvo)
      if (a) {
        selecionarAula(m, a)
        await nextTick()
        document.getElementById('comentarios')?.scrollIntoView({ behavior: 'smooth', block: 'start' })
        break
      }
    }
  }
})

// ── Progresso (professor) ──────────────────────────────────────────────────
const progresso = computed(() => jornada.value ? store.getProgresso(jornada.value.hash) : 0)

const totalMissoes = computed(() => jornada.value?.missoes.length ?? 0)
const missoesConcluidas = computed(() => jornada.value?.missoes.filter(m => m.concluido).length ?? 0)

/** Um bloco por missão para a barra segmentada da topbar. */
const segmentosMissoes = computed(() =>
  (jornada.value?.missoes ?? []).map(m => ({
    concluido: !!m.concluido,
    atual: !!missaoAtual.value && m.hash === missaoAtual.value.hash && !m.concluido,
  })),
)

/** Posição legível: "Missão N de T" — a missão aberta, ou a próxima a fazer. */
const missaoPosicao = computed(() => {
  const missoes = jornada.value?.missoes ?? []
  if (!missoes.length) return 0
  const i = missaoAtual.value ? missoes.findIndex(m => m.hash === missaoAtual.value!.hash) : -1
  return i >= 0 ? i + 1 : Math.min(missoesConcluidas.value + 1, missoes.length)
})

async function marcarConcluida() {
  if (!jornada.value || !aulaAtual.value || !missaoAtual.value) return
  if (!authStore.isAuthenticated) {
    showAuthDialog.value = true
    return
  }
  store.marcarAulaConcluida(jornada.value.slug, aulaAtual.value.hash)
  authStore.carregarMe()

  // A missão só encerra quando todas as aulas estão feitas E, se houver avaliação,
  // ela foi aprovada. Missão com quiz: a comemoração acontece em onAvaliacaoAprovada().
  const todasConcluidas = missaoAtual.value.aulas.every((a) => a.concluida)
  if (todasConcluidas && !missaoAtual.value.avaliacao) {
    await encerrarMissao(missaoAtual.value)
  }

  avancarAula()
}

/**
 * Persiste a conclusão da missão e, quando `comemorar`, dispara confete + trata o 100%
 * da jornada. `comemorar = false` cobre a re-sincronização de uma missão já concluída
 * (ex.: reabrir um quiz aprovado numa sessão anterior).
 */
async function encerrarMissao(missao: Missao, comemorar = true) {
  if (!jornada.value) return
  if (comemorar) celebrar()
  await store.concluirMissao(missao.hash, jornada.value.hash)
  authStore.carregarMe()

  if (!comemorar) return

  const progressoAtual = store.getProgresso(jornada.value.hash)
  if (progressoAtual === 100 && !isFormador.value) {
    toast.add({
      severity: 'success',
      summary: '🎉 Jornada concluída!',
      detail: 'Parabéns! Você concluiu 100% desta jornada. Baixe seu certificado.',
      life: 8000,
    })
    // Emite e baixa o certificado automaticamente
    baixandoCertificado.value = true
    try {
      const cert = await certStore.emitirCertificadoJornada(jornada.value.hash)
      await certStore.downloadCertificado(cert.codigo_certificado, jornada.value.titulo)
    } catch {
      // Silencia — o usuário pode baixar pelo botão na AvaJornadaView
    } finally {
      baixandoCertificado.value = false
    }
  }
}

/** Quiz aprovado → agora sim a missão (com avaliação) está encerrada. */
async function onAvaliacaoAprovada(fresh: boolean) {
  if (!avaliacaoAtual.value) return
  await encerrarMissao(avaliacaoAtual.value.missao, fresh)
}

function avancarAula() {
  if (!jornada.value || !aulaAtual.value || !missaoAtual.value) return
  const missoes = jornada.value.missoes
  const mIdx = missoes.findIndex(m => m.hash === missaoAtual.value!.hash)
  const aIdx = missaoAtual.value.aulas.findIndex(a => a.hash === aulaAtual.value!.hash)
  if (aIdx < missaoAtual.value.aulas.length - 1) {
    selecionarAula(missaoAtual.value, missaoAtual.value.aulas[aIdx + 1]!)
  } else if (missaoAtual.value.avaliacao) {
    selecionarAvaliacao(missaoAtual.value)
  } else if (mIdx < missoes.length - 1) {
    const pm = missoes[mIdx + 1]!
    if (pm.aulas[0]) selecionarAula(pm, pm.aulas[0])
  }
}

const temProximaAula = computed(() => {
  if (!jornada.value || !aulaAtual.value || !missaoAtual.value) return false
  const missoes = jornada.value.missoes
  const mIdx = missoes.findIndex(m => m.hash === missaoAtual.value!.hash)
  const aIdx = missaoAtual.value.aulas.findIndex(a => a.hash === aulaAtual.value!.hash)
  const ultimaAula = aIdx === missaoAtual.value.aulas.length - 1
  return aIdx < missaoAtual.value.aulas.length - 1
    || (ultimaAula && !!missaoAtual.value.avaliacao)
    || mIdx < missoes.length - 1
})

const labelProximoPasso = computed(() => {
  if (!aulaAtual.value || !missaoAtual.value) return 'Próxima aula'
  const aIdx = missaoAtual.value.aulas.findIndex(a => a.hash === aulaAtual.value!.hash)
  if (aIdx === missaoAtual.value.aulas.length - 1 && missaoAtual.value.avaliacao)
    return 'Avaliação da missão'
  return 'Próxima aula'
})

const proximoMissaoAposAvaliacao = computed(() => {
  if (!jornada.value || !avaliacaoAtual.value) return null
  const missoes = jornada.value.missoes
  const idx = missoes.findIndex(m => m.hash === avaliacaoAtual.value!.missao.hash)
  return idx >= 0 && idx < missoes.length - 1 ? missoes[idx + 1] : null
})

function avancarParaProximoMissao() {
  const proximo = proximoMissaoAposAvaliacao.value
  if (!proximo) return
  if (proximo.aulas.length > 0) {
    selecionarAula(proximo, proximo.aulas[0]!)
  } else if (proximo.avaliacao) {
    selecionarAvaliacao(proximo)
  }
}

// ── Avaliação ─────────────────────────────────────────────────────────────
const editorAvaliacaoMissao = ref<string | null>(null)
const avaliacaoEditId = ref<string | undefined>(undefined)
const avaliacaoAtual = ref<{ missao: Missao; resumo: AvaliacaoResumo } | null>(null)
// Ao fechar o quiz, recarrega XP/nível (o backend concede XP na aprovação)
watch(avaliacaoAtual, (val, old) => { if (old && !val) authStore.carregarMe() })

function selecionarAvaliacao(missao: Missao) {
  if (!missao.avaliacao) return
  aulaAtual.value = null
  editorAvaliacaoMissao.value = null
  avaliacaoAtual.value = { missao, resumo: missao.avaliacao }
  sidebarAberta.value = false
}

function abrirEditorAvaliacao(missaoId: string, avaliacaoId?: string) {
  aulaAtual.value = null
  avaliacaoAtual.value = null
  editorAvaliacaoMissao.value = missaoId
  avaliacaoEditId.value = avaliacaoId
  sidebarAberta.value = false
}

async function aoSalvarAvaliacaoMissoes() {
  editorAvaliacaoMissao.value = null
  if (jornada.value) await store.carregarJornada(String(jornada.value.hash))
}

async function aoExcluirAvaliacaoMissoes() {
  editorAvaliacaoMissao.value = null
  if (jornada.value) await store.carregarJornada(String(jornada.value.hash))
}

// ── Edição de missões (formador) ───────────────────────────────────────────
const modoEdicaoMissao = ref<string | null>(null)
const tituloMissaoEdit = ref('')
const descricaoMissaoEdit = ref('')
const objetivoMissaoEdit = ref('')
const xpMissaoEdit = ref<number>(3)
const bnccMissaoEdit = ref<string[]>([])
const bnccInput = ref('')
const salvandoMissao = ref(false)

/** Sugestões de habilidade BNCC filtradas pela etapa da jornada. */
const bnccSugestoes = computed(() => {
  const nivel = nivelDaEtapa(jornada.value?.etapa)
  return bncc.porNivel(nivel)
})

function addBncc(raw?: string) {
  const code = (raw ?? bnccInput.value).trim().toUpperCase()
  bnccInput.value = ''
  if (!code || bnccMissaoEdit.value.includes(code)) return
  bnccMissaoEdit.value.push(code)
}
function removeBncc(code: string) {
  bnccMissaoEdit.value = bnccMissaoEdit.value.filter((c) => c !== code)
}

function editarMissao(missao: Missao) {
  modoEdicaoMissao.value = missao.hash
  tituloMissaoEdit.value = missao.titulo
  descricaoMissaoEdit.value = missao.descricao
  objetivoMissaoEdit.value = missao.objetivo ?? ''
  xpMissaoEdit.value = missao.xp ?? 3
  bnccMissaoEdit.value = [...(missao.bnccCodigos ?? [])]
  bnccInput.value = ''
}

async function salvarMissao(missao: Missao) {
  if (bnccInput.value.trim()) addBncc()
  salvandoMissao.value = true
  try {
    await store.atualizarMissao(missao.hash, {
      titulo: tituloMissaoEdit.value || missao.titulo,
      descricao: descricaoMissaoEdit.value,
      objetivo: objetivoMissaoEdit.value.trim() || null,
      xp: Number(xpMissaoEdit.value) || 0,
      bnccCodigos: [...bnccMissaoEdit.value],
    })
    modoEdicaoMissao.value = null
  } finally {
    salvandoMissao.value = false
  }
}

// Toggle Editar / Prévia do conteúdo textual (formador)
const previewConteudo = ref(false)

// Novo missão inline
const novoMissaoVisivel = ref(false)
const novoMissaoTitulo = ref('')
const inputNovoMissao = ref<HTMLInputElement | null>(null)

async function abrirNovoMissao() {
  novoMissaoVisivel.value = true
  await nextTick()
  inputNovoMissao.value?.focus()
}

async function confirmarNovoMissao() {
  if (!jornada.value) return
  const titulo = novoMissaoTitulo.value.trim() || 'Nova missão'
  const missao = await store.adicionarMissao(jornada.value.hash, { titulo })
  missoesAbertos.value.add(missao.hash)
  novoMissaoTitulo.value = ''
  novoMissaoVisivel.value = false
  // Abre o formulário de edição para preencher objetivo / BNCC / XP.
  editarMissao(missao)
}

// ── Adicionar aula (formador) ──────────────────────────────────────────────
const novaAulaTitulo = ref('')
const novaAulaTipo = ref<Aula['tipo']>('video')
const inputNovaAula = ref<HTMLInputElement | null>(null)

const tiposAula: { tipo: Aula['tipo']; label: string; icon: string }[] = [
  { tipo: 'video',   label: 'Vídeo',    icon: 'pi pi-play' },
  { tipo: 'texto',   label: 'Texto',    icon: 'pi pi-file-check' },
  { tipo: 'arquivo', label: 'Arquivo',  icon: 'pi pi-paperclip' },
  { tipo: 'misto',   label: 'Misto',    icon: 'pi pi-th-large' },
]

async function abrirPickerNovaAula(missao: Missao) {
  novaAulaMissaoId.value = missao.hash
  novaAulaTitulo.value = ''
  novaAulaTipo.value = 'video'
  missoesAbertos.value.add(missao.hash)
  await nextTick()
  inputNovaAula.value?.focus()
}

async function confirmarNovaAula(missao: Missao) {
  const titulo = novaAulaTitulo.value.trim() || 'Nova Aula'
  const aula = await store.adicionarAula(
    missao.hash,
    { titulo, tipo: novaAulaTipo.value },
    jornada.value!.hash,
  )
  novaAulaMissaoId.value = null
  selecionarAula(missao, aula)
}

// ── Edição de aula inline (formador) ──────────────────────────────────────

async function salvarAulaAtual() {
  if (!aulaAtual.value) return
  salvandoAula.value = true
  try {
    const dados: AulaFormData = {
      titulo: aulaAtual.value.titulo,
      tipo: aulaAtual.value.tipo,
      url: aulaAtual.value.tipo !== 'arquivo' ? (aulaAtual.value.videoUrl || undefined) : undefined,
      conteudo_html: aulaAtual.value.conteudoHtml || undefined,
      duracao: aulaAtual.value.duracao || undefined,
    }
    await store.atualizarAula(aulaAtual.value.hash, dados)
    if (arquivoSelecionado.value) {
      const url = await store.uploadArquivoAula(aulaAtual.value.hash, arquivoSelecionado.value)
      aulaAtual.value.url = url
      arquivoSelecionado.value = null
    }
  } finally {
    salvandoAula.value = false
  }
}

function aoSelecionarArquivo(e: Event) {
  const file = (e.target as HTMLInputElement).files?.[0]
  if (file) arquivoSelecionado.value = file
}

function aoSoltarArquivo(e: DragEvent) {
  const file = e.dataTransfer?.files?.[0]
  if (file) arquivoSelecionado.value = file
}

// ── Excluir missão / aula (formador) ──────────────────────────────────────
function excluirMissao(missao: Missao) {
  if (!jornada.value) return
  confirm.require({
    group: 'headless',
    message: `Tem certeza que deseja excluir a missão "${missao.titulo}" e todas as suas aulas?`,
    header: 'Excluir missão',
    accept: async () => {
      await store.removerMissao(missao.hash, jornada.value!.hash)
      if (missaoAtual.value?.hash === missao.hash) {
        aulaAtual.value = null
        missaoAtual.value = null
      }
    },
  })
}

function excluirAula(missao: Missao, aula: Aula) {
  confirm.require({
    group: 'headless',
    message: `Tem certeza que deseja excluir a aula "${aula.titulo}"?`,
    header: 'Excluir aula',
    accept: async () => {
      await store.removerAula(aula.hash, missao.hash, jornada.value!.hash)
      if (aulaAtual.value?.hash === aula.hash) {
        aulaAtual.value = missao.aulas[0] ?? null
        if (!aulaAtual.value) missaoAtual.value = null
      }
    },
  })
}

// ── Helpers visuais ───────────────────────────────────────────────────────
function getEmbedUrl(url: string | undefined): string {
  if (!url) return ''
  if (url.includes('youtube.com/embed') || url.includes('player.vimeo')) return url
  const yt = url.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/)([\w-]+)/)
  if (yt) return `https://www.youtube.com/embed/${yt[1]}?rel=0&modestbranding=1`
  const vimeo = url.match(/vimeo\.com\/(\d+)/)
  if (vimeo) return `https://player.vimeo.com/video/${vimeo[1]}`
  return url
}

const typeIcon: Record<string, string> = {
  video:   'pi pi-play',
  texto:   'pi pi-file-check',
  arquivo: 'pi pi-paperclip',
  misto:   'pi pi-th-large',
}
const typeLabel: Record<string, string> = {
  video:   'Vídeo',
  texto:   'Leitura',
  arquivo: 'Arquivos',
  misto:   'Misto',
}
const typeIconBg: Record<string, string> = {
  video:   'bg-blue-50 text-blue-500',
  texto:   'bg-emerald-50 text-emerald-600',
  arquivo: 'bg-amber-50 text-amber-600',
  misto:   'bg-purple-50 text-purple-600',
}
const typeChip: Record<string, string> = {
  video:   'bg-blue-50 text-blue-700',
  texto:   'bg-emerald-50 text-emerald-700',
  arquivo: 'bg-amber-50 text-amber-700',
  misto:   'bg-purple-50 text-purple-700',
}

// Determina quais blocos de conteúdo renderizar
function temVideo(aula: Aula) { return !!aula.videoUrl }
function temTexto(aula: Aula) { return !!aula.conteudoHtml }
</script>

<template>
  <!-- ── Confirm Dialog headless ── -->
  <ConfirmDialog group="headless">
    <template #container="{ message, acceptCallback, rejectCallback }">
      <div class="flex flex-col items-center px-8 pt-0 pb-8 bg-white rounded-2xl shadow-xl w-[340px]">
        <div class="rounded-full bg-red-50 inline-flex justify-center items-center h-16 w-16 -mt-8 mb-4 shadow">
          <i class="pi pi-trash text-red-500 text-2xl" />
        </div>
        <span class="font-bold text-[16px] text-[var(--foreground)] mb-2 text-center">{{ message.header }}</span>
        <p class="text-[13px] text-[var(--muted-foreground)] text-center mb-6 leading-relaxed">{{ message.message }}</p>
        <div class="flex items-center gap-3 w-full">
          <Button
            label="Cancelar"
            variant="outlined"
            class="flex-1"
            @click="rejectCallback"
          />
          <Button
            label="Excluir"
            severity="danger"
            class="flex-1"
            @click="acceptCallback"
          />
        </div>
      </div>
    </template>
  </ConfirmDialog>

  <!-- Loading -->
  <div v-if="store.carregando" class="flex items-center justify-center min-h-[calc(100vh-58px)] bg-[#F8F9F9]">
    <i class="pi pi-spin pi-spinner text-3xl text-[var(--muted-foreground)]" />
  </div>

  <!-- Erro -->
  <div v-else-if="store.erro" class="flex flex-col items-center justify-center gap-3 min-h-[calc(100vh-58px)] bg-[#F8F9F9]">
    <i class="pi pi-exclamation-circle text-3xl text-red-400" />
    <p class="text-[14px] text-[var(--muted-foreground)]">{{ store.erro }}</p>
    <button class="text-[13px] text-[#6A42C2] underline cursor-pointer bg-transparent border-none" @click="store.carregarJornada(route.params.hash as string)">Tentar novamente</button>
  </div>

  <div v-else-if="jornada" class="flex flex-col min-h-[calc(100vh-58px)] bg-[#F8F9F9]">

    <!-- ── Topbar ── -->
    <div class="h-[52px] bg-white border-b border-[#E3E6E8] flex items-center px-4 gap-3 shrink-0 sticky top-[58px] z-10">

      <!-- Voltar para a visão geral da jornada -->
      <RouterLink
        :to="`/ava/jornadas/${jornada.hash}`"
        :title="`Voltar para ${jornada.titulo}`"
        class="group flex items-center gap-2 min-w-0 shrink no-underline"
      >
        <span
          class="grid place-items-center w-7 h-7 rounded-lg shrink-0 text-[var(--muted-foreground)]
                 group-hover:bg-[#1B1B4B]/[0.06] group-hover:text-[#6A42C2] transition-colors"
        >
          <i class="pi pi-arrow-left text-[13px]" />
        </span>
        <span
          class="hidden sm:block truncate max-w-[clamp(180px,32vw,560px)] text-[13px] font-semibold
                 text-[var(--foreground)] group-hover:text-[#6A42C2] transition-colors"
        >
          {{ jornada.titulo }}
        </span>
      </RouterLink>

      <!-- Título da aula atual (mobile) -->
      <span v-if="aulaAtual" class="sm:hidden flex-1 min-w-0 text-[13px] font-medium text-[var(--foreground)] truncate">
        {{ aulaAtual.titulo }}
      </span>

      <!-- Progresso da jornada (professor) -->
      <div
        v-if="!isFormador"
        class="flex items-center gap-2.5 sm:gap-3 ml-auto shrink-0"
        role="progressbar"
        :aria-valuenow="progresso"
        aria-valuemin="0"
        aria-valuemax="100"
        :aria-label="`Progresso da jornada: missão ${missaoPosicao} de ${totalMissoes}, ${progresso}%`"
      >
        <span class="hidden sm:block text-[11px] font-semibold tracking-[-0.01em] text-[var(--muted-foreground)] whitespace-nowrap">
          Missão {{ missaoPosicao }} <span class="text-[var(--muted-foreground)]/60">de</span> {{ totalMissoes }}
        </span>
        <div class="flex items-center gap-[3px] w-[68px] sm:w-[176px]">
          <span
            v-for="(seg, i) in segmentosMissoes"
            :key="i"
            class="h-[6px] flex-1 rounded-full transition-colors duration-500"
            :class="seg.concluido
              ? 'bg-[var(--primary)]'
              : seg.atual
                ? 'bg-[var(--primary)]/40'
                : 'bg-[#E3E6E8]'"
          />
        </div>
      </div>
      <div v-else class="ml-auto hidden sm:flex items-center gap-1.5 text-[12px] text-[var(--muted-foreground)]">
        <i class="pi pi-pencil text-[11px]" /> Modo edição
      </div>

      <!-- Toggle sidebar (mobile) -->
      <button
        class="lg:hidden shrink-0 flex items-center gap-1.5 h-8 px-3 rounded-lg border border-[#E3E6E8] bg-white text-[12px] font-semibold text-[var(--foreground)] cursor-pointer hover:border-[#6A42C2] hover:text-[#6A42C2] transition-colors"
        aria-controls="missoes-drawer"
        :aria-expanded="sidebarAberta"
        @click="sidebarAberta = !sidebarAberta"
      >
        <i class="pi pi-list text-[11px]" />
        Missões
      </button>
    </div>

    <!-- ── Body ── -->
    <div class="flex-1 relative">

      <!-- Backdrop mobile -->
      <Transition
        enter-active-class="transition-opacity duration-200"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition-opacity duration-200"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
      >
        <div
          v-if="sidebarAberta"
          class="fixed inset-0 bg-black/40 z-20 lg:hidden"
          @click="sidebarAberta = false"
        />
      </Transition>

      <!-- Container desktop -->
      <div class="lg:flex lg:gap-6 lg:w-[85%] lg:max-w-[1200px] lg:mx-auto lg:py-6 lg:px-4 lg:items-start">

        <!-- ── SIDEBAR ── -->
        <aside
          id="missoes-drawer"
          ref="drawerEl"
          tabindex="-1"
          :role="sidebarAberta ? 'dialog' : undefined"
          :aria-modal="sidebarAberta ? 'true' : undefined"
          aria-label="Missões da jornada"
          class="fixed top-[110px] right-0 bottom-0 z-30 w-[85vw] max-w-[320px] overflow-y-auto
                 bg-white border-l border-[#E3E6E8] flex flex-col
                 transition-transform duration-300 ease-in-out outline-none
                 lg:static lg:inset-auto lg:z-auto lg:w-[300px] lg:max-w-none lg:overflow-visible
                 lg:border lg:border-[#E3E6E8] lg:rounded-xl lg:shrink-0 lg:self-start lg:sticky lg:top-6"
          :class="sidebarAberta ? 'translate-x-0 shadow-2xl' : 'translate-x-full lg:translate-x-0'"
          @keydown.esc="sidebarAberta = false"
        >
          <!-- Header sidebar -->
          <div class="px-4 py-3 border-b border-gray-100 shrink-0 flex items-center justify-between">
            <p class="text-[11px] font-bold uppercase tracking-widest text-[var(--muted-foreground)] p-2 m-0">Missões</p>
            <button
              class="lg:hidden w-7 h-7 flex items-center justify-center rounded-lg text-[var(--muted-foreground)] hover:bg-gray-100 cursor-pointer border-none bg-transparent"
              aria-label="Fechar"
              @click="sidebarAberta = false"
            >
              <i class="pi pi-times text-[12px]" />
            </button>
          </div>

          <nav class="flex-1 overflow-y-auto py-2">
            <div v-for="missao in jornada.missoes" :key="missao.hash" class="border-b border-gray-50 last:border-b-0">

              <!-- Cabeçalho missão -->
              <button
                class="flex items-center justify-between w-full px-4 py-3 bg-transparent border-none text-left transition-colors"
                :class="missaoBloqueado(missao) ? 'opacity-55 cursor-not-allowed' : 'cursor-pointer hover:bg-[#F8F9F9]'"
                :aria-disabled="missaoBloqueado(missao)"
                @click="toggleMissao(missao.hash)"
              >
                <div class="flex items-center gap-2 flex-1 min-w-0">
                  <i
                    v-if="missaoBloqueado(missao)"
                    class="pi pi-lock text-[11px] text-[var(--muted-foreground)] shrink-0"
                    title="Conclua a missão anterior para desbloquear"
                  />
                  <i
                    v-else-if="missao.concluido"
                    class="pi pi-check-circle text-[12px] text-emerald-500 shrink-0"
                  />
                  <i
                    v-else
                    class="pi pi-chevron-right text-[10px] text-[var(--muted-foreground)] transition-transform duration-200 shrink-0"
                    :class="{ 'rotate-90': missoesAbertos.has(missao.hash) }"
                  />
                  <span class="text-[12px] font-semibold text-[var(--foreground)] leading-snug truncate">{{ missao.titulo }}</span>
                </div>
                <div v-if="isFormador" class="flex gap-1 shrink-0 ml-1">
                  <button
                    class="w-6 h-6 rounded border border-[#E3E6E8] flex items-center justify-center text-[11px] text-[var(--muted-foreground)] bg-transparent cursor-pointer hover:bg-gray-100 transition-colors"
                    title="Editar missão"
                    @click.stop="editarMissao(missao)"
                  >
                    <i class="pi pi-pencil" />
                  </button>
                  <button
                    class="w-6 h-6 rounded border border-[#E3E6E8] flex items-center justify-center text-[11px] text-red-400 bg-transparent cursor-pointer hover:bg-red-50 hover:border-red-300 transition-colors"
                    title="Excluir missão"
                    @click.stop="excluirMissao(missao)"
                  >
                    <i class="pi pi-trash" />
                  </button>
                </div>
              </button>

              <!-- Form edição missão -->
              <div v-if="isFormador && modoEdicaoMissao === missao.hash" class="px-4 py-3 bg-white border-b border-gray-100 flex flex-col gap-2.5">
                <input v-model="tituloMissaoEdit" class="w-full px-2.5 py-1.5 border border-[#E3E6E8] rounded-md text-[12px] text-[var(--foreground)] outline-none focus:border-[#6A42C2]" placeholder="Título da missão" />
                <input v-model="descricaoMissaoEdit" class="w-full px-2.5 py-1.5 border border-[#E3E6E8] rounded-md text-[12px] text-[var(--foreground)] outline-none focus:border-[#6A42C2]" placeholder="Descrição curta (opcional)" />

                <label class="text-[11px] font-bold uppercase tracking-wide text-[var(--muted-foreground)] -mb-1">Objetivo</label>
                <textarea v-model="objetivoMissaoEdit" rows="3" class="w-full px-2.5 py-1.5 border border-[#E3E6E8] rounded-md text-[12px] text-[var(--foreground)] leading-relaxed outline-none focus:border-[#6A42C2] resize-y" placeholder="O que o professor deve alcançar nesta missão (opcional)" />

                <div class="flex items-center gap-2">
                  <label class="text-[11px] font-bold uppercase tracking-wide text-[var(--muted-foreground)]">XP</label>
                  <input v-model.number="xpMissaoEdit" type="number" min="0" step="1" class="w-20 px-2 py-1.5 border border-[#E3E6E8] rounded-md text-[12px] text-[var(--foreground)] outline-none focus:border-[#6A42C2]" />
                  <span class="text-[10px] text-[var(--muted-foreground)]">recompensa da missão</span>
                </div>

                <div class="flex flex-col gap-1.5">
                  <label class="text-[11px] font-bold uppercase tracking-wide text-[var(--muted-foreground)]">Habilidades BNCC</label>
                  <div v-if="bnccMissaoEdit.length" class="flex flex-wrap gap-1.5">
                    <span
                      v-for="c in bnccMissaoEdit"
                      :key="c"
                      class="inline-flex items-center gap-1 text-[11px] font-bold px-2 py-1 rounded-md bg-violet-50 text-[#6A42C2] border border-violet-200"
                      :title="bncc.getHabilidade(c) ? `${bncc.getHabilidade(c)!.eixo} — ${bncc.getHabilidade(c)!.texto}` : 'BNCC Computação'"
                    >
                      {{ c }}
                      <button type="button" class="text-[#6A42C2]/60 hover:text-[#6A42C2] leading-none" @click="removeBncc(c)">✕</button>
                    </span>
                  </div>
                  <input
                    v-model="bnccInput"
                    list="bncc-datalist"
                    class="w-full px-2.5 py-1.5 border border-[#E3E6E8] rounded-md text-[12px] text-[var(--foreground)] outline-none focus:border-[#6A42C2]"
                    placeholder="EF06CO02…  (Enter para adicionar)"
                    @keydown.enter.prevent="addBncc()"
                  />
                  <datalist id="bncc-datalist">
                    <option v-for="s in bnccSugestoes" :key="s.codigo" :value="s.codigo">{{ s.eixo }} — {{ s.texto }}</option>
                  </datalist>
                </div>

                <div class="flex gap-2 pt-0.5">
                  <button class="px-3 py-1 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[12px] font-semibold rounded-md border-none cursor-pointer transition-colors disabled:opacity-60" :disabled="salvandoMissao" @click="salvarMissao(missao)">Salvar</button>
                  <button class="px-3 py-1 border border-[#E3E6E8] text-[12px] text-[var(--muted-foreground)] rounded-md bg-transparent cursor-pointer hover:bg-gray-50" @click="modoEdicaoMissao = null">Cancelar</button>
                </div>
              </div>

              <!-- Aulas -->
              <Transition
                enter-active-class="transition-all duration-200 overflow-hidden"
                enter-from-class="opacity-0 max-h-0"
                enter-to-class="opacity-100 max-h-[1000px]"
                leave-active-class="transition-all duration-150 overflow-hidden"
                leave-from-class="opacity-100 max-h-[1000px]"
                leave-to-class="opacity-0 max-h-0"
              >
                <div v-if="missoesAbertos.has(missao.hash)" class="bg-[#FAFAFA]">
                  <!-- Objetivo da missão + habilidades BNCC -->
                  <div v-if="missao.objetivo || (missao.bnccCodigos && missao.bnccCodigos.length)" class="px-4 py-3 border-b border-gray-100">
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                      <span class="font-bold text-[var(--foreground)] uppercase tracking-wide text-[11px]">Objetivo</span>
                      <span v-if="missao.xp" class="inline-flex items-center gap-1 text-[11px] font-extrabold text-[#8a6d00] bg-[#fff6d6] border border-[#ffe08a] px-2 py-0.5 rounded-full shrink-0">
                        <i class="pi pi-bolt text-[#b26b00] text-[10px]" /> +{{ missao.xp }} XP
                      </span>
                    </div>
                    <p v-if="missao.objetivo" class="text-[12.5px] leading-relaxed text-[var(--muted-foreground)] m-0">
                      {{ missao.objetivo }}
                    </p>
                    <div v-if="missao.bnccCodigos && missao.bnccCodigos.length" class="flex flex-wrap gap-1.5 mt-2.5">
                      <span
                        v-for="h in habilidadesDoMissao(missao)"
                        :key="h.codigo"
                        class="text-[11px] font-bold px-2 py-1 rounded-md bg-violet-50 text-[#6A42C2] border border-violet-200"
                        :title="h.info ? `${h.info.eixo} — ${h.info.texto}` : 'BNCC Computação'"
                      >
                        {{ h.codigo }}
                      </span>
                    </div>
                  </div>

                  <draggable
                    v-model="missao.aulas"
                    item-key="id"
                    :handle="isFormador ? '.drag-handle' : 'no-handle'"
                    :animation="150"
                    ghost-class="opacity-30"
                    :disabled="!isFormador"
                  >
                    <template #item="{ element: aula }">
                      <div
                        class="flex items-center gap-2 w-full pr-3 py-3 transition-colors group"
                        :class="aulaAtual?.hash === aula.hash ? 'bg-violet-50 border-r-[3px] border-r-[#6A42C2]' : 'hover:bg-gray-100'"
                      >
                        <!-- Handle de drag (só formador) -->
                        <i
                          v-if="isFormador"
                          class="drag-handle pi pi-bars text-[11px] text-[var(--muted-foreground)] group-hover:text-[var(--muted-foreground)] cursor-grab active:cursor-grabbing shrink-0 pl-3"
                          title="Arrastar para reordenar"
                        />

                        <!-- Botão clicável da aula -->
                        <button
                          class="flex items-center gap-2 flex-1 min-w-0 bg-transparent border-none cursor-pointer text-left p-0"
                          :class="isFormador ? '' : 'pl-9'"
                          @click="selecionarAulaEFechar(missao, aula)"
                        >
                          <div class="w-6 h-6 rounded-md flex items-center justify-center text-[10px] shrink-0" :class="typeIconBg[aula.tipo]">
                            <i :class="typeIcon[aula.tipo]" />
                          </div>
                          <div class="flex-1 min-w-0">
                            <p class="text-[12px] font-medium m-0 truncate" :class="aula.concluida ? 'text-[var(--muted-foreground)]' : 'text-[var(--foreground)]'">{{ aula.titulo }}</p>
                            <p class="text-[10px] text-[var(--muted-foreground)] m-0 mt-0.5">{{ aula.duracao || '—' }}</p>
                          </div>
                          <i v-if="aula.concluida && !isFormador" class="pi pi-check-circle text-emerald-500 text-[13px] shrink-0" />
                        </button>

                        <!-- Excluir aula (formador) -->
                        <button
                          v-if="isFormador"
                          class="w-6 h-6 rounded flex items-center justify-center text-[11px] text-[var(--muted-foreground)] bg-transparent border-none cursor-pointer opacity-0 group-hover:opacity-100 hover:text-red-400 transition-all shrink-0"
                          title="Excluir aula"
                          @click.stop="excluirAula(missao, aula)"
                        >
                          <i class="pi pi-trash" />
                        </button>
                      </div>
                    </template>
                  </draggable>

                  <!-- Picker nova aula -->
                  <div v-if="isFormador && novaAulaMissaoId === missao.hash" class="px-3 py-3 border-t border-gray-100 bg-white flex flex-col gap-2">
                    <input
                      ref="inputNovaAula"
                      v-model="novaAulaTitulo"
                      class="w-full px-2.5 py-1.5 border border-[#E3E6E8] rounded-md text-[12px] text-[var(--foreground)] outline-none focus:border-[#6A42C2]"
                      placeholder="Título da aula"
                      @keydown.enter="confirmarNovaAula(missao)"
                      @keydown.esc="novaAulaMissaoId = null"
                    />
                    <div class="grid grid-cols-2 gap-1">
                      <button
                        v-for="t in tiposAula" :key="t.tipo"
                        class="flex items-center gap-1.5 px-2 py-1.5 rounded-md border text-[11px] font-semibold cursor-pointer transition-all"
                        :class="novaAulaTipo === t.tipo ? 'border-[#6A42C2] bg-violet-50 text-[#6A42C2]' : 'border-[#E3E6E8] bg-transparent text-[var(--muted-foreground)] hover:bg-gray-50'"
                        @click="novaAulaTipo = t.tipo"
                      >
                        <i :class="[t.icon, 'text-[10px]']" /> {{ t.label }}
                      </button>
                    </div>
                    <div class="flex gap-1.5">
                      <button class="flex-1 py-1.5 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[12px] font-semibold rounded-md border-none cursor-pointer transition-colors" @click="confirmarNovaAula(missao)">Criar aula</button>
                      <button class="px-3 py-1.5 border border-[#E3E6E8] text-[12px] text-[var(--muted-foreground)] rounded-md bg-transparent cursor-pointer hover:bg-gray-50" @click="novaAulaMissaoId = null">Cancelar</button>
                    </div>
                  </div>

                  <!-- Btn adicionar aula -->
                  <button
                    v-else-if="isFormador"
                    class="flex items-center gap-1.5 w-full pl-9 pr-3 py-2.5 bg-transparent border-none cursor-pointer text-[12px] text-[#6A42C2] hover:bg-violet-50 transition-colors"
                    @click="abrirPickerNovaAula(missao)"
                  >
                    <i class="pi pi-plus text-[11px]" /> Adicionar aula
                  </button>

                  <!-- Item de avaliação (todos os perfis, quando existe) -->
                  <template v-if="missao.avaliacao">
                    <div
                      class="flex items-center gap-2 w-full pr-3 py-3 transition-colors group border-t border-gray-100"
                      :class="avaliacaoAtual?.missao.hash === missao.hash || editorAvaliacaoMissao === missao.hash
                        ? 'bg-violet-50 border-r-[3px] border-r-[#6A42C2]'
                        : 'hover:bg-gray-100'"
                    >
                      <span v-if="isFormador" class="pl-3 w-[22px] shrink-0" />
                      <button
                        class="flex items-center gap-2 flex-1 min-w-0 bg-transparent border-none cursor-pointer text-left p-0"
                        :class="isFormador ? '' : 'pl-9'"
                        @click="isFormador
                          ? abrirEditorAvaliacao(missao.hash, missao.avaliacao.hash)
                          : selecionarAvaliacao(missao)"
                      >
                        <div class="w-6 h-6 rounded-md flex items-center justify-center text-[10px] bg-blue-50 text-blue-500 shrink-0">
                          <i class="pi pi-list-check" />
                        </div>
                        <div class="flex-1 min-w-0">
                          <p class="text-[12px] font-medium m-0 truncate text-[var(--foreground)]">{{ missao.avaliacao.titulo }}</p>
                          <p class="text-[10px] text-[var(--muted-foreground)] m-0 mt-0.5">{{ missao.avaliacao.total_questoes }} questões</p>
                        </div>
                        <i v-if="isFormador" class="pi pi-pencil text-[11px] text-[var(--muted-foreground)] shrink-0 opacity-0 group-hover:opacity-100 transition-all" />
                      </button>
                    </div>
                  </template>

                  <!-- Adicionar avaliação (formador, missão sem avaliação) -->
                  <button
                    v-else-if="isFormador"
                    class="flex items-center gap-1.5 w-full pl-9 pr-3 py-2 bg-transparent border-none cursor-pointer text-[12px] text-blue-500 hover:bg-blue-50 transition-colors border-t border-gray-100"
                    @click="abrirEditorAvaliacao(missao.hash, undefined)"
                  >
                    <i class="pi pi-plus text-[11px]" /> Adicionar avaliação
                  </button>
                </div>
              </Transition>
            </div>
          </nav>

          <!-- Adicionar missão (formador) -->
          <div v-if="isFormador" class="shrink-0 border-t border-gray-100 p-3">
            <div v-if="novoMissaoVisivel" class="flex flex-col gap-2">
              <input
                ref="inputNovoMissao"
                v-model="novoMissaoTitulo"
                class="w-full px-2.5 py-1.5 border border-[#E3E6E8] rounded-md text-[12px] text-[var(--foreground)] outline-none focus:border-[#6A42C2]"
                placeholder="Nome da missão"
                @keydown.enter="confirmarNovoMissao"
                @keydown.esc="novoMissaoVisivel = false"
              />
              <div class="flex gap-1.5">
                <button class="flex-1 py-1.5 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[12px] font-semibold rounded-md border-none cursor-pointer transition-colors" @click="confirmarNovoMissao">Criar missão</button>
                <button class="px-3 py-1.5 border border-[#E3E6E8] text-[12px] text-[var(--muted-foreground)] rounded-md bg-transparent cursor-pointer hover:bg-gray-50" @click="novoMissaoVisivel = false">✕</button>
              </div>
            </div>
            <button
              v-else
              class="flex items-center justify-center gap-1.5 w-full py-2 rounded-lg border border-dashed border-[var(--muted-foreground)] text-[12px] font-semibold text-[var(--muted-foreground)] bg-transparent cursor-pointer hover:border-[#6A42C2] hover:text-[#6A42C2] hover:bg-violet-50 transition-all"
              @click="abrirNovoMissao"
            >
              <i class="pi pi-plus text-[11px]" /> Novo missão
            </button>
          </div>
        </aside>

        <!-- ── CONTEÚDO ── -->
        <div class="flex-1 min-w-0 pb-16 lg:pb-10">

          <!-- Editor de avaliação (formador) -->
          <div v-if="editorAvaliacaoMissao !== null" class="p-4 sm:p-6 lg:p-7">
            <div class="bg-white border border-[#E3E6E8] rounded-xl overflow-hidden">
              <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 class="text-[13px] font-bold text-[var(--foreground)] m-0 flex items-center gap-2">
                  <i class="pi pi-list-check text-blue-500" /> Avaliação da missão
                </h2>
                <button
                  class="text-[12px] text-[var(--muted-foreground)] bg-transparent border-none cursor-pointer hover:text-[var(--foreground)] transition-colors"
                  @click="editorAvaliacaoMissao = null"
                >
                  <i class="pi pi-times" />
                </button>
              </div>
              <div class="p-5">
                <AvaliacaoEditor
                  :missaoId="editorAvaliacaoMissao"
                  :avaliacaoId="avaliacaoEditId"
                  @salvo="aoSalvarAvaliacaoMissoes"
                  @cancelar="editorAvaliacaoMissao = null"
                  @excluida="aoExcluirAvaliacaoMissoes"
                />
              </div>
            </div>
          </div>

          <!-- Avaliação (professor/aluno) -->
          <div v-else-if="avaliacaoAtual !== null" class="p-4 sm:p-6 lg:p-7">
            <div class="mb-4 flex items-center gap-2 text-[13px]">
              <button
                class="flex items-center gap-1.5 bg-transparent border-none cursor-pointer text-[var(--muted-foreground)] hover:text-[var(--foreground)] transition-colors p-0"
                @click="avaliacaoAtual = null"
              >
                <i class="pi pi-arrow-left text-[12px]" /> Voltar
              </button>
              <span class="text-[#E3E6E8]">|</span>
              <span class="text-[var(--muted-foreground)]">{{ avaliacaoAtual.missao.titulo }}</span>
            </div>
            <AvaliacaoPlayer :key="avaliacaoAtual.resumo.hash" :avaliacao="avaliacaoAtual.resumo" @aprovado="onAvaliacaoAprovada" />

            <div v-if="!isFormador && proximoMissaoAposAvaliacao" class="mt-4 border-t border-[#E3E6E8] pt-4">
              <button
                class="w-full flex items-center justify-center gap-2 bg-white border border-[#E3E6E8] text-[14px] text-[var(--foreground)] font-semibold px-6 py-3.5 rounded-[10px] cursor-pointer hover:border-[var(--muted-foreground)] hover:bg-[#F8F9F9] transition-all"
                @click="avancarParaProximoMissao"
              >
                Próxima missão <i class="pi pi-arrow-right" />
              </button>
            </div>
          </div>

          <!-- Sem aula -->
          <div v-else-if="!aulaAtual" class="flex flex-col items-center justify-center min-h-[400px] gap-3 text-[var(--muted-foreground)] px-4">
            <i class="pi pi-bookmark text-[36px] text-[var(--muted-foreground)]" />
            <p class="m-0 text-[14px]">Selecione uma aula para {{ isFormador ? 'editar' : 'começar' }}</p>
          </div>

          <template v-else>

            <!-- ════════════ FORMADOR ════════════ -->
            <div v-if="isFormador" class="p-4 sm:p-6 lg:p-7 flex flex-col gap-4 lg:gap-6">

              <!-- Informações -->
              <div class="bg-white border border-[#E3E6E8] rounded-xl p-4 sm:p-5 flex flex-col gap-4">
                <h2 class="text-[11px] font-bold text-[var(--muted-foreground)] uppercase tracking-wider m-0 pb-3 border-b border-gray-100 flex items-center gap-2">
                  <i class="pi pi-pencil text-[12px]" /> Informações da aula
                </h2>
                <div class="flex flex-col gap-1.5">
                  <label class="text-[12px] font-semibold text-[var(--muted-foreground)]">Título</label>
                  <input v-model="aulaAtual.titulo" class="w-full px-3 py-2.5 border border-[#E3E6E8] rounded-lg text-[14px] text-[var(--foreground)] outline-none focus:border-[#6A42C2] transition-colors bg-white" placeholder="Título da aula" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                  <div class="flex flex-col gap-1.5">
                    <label class="text-[12px] font-semibold text-[var(--muted-foreground)]">Duração</label>
                    <input v-model="aulaAtual.duracao" class="w-full px-3 py-2.5 border border-[#E3E6E8] rounded-lg text-[13px] text-[var(--foreground)] outline-none focus:border-[#6A42C2] transition-colors bg-white" placeholder="Ex: 20min" />
                  </div>
                  <div class="flex flex-col gap-1.5">
                    <label class="text-[12px] font-semibold text-[var(--muted-foreground)]">Tipo</label>
                    <div class="flex gap-1.5 flex-wrap">
                      <button
                        v-for="t in tiposAula" :key="t.tipo"
                        class="flex items-center gap-1 px-2 py-1 rounded-md border text-[10px] font-semibold cursor-pointer transition-all"
                        :class="aulaAtual.tipo === t.tipo ? 'border-[#6A42C2] bg-violet-50 text-[#6A42C2]' : 'border-[#E3E6E8] text-[var(--muted-foreground)] hover:bg-gray-50'"
                        @click="aulaAtual.tipo = t.tipo"
                      >
                        <i :class="[t.icon, 'text-[9px]']" /> {{ t.label }}
                      </button>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Vídeo -->
              <div class="bg-white border border-[#E3E6E8] rounded-xl p-4 sm:p-5 flex flex-col gap-4">
                <h2 class="text-[11px] font-bold text-[var(--muted-foreground)] uppercase tracking-wider m-0 pb-3 border-b border-gray-100 flex items-center gap-2">
                  <i class="pi pi-play text-blue-500 text-[12px]" /> Vídeo
                </h2>
                <div class="flex flex-col gap-2">
                  <label class="text-[12px] font-semibold text-[var(--muted-foreground)]">URL (YouTube ou Vimeo)</label>
                  <input v-model="aulaAtual.videoUrl" class="w-full px-3 py-2.5 border border-[#E3E6E8] rounded-lg text-[13px] text-[var(--foreground)] outline-none focus:border-[#6A42C2] transition-colors bg-white" placeholder="https://youtube.com/watch?v=..." />
                  <p class="text-[11px] text-[var(--muted-foreground)] m-0">Deixe em branco para omitir.</p>
                </div>
                <div v-if="aulaAtual.videoUrl" class="rounded-xl overflow-hidden border border-[#E3E6E8]">
                  <iframe :src="getEmbedUrl(aulaAtual.videoUrl)" class="w-full border-none" style="aspect-ratio:16/9;" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen />
                </div>
              </div>

              <!-- Texto -->
              <div class="bg-white border border-[#E3E6E8] rounded-xl p-4 sm:p-5 flex flex-col gap-4">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-gray-100">
                  <h2 class="text-[11px] font-bold text-[var(--muted-foreground)] uppercase tracking-wider m-0 flex items-center gap-2">
                    <i class="pi pi-file-check text-emerald-600 text-[12px]" /> Conteúdo textual
                  </h2>
                  <div class="flex gap-1">
                    <button
                      type="button"
                      class="px-2.5 py-1 text-[11px] font-semibold rounded-md border transition-colors"
                      :class="!previewConteudo ? 'border-[#6A42C2] bg-violet-50 text-[#6A42C2]' : 'border-[#E3E6E8] text-[var(--muted-foreground)] hover:bg-gray-50'"
                      @click="previewConteudo = false"
                    >
                      Editar
                    </button>
                    <button
                      type="button"
                      class="px-2.5 py-1 text-[11px] font-semibold rounded-md border transition-colors"
                      :class="previewConteudo ? 'border-[#6A42C2] bg-violet-50 text-[#6A42C2]' : 'border-[#E3E6E8] text-[var(--muted-foreground)] hover:bg-gray-50'"
                      @click="previewConteudo = true"
                    >
                      Prévia
                    </button>
                  </div>
                </div>
                <RichTextEditor
                  v-show="!previewConteudo"
                  :modelValue="aulaAtual.conteudoHtml ?? ''"
                  placeholder="Escreva o conteúdo desta aula... (deixe em branco para omitir)"
                  @update:modelValue="aulaAtual!.conteudoHtml = $event"
                />
                <div v-if="previewConteudo" class="border border-[#E3E6E8] rounded-lg p-4 bg-white">
                  <ConteudoAula v-if="aulaAtual.conteudoHtml" :html="aulaAtual.conteudoHtml" />
                  <p v-else class="text-[13px] text-[var(--muted-foreground)] m-0">Sem conteúdo ainda — escreva algo na aba "Editar".</p>
                </div>
              </div>

              <!-- Arquivo: zona de upload -->
              <div v-if="aulaAtual.tipo === 'arquivo'" class="bg-white border border-[#E3E6E8] rounded-xl p-4 sm:p-5 flex flex-col gap-4">
                <h2 class="text-[11px] font-bold text-[var(--muted-foreground)] uppercase tracking-wider m-0 pb-3 border-b border-gray-100 flex items-center gap-2">
                  <i class="pi pi-paperclip text-amber-600 text-[12px]" /> Arquivo
                </h2>
                <!-- Arquivo selecionado ainda não salvo -->
                <div v-if="arquivoSelecionado" class="flex items-center gap-2 p-3 bg-amber-50 rounded-lg border border-amber-200">
                  <i class="pi pi-file text-amber-600" />
                  <span class="text-[13px] flex-1 truncate">{{ arquivoSelecionado.name }}</span>
                  <button class="text-[12px] text-[var(--muted-foreground)] bg-transparent border-none cursor-pointer" @click="arquivoSelecionado = null">Remover</button>
                </div>
                <!-- Arquivo já salvo -->
                <div v-else-if="aulaAtual.url" class="flex items-center gap-2 p-3 bg-gray-50 rounded-lg border border-[#E3E6E8]">
                  <i class="pi pi-paperclip text-amber-600" />
                  <span class="text-[13px] flex-1 truncate">{{ aulaAtual.url.split('/').pop() }}</span>
                  <button class="text-[12px] text-[#6A42C2] bg-transparent border-none cursor-pointer" @click="arquivoFileInputRef?.click()">Trocar</button>
                </div>
                <!-- Zona vazia -->
                <div
                  v-else
                  class="border-2 border-dashed border-[#E3E6E8] rounded-lg p-6 text-center cursor-pointer hover:border-[#6A42C2] transition-colors"
                  @click="arquivoFileInputRef?.click()"
                  @dragover.prevent
                  @drop.prevent="aoSoltarArquivo"
                >
                  <i class="pi pi-upload text-[var(--muted-foreground)] text-[20px]" />
                  <p class="text-[13px] text-[var(--muted-foreground)] mt-2 mb-0">
                    Clique ou arraste PDF, DOCX ou PPTX<br>
                    <span class="text-[11px]">Máx. 20 MB</span>
                  </p>
                </div>
                <input ref="arquivoFileInputRef" type="file" accept=".pdf,.docx,.pptx,.doc,.ppt" style="display:none" @change="aoSelecionarArquivo" />
              </div>

              <!-- Botão salvar -->
              <div class="flex justify-end pt-2">
                <button
                  class="px-4 py-2 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[13px] font-semibold rounded-lg border-none cursor-pointer transition-colors disabled:opacity-50"
                  :disabled="salvandoAula"
                  @click="salvarAulaAtual"
                >
                  {{ salvandoAula ? 'Salvando...' : 'Salvar alterações' }}
                </button>
              </div>

            </div>

            <!-- ════════════ PROFESSOR ════════════ -->
            <div v-else class="lg:bg-white lg:border lg:border-[#E3E6E8] lg:rounded-xl lg:p-6 xl:p-7">

              <!-- Header da aula -->
              <div class="px-4 sm:px-6 lg:px-0 pt-5 sm:pt-7 pb-4 sm:pb-5">
                <div class="flex items-center gap-2 mb-3">
                  <span class="inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wide px-2.5 py-1 rounded-full" :class="typeChip[aulaAtual.tipo]">
                    <i :class="typeIcon[aulaAtual.tipo]" /> {{ typeLabel[aulaAtual.tipo] }}
                  </span>
                  <span v-if="aulaAtual.duracao" class="flex items-center gap-1 text-[12px] text-[var(--muted-foreground)]">
                    <i class="pi pi-clock" /> {{ aulaAtual.duracao }}
                  </span>
                </div>
                <h1 class="text-[22px] sm:text-[26px] font-extrabold text-[var(--foreground)] leading-tight mb-1">{{ aulaAtual.titulo }}</h1>
                <p class="text-[13px] text-[var(--muted-foreground)] m-0">{{ missaoAtual?.titulo }}</p>
              </div>

              <!-- Vídeo (full-bleed no mobile) -->
              <div v-if="temVideo(aulaAtual)" class="mb-5 sm:mb-8 sm:px-6 lg:px-0">
                <iframe
                  :src="getEmbedUrl(aulaAtual.videoUrl || '')"
                  class="w-full border-none bg-black sm:rounded-xl"
                  style="aspect-ratio:16/9;"
                  allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                  allowfullscreen
                />
              </div>

              <!-- Texto -->
              <div v-if="temTexto(aulaAtual)" class="px-4 sm:px-6 lg:px-0 mb-5 sm:mb-8">
                <ConteudoAula :html="aulaAtual.conteudoHtml" />
              </div>

              <!-- Arquivo para download -->
              <div v-if="aulaAtual.tipo === 'arquivo' || aulaAtual.tipo === 'misto'" class="px-4 sm:px-6 lg:px-0 mb-5 sm:mb-8">
                <p class="text-[13px] font-semibold text-[var(--muted-foreground)] mb-3">Materiais para download</p>
                <a
                  v-if="aulaAtual.url"
                  :href="aulaAtual.url"
                  target="_blank"
                  rel="noopener"
                  class="flex items-center gap-3 px-4 py-3.5 bg-white border border-[#E3E6E8] rounded-xl no-underline hover:border-[#6A42C2] hover:shadow-md transition-all"
                >
                  <div class="w-9 h-9 rounded-lg flex items-center justify-center text-[16px] shrink-0"
                    :class="aulaAtual.url.endsWith('.pdf') ? 'bg-red-50 text-red-600' : 'bg-blue-50 text-blue-600'"
                  >
                    <i :class="aulaAtual.url.endsWith('.pdf') ? 'pi pi-file-pdf' : 'pi pi-file'" />
                  </div>
                  <div class="flex-1 min-w-0">
                    <p class="text-[13px] font-semibold text-[var(--foreground)] m-0 truncate">{{ aulaAtual.url.split('/').pop() }}</p>
                    <p class="text-[11px] text-[var(--muted-foreground)] mt-0.5 m-0">Clique para abrir</p>
                  </div>
                  <i class="pi pi-download text-[14px] text-[var(--muted-foreground)] shrink-0" />
                </a>
                <p v-else class="text-[13px] text-[var(--muted-foreground)]">Nenhum arquivo disponível.</p>
              </div>

              <!-- Sem conteúdo -->
              <div v-if="!temVideo(aulaAtual) && !temTexto(aulaAtual) && aulaAtual.tipo !== 'arquivo' && aulaAtual.tipo !== 'misto'"
                class="flex flex-col items-center justify-center min-h-[260px] gap-3 text-[var(--muted-foreground)] px-4">
                <i class="pi pi-file-edit text-[36px] text-[var(--muted-foreground)]" />
                <p class="m-0">Conteúdo em breve</p>
              </div>

              <!-- Ações -->
              <div class="flex flex-col sm:flex-row gap-3 px-4 sm:px-6 lg:px-0 py-5 sm:py-7 border-t border-[#E3E6E8]">
                <button
                  class="flex items-center justify-center gap-2 text-[14px] font-bold px-6 py-3.5 rounded-[10px] border-none cursor-pointer transition-all"
                  :class="aulaAtual.concluida ? 'bg-emerald-50 text-emerald-600 border border-emerald-200 cursor-default' : 'bg-emerald-500 hover:bg-emerald-600 text-white'"
                  :disabled="aulaAtual.concluida"
                  @click="marcarConcluida"
                >
                  <i :class="aulaAtual.concluida ? 'pi pi-check' : 'pi pi-check-circle'" />
                  {{ aulaAtual.concluida ? 'Aula concluída!' : 'Marcar como concluída' }}
                </button>
                <button
                  v-if="temProximaAula"
                  class="flex items-center justify-center gap-2 bg-white border border-[#E3E6E8] text-[14px] text-[var(--foreground)] font-semibold px-6 py-3.5 rounded-[10px] cursor-pointer hover:border-[var(--muted-foreground)] hover:bg-[#F8F9F9] transition-all"
                  @click="avancarAula"
                >
                  {{ labelProximoPasso }} <i class="pi pi-arrow-right" />
                </button>
              </div>

              <!-- Comentários da aula -->
              <ComentariosAula
                v-if="aulaAtual"
                :key="aulaAtual.hash"
                :aula-hash="aulaAtual.hash"
                class="mt-10 border-t border-[#E3E6E8] pt-8 px-4 sm:px-6 lg:px-0"
              />

            </div>

          </template>
        </div>

      </div>
    </div>

  </div>

  <!-- Dialog: acesso necessário para salvar progresso -->
  <Dialog v-model:visible="showAuthDialog" modal :closable="true" :style="{ width: '22rem' }" header="Salvar progresso">
    <p class="text-[14px] text-[var(--muted-foreground)] leading-relaxed mb-5">
      Para registrar seu progresso e continuar de onde parou, você precisa ter uma conta.
    </p>
    <div class="flex flex-col gap-2">
      <Button
        label="Fazer login"
        icon="pi pi-sign-in"
        class="w-full"
        @click="router.push({ path: '/login', query: { redirect: route.fullPath } }); showAuthDialog = false"
      />
      <Button
        label="Criar conta"
        icon="pi pi-user-plus"
        severity="secondary"
        outlined
        class="w-full"
        @click="router.push('/register'); showAuthDialog = false"
      />
    </div>
  </Dialog>

</template>

<style scoped>
.prose-content { font-size: 15px; line-height: 1.8; color: var(--foreground); }
.prose-content :deep(h2) { font-size: 20px; font-weight: 700; color: var(--foreground); margin: 24px 0 10px; }
.prose-content :deep(h3) { font-size: 16px; font-weight: 700; color: var(--foreground); margin: 20px 0 8px; }
.prose-content :deep(p)  { margin-bottom: 16px; }
.prose-content :deep(ul), .prose-content :deep(ol) { margin: 12px 0 16px 24px; }
.prose-content :deep(li) { margin-bottom: 6px; }
.prose-content :deep(blockquote) { border-left: 3px solid #6A42C2; padding: 10px 16px; background: #fff7ed; border-radius: 0 8px 8px 0; color: #92400e; font-style: italic; margin: 16px 0; }
</style>
