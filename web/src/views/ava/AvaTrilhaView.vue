<script setup lang="ts">
import { ref, computed, onMounted, shallowRef } from 'vue'
import { useRoute, useRouter, RouterLink } from 'vue-router'
import { useToast } from 'primevue/usetoast'
import { useTrilhasStore } from '@/stores/trilhas'
import { useCertificadosStore } from '@/stores/certificados'

const route = useRoute()
const router = useRouter()
const toast  = useToast()
const store  = useTrilhasStore()
const certStore = useCertificadosStore()

const token = localStorage.getItem('token')
const logado = computed(() => !!token)
const role = (localStorage.getItem('role') as 'professor' | 'formador') || 'professor'
const isFormador = computed(() => role === 'formador')

const baixandoCertificado = ref(false)

async function baixarCertificadoTrilha() {
  if (!trilha.value) return
  baixandoCertificado.value = true
  try {
    const cert = await certStore.emitirCertificadoTrilha(trilha.value.hash)
    await certStore.downloadCertificado(cert.codigo_certificado, trilha.value.titulo)
  } catch (e: unknown) {
    const msg = e instanceof Error ? e.message : 'Não foi possível gerar o certificado.'
    toast.add({ severity: 'error', summary: 'Certificado', detail: msg, life: 4000 })
  } finally {
    baixandoCertificado.value = false
  }
}

const trilha = computed(() =>
  store.getTrilhaBySlug(route.params.hash as string) ?? store.trilhas.find(t => t.hash === route.params.hash)
)
const progresso = computed(() => trilha.value ? store.getProgresso(trilha.value.hash) : 0)
const totalAulas = computed(() => trilha.value ? store.getTotalAulas(trilha.value) : 0)

const modoEdicao = ref(false)
const tituloEdit = ref('')
const descricaoEdit = ref('')
const inscrevendo = ref(false)


const capaArquivoSelecionado = shallowRef<File | null>(null)
const capaPreviewLocal = ref<string | null>(null)
const capaFileInputRef = ref<HTMLInputElement | null>(null)
const enviandoCapa = ref(false)

async function comecarTrilha() {
  if (!trilha.value) return
  inscrevendo.value = true
  await store.ingressarTrilha(trilha.value.hash)
  inscrevendo.value = false
  router.push(`/ava/trilhas/${trilha.value.hash}/modulos`)
}

