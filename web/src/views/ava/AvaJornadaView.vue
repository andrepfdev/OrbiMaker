<script setup lang="ts">
import { ref, computed, watch, onMounted, onBeforeUnmount, shallowRef } from 'vue'
import { useRoute, useRouter, RouterLink } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import { useJornadasStore, type Missao } from '@/stores/jornadas'
import { useBnccStore } from '@/stores/bncc'
import { useCertificadosStore } from '@/stores/certificados'

const route = useRoute()
const router = useRouter()
const toast  = useToast()
const store  = useJornadasStore()
const bncc   = useBnccStore()
const certStore = useCertificadosStore()

const token = localStorage.getItem('token')
const logado = computed(() => !!token)
const role = (localStorage.getItem('role') as 'professor' | 'formador') || 'professor'
const isFormador = computed(() => role === 'formador')

const baixandoCertificado = ref(false)

async function baixarCertificadoJornada() {
  if (!jornada.value) return
  baixandoCertificado.value = true
  try {
    const cert = await certStore.emitirCertificadoJornada(jornada.value.hash)
    await certStore.downloadCertificado(cert.codigo_certificado, jornada.value.titulo)
  } catch (e: unknown) {
    const msg = e instanceof Error ? e.message : 'Não foi possível gerar o certificado.'
    toast.add({ severity: 'error', summary: 'Certificado', detail: msg, life: 4000 })
  } finally {
    baixandoCertificado.value = false
  }
}

const jornada = computed(() =>
  store.getJornadaBySlug(route.params.hash as string) ?? store.jornadas.find(t => t.hash === route.params.hash)
)
const progresso = computed(() => jornada.value ? store.getProgresso(jornada.value.hash) : 0)
const totalAulas = computed(() => jornada.value ? store.getTotalAulas(jornada.value) : 0)

const modoEdicao = ref(false)
const tituloEdit = ref('')
const descricaoEdit = ref('')
const inscrevendo = ref(false)


const capaArquivoSelecionado = shallowRef<File | null>(null)
const capaPreviewLocal = ref<string | null>(null)
const capaFileInputRef = ref<HTMLInputElement | null>(null)
const enviandoCapa = ref(false)

async function comecarJornada() {
  if (!jornada.value) return
  inscrevendo.value = true
  await store.ingressarJornada(jornada.value.hash)
  inscrevendo.value = false
  router.push(`/ava/jornadas/${jornada.value.hash}/missoes`)
}

onMounted(async () => {
  await store.carregarJornada(route.params.hash as string)
  if (!jornada.value) {
    router.push('/ava/jornadas')
    return
  }
  tituloEdit.value = jornada.value.titulo
  descricaoEdit.value = jornada.value.descricao
  // 1ª missão aberta por padrão; as demais fechadas.
  const primeira = jornada.value.missoes[0]?.hash
  if (primeira) missoesAbertas.value = new Set([primeira])
  bncc.carregar()
})

function aoSelecionarCapa(e: Event) {
  const file = (e.target as HTMLInputElement).files?.[0]
  if (!file || !file.type.startsWith('image/')) return
  capaArquivoSelecionado.value = file
  const reader = new FileReader()
  reader.onload = (ev) => { capaPreviewLocal.value = ev.target?.result as string }
  reader.readAsDataURL(file)
}

function aoSoltarCapa(e: DragEvent) {
  const file = e.dataTransfer?.files?.[0]
  if (file) aoSelecionarCapa({ target: { files: [file] } } as any)
}

function removerCapaSelecionada() {
  capaArquivoSelecionado.value = null
  capaPreviewLocal.value = null
  if (capaFileInputRef.value) capaFileInputRef.value.value = ''
}

async function removerCapaExistente() {
  if (!jornada.value) return
  enviandoCapa.value = true
  try {
    await store.removerCapa(jornada.value.hash)
  } finally {
    enviandoCapa.value = false
  }
}

async function salvarInfoGeral() {
  if (!jornada.value) return
  enviandoCapa.value = true
  try {
    await store.atualizarJornada(jornada.value.hash, {
      titulo: tituloEdit.value,
      descricao: descricaoEdit.value,
    })
    if (capaArquivoSelecionado.value) {
      await store.uploadCapa(jornada.value.hash, capaArquivoSelecionado.value)
      capaArquivoSelecionado.value = null
      capaPreviewLocal.value = null
    }
    modoEdicao.value = false
  } finally {
    enviandoCapa.value = false
  }
}

