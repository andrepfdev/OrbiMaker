<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useRouter, RouterLink } from 'vue-router'
import { useJornadasStore } from '@/stores/jornadas'
import { useCatalogosStore } from '@/stores/catalogos'

const router    = useRouter()
const store     = useJornadasStore()
const catalogos = useCatalogosStore()

onMounted(async () => {
  await Promise.all([
    catalogos.areas.length === 0 ? catalogos.carregarAreas() : Promise.resolve(),
    catalogos.etapas.length === 0 ? catalogos.carregarEtapas() : Promise.resolve(),
  ])
})

// ── Formulário ─────────────────────────────────────────────────────────────
const form = ref({
  titulo:    '',
  descricao: '',
  areaHash:  null as string | null,
  area:      '',
  areaColor: 'blue',
  etapaHash: null as string | null,
  etapa:     '',
  publicada: false,
  restrita:  true,
})

// ── Upload de imagem de capa ───────────────────────────────────────────────
const capaPreview  = ref<string | null>(null)
const arquivoCapa  = ref<File | null>(null)
const inputCapa    = ref<HTMLInputElement | null>(null)
const arrastandoCapa = ref(false)

function abrirUpload() {
  inputCapa.value?.click()
}

function processarArquivo(file: File | undefined) {
  if (!file || !file.type.startsWith('image/')) return
  arquivoCapa.value = file
  const reader = new FileReader()
  reader.onload = (e) => { capaPreview.value = e.target?.result as string }
  reader.readAsDataURL(file)
}

function onFileChange(e: Event) {
  processarArquivo((e.target as HTMLInputElement).files?.[0])
}

function onDrop(e: DragEvent) {
  arrastandoCapa.value = false
  processarArquivo(e.dataTransfer?.files?.[0])
}

function removerCapa() {
  capaPreview.value = null
  arquivoCapa.value = null
  if (inputCapa.value) inputCapa.value.value = ''
}

// Etapas e áreas vem da store de catálogos (apenas ativas)
const etapas = computed(() => catalogos.etapasAtivas())
const areas  = computed(() => catalogos.areasAtivas())

function selecionarArea(hash: string, label: string, color: string) {
  form.value.areaHash  = hash
  form.value.area      = label
  form.value.areaColor = color
}

// ── Validação ──────────────────────────────────────────────────────────────
const erros = ref<Record<string, string>>({})

function validar(): boolean {
  erros.value = {}
  if (!form.value.titulo.trim())    erros.value.titulo = 'Título é obrigatório'
  if (!form.value.descricao.trim()) erros.value.descricao = 'Descrição é obrigatória'
  if (!form.value.areaHash)         erros.value.area = 'Selecione uma área'
  if (!form.value.etapaHash)        erros.value.etapa = 'Selecione uma etapa'
  return Object.keys(erros.value).length === 0
}

// ── Submissão ──────────────────────────────────────────────────────────────
const salvando = ref(false)

async function salvar() {
  if (!validar()) return
  salvando.value = true
  try {
    const jornada = await store.criarJornada({
      titulo:           form.value.titulo.trim(),
      descricao:        form.value.descricao.trim(),
      areaHash:  form.value.areaHash,
      etapaHash: form.value.etapaHash,
      publicada:            form.value.publicada,
      restrita:             form.value.restrita,
    })
    if (arquivoCapa.value) {
      await store.uploadCapa(jornada.hash, arquivoCapa.value)
    }
    router.push(`/ava/jornadas/${jornada.hash}/missoes`)
  } catch (e: any) {
    erros.value.geral = e.message ?? 'Erro ao criar jornada. Tente novamente.'
  } finally {
    salvando.value = false
  }
}

// ── Cores de preview ──────────────────────────────────────────────────────
const coverMap: Record<string, string> = {
  green:  'from-emerald-100 to-emerald-50 text-emerald-600',
  blue:   'from-blue-100 to-blue-50 text-blue-600',
  teal:   'from-teal-100 to-teal-50 text-teal-600',
  amber:  'from-amber-100 to-amber-50 text-amber-600',
  red:    'from-red-100 to-red-50 text-red-600',
  purple: 'from-purple-100 to-purple-50 text-purple-600',
}
const badgeMap: Record<string, string> = {
  green:  'bg-emerald-50 text-emerald-700 border border-emerald-200',
  blue:   'bg-blue-50 text-blue-700 border border-blue-200',
  teal:   'bg-teal-50 text-teal-700 border border-teal-200',
  amber:  'bg-amber-50 text-amber-700 border border-amber-200',
  red:    'bg-red-50 text-red-700 border border-red-200',
  purple: 'bg-purple-50 text-purple-700 border border-purple-200',
}