onMounted(async () => {
  await store.carregarTrilha(route.params.hash as string)
  if (!trilha.value) {
    router.push('/ava/trilhas')
    return
  }
  tituloEdit.value = trilha.value.titulo
  descricaoEdit.value = trilha.value.descricao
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
  if (!trilha.value) return
  enviandoCapa.value = true
  try {
    await store.removerCapa(trilha.value.hash)
  } finally {
    enviandoCapa.value = false
  }
}

async function salvarInfoGeral() {
  if (!trilha.value) return
  enviandoCapa.value = true
  try {
    await store.atualizarTrilha(trilha.value.hash, {
      titulo: tituloEdit.value,
      descricao: descricaoEdit.value,
    })
    if (capaArquivoSelecionado.value) {
      await store.uploadCapa(trilha.value.hash, capaArquivoSelecionado.value)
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
  iniciante: 'bg-emerald-500/20 text-emerald-200 border border-emerald-400/30',
  intermediario: 'bg-amber-500/20 text-amber-200 border border-amber-400/30',
  avancado: 'bg-rose-500/20 text-rose-200 border border-rose-400/30',
}

const heroBgMap: Record<string, string> = {
  green:  'from-emerald-950 to-emerald-800',
  blue:   'from-blue-950 to-blue-700',
  teal:   'from-teal-950 to-teal-700',
  amber:  'from-amber-950 to-amber-800',
  red:    'from-red-950 to-red-800',
  purple: 'from-purple-950 to-purple-800',
}
const badgeMap: Record<string, string> = {
  green:  'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30',
  blue:   'bg-blue-500/20 text-blue-300 border border-blue-500/30',
  teal:   'bg-teal-500/20 text-teal-300 border border-teal-500/30',
  amber:  'bg-amber-500/20 text-amber-300 border border-amber-500/30',
  red:    'bg-red-500/20 text-red-300 border border-red-500/30',
  purple: 'bg-purple-500/20 text-purple-300 border border-purple-500/30',
}
const typeIconMap: Record<string, string> = {
  video:   'bg-blue-50 text-blue-500',
  texto:   'bg-emerald-50 text-emerald-600',
  arquivo: 'bg-amber-50 text-amber-600',
}
const typeLabel: Record<string, string> = { video: 'Vídeo', texto: 'Leitura', arquivo: 'Arquivos' }
const typeIcon: Record<string, string> = { video: 'pi pi-play', texto: 'pi pi-file-check', arquivo: 'pi pi-paperclip' }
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
    <button class="text-[13px] text-[#6A42C2] underline cursor-pointer bg-transparent border-none" @click="store.carregarTrilha(route.params.hash as string)">Tentar novamente</button>
  </div>

  <div v-else-if="trilha" class="min-h-[calc(100vh-58px)] bg-[#F8F9F9]">

    <!-- Hero com gradiente por área -->
    <div
      class="bg-gradient-to-br py-6 md:py-8 border-b border-white/8 relative"
      :class="heroBgMap[trilha.areaColor] || 'from-slate-900 to-slate-700'"
      :style="trilha.capa ? `background-image: url('${trilha.capa}'); background-size: cover; background-position: center;` : ''"
    >
      <!-- Overlay com gradiente direcional: mais escuro à esquerda (texto) → transparente à direita -->
      <div v-if="trilha.capa" class="absolute inset-0 bg-gradient-to-r from-black/80 via-black/70 to-black/30" />
      <!-- Segunda camada: reforça a legibilidade na base onde fica o botão -->
      <div v-if="trilha.capa" class="absolute inset-0 bg-gradient-to-t from-black/40 to-transparent" />
      <div class="max-w-[1100px] mx-auto px-4 md:px-7 relative z-10">

        <!-- Breadcrumb -->
        <nav class="flex items-center gap-1.5 mb-6 overflow-x-auto">
          <RouterLink to="/ava" class="text-[12px] text-white/45 no-underline hover:text-white/85 transition-colors whitespace-nowrap">AVA</RouterLink>
          <i class="pi pi-chevron-right text-[9px] text-white/20 shrink-0" />
          <RouterLink to="/ava/trilhas" class="text-[12px] text-white/45 no-underline hover:text-white/85 transition-colors whitespace-nowrap">Trilhas</RouterLink>
          <i class="pi pi-chevron-right text-[9px] text-white/20 shrink-0" />
          <span class="text-[12px] text-white/65 font-medium whitespace-nowrap">{{ trilha.titulo }}</span>
        </nav>

        <!-- Grid: info + card -->
        <div class="grid grid-cols-1 md:grid-cols-[1fr_300px] gap-8 md:gap-10 items-start">

          <!-- Esquerda -->
          <div>
            <template v-if="!modoEdicao">
              <div class="flex gap-2 flex-wrap my-3">
                <span class="text-[10px] font-bold uppercase tracking-wide px-2.5 py-0.5 rounded-full" :class="badgeMap[trilha.areaColor] || 'bg-white/15 text-white border border-white/25'">{{ trilha.area }}</span>
                <span v-if="trilha.nivel" class="text-[10px] font-bold uppercase tracking-wide px-2.5 py-0.5 rounded-full" :class="nivelBadge[trilha.nivel] || 'bg-white/15 text-white border border-white/25'">
                  {{ nivelLabel[trilha.nivel] || trilha.nivel }}
                </span>
                <span class="text-[11px] text-white/50 border border-white/15 px-2.5 py-0.5 rounded-full">{{ trilha.etapa }}</span>
                <span v-if="isFormador" class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full"
                  :class="trilha.publicada ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-white/8 text-white/50 border border-white/12'">
                  {{ trilha.publicada ? '● Publicada' : '○ Rascunho' }}
                </span>
              </div>
              <h1 class="text-[28px] sm:text-[32px] font-extrabold text-white leading-tight mb-3">{{ trilha.titulo }}</h1>
              <p class="text-[14px] text-white/55 leading-relaxed max-w-2xl mb-5">{{ trilha.descricao }}</p>
              <button v-if="isFormador"
                class="inline-flex items-center gap-1.5 text-[12px] font-semibold text-white/65 bg-white/10 border border-white/15 rounded-lg px-3.5 py-2 cursor-pointer hover:bg-white/18 hover:text-white transition-all"
                @click="modoEdicao = true; tituloEdit = trilha.titulo; descricaoEdit = trilha.descricao"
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
                  <div v-else-if="trilha.capa" class="relative w-full h-28 rounded-lg overflow-hidden border border-white/15">
                    <img :src="trilha.capa" class="w-full h-full object-cover" />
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
          <div class="bg-white/8 border border-white/12 rounded-[14px] p-5 backdrop-blur-sm flex flex-col gap-3">
            <div class="flex items-center gap-2.5 text-[13px] text-white/70"><i class="pi pi-box text-white/40 w-4 text-center" /> {{ trilha.modulos.length }} módulos</div>
            <div class="flex items-center gap-2.5 text-[13px] text-white/70"><i class="pi pi-book text-white/40 w-4 text-center" /> {{ totalAulas }} aulas</div>
            <div class="flex items-center gap-2.5 text-[13px] text-white/70"><i class="pi pi-clock text-white/40 w-4 text-center" /> {{ trilha.duracao }}</div>
            <div class="flex items-center gap-2.5 text-[13px] text-white/70"><i class="pi pi-user text-white/40 w-4 text-center" /> {{ trilha.formador }}</div>

            <!-- Progresso (apenas logado + não formador) -->
            <template v-if="logado && !isFormador">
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
                @click="baixarCertificadoTrilha"
                :disabled="baixandoCertificado"
                class="flex items-center justify-center gap-2 bg-emerald-500 hover:bg-emerald-600 disabled:opacity-70 text-white text-[13px] font-bold px-4 py-3 rounded-[9px] transition-colors w-full cursor-pointer border-none"
              >
                <i :class="baixandoCertificado ? 'pi pi-spin pi-spinner' : 'pi pi-file-pdf'" />
                {{ baixandoCertificado ? 'Gerando...' : 'Baixar certificado' }}
              </button>

              <!-- Formador ou professor com progresso: navega direto -->
              <RouterLink
                v-if="isFormador || progresso > 0"
                :to="`/ava/trilhas/${trilha.hash}/modulos`"
                class="flex items-center justify-center gap-2 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[13px] font-bold px-4 py-3 rounded-[9px] no-underline transition-colors text-center"
              >
                <i :class="isFormador ? 'pi pi-pencil' : 'pi pi-play'" />
                {{ isFormador ? 'Gerenciar módulos' : 'Continuar trilha' }}
              </RouterLink>
              <!-- Professor sem progresso: inscreve explicitamente antes de navegar -->
              <button
                v-else
                @click="comecarTrilha"
                :disabled="inscrevendo"
                class="flex items-center justify-center gap-2 bg-[#6A42C2] hover:bg-[#5A34AD] disabled:opacity-70 text-white text-[13px] font-bold px-4 py-3 rounded-[9px] transition-colors w-full cursor-pointer border-none"
              >
                <i :class="inscrevendo ? 'pi pi-spin pi-spinner' : 'pi pi-play-circle'" />
                {{ inscrevendo ? 'Entrando...' : 'Começar trilha' }}
              </button>
              <RouterLink
                v-if="isFormador"
                :to="`/ava/trilhas/${trilha.hash}/relatorios`"
                class="flex items-center justify-center gap-2 bg-white/10 border border-white/15 hover:bg-white/18 text-white text-[13px] font-bold px-4 py-3 rounded-[9px] no-underline transition-colors text-center"
              >
                <i class="pi pi-chart-bar" /> Ver relatórios
              </RouterLink>
            </template>

            <!-- Anônimo em trilha restrita: CTA de login -->
            <template v-else-if="trilha.restrita">
              <div class="flex flex-col gap-2 text-center">
                <p class="text-[12px] text-white/50 m-0 leading-relaxed">
                  Faça login para salvar seu progresso e obter certificado.
                </p>
                <RouterLink
                  :to="{ path: '/login', query: { redirect: `/ava/trilhas/${trilha.hash}` } }"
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

            <!-- Anônimo em trilha pública: acesso livre sem progresso -->
            <template v-else>
              <RouterLink
                :to="`/ava/trilhas/${trilha.hash}/modulos`"
                class="flex items-center justify-center gap-2 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[13px] font-bold px-4 py-3 rounded-[9px] no-underline transition-colors"
              >
                <i class="pi pi-play-circle" /> Iniciar trilha
              </RouterLink>
              <p class="text-[11px] text-white/40 text-center m-0 leading-relaxed">
                Sem login — progresso não será salvo.
              </p>
            </template>
          </div>
        </div>
      </div>
    </div>

    <!-- Conteúdo da trilha -->
    <div class="max-w-[860px] mx-auto px-4 md:px-7 py-6 md:py-10 pb-16">
      <h2 class="flex items-center gap-2 text-[18px] font-bold text-[#0C0D0E] mb-6">
        <i class="pi pi-list text-[#9199A1] text-[16px]" />
        Conteúdo da trilha
      </h2>

      <div class="flex flex-col gap-4">
        <div v-for="(modulo, mIdx) in trilha.modulos" :key="modulo.hash" class="bg-white border border-[#E3E6E8] rounded-xl overflow-hidden">
          <!-- Cabeçalho do módulo -->
          <div class="flex items-start gap-4 px-5 py-4 border-b border-gray-50">
            <div class="w-8 h-8 bg-gray-100 rounded-lg flex items-center justify-center text-[12px] font-bold text-[#6A737C] shrink-0">{{ String(mIdx + 1).padStart(2, '0') }}</div>
            <div class="flex-1">
              <p class="text-[14px] font-bold text-[#0C0D0E] m-0">{{ modulo.titulo }}</p>
              <p class="text-[12px] text-[#9199A1] mt-0.5 m-0 leading-relaxed">{{ modulo.descricao }}</p>
            </div>
            <span class="text-[12px] text-[#9199A1] shrink-0">{{ modulo.aulas.length }} aulas</span>
          </div>

          <!-- Aulas -->
          <div>
            <div v-for="aula in modulo.aulas" :key="aula.hash" class="flex items-center gap-3 px-5 py-2.5 hover:bg-[#F8F9F9] transition-colors">
              <div class="w-7 h-7 rounded-lg flex items-center justify-center text-[11px] shrink-0" :class="typeIconMap[aula.tipo]">
                <i :class="typeIcon[aula.tipo]" />
              </div>
              <div class="flex-1 flex items-center gap-2 flex-wrap">
                <p class="text-[13px] text-[#3C3F41] font-medium m-0">{{ aula.titulo }}</p>
                <span class="text-[11px] text-[#9199A1]">{{ typeLabel[aula.tipo] }}</span>
                <span v-if="aula.duracao && aula.duracao !== '—'" class="text-[11px] text-[#9199A1]">· {{ aula.duracao }}</span>
              </div>
              <i v-if="aula.concluida" class="pi pi-check-circle text-emerald-500 text-[16px] shrink-0" />
            </div>
          </div>

          <!-- Avaliação do módulo — apenas indicador informativo -->
          <div v-if="modulo.avaliacao" class="border-t border-gray-100 px-5 py-3">
            <div class="flex items-center gap-2 text-xs text-slate-500">
              <i class="pi pi-list-check text-blue-400" />
              <span>Avaliação: <strong class="text-slate-600">{{ modulo.avaliacao.titulo }}</strong></span>
              <span class="text-slate-400">· {{ modulo.avaliacao.total_questoes }} questões</span>
            </div>
          </div>
        </div>
      </div>

      <!-- CTA final -->
      <div class="text-center mt-9">
        <template v-if="logado">
          <!-- Formador ou professor com progresso: navega direto -->
          <RouterLink
            v-if="isFormador || progresso > 0"
            :to="`/ava/trilhas/${trilha.hash}/modulos`"
            class="inline-flex items-center gap-2.5 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[15px] font-bold px-8 py-3.5 rounded-[10px] no-underline transition-colors"
          >
            <i :class="isFormador ? 'pi pi-pencil' : 'pi pi-play'" />
            {{ isFormador ? 'Gerenciar módulos e aulas' : 'Continuar estudo' }}
          </RouterLink>
          <!-- Professor sem progresso: inscreve antes de navegar -->
          <button
            v-else
            @click="comecarTrilha"
            :disabled="inscrevendo"
            class="inline-flex items-center gap-2.5 bg-[#6A42C2] hover:bg-[#5A34AD] disabled:opacity-70 text-white text-[15px] font-bold px-8 py-3.5 rounded-[10px] transition-colors cursor-pointer border-none"
          >
            <i :class="inscrevendo ? 'pi pi-spin pi-spinner' : 'pi pi-play'" />
            {{ inscrevendo ? 'Entrando...' : 'Começar agora' }}
          </button>
        </template>
        <RouterLink
          v-else-if="trilha.restrita"
          :to="{ path: '/login', query: { redirect: `/ava/trilhas/${trilha.hash}` } }"
          class="inline-flex items-center gap-2.5 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[15px] font-bold px-8 py-3.5 rounded-[10px] no-underline transition-colors"
        >
          <i class="pi pi-sign-in" />
          Entrar para começar
        </RouterLink>
        <RouterLink
          v-else
          :to="`/ava/trilhas/${trilha.hash}/modulos`"
          class="inline-flex items-center gap-2.5 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[15px] font-bold px-8 py-3.5 rounded-[10px] no-underline transition-colors"
        >
          <i class="pi pi-play-circle" />
          Iniciar trilha
        </RouterLink>
      </div>
    </div>
  </div>
</template>