const nivelLabel: Record<string, string> = {
  iniciante: 'Iniciante',
  intermediario: 'Intermediário',
  avancado: 'Avançado',
}
const nivelBadge: Record<string, string> = {
  iniciante: 'bg-emerald-500/30 text-emerald-50 border border-emerald-300/40 backdrop-blur-sm',
  intermediario: 'bg-amber-500/30 text-amber-50 border border-amber-300/40 backdrop-blur-sm',
  avancado: 'bg-rose-500/30 text-rose-50 border border-rose-300/40 backdrop-blur-sm',
}

const heroBgMap: Record<string, string> = {
  green:  'from-emerald-950 to-emerald-800',
  blue:   'from-blue-950 to-blue-700',
  teal:   'from-teal-950 to-teal-700',
  amber:  'from-amber-950 to-amber-800',
  red:    'from-red-950 to-red-800',
  purple: 'from-purple-950 to-purple-800',
}
const typeIconMap: Record<string, string> = {
  video:   'bg-blue-50 text-blue-500',
  texto:   'bg-emerald-50 text-emerald-600',
  arquivo: 'bg-amber-50 text-amber-600',
}
const typeLabel: Record<string, string> = { video: 'Vídeo', texto: 'Leitura', arquivo: 'Arquivos' }
const typeIcon: Record<string, string> = { video: 'pi pi-play', texto: 'pi pi-file-check', arquivo: 'pi pi-paperclip' }

// ── Conteúdo da jornada: missões colapsáveis ──────────────────────────────
const missoesAbertas = ref<Set<string>>(new Set())
function toggleMissao(hash: string) {
  const s = new Set(missoesAbertas.value)
  s.has(hash) ? s.delete(hash) : s.add(hash)
  missoesAbertas.value = s
}
const todasAbertas = computed(() =>
  !!jornada.value?.missoes.length && jornada.value.missoes.every(m => missoesAbertas.value.has(m.hash)),
)
function alternarTudo() {
  missoesAbertas.value = todasAbertas.value
    ? new Set()
    : new Set((jornada.value?.missoes ?? []).map(m => m.hash))
}

const quizCount = computed(() => (jornada.value?.missoes ?? []).filter(m => m.avaliacao).length)
const bnccCodigos = computed(
  () => [...new Set((jornada.value?.missoes ?? []).flatMap(m => m.bnccCodigos ?? []))],
)
const bnccTotal = computed(() => bnccCodigos.value.length)
const mostrarBncc = ref(false)

function habilidadesDaMissao(m: Missao) {
  return (m.bnccCodigos ?? []).map(codigo => ({ codigo, info: bncc.getHabilidade(codigo) }))
}

/** Soma as durações das aulas ("8 min", "1h20") em um total legível por missão. */
function tempoDaMissao(m: Missao): string {
  let min = 0
  for (const a of m.aulas) {
    const t = a.duracao ?? ''
    const h = /(\d+)\s*h/i.exec(t)
    const mm = /(\d+)\s*min/i.exec(t)
    if (h) min += parseInt(h[1]!, 10) * 60
    if (mm) min += parseInt(mm[1]!, 10)
    if (!h && !mm) { const n = parseInt(t, 10); if (!Number.isNaN(n)) min += n }
  }
  if (!min) return ''
  if (min < 60) return `≈ ${min} min`
  const hrs = Math.floor(min / 60)
  const rest = min % 60
  return rest ? `≈ ${hrs} h ${String(rest).padStart(2, '0')}` : `≈ ${hrs} h`
}

// ── CTA: um rótulo por estado, usado no card, no rodapé e na barra fixa ───
const ctaLabel = computed(() => {
  if (isFormador.value) return 'Gerenciar missões'
  if (progresso.value > 0) return 'Continuar jornada'
  return 'Começar jornada'
})
const ctaIcon = computed(() => (isFormador.value ? 'pi pi-pencil' : progresso.value > 0 ? 'pi pi-play' : 'pi pi-play-circle'))
const missoesLink = computed(() => `/ava/jornadas/${jornada.value?.hash}/missoes`)

// ── Barra de ação fixa quando o card do herói sai da viewport ─────────────
const heroCardRef = ref<HTMLElement | null>(null)
const ctaFixaVisivel = ref(false)
let heroObserver: IntersectionObserver | null = null
onMounted(() => {
  if (!('IntersectionObserver' in window)) return
  heroObserver = new IntersectionObserver(
    ([entry]) => { ctaFixaVisivel.value = !entry!.isIntersecting },
    { rootMargin: '-72px 0px 0px 0px' },
  )
})
watch(heroCardRef, (el, prev) => {
  if (prev) heroObserver?.unobserve(prev)
  if (el) heroObserver?.observe(el)
})
onBeforeUnmount(() => heroObserver?.disconnect())
</script>