const previewColor = computed(() => coverMap[form.value.areaColor] ?? coverMap.blue)
const previewBadge = computed(() => badgeMap[form.value.areaColor] ?? badgeMap.blue)
</script>

<template>
  <div class="min-h-[calc(100vh-58px)] bg-[#F8F9F9]">

    <!-- Header dark -->
    <div class="bg-gradient-to-br from-[#0C0D0E] to-[#1e2128] py-8">
      <div class="max-w-[900px] mx-auto px-7">
        <!-- Breadcrumb -->
        <nav class="flex items-center gap-1.5 mb-5">
          <RouterLink to="/ava" class="text-[12px] text-white/45 no-underline hover:text-white/85 transition-colors">AVA</RouterLink>
          <i class="pi pi-chevron-right text-[9px] text-white/20" />
          <RouterLink to="/ava/jornadas" class="text-[12px] text-white/45 no-underline hover:text-white/85 transition-colors">Jornadas</RouterLink>
          <i class="pi pi-chevron-right text-[9px] text-white/20" />
          <span class="text-[12px] text-white/65 font-medium">Nova jornada</span>
        </nav>

        <h1 class="text-[28px] font-extrabold text-white mb-1">Criar nova jornada</h1>
        <p class="text-[13px] text-white/45 m-0">Preencha as informações básicas. Você poderá adicionar missões e aulas em seguida.</p>
      </div>
    </div>

    <!-- Corpo: form + preview -->
    <div class="max-w-[900px] mx-auto px-7 py-8 pb-16">
      <div class="grid gap-7" style="grid-template-columns: 1fr 280px;">

        <!-- ── Formulário ── -->
        <div class="flex flex-col gap-5">

          <!-- Título -->
          <div class="bg-white border rounded-xl p-5 flex flex-col gap-3"
            :class="erros.titulo ? 'border-red-200' : 'border-[#E3E6E8]'">
            <label class="text-[12px] font-bold text-[#6A737C] uppercase tracking-wider">Título *</label>
            <input
              v-model="form.titulo"
              class="w-full px-3 py-2.5 border border-[#E3E6E8] rounded-lg text-[15px] text-[#0C0D0E] font-semibold outline-none focus:border-[#6A42C2] transition-colors bg-white"
              placeholder="Ex: Jornada de Alfabetização nos Anos Iniciais"
              maxlength="100"
            />
            <p v-if="erros.titulo" class="text-[12px] text-red-500 m-0 flex items-center gap-1">
              <i class="pi pi-exclamation-circle" /> {{ erros.titulo }}
            </p>
          </div>

          <!-- Descrição -->
          <div class="bg-white border rounded-xl p-5 flex flex-col gap-3"
            :class="erros.descricao ? 'border-red-200' : 'border-[#E3E6E8]'">
            <label class="text-[12px] font-bold text-[#6A737C] uppercase tracking-wider">Descrição *</label>
            <textarea
              v-model="form.descricao"
              rows="4"
              class="w-full px-3 py-2.5 border border-[#E3E6E8] rounded-lg text-[14px] text-[#3C3F41] outline-none focus:border-[#6A42C2] transition-colors bg-white resize-y font-[inherit] leading-relaxed"
              placeholder="Descreva o objetivo, público-alvo e o que o professor irá aprender nesta jornada..."
              maxlength="500"
            />
            <div class="flex items-center justify-between">
              <p v-if="erros.descricao" class="text-[12px] text-red-500 m-0 flex items-center gap-1">
                <i class="pi pi-exclamation-circle" /> {{ erros.descricao }}
              </p>
              <span v-else class="text-[11px] text-[#9199A1]">{{ form.descricao.length }}/500</span>
            </div>
          </div>

          <!-- Imagem de capa -->
          <div class="bg-white border border-[#E3E6E8] rounded-xl p-5 flex flex-col gap-3">
            <div class="flex items-center justify-between">
              <label class="text-[12px] font-bold text-[#6A737C] uppercase tracking-wider">Imagem de capa</label>
              <span class="text-[11px] text-[#9199A1]">JPG, PNG ou WebP · recomendado 1200×400px</span>
            </div>

            <!-- Input oculto -->
            <input ref="inputCapa" type="file" accept="image/*" class="hidden" @change="onFileChange" />

            <!-- Preview quando já tem imagem -->
            <div v-if="capaPreview" class="relative rounded-xl overflow-hidden border border-[#E3E6E8] group">
              <img :src="capaPreview" alt="Capa" class="w-full h-36 object-cover" />
              <!-- Overlay com botão remover -->
              <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-2">
                <button
                  class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white text-[12px] font-semibold text-[#3C3F41] border-none cursor-pointer hover:bg-gray-100 transition-colors"
                  @click="abrirUpload"
                >
                  <i class="pi pi-refresh text-[11px]" /> Trocar
                </button>
                <button
                  class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-red-500 text-[12px] font-semibold text-white border-none cursor-pointer hover:bg-red-600 transition-colors"
                  @click="removerCapa"
                >
                  <i class="pi pi-trash text-[11px]" /> Remover
                </button>
              </div>
            </div>

            <!-- Zona de drop quando não tem imagem -->
            <div
              v-else
              class="border-2 border-dashed rounded-xl flex flex-col items-center justify-center gap-3 py-9 cursor-pointer transition-all"
              :class="arrastandoCapa
                ? 'border-[#6A42C2] bg-violet-50'
                : 'border-[#BABFC4] hover:border-[#6A42C2] hover:bg-violet-50'"
              @click="abrirUpload"
              @dragover.prevent="arrastandoCapa = true"
              @dragleave="arrastandoCapa = false"
              @drop.prevent="onDrop"
            >
              <div class="w-12 h-12 rounded-xl flex items-center justify-center"
                :class="arrastandoCapa ? 'bg-violet-100' : 'bg-gray-100'">
                <i class="pi pi-image text-[22px]" :class="arrastandoCapa ? 'text-[#6A42C2]' : 'text-[#9199A1]'" />
              </div>
              <div class="text-center">
                <p class="text-[13px] font-semibold m-0" :class="arrastandoCapa ? 'text-[#6A42C2]' : 'text-[#3C3F41]'">
                  {{ arrastandoCapa ? 'Solte a imagem aqui' : 'Clique ou arraste uma imagem' }}
                </p>
                <p class="text-[12px] text-[#9199A1] m-0 mt-0.5">A capa será exibida no card da jornada</p>
              </div>
            </div>
          </div>

          <!-- Área -->
          <div class="bg-white border rounded-xl p-5 flex flex-col gap-3"
            :class="erros.area ? 'border-red-200' : 'border-[#E3E6E8]'">
            <label class="text-[12px] font-bold text-[#6A737C] uppercase tracking-wider">Área do conhecimento *</label>
            <div class="grid grid-cols-4 gap-2">
              <button
                v-for="a in areas"
                :key="a.label"
                class="flex flex-col items-center gap-1.5 px-2 py-3 rounded-lg border text-[12px] font-semibold cursor-pointer transition-all"
                :class="form.area === a.label
                  ? 'border-[#6A42C2] bg-violet-50 text-[#6A42C2]'
                  : 'border-[#E3E6E8] bg-transparent text-[#6A737C] hover:bg-gray-50 hover:border-[#BABFC4]'"
                @click="selecionarArea(a.hash, a.label, a.color)"
              >
                <div class="w-5 h-5 rounded-md" :class="`bg-${a.color}-${form.area === a.label ? '200' : '100'}`" />
                {{ a.label }}
              </button>
            </div>
            <p v-if="erros.area" class="text-[12px] text-red-500 m-0 flex items-center gap-1">
              <i class="pi pi-exclamation-circle" /> {{ erros.area }}
            </p>
          </div>

          <!-- Etapa -->
          <div class="bg-white border rounded-xl p-5 flex flex-col gap-3"
            :class="erros.etapa ? 'border-red-200' : 'border-[#E3E6E8]'">
            <label class="text-[12px] font-bold text-[#6A737C] uppercase tracking-wider">Etapa de ensino *</label>
            <div class="flex gap-2 flex-wrap">
              <button
                v-for="etapa in etapas"
                :key="etapa.hash"
                class="px-3.5 py-2 rounded-lg border text-[13px] font-semibold cursor-pointer transition-all"
                :class="form.etapa === etapa.label
                  ? 'border-[#6A42C2] bg-violet-50 text-[#6A42C2]'
                  : 'border-[#E3E6E8] bg-transparent text-[#6A737C] hover:bg-gray-50 hover:border-[#BABFC4]'"
                @click="form.etapaHash = etapa.hash; form.etapa = etapa.label"
              >
                {{ etapa.label }}
              </button>
            </div>
            <p v-if="erros.etapa" class="text-[12px] text-red-500 m-0 flex items-center gap-1">
              <i class="pi pi-exclamation-circle" /> {{ erros.etapa }}
            </p>
          </div>

          <!-- Configurações -->
          <div class="bg-white border border-[#E3E6E8] rounded-xl p-5 flex flex-col gap-4">
            <label class="text-[12px] font-bold text-[#6A737C] uppercase tracking-wider">Configurações</label>

            <!-- Publicar -->
            <div class="flex items-center justify-between py-3 border-b border-gray-100">
              <div>
                <p class="text-[14px] font-semibold text-[#3C3F41] m-0">Publicar imediatamente</p>
                <p class="text-[12px] text-[#9199A1] m-0 mt-0.5">Deixe desmarcado para salvar como rascunho</p>
              </div>
              <button
                class="relative w-10 h-6 rounded-full transition-colors cursor-pointer border-none"
                :class="form.publicada ? 'bg-[#6A42C2]' : 'bg-[#E3E6E8]'"
                @click="form.publicada = !form.publicada"
              >
                <span class="absolute top-1 w-4 h-4 bg-white rounded-full shadow transition-all duration-200"
                  :class="form.publicada ? 'left-5' : 'left-1'" />
              </button>
            </div>

            <!-- Restrita -->
            <div class="flex items-center justify-between py-3">
              <div>
                <p class="text-[14px] font-semibold text-[#3C3F41] m-0">Restrita (exige login)</p>
                <p class="text-[12px] text-[#9199A1] m-0 mt-0.5">Apenas professores autenticados poderão acessar</p>
              </div>
              <button
                class="relative w-10 h-6 rounded-full transition-colors cursor-pointer border-none"
                :class="form.restrita ? 'bg-[#6A42C2]' : 'bg-[#E3E6E8]'"
                @click="form.restrita = !form.restrita"
              >
                <span class="absolute top-1 w-4 h-4 bg-white rounded-full shadow transition-all duration-200"
                  :class="form.restrita ? 'left-5' : 'left-1'" />
              </button>
            </div>
          </div>
        </div>

        <!-- ── Preview + ações ── -->
        <div class="flex flex-col gap-4 self-start sticky top-6">

          <!-- Card preview -->
          <div class="bg-white border border-[#E3E6E8] rounded-xl overflow-hidden">
            <p class="px-4 py-2.5 text-[11px] font-bold uppercase tracking-widest text-[#9199A1] border-b border-gray-100 m-0">Prévia do card</p>

            <!-- Capa -->
            <div class="h-20 overflow-hidden relative flex items-center justify-center bg-gradient-to-br transition-all duration-300"
              :class="capaPreview ? '' : previewColor">
              <img
                v-if="capaPreview"
                :src="capaPreview"
                alt="Capa"
                class="w-full h-full object-cover"
              />
              <i v-else class="pi pi-bookmark text-[24px] opacity-30" />
            </div>

            <div class="p-4 flex flex-col gap-2">
              <div class="flex gap-1.5 flex-wrap">
                <span v-if="form.area" class="text-[10px] font-bold uppercase tracking-wide px-2 py-0.5 rounded-full" :class="previewBadge">
                  {{ form.area }}
                </span>
                <span v-if="form.etapa" class="text-[10px] text-[#9199A1] border border-[#E3E6E8] px-2 py-0.5 rounded-full">{{ form.etapa }}</span>
              </div>
              <p class="text-[14px] font-bold text-[#0C0D0E] m-0 leading-snug">
                {{ form.titulo || 'Título da jornada' }}
              </p>
              <p class="text-[12px] text-[#6A737C] leading-relaxed m-0 line-clamp-2">
                {{ form.descricao || 'Descrição da jornada aparecerá aqui...' }}
              </p>
              <div class="pt-2 border-t border-gray-50 flex items-center gap-1.5">
                <span class="text-[11px] font-bold px-2 py-0.5 rounded-full"
                  :class="form.publicada
                    ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                    : 'bg-gray-50 text-[#9199A1] border border-[#E3E6E8]'">
                  {{ form.publicada ? 'Publicada' : 'Rascunho' }}
                </span>
              </div>
            </div>
          </div>

          <!-- Ações -->
          <button
            class="flex items-center justify-center gap-2 w-full py-3.5 rounded-[10px] text-[14px] font-bold transition-all"
            :class="salvando ? 'bg-violet-300 cursor-not-allowed text-white' : 'bg-[#6A42C2] hover:bg-[#5A34AD] text-white cursor-pointer'"
            :disabled="salvando"
            @click="salvar"
          >
            <i :class="salvando ? 'pi pi-spin pi-spinner' : 'pi pi-check'" />
            {{ salvando ? 'Criando...' : 'Criar jornada' }}
          </button>

          <RouterLink
            to="/ava/jornadas"
            class="flex items-center justify-center gap-2 w-full py-3 rounded-[10px] border border-[#E3E6E8] bg-white text-[13px] font-semibold text-[#6A737C] no-underline hover:border-[#BABFC4] hover:text-[#3C3F41] transition-all"
          >
            Cancelar
          </RouterLink>

          <p v-if="erros.geral" class="text-[12px] text-red-500 text-center flex items-center justify-center gap-1 m-0">
            <i class="pi pi-exclamation-circle" /> {{ erros.geral }}
          </p>
          <p v-else class="text-[11px] text-[#9199A1] text-center leading-relaxed m-0">
            Após criar, você será redirecionado para adicionar missões e aulas.
          </p>
        </div>
      </div>
    </div>
  </div>
</template>