<template>
  <!-- Loading -->
  <div v-if="store.carregando" class="min-h-[calc(100vh-58px)] flex items-center justify-center bg-[#F8F9F9]">
    <i class="pi pi-spin pi-spinner text-3xl text-[#9199A1]" />
  </div>

  <!-- Erro -->
  <div v-else-if="store.erro" class="min-h-[calc(100vh-58px)] flex flex-col items-center justify-center gap-3 bg-[#F8F9F9]">
    <i class="pi pi-exclamation-circle text-3xl text-red-400" />
    <p class="text-[14px] text-[#6A737C]">{{ store.erro }}</p>
    <button class="text-[13px] text-[#6A42C2] underline cursor-pointer bg-transparent border-none" @click="store.carregarJornada(route.params.hash as string)">Tentar novamente</button>
  </div>

  <div v-else-if="jornada" class="min-h-[calc(100vh-58px)] bg-[#F8F9F9]">

    <!-- Hero com gradiente por área -->
    <div
      class="bg-gradient-to-br py-6 md:py-8 border-b border-white/10 relative overflow-hidden"
      :class="heroBgMap[jornada.areaColor] || 'from-[#1b1b4b] to-[#3a2a6b]'"
    >
      <!-- Capa como imagem real (alt + lazy) atrás dos overlays -->
      <img
        v-if="jornada.capa"
        :src="jornada.capa"
        :alt="`Capa da jornada ${jornada.titulo}`"
        loading="lazy"
        decoding="async"
        class="absolute inset-0 w-full h-full object-cover"
      />
      <!-- Overlay com gradiente direcional: mais escuro à esquerda (texto) → transparente à direita -->
      <div v-if="jornada.capa" class="absolute inset-0 bg-gradient-to-r from-black/85 via-black/70 to-black/30" />
      <!-- Segunda camada: reforça a legibilidade na base onde fica o botão -->
      <div v-if="jornada.capa" class="absolute inset-0 bg-gradient-to-t from-black/40 to-transparent" />
      <div class="max-w-[1100px] mx-auto px-4 md:px-7 relative z-10">

        <!-- Breadcrumb -->
        <nav class="flex items-center gap-1.5 mb-6 overflow-x-auto">
          <RouterLink to="/ava" class="text-[12px] text-white/60 no-underline hover:text-white/90 transition-colors whitespace-nowrap">AVA</RouterLink>
          <i class="pi pi-chevron-right text-[9px] text-white/30 shrink-0" aria-hidden="true" />
          <RouterLink to="/ava/jornadas" class="text-[12px] text-white/60 no-underline hover:text-white/90 transition-colors whitespace-nowrap">Jornadas</RouterLink>
          <i class="pi pi-chevron-right text-[9px] text-white/30 shrink-0" aria-hidden="true" />
          <span class="text-[12px] text-white/75 font-medium whitespace-nowrap">{{ jornada.titulo }}</span>
        </nav>

        <!-- Grid: info + card -->
        <div class="grid grid-cols-1 md:grid-cols-[1fr_300px] gap-8 md:gap-10 items-stretch">

          <!-- Esquerda -->
          <div class="flex flex-col bg-white/8 border border-white/12 rounded-[14px] p-6 backdrop-blur-sm">
            <template v-if="!modoEdicao">
              <div class="flex gap-2 flex-wrap my-3">
                <span v-if="jornada.nivel" class="text-[10px] font-bold uppercase tracking-wide px-2.5 py-0.5 rounded-full" :class="nivelBadge[jornada.nivel] || 'bg-white/15 text-white border border-white/25'">
                  {{ nivelLabel[jornada.nivel] || jornada.nivel }}
                </span>
                <span class="text-[11px] text-white/50 border border-white/15 px-2.5 py-0.5 rounded-full">{{ jornada.etapa }}</span>
                <span v-if="isFormador" class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full"
                  :class="jornada.publicada ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-white/8 text-white/50 border border-white/12'">
                  {{ jornada.publicada ? '● Publicada' : '○ Rascunho' }}
                </span>
              </div>
              <h1 class="text-[22px] sm:text-[26px] font-extrabold text-white leading-tight mb-3 text-balance">{{ jornada.titulo }}</h1>
              <p class="text-[14px] text-white/75 leading-relaxed max-w-xl mb-5 text-pretty">{{ jornada.descricao }}</p>
              <button v-if="isFormador"
                class="inline-flex items-center gap-1.5 text-[12px] font-semibold text-white/65 bg-white/10 border border-white/15 rounded-lg px-3.5 py-2 cursor-pointer hover:bg-white/18 hover:text-white transition-all"
                @click="modoEdicao = true; tituloEdit = jornada.titulo; descricaoEdit = jornada.descricao"
              >
                <i class="pi pi-pencil" /> Editar informações
              </button>
            </template>

            <!-- Formulário de edição rápida -->
            <template v-else>
              <div class="flex flex-col gap-2.5 max-w-xl">
                <!-- Upload de capa -->
                <div class="mb-1">
                  <label class="block text-[12px] font-semibold text-white/60 mb-2">Imagem de capa</label>
                  <!-- Preview local (arquivo ainda não salvo) -->
                  <div v-if="capaPreviewLocal" class="relative w-full h-28 rounded-lg overflow-hidden border border-white/15">
                    <img :src="capaPreviewLocal" class="w-full h-full object-cover" />
                    <div class="absolute inset-0 bg-black/40 flex items-center justify-center gap-2">
                      <button type="button" @click="capaFileInputRef?.click()" class="text-[12px] text-white bg-white/20 hover:bg-white/30 px-3 py-1.5 rounded-md border-none cursor-pointer transition-colors">Trocar</button>
                      <button type="button" @click="removerCapaSelecionada" class="text-[12px] text-white bg-red-500/60 hover:bg-red-500/80 px-3 py-1.5 rounded-md border-none cursor-pointer transition-colors">Remover</button>
                    </div>
                  </div>
                  <!-- Capa salva atual -->
                  <div v-else-if="jornada.capa" class="relative w-full h-28 rounded-lg overflow-hidden border border-white/15">
                    <img :src="jornada.capa" class="w-full h-full object-cover" />
                    <div class="absolute inset-0 bg-black/40 flex items-center justify-center gap-2">
                      <button type="button" @click="capaFileInputRef?.click()" class="text-[12px] text-white bg-white/20 hover:bg-white/30 px-3 py-1.5 rounded-md border-none cursor-pointer transition-colors">Trocar</button>
                      <button type="button" @click="removerCapaExistente" :disabled="enviandoCapa" class="text-[12px] text-white bg-red-500/60 hover:bg-red-500/80 px-3 py-1.5 rounded-md border-none cursor-pointer transition-colors disabled:opacity-50">Remover</button>
                    </div>
                  </div>
                  <!-- Zona de upload vazia -->
                  <div
                    v-else
                    class="border-2 border-dashed border-white/20 rounded-lg p-5 text-center cursor-pointer hover:border-white/40 transition-colors"
                    @click="capaFileInputRef?.click()"
                    @dragover.prevent
                    @drop.prevent="aoSoltarCapa"
                  >
                    <i class="pi pi-image text-white/40 text-[22px]" />
                    <p class="text-[12px] text-white/50 mt-1.5 mb-0">Clique ou arraste uma imagem</p>
                  </div>
                  <input ref="capaFileInputRef" type="file" accept="image/*" style="display:none" @change="aoSelecionarCapa" />
                </div>

                <label class="text-[12px] font-semibold text-white/60">Título</label>
                <input v-model="tituloEdit" class="w-full px-3 py-2.5 bg-white/8 border border-white/15 rounded-lg text-white text-[14px] outline-none focus:border-[#6A42C2]/60 transition-colors" />
                <label class="text-[12px] font-semibold text-white/60">Descrição</label>
                <textarea v-model="descricaoEdit" rows="3" class="w-full px-3 py-2.5 bg-white/8 border border-white/15 rounded-lg text-white text-[14px] outline-none resize-y focus:border-[#6A42C2]/60 transition-colors font-[inherit]" />
                <div class="flex gap-2.5 mt-1">
                  <button
                    class="inline-flex items-center gap-1.5 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[13px] font-semibold px-4 py-2 rounded-lg border-none cursor-pointer transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                    :disabled="enviandoCapa"
                    @click="salvarInfoGeral"
                  >
                    <i :class="enviandoCapa ? 'pi pi-spin pi-spinner' : 'pi pi-check'" />
                    {{ enviandoCapa ? 'Salvando...' : 'Salvar' }}
                  </button>
                  <button class="text-[13px] px-4 py-2 rounded-lg border border-white/15 bg-white/7 text-white/60 cursor-pointer hover:bg-white/12 transition-all" :disabled="enviandoCapa" @click="modoEdicao = false">Cancelar</button>
                </div>
              </div>
            </template>
          </div>

          <!-- Info card -->
          <div ref="heroCardRef" class="bg-white/8 border border-white/12 rounded-[14px] p-5 backdrop-blur-sm flex flex-col gap-3">
            <div class="flex items-center gap-2.5 text-[13px] text-white/75"><i class="pi pi-box text-white/60 w-4 text-center" /> {{ jornada.missoes.length }} missões</div>
            <div class="flex items-center gap-2.5 text-[13px] text-white/75"><i class="pi pi-book text-white/60 w-4 text-center" /> {{ totalAulas }} aulas<template v-if="quizCount"> · {{ quizCount }} {{ quizCount === 1 ? 'avaliação' : 'avaliações' }}</template></div>
            <div class="flex items-center gap-2.5 text-[13px] text-white/75"><i class="pi pi-clock text-white/60 w-4 text-center" /> {{ jornada.duracao }}</div>

            <!-- Habilidades BNCC — clicável, abre a lista dos códigos -->
            <div v-if="bnccTotal">
              <button
                class="flex items-center gap-2.5 w-full text-left text-[13px] text-white/75 bg-transparent border-none cursor-pointer p-0 hover:text-white transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/50 rounded"
                :aria-expanded="mostrarBncc"
                @click="mostrarBncc = !mostrarBncc"
              >
                <i class="pi pi-verified text-white/60 w-4 text-center" />
                {{ bnccTotal }} {{ bnccTotal === 1 ? 'habilidade BNCC' : 'habilidades BNCC' }}
                <i class="pi pi-chevron-down text-[10px] text-white/50 transition-transform" :class="{ 'rotate-180': mostrarBncc }" />
              </button>
              <div v-if="mostrarBncc" class="mt-2 ml-[26px] flex flex-wrap gap-1.5">
                <span
                  v-for="c in bnccCodigos"
                  :key="c"
                  class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-white/12 text-white/85 border border-white/15"
                  :title="bncc.getHabilidade(c) ? `${bncc.getHabilidade(c)!.eixo} — ${bncc.getHabilidade(c)!.texto}` : 'BNCC Computação'"
                >
                  {{ c }}
                </span>
              </div>
            </div>

            <div class="flex items-center gap-2.5 text-[13px] text-white/75"><i class="pi pi-user text-white/60 w-4 text-center" /> {{ jornada.formador }}</div>

            <!-- Progresso — só depois de começar -->
            <template v-if="logado && !isFormador && progresso > 0">
              <div class="h-px bg-white/10" />
              <div class="flex justify-between text-[12px] text-white/60">
                <span>Progresso</span>
                <span class="font-bold text-[#6A42C2]">{{ progresso }}%</span>
              </div>
              <div class="h-1.5 bg-white/10 rounded-full overflow-hidden">
                <div class="h-full bg-[#6A42C2] rounded-full transition-all duration-500" :style="{ width: `${progresso}%` }" />
              </div>
            </template>

            <div class="h-px bg-white/10" />

            <!-- Logado: botão de ação normal -->
            <template v-if="logado">
              <!-- Certificado disponível quando 100% concluído (apenas professores) -->
              <button
                v-if="!isFormador && progresso === 100"
                @click="baixarCertificadoJornada"
                :disabled="baixandoCertificado"
                class="flex items-center justify-center gap-2 bg-emerald-500 hover:bg-emerald-600 disabled:opacity-70 text-white text-[13px] font-bold px-4 py-3 rounded-[9px] transition-colors w-full cursor-pointer border-none"
              >
                <i :class="baixandoCertificado ? 'pi pi-spin pi-spinner' : 'pi pi-file-pdf'" />
                {{ baixandoCertificado ? 'Gerando...' : 'Baixar certificado' }}
              </button>

              <!-- Formador ou professor com progresso: navega direto -->
              <RouterLink
                v-if="isFormador || progresso > 0"
                :to="missoesLink"
                class="flex items-center justify-center gap-2 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[13px] font-bold px-4 py-3 rounded-[9px] no-underline transition-colors text-center focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/60"
              >
                <i :class="ctaIcon" />
                {{ ctaLabel }}
              </RouterLink>
              <!-- Professor sem progresso: inscreve explicitamente antes de navegar -->
              <button
                v-else
                @click="comecarJornada"
                :disabled="inscrevendo"
                class="flex items-center justify-center gap-2 bg-[#6A42C2] hover:bg-[#5A34AD] disabled:opacity-70 text-white text-[13px] font-bold px-4 py-3 rounded-[9px] transition-colors w-full cursor-pointer border-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/60"
              >
                <i :class="inscrevendo ? 'pi pi-spin pi-spinner' : ctaIcon" />
                {{ inscrevendo ? 'Entrando...' : ctaLabel }}
              </button>
              <RouterLink
                v-if="isFormador"
                :to="`/ava/jornadas/${jornada.hash}/relatorios`"
                class="flex items-center justify-center gap-2 bg-white/10 border border-white/15 hover:bg-white/18 text-white text-[13px] font-bold px-4 py-3 rounded-[9px] no-underline transition-colors text-center"
              >
                <i class="pi pi-chart-bar" /> Ver relatórios
              </RouterLink>
            </template>

            <!-- Anônimo em jornada restrita: CTA de login -->
            <template v-else-if="jornada.restrita">
              <div class="flex flex-col gap-2 text-center">
                <p class="text-[12px] text-white/50 m-0 leading-relaxed">
                  Faça login para salvar seu progresso e obter certificado.
                </p>
                <RouterLink
                  :to="{ path: '/login', query: { redirect: `/ava/jornadas/${jornada.hash}` } }"
                  class="flex items-center justify-center gap-2 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[13px] font-bold px-4 py-3 rounded-[9px] no-underline transition-colors"
                >
                  <i class="pi pi-sign-in" /> Entrar para cursar
                </RouterLink>
                <RouterLink
                  to="/register"
                  class="flex items-center justify-center gap-2 bg-white/10 border border-white/15 hover:bg-white/18 text-white text-[13px] font-semibold px-4 py-2.5 rounded-[9px] no-underline transition-colors"
                >
                  Criar conta gratuita
                </RouterLink>
              </div>
            </template>

            <!-- Anônimo em jornada pública: acesso livre sem progresso -->
            <template v-else>
              <RouterLink
                :to="missoesLink"
                class="flex items-center justify-center gap-2 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[13px] font-bold px-4 py-3 rounded-[9px] no-underline transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/60"
              >
                <i class="pi pi-play-circle" /> Começar jornada
              </RouterLink>
              <p class="text-[11px] text-white/45 text-center m-0 leading-relaxed">
                Sem login — progresso não será salvo.
              </p>
            </template>
          </div>
        </div>
      </div>
    </div>

    <!-- Conteúdo da jornada -->
    <div class="max-w-[860px] mx-auto px-4 md:px-7 py-6 md:py-10 pb-16">
      <div class="flex items-center justify-between gap-3 mb-5">
        <h2 class="flex items-center gap-2 text-[18px] font-bold text-[var(--foreground)] m-0">
          <i class="pi pi-map text-[#6A42C2] text-[16px]" />
          Conteúdo da jornada
        </h2>
        <div class="flex items-center gap-3 text-[12px] text-[var(--muted-foreground)]">
          <span class="hidden sm:inline">{{ jornada.missoes.length }} missões · {{ totalAulas }} aulas</span>
          <button
            class="font-semibold text-[#6A42C2] hover:text-[#5A34AD] bg-transparent border-none cursor-pointer px-1 py-0.5 rounded focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#6A42C2]/40"
            @click="alternarTudo"
          >
            {{ todasAbertas ? 'Recolher tudo' : 'Expandir tudo' }}
          </button>
        </div>
      </div>

      <div class="flex flex-col gap-2.5">
        <div
          v-for="(missao, mIdx) in jornada.missoes"
          :key="missao.hash"
          class="bg-white border border-[#E3E6E8] rounded-xl overflow-hidden transition-all shadow-sm hover:shadow-md"
        >
          <!-- Cabeçalho clicável -->
          <button
            class="w-full flex items-start gap-3.5 px-4 sm:px-5 py-4 text-left bg-transparent border-none cursor-pointer transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#6A42C2]/30"
            :class="missoesAbertas.has(missao.hash) ? 'bg-[#6A42C2]/[0.04]' : 'hover:bg-[#F8F9F9]'"
            :aria-expanded="missoesAbertas.has(missao.hash)"
            :aria-controls="`missao-corpo-${missao.hash}`"
            @click="toggleMissao(missao.hash)"
          >
            <!-- Chip-nó ecoando os nós do mapa -->
            <span
              class="mt-0.5 w-7 h-7 rounded-full border-2 flex items-center justify-center text-[11px] font-bold shrink-0 transition-colors"
              :class="missao.concluido
                ? 'border-emerald-500 text-emerald-600 bg-emerald-50'
                : missoesAbertas.has(missao.hash)
                  ? 'border-[#6A42C2] text-[#6A42C2] bg-[#6A42C2]/10'
                  : 'border-[#D8DCE5] text-[#9199A1] bg-white'"
            >
              <i v-if="missao.concluido" class="pi pi-check text-[11px]" />
              <span v-else>{{ mIdx + 1 }}</span>
            </span>

            <div class="flex-1 min-w-0">
              <p class="text-[14px] font-bold text-[var(--foreground)] m-0">{{ missao.titulo }}</p>
              <p
                v-if="missao.objetivo || missao.descricao"
                class="text-[12.5px] text-[var(--muted-foreground)] mt-1 m-0 leading-relaxed line-clamp-2"
              >
                {{ missao.objetivo || missao.descricao }}
              </p>
              <div class="flex items-center gap-x-3 gap-y-1 flex-wrap mt-2 text-[11px] text-[var(--muted-foreground)]">
                <span>{{ missao.aulas.length }} aulas<template v-if="missao.avaliacao"> · 1 quiz</template></span>
                <span v-if="tempoDaMissao(missao)">{{ tempoDaMissao(missao) }}</span>
                <span
                  v-if="missao.xp"
                  class="inline-flex items-center gap-1 font-extrabold text-[#8a6d00] bg-[#fff6d6] border border-[#ffe08a] px-1.5 py-0.5 rounded-full"
                >
                  <i class="pi pi-bolt text-[#b26b00] text-[9px]" /> +{{ missao.xp }} XP
                </span>
              </div>
            </div>

            <i
              class="pi pi-chevron-down text-[12px] text-[var(--muted-foreground)] shrink-0 mt-1 transition-transform duration-200"
              :class="{ 'rotate-180': missoesAbertas.has(missao.hash) }"
            />
          </button>

          <!-- Corpo colapsável -->
          <Transition
            enter-active-class="transition-all duration-200 ease-out overflow-hidden"
            enter-from-class="opacity-0 max-h-0"
            enter-to-class="opacity-100 max-h-[1400px]"
            leave-active-class="transition-all duration-150 ease-in overflow-hidden"
            leave-from-class="opacity-100 max-h-[1400px]"
            leave-to-class="opacity-0 max-h-0"
          >
            <div v-show="missoesAbertas.has(missao.hash)" :id="`missao-corpo-${missao.hash}`" class="border-t border-gray-100">
              <!-- Habilidades BNCC -->
              <div v-if="habilidadesDaMissao(missao).length" class="px-4 sm:px-5 pt-3.5 flex flex-wrap gap-1.5">
                <span
                  v-for="h in habilidadesDaMissao(missao)"
                  :key="h.codigo"
                  class="text-[11px] font-bold px-2 py-1 rounded-md bg-violet-50 text-[#6A42C2] border border-violet-200"
                  :title="h.info ? `${h.info.eixo} — ${h.info.texto}` : 'BNCC Computação'"
                >
                  {{ h.codigo }}
                </span>
              </div>

              <!-- Aulas -->
              <div class="py-1.5">
                <div
                  v-for="aula in missao.aulas"
                  :key="aula.hash"
                  class="flex items-center gap-3 px-4 sm:px-5 py-2 hover:bg-[#F8F9F9] transition-colors"
                >
                  <div class="w-6 h-6 rounded-md flex items-center justify-center text-[10px] shrink-0" :class="typeIconMap[aula.tipo]">
                    <i :class="typeIcon[aula.tipo]" />
                  </div>
                  <p class="flex-1 min-w-0 text-[13px] text-[#3C3F41] font-medium m-0 truncate">{{ aula.titulo }}</p>
                  <span class="text-[11px] text-[var(--muted-foreground)] shrink-0">{{ typeLabel[aula.tipo] }}</span>
                  <i v-if="aula.concluida" class="pi pi-check-circle text-emerald-500 text-[14px] shrink-0" />
                </div>
              </div>

              <!-- Avaliação da missão -->
              <div v-if="missao.avaliacao" class="border-t border-gray-100 px-4 sm:px-5 py-3">
                <div class="flex items-center gap-2 text-[12px] text-[var(--muted-foreground)]">
                  <i class="pi pi-list-check text-[#6A42C2]" />
                  <span>Avaliação: <strong class="text-[var(--foreground)]">{{ missao.avaliacao.titulo }}</strong></span>
                  <span>· {{ missao.avaliacao.total_questoes }} questões</span>
                </div>
              </div>
            </div>
          </Transition>
        </div>
      </div>

      <!-- CTA final -->
      <div class="text-center mt-9">
        <template v-if="logado">
          <RouterLink
            v-if="isFormador || progresso > 0"
            :to="missoesLink"
            class="inline-flex items-center gap-2.5 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[15px] font-bold px-8 py-3.5 rounded-[10px] no-underline transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#6A42C2]/40"
          >
            <i :class="ctaIcon" /> {{ ctaLabel }}
          </RouterLink>
          <button
            v-else
            @click="comecarJornada"
            :disabled="inscrevendo"
            class="inline-flex items-center gap-2.5 bg-[#6A42C2] hover:bg-[#5A34AD] disabled:opacity-70 text-white text-[15px] font-bold px-8 py-3.5 rounded-[10px] transition-colors cursor-pointer border-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#6A42C2]/40"
          >
            <i :class="inscrevendo ? 'pi pi-spin pi-spinner' : ctaIcon" />
            {{ inscrevendo ? 'Entrando...' : ctaLabel }}
          </button>
        </template>
        <RouterLink
          v-else-if="jornada.restrita"
          :to="{ path: '/login', query: { redirect: `/ava/jornadas/${jornada.hash}` } }"
          class="inline-flex items-center gap-2.5 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[15px] font-bold px-8 py-3.5 rounded-[10px] no-underline transition-colors"
        >
          <i class="pi pi-sign-in" /> Entrar para começar
        </RouterLink>
        <RouterLink
          v-else
          :to="missoesLink"
          class="inline-flex items-center gap-2.5 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[15px] font-bold px-8 py-3.5 rounded-[10px] no-underline transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#6A42C2]/40"
        >
          <i class="pi pi-play-circle" /> Começar jornada
        </RouterLink>
      </div>
    </div>

    <!-- Barra de ação fixa: aparece quando o card do herói sai da viewport -->
    <Transition
      enter-active-class="motion-safe:transition-transform motion-safe:duration-200 motion-safe:ease-out"
      enter-from-class="translate-y-full"
      leave-active-class="motion-safe:transition-transform motion-safe:duration-150 motion-safe:ease-in"
      leave-to-class="translate-y-full"
    >
      <div
        v-if="ctaFixaVisivel"
        class="fixed bottom-0 inset-x-0 z-40 border-t border-[#E3E6E8] bg-white/95 backdrop-blur-sm shadow-[0_-4px_16px_-6px_rgba(27,27,75,0.18)]"
      >
        <div class="max-w-[860px] mx-auto px-4 md:px-7 py-2.5 flex items-center gap-3">
          <p class="flex-1 min-w-0 text-[13px] font-semibold text-[var(--foreground)] truncate m-0">{{ jornada.titulo }}</p>
          <RouterLink
            v-if="logado && (isFormador || progresso > 0)"
            :to="missoesLink"
            class="shrink-0 inline-flex items-center gap-2 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[13px] font-bold px-5 py-2.5 rounded-[9px] no-underline transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#6A42C2]/40"
          >
            <i :class="ctaIcon" /> {{ ctaLabel }}
          </RouterLink>
          <button
            v-else-if="logado"
            @click="comecarJornada"
            :disabled="inscrevendo"
            class="shrink-0 inline-flex items-center gap-2 bg-[#6A42C2] hover:bg-[#5A34AD] disabled:opacity-70 text-white text-[13px] font-bold px-5 py-2.5 rounded-[9px] border-none cursor-pointer transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#6A42C2]/40"
          >
            <i :class="inscrevendo ? 'pi pi-spin pi-spinner' : ctaIcon" /> {{ inscrevendo ? 'Entrando...' : ctaLabel }}
          </button>
          <RouterLink
            v-else
            :to="jornada.restrita ? { path: '/login', query: { redirect: `/ava/jornadas/${jornada.hash}` } } : missoesLink"
            class="shrink-0 inline-flex items-center gap-2 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[13px] font-bold px-5 py-2.5 rounded-[9px] no-underline transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#6A42C2]/40"
          >
            <i :class="jornada.restrita ? 'pi pi-sign-in' : 'pi pi-play-circle'" />
            {{ jornada.restrita ? 'Entrar para começar' : 'Começar jornada' }}
          </RouterLink>
        </div>
      </div>
    </Transition>
  </div>
</template>
