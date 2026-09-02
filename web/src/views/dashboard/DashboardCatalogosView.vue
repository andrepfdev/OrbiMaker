<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useCatalogosStore, coresDisponiveis } from '@/stores/catalogos'
import type { AreaConhecimento, EtapaEnsino, TipoEscola } from '@/stores/catalogos'
import { useConfirm } from 'primevue/useconfirm'
import { useToast } from 'primevue/usetoast'

const store   = useCatalogosStore()
const confirm = useConfirm()
const toast   = useToast()

// ── Tabs ───────────────────────────────────────────────────────────────────
const tabAtiva = ref<'areas' | 'etapas' | 'tipos_escola'>('areas')

// ── Cor helper ─────────────────────────────────────────────────────────────
function corBg(color: string) {
  return `bg-${color}-100 text-${color}-700 border border-${color}-200`
}

// ══════════════════════════════
//  ÁREAS
// ══════════════════════════════
const buscaArea = ref('')
const filtroAreas = computed(() =>
  store.areas.filter(a =>
    a.label.toLowerCase().includes(buscaArea.value.toLowerCase())
  )
)

// Form de área
const formArea = ref({ label: '', color: 'blue', ativa: true })
const editandoArea = ref<string | null>(null)
const modalAreaAberto = ref(false)
const errosArea = ref<Record<string, string>>({})

function abrirNovArea() {
  formArea.value = { label: '', color: 'blue', ativa: true }
  editandoArea.value = null
  errosArea.value = {}
  modalAreaAberto.value = true
}

function abrirEditarArea(area: AreaConhecimento) {
  formArea.value = { label: area.label, color: area.color, ativa: area.ativa }
  editandoArea.value = area.hash
  errosArea.value = {}
  modalAreaAberto.value = true
}

function validarArea(): boolean {
  errosArea.value = {}
  if (!formArea.value.label.trim()) errosArea.value.label = 'Nome é obrigatório'
  if (!formArea.value.color)        errosArea.value.color = 'Selecione uma cor'
  return Object.keys(errosArea.value).length === 0
}

async function salvarArea() {
  if (!validarArea()) return
  try {
    if (editandoArea.value !== null) {
      await store.atualizarArea(editandoArea.value, formArea.value)
      toast.add({ severity: 'success', summary: 'Área atualizada', life: 3000 })
    } else {
      await store.criarArea(formArea.value)
      toast.add({ severity: 'success', summary: 'Área criada', life: 3000 })
    }
    modalAreaAberto.value = false
  } catch (err: unknown) {
    const msg = err instanceof Error ? err.message : 'Erro ao salvar.'
    toast.add({ severity: 'error', summary: 'Erro', detail: msg, life: 4000 })
  }
}

function confirmarRemoverArea(area: AreaConhecimento) {
  confirm.require({
    group: 'headless',
    message: `Remover a área "${area.label}"? Esta ação não pode ser desfeita.`,
    header: 'Remover área',
    icon: 'pi pi-trash',
    rejectLabel: 'Cancelar',
    acceptLabel: 'Remover',
    accept: async () => {
      try {
        await store.removerArea(area.hash)
        toast.add({ severity: 'warn', summary: 'Área removida', life: 3000 })
      } catch (err: unknown) {
        const msg = err instanceof Error ? err.message : 'Erro ao remover.'
        toast.add({ severity: 'error', summary: 'Erro', detail: msg, life: 4000 })
      }
    },
  })
}

async function alternarAreaAtiva(area: AreaConhecimento) {
  try {
    await store.toggleArea(area.hash)
    toast.add({ severity: 'success', summary: area.ativa ? 'Área desativada' : 'Área ativada', life: 2000 })
  } catch (err: unknown) {
    const msg = err instanceof Error ? err.message : 'Erro ao atualizar status.'
    toast.add({ severity: 'error', summary: 'Erro', detail: msg, life: 4000 })
  }
}

// ══════════════════════════════
//  ETAPAS
// ══════════════════════════════
const buscaEtapa = ref('')
const filtroEtapas = computed(() =>
  [...store.etapas]
    .sort((a, b) => a.ordem - b.ordem)
    .filter(e => e.label.toLowerCase().includes(buscaEtapa.value.toLowerCase()))
)

// Form de etapa
const formEtapa = ref({ label: '', ordem: 1, ativa: true })
const editandoEtapa = ref<string | null>(null)
const modalEtapaAberto = ref(false)
const errosEtapa = ref<Record<string, string>>({})

function abrirNovaEtapa() {
  const maxOrdem = Math.max(0, ...store.etapas.map(e => e.ordem))
  formEtapa.value = { label: '', ordem: maxOrdem + 1, ativa: true }
  editandoEtapa.value = null
  errosEtapa.value = {}
  modalEtapaAberto.value = true
}

function abrirEditarEtapa(etapa: EtapaEnsino) {
  formEtapa.value = { label: etapa.label, ordem: etapa.ordem, ativa: etapa.ativa }
  editandoEtapa.value = etapa.hash
  errosEtapa.value = {}
  modalEtapaAberto.value = true
}

function validarEtapa(): boolean {
  errosEtapa.value = {}
  if (!formEtapa.value.label.trim()) errosEtapa.value.label = 'Nome é obrigatório'
  return Object.keys(errosEtapa.value).length === 0
}

async function salvarEtapa() {
  if (!validarEtapa()) return
  try {
    if (editandoEtapa.value !== null) {
      await store.atualizarEtapa(editandoEtapa.value, formEtapa.value)
      toast.add({ severity: 'success', summary: 'Etapa atualizada', life: 3000 })
    } else {
      await store.criarEtapa(formEtapa.value)
      toast.add({ severity: 'success', summary: 'Etapa criada', life: 3000 })
    }
    modalEtapaAberto.value = false
  } catch (err: unknown) {
    const msg = err instanceof Error ? err.message : 'Erro ao salvar.'
    toast.add({ severity: 'error', summary: 'Erro', detail: msg, life: 4000 })
  }
}

function confirmarRemoverEtapa(etapa: EtapaEnsino) {
  confirm.require({
    group: 'headless',
    message: `Remover a etapa "${etapa.label}"?`,
    header: 'Remover etapa',
    icon: 'pi pi-trash',
    rejectLabel: 'Cancelar',
    acceptLabel: 'Remover',
    accept: async () => {
      try {
        await store.removerEtapa(etapa.hash)
        toast.add({ severity: 'warn', summary: 'Etapa removida', life: 3000 })
      } catch (err: unknown) {
        const msg = err instanceof Error ? err.message : 'Erro ao remover.'
        toast.add({ severity: 'error', summary: 'Erro', detail: msg, life: 4000 })
      }
    },
  })
}

async function alternarEtapaAtiva(etapa: EtapaEnsino) {
  try {
    await store.toggleEtapa(etapa.hash)
    toast.add({ severity: 'success', summary: etapa.ativa ? 'Etapa desativada' : 'Etapa ativada', life: 2000 })
  } catch (err: unknown) {
    const msg = err instanceof Error ? err.message : 'Erro ao atualizar status.'
    toast.add({ severity: 'error', summary: 'Erro', detail: msg, life: 4000 })
  }
}

onMounted(() => {
  store.carregarAreas()
  store.carregarEtapas()
  store.carregarTiposEscola()
})

// ══════════════════════════════
//  TIPOS DE ESCOLA
// ══════════════════════════════
const buscaTipoEscola = ref('')
const filtroTiposEscola = computed(() =>
  store.tiposEscola.filter(t => t.label.toLowerCase().includes(buscaTipoEscola.value.toLowerCase()))
)

const formTipoEscola = ref({ label: '', ativa: true })
const editandoTipoEscola = ref<string | null>(null)
const modalTipoEscolaAberto = ref(false)
const errosTipoEscola = ref<Record<string, string>>({})

function abrirNovoTipoEscola() {
  formTipoEscola.value = { label: '', ativa: true }
  editandoTipoEscola.value = null
  errosTipoEscola.value = {}
  modalTipoEscolaAberto.value = true
}

function abrirEditarTipoEscola(tipo: TipoEscola) {
  formTipoEscola.value = { label: tipo.label, ativa: tipo.ativa }
  editandoTipoEscola.value = tipo.hash
  errosTipoEscola.value = {}
  modalTipoEscolaAberto.value = true
}

function validarTipoEscola(): boolean {
  errosTipoEscola.value = {}
  if (!formTipoEscola.value.label.trim()) errosTipoEscola.value.label = 'Nome é obrigatório'
  return Object.keys(errosTipoEscola.value).length === 0
}

async function salvarTipoEscola() {
  if (!validarTipoEscola()) return
  try {
    if (editandoTipoEscola.value !== null) {
      await store.atualizarTipoEscola(editandoTipoEscola.value, formTipoEscola.value)
      toast.add({ severity: 'success', summary: 'Tipo atualizado', life: 3000 })
    } else {
      await store.criarTipoEscola(formTipoEscola.value)
      toast.add({ severity: 'success', summary: 'Tipo criado', life: 3000 })
    }
    modalTipoEscolaAberto.value = false
  } catch (err: unknown) {
    const msg = err instanceof Error ? err.message : 'Erro ao salvar.'
    toast.add({ severity: 'error', summary: 'Erro', detail: msg, life: 4000 })
  }
}

async function alternarTipoEscolaAtivo(tipo: TipoEscola) {
  try {
    await store.toggleTipoEscola(tipo.hash)
    toast.add({ severity: 'success', summary: tipo.ativa ? 'Tipo desativado' : 'Tipo ativado', life: 2000 })
  } catch (err: unknown) {
    const msg = err instanceof Error ? err.message : 'Erro ao atualizar status.'
    toast.add({ severity: 'error', summary: 'Erro', detail: msg, life: 4000 })
  }
}

function confirmarRemoverTipoEscola(tipo: TipoEscola) {
  confirm.require({
    group: 'headless',
    message: `Remover o tipo "${tipo.label}"?`,
    header: 'Remover tipo de escola',
    icon: 'pi pi-trash',
    rejectLabel: 'Cancelar',
    acceptLabel: 'Remover',
    accept: async () => {
      try {
        await store.removerTipoEscola(tipo.hash)
        toast.add({ severity: 'warn', summary: 'Tipo removido', life: 3000 })
      } catch (err: unknown) {
        const msg = err instanceof Error ? err.message : 'Erro ao remover.'
        toast.add({ severity: 'error', summary: 'Erro', detail: msg, life: 4000 })
      }
    },
  })
}
</script>

<template>
  <div>
    <!-- Page header -->
    <div class="flex items-start justify-between gap-4 mb-6 flex-wrap">
      <div>
        <h1 class="text-[22px] font-bold text-[#111827] m-0">Catálogos</h1>
        <p class="text-[14px] text-[#9CA3AF] mt-1 m-0">Gerencie as áreas de conhecimento, etapas de ensino e tipos de escola usados nas jornadas</p>
      </div>
    </div>

    <!-- Tabs -->
    <div class="flex gap-1 border-b border-[#F3F4F6] mb-6">
      <button
        class="px-5 py-2.5 text-[14px] font-semibold border-none bg-transparent cursor-pointer transition-colors relative"
        :class="tabAtiva === 'areas'
          ? 'text-[#6A42C2] after:absolute after:bottom-[-1px] after:left-0 after:right-0 after:h-[2px] after:bg-[#6A42C2] after:rounded-t'
          : 'text-[#6B7280] hover:text-[#111827]'"
        @click="tabAtiva = 'areas'"
      >
        <i class="pi pi-palette mr-1.5 text-[13px]" /> Áreas de conhecimento
        <span class="ml-1.5 text-[11px] font-bold px-1.5 py-0.5 rounded-full"
          :class="tabAtiva === 'areas' ? 'bg-violet-100 text-[#6A42C2]' : 'bg-gray-100 text-[#6B7280]'">
          {{ store.areas.length }}
        </span>
      </button>
      <button
        class="px-5 py-2.5 text-[14px] font-semibold border-none bg-transparent cursor-pointer transition-colors relative"
        :class="tabAtiva === 'etapas'
          ? 'text-[#6A42C2] after:absolute after:bottom-[-1px] after:left-0 after:right-0 after:h-[2px] after:bg-[#6A42C2] after:rounded-t'
          : 'text-[#6B7280] hover:text-[#111827]'"
        @click="tabAtiva = 'etapas'"
      >
        <i class="pi pi-list-check mr-1.5 text-[13px]" /> Etapas de ensino
        <span class="ml-1.5 text-[11px] font-bold px-1.5 py-0.5 rounded-full"
          :class="tabAtiva === 'etapas' ? 'bg-violet-100 text-[#6A42C2]' : 'bg-gray-100 text-[#6B7280]'">
          {{ store.etapas.length }}
        </span>
      </button>
      <button
        class="px-5 py-2.5 text-[14px] font-semibold border-none bg-transparent cursor-pointer transition-colors relative"
        :class="tabAtiva === 'tipos_escola'
          ? 'text-[#6A42C2] after:absolute after:bottom-[-1px] after:left-0 after:right-0 after:h-[2px] after:bg-[#6A42C2] after:rounded-t'
          : 'text-[#6B7280] hover:text-[#111827]'"
        @click="tabAtiva = 'tipos_escola'"
      >
        <i class="pi pi-building mr-1.5 text-[13px]" /> Tipos de escola
        <span class="ml-1.5 text-[11px] font-bold px-1.5 py-0.5 rounded-full"
          :class="tabAtiva === 'tipos_escola' ? 'bg-violet-100 text-[#6A42C2]' : 'bg-gray-100 text-[#6B7280]'">
          {{ store.tiposEscola.length }}
        </span>
      </button>
    </div>

    <!-- ═══════════════════════ ÁREAS ═══════════════════════ -->
    <div v-if="tabAtiva === 'areas'">
      <!-- Toolbar -->
      <div class="flex items-center gap-3 mb-5 flex-wrap">
        <div class="flex items-center gap-2 px-3 py-2 border border-[#EAECF0] rounded-lg bg-white flex-1 min-w-[200px] max-w-[320px]">
          <i class="pi pi-search text-[13px] text-[#9CA3AF]" />
          <input
            v-model="buscaArea"
            class="flex-1 border-none outline-none text-[13px] text-[#374151] bg-transparent"
            placeholder="Buscar área..."
          />
        </div>
        <button
          class="flex items-center gap-2 px-4 py-2 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[13px] font-semibold rounded-lg border-none cursor-pointer transition-colors ml-auto"
          @click="abrirNovArea"
        >
          <i class="pi pi-plus text-[12px]" /> Nova área
        </button>
      </div>

      <!-- Lista de áreas -->
      <div class="bg-white border border-[#EAECF0] rounded-xl overflow-hidden">
        <div v-if="filtroAreas.length === 0" class="flex flex-col items-center justify-center py-16 gap-3 text-[#9CA3AF]">
          <i class="pi pi-palette text-[36px] text-[#D1D5DB]" />
          <p class="m-0 text-[14px]">Nenhuma área encontrada</p>
        </div>

        <table v-else class="w-full border-collapse">
          <thead>
            <tr class="border-b border-[#F3F4F6] bg-[#FAFAFA]">
              <th class="text-left px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">Área</th>
              <th class="text-left px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">Cor</th>
              <th class="text-left px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">Status</th>
              <th class="text-right px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">Ações</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="area in filtroAreas"
              :key="area.hash"
              class="border-b border-[#F3F4F6] last:border-b-0 hover:bg-[#FAFAFA] transition-colors"
            >
              <td class="px-5 py-3.5">
                <div class="flex items-center gap-3">
                  <div class="w-8 h-8 rounded-lg flex items-center justify-center text-[11px] font-bold border"
                    :class="corBg(area.color)">
                    {{ area.label.charAt(0) }}
                  </div>
                  <span class="text-[14px] font-semibold text-[#111827]">{{ area.label }}</span>
                </div>
              </td>
              <td class="px-5 py-3.5">
                <div class="flex items-center gap-2">
                  <div class="w-4 h-4 rounded border" :class="corBg(area.color)" />
                  <span class="text-[13px] text-[#6B7280] capitalize">{{ coresDisponiveis.find(c => c.color === area.color)?.label ?? area.color }}</span>
                </div>
              </td>
              <td class="px-5 py-3.5">
                <button
                  v-tooltip.top="area.ativa ? 'Desativar área' : 'Ativar área'"
                  class="inline-flex items-center gap-1.5 text-[12px] font-semibold px-2.5 py-1 rounded-full border cursor-pointer transition-all"
                  :class="area.ativa
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100'
                    : 'bg-gray-50 text-[#9CA3AF] border-[#E5E7EB] hover:bg-gray-100'"
                  @click="alternarAreaAtiva(area)"
                >
                  <i :class="area.ativa ? 'pi pi-check-circle' : 'pi pi-minus-circle'" />
                  {{ area.ativa ? 'Ativa' : 'Inativa' }}
                </button>
              </td>
              <td class="px-5 py-3.5 text-right">
                <div class="flex items-center justify-end gap-1">
                  <button
                    v-tooltip.top="'Editar área'"
                    class="w-8 h-8 flex items-center justify-center rounded-lg text-[#6B7280] border border-transparent hover:border-[#E5E7EB] hover:bg-white bg-transparent cursor-pointer transition-all"
                    @click="abrirEditarArea(area)"
                  >
                    <i class="pi pi-pencil text-[13px]" />
                  </button>
                  <button
                    v-tooltip.top="'Remover área'"
                    class="w-8 h-8 flex items-center justify-center rounded-lg text-red-400 border border-transparent hover:border-red-100 hover:bg-red-50 bg-transparent cursor-pointer transition-all"
                    @click="confirmarRemoverArea(area)"
                  >
                    <i class="pi pi-trash text-[13px]" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ═══════════════════════ ETAPAS ═══════════════════════ -->
    <div v-else-if="tabAtiva === 'etapas'">
      <!-- Toolbar -->
      <div class="flex items-center gap-3 mb-5 flex-wrap">
        <div class="flex items-center gap-2 px-3 py-2 border border-[#EAECF0] rounded-lg bg-white flex-1 min-w-[200px] max-w-[320px]">
          <i class="pi pi-search text-[13px] text-[#9CA3AF]" />
          <input
            v-model="buscaEtapa"
            class="flex-1 border-none outline-none text-[13px] text-[#374151] bg-transparent"
            placeholder="Buscar etapa..."
          />
        </div>
        <button
          class="flex items-center gap-2 px-4 py-2 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[13px] font-semibold rounded-lg border-none cursor-pointer transition-colors ml-auto"
          @click="abrirNovaEtapa"
        >
          <i class="pi pi-plus text-[12px]" /> Nova etapa
        </button>
      </div>

      <div class="bg-white border border-[#EAECF0] rounded-xl overflow-hidden">
        <div v-if="filtroEtapas.length === 0" class="flex flex-col items-center justify-center py-16 gap-3 text-[#9CA3AF]">
          <i class="pi pi-list-check text-[36px] text-[#D1D5DB]" />
          <p class="m-0 text-[14px]">Nenhuma etapa encontrada</p>
        </div>

        <table v-else class="w-full border-collapse">
          <thead>
            <tr class="border-b border-[#F3F4F6] bg-[#FAFAFA]">
              <th class="text-left px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">#</th>
              <th class="text-left px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">Etapa de ensino</th>
              <th class="text-left px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">Status</th>
              <th class="text-right px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">Ações</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="etapa in filtroEtapas"
              :key="etapa.hash"
              class="border-b border-[#F3F4F6] last:border-b-0 hover:bg-[#FAFAFA] transition-colors"
            >
              <td class="px-5 py-3.5">
                <span class="w-7 h-7 inline-flex items-center justify-center rounded-lg bg-gray-100 text-[12px] font-bold text-[#6B7280]">
                  {{ etapa.ordem }}
                </span>
              </td>
              <td class="px-5 py-3.5">
                <span class="text-[14px] font-semibold text-[#111827]">{{ etapa.label }}</span>
              </td>
              <td class="px-5 py-3.5">
                <button
                  v-tooltip.top="etapa.ativa ? 'Desativar etapa' : 'Ativar etapa'"
                  class="inline-flex items-center gap-1.5 text-[12px] font-semibold px-2.5 py-1 rounded-full border cursor-pointer transition-all"
                  :class="etapa.ativa
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100'
                    : 'bg-gray-50 text-[#9CA3AF] border-[#E5E7EB] hover:bg-gray-100'"
                  @click="alternarEtapaAtiva(etapa)"
                >
                  <i :class="etapa.ativa ? 'pi pi-check-circle' : 'pi pi-minus-circle'" />
                  {{ etapa.ativa ? 'Ativa' : 'Inativa' }}
                </button>
              </td>
              <td class="px-5 py-3.5 text-right">
                <div class="flex items-center justify-end gap-1">
                  <button
                    v-tooltip.top="'Editar etapa'"
                    class="w-8 h-8 flex items-center justify-center rounded-lg text-[#6B7280] border border-transparent hover:border-[#E5E7EB] hover:bg-white bg-transparent cursor-pointer transition-all"
                    @click="abrirEditarEtapa(etapa)"
                  >
                    <i class="pi pi-pencil text-[13px]" />
                  </button>
                  <button
                    v-tooltip.top="'Remover etapa'"
                    class="w-8 h-8 flex items-center justify-center rounded-lg text-red-400 border border-transparent hover:border-red-100 hover:bg-red-50 bg-transparent cursor-pointer transition-all"
                    @click="confirmarRemoverEtapa(etapa)"
                  >
                    <i class="pi pi-trash text-[13px]" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ═══════════════════════ TIPOS DE ESCOLA ═══════════════════════ -->
    <div v-else-if="tabAtiva === 'tipos_escola'">
      <!-- Toolbar -->
      <div class="flex items-center gap-3 mb-5 flex-wrap">
        <div class="flex items-center gap-2 px-3 py-2 border border-[#EAECF0] rounded-lg bg-white flex-1 min-w-[200px] max-w-[320px]">
          <i class="pi pi-search text-[13px] text-[#9CA3AF]" />
          <input
            v-model="buscaTipoEscola"
            class="flex-1 border-none outline-none text-[13px] text-[#374151] bg-transparent"
            placeholder="Buscar tipo..."
          />
        </div>
        <button
          class="flex items-center gap-2 px-4 py-2 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[13px] font-semibold rounded-lg border-none cursor-pointer transition-colors ml-auto"
          @click="abrirNovoTipoEscola"
        >
          <i class="pi pi-plus text-[12px]" /> Novo tipo
        </button>
      </div>

      <div class="bg-white border border-[#EAECF0] rounded-xl overflow-hidden">
        <div v-if="filtroTiposEscola.length === 0" class="flex flex-col items-center justify-center py-16 gap-3 text-[#9CA3AF]">
          <i class="pi pi-building text-[36px] text-[#D1D5DB]" />
          <p class="m-0 text-[14px]">Nenhum tipo encontrado</p>
        </div>

        <table v-else class="w-full border-collapse">
          <thead>
            <tr class="border-b border-[#F3F4F6] bg-[#FAFAFA]">
              <th class="text-left px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">Tipo de escola</th>
              <th class="text-left px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">Status</th>
              <th class="text-right px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-[#6B7280]">Ações</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="tipo in filtroTiposEscola"
              :key="tipo.hash"
              class="border-b border-[#F3F4F6] last:border-b-0 hover:bg-[#FAFAFA] transition-colors"
            >
              <td class="px-5 py-3.5">
                <span class="text-[14px] font-semibold text-[#111827]">{{ tipo.label }}</span>
              </td>
              <td class="px-5 py-3.5">
                <button
                  v-tooltip.top="tipo.ativa ? 'Desativar tipo' : 'Ativar tipo'"
                  class="inline-flex items-center gap-1.5 text-[12px] font-semibold px-2.5 py-1 rounded-full border cursor-pointer transition-all"
                  :class="tipo.ativa
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100'
                    : 'bg-gray-50 text-[#9CA3AF] border-[#E5E7EB] hover:bg-gray-100'"
                  @click="alternarTipoEscolaAtivo(tipo)"
                >
                  <i :class="tipo.ativa ? 'pi pi-check-circle' : 'pi pi-minus-circle'" />
                  {{ tipo.ativa ? 'Ativo' : 'Inativo' }}
                </button>
              </td>
              <td class="px-5 py-3.5 text-right">
                <div class="flex items-center justify-end gap-1">
                  <button
                    v-tooltip.top="'Editar tipo de escola'"
                    class="w-8 h-8 flex items-center justify-center rounded-lg text-[#6B7280] border border-transparent hover:border-[#E5E7EB] hover:bg-white bg-transparent cursor-pointer transition-all"
                    @click="abrirEditarTipoEscola(tipo)"
                  >
                    <i class="pi pi-pencil text-[13px]" />
                  </button>
                  <button
                    v-tooltip.top="'Remover tipo de escola'"
                    class="w-8 h-8 flex items-center justify-center rounded-lg text-red-400 border border-transparent hover:border-red-100 hover:bg-red-50 bg-transparent cursor-pointer transition-all"
                    @click="confirmarRemoverTipoEscola(tipo)"
                  >
                    <i class="pi pi-trash text-[13px]" />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ══════ MODAL: ÁREA ══════ -->
    <Transition
      enter-active-class="transition-all duration-200"
      enter-from-class="opacity-0"
      leave-active-class="transition-all duration-150"
      leave-to-class="opacity-0"
    >
      <div v-if="modalAreaAberto" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-black/40" @click="modalAreaAberto = false" />

        <!-- Dialog -->
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-[460px] flex flex-col overflow-hidden">
          <div class="flex items-center justify-between px-6 py-4 border-b border-[#F3F4F6]">
            <h2 class="text-[16px] font-bold text-[#111827] m-0">
              {{ editandoArea !== null ? 'Editar área' : 'Nova área de conhecimento' }}
            </h2>
            <button class="w-8 h-8 flex items-center justify-center rounded-lg text-[#6B7280] hover:bg-gray-100 bg-transparent border-none cursor-pointer" @click="modalAreaAberto = false">
              <i class="pi pi-times text-[14px]" />
            </button>
          </div>

          <div class="px-6 py-5 flex flex-col gap-5">
            <!-- Nome -->
            <div class="flex flex-col gap-1.5">
              <label class="text-[12px] font-bold text-[#374151] uppercase tracking-wider">Nome *</label>
              <input
                v-model="formArea.label"
                class="w-full px-3 py-2.5 border rounded-lg text-[14px] text-[#111827] outline-none focus:border-[#6A42C2] transition-colors bg-white"
                :class="errosArea.label ? 'border-red-300' : 'border-[#D1D5DB]'"
                placeholder="Ex: Linguagem, Matemática..."
                @keydown.enter="salvarArea"
              />
              <p v-if="errosArea.label" class="text-[12px] text-red-500 m-0">{{ errosArea.label }}</p>
            </div>

            <!-- Cor -->
            <div class="flex flex-col gap-2">
              <label class="text-[12px] font-bold text-[#374151] uppercase tracking-wider">Cor de identificação *</label>
              <div class="grid grid-cols-6 gap-2">
                <button
                  v-for="c in coresDisponiveis"
                  :key="c.color"
                  :title="c.label"
                  class="w-9 h-9 rounded-lg border-2 cursor-pointer transition-all flex items-center justify-center"
                  :class="formArea.color === c.color
                    ? `${c.classes} border-current ring-2 ring-offset-1 ring-[#6A42C2]`
                    : `${c.classes} border-transparent hover:scale-110`"
                  @click="formArea.color = c.color"
                >
                  <i v-if="formArea.color === c.color" class="pi pi-check text-[11px]" />
                </button>
              </div>
              <!-- Preview badge -->
              <div v-if="formArea.label" class="flex items-center gap-2 mt-1">
                <span class="text-[11px] text-[#6B7280]">Prévia:</span>
                <span class="text-[11px] font-bold uppercase tracking-wide px-2.5 py-1 rounded-full border" :class="corBg(formArea.color)">
                  {{ formArea.label }}
                </span>
              </div>
              <p v-if="errosArea.color" class="text-[12px] text-red-500 m-0">{{ errosArea.color }}</p>
            </div>

            <!-- Ativa -->
            <div class="flex items-center justify-between py-3 border-t border-[#F3F4F6]">
              <div>
                <p class="text-[14px] font-semibold text-[#111827] m-0">Ativa</p>
                <p class="text-[12px] text-[#9CA3AF] m-0 mt-0.5">Aparece nas opções do formulário de jornadas</p>
              </div>
              <button
                class="relative w-10 h-6 rounded-full transition-colors cursor-pointer border-none"
                :class="formArea.ativa ? 'bg-[#6A42C2]' : 'bg-[#E5E7EB]'"
                @click="formArea.ativa = !formArea.ativa"
              >
                <span class="absolute top-1 w-4 h-4 bg-white rounded-full shadow transition-all duration-200"
                  :class="formArea.ativa ? 'left-5' : 'left-1'" />
              </button>
            </div>
          </div>

          <div class="flex gap-2 px-6 py-4 border-t border-[#F3F4F6] bg-[#FAFAFA]">
            <button class="flex-1 py-2.5 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[14px] font-semibold rounded-lg border-none cursor-pointer transition-colors" @click="salvarArea">
              {{ editandoArea !== null ? 'Salvar alterações' : 'Criar área' }}
            </button>
            <button class="px-4 py-2.5 border border-[#E5E7EB] text-[14px] text-[#6B7280] rounded-lg bg-white cursor-pointer hover:bg-gray-50 transition-colors" @click="modalAreaAberto = false">
              Cancelar
            </button>
          </div>
        </div>
      </div>
    </Transition>

    <!-- ══════ MODAL: ETAPA ══════ -->
    <Transition
      enter-active-class="transition-all duration-200"
      enter-from-class="opacity-0"
      leave-active-class="transition-all duration-150"
      leave-to-class="opacity-0"
    >
      <div v-if="modalEtapaAberto" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/40" @click="modalEtapaAberto = false" />

        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-[420px] flex flex-col overflow-hidden">
          <div class="flex items-center justify-between px-6 py-4 border-b border-[#F3F4F6]">
            <h2 class="text-[16px] font-bold text-[#111827] m-0">
              {{ editandoEtapa !== null ? 'Editar etapa' : 'Nova etapa de ensino' }}
            </h2>
            <button class="w-8 h-8 flex items-center justify-center rounded-lg text-[#6B7280] hover:bg-gray-100 bg-transparent border-none cursor-pointer" @click="modalEtapaAberto = false">
              <i class="pi pi-times text-[14px]" />
            </button>
          </div>

          <div class="px-6 py-5 flex flex-col gap-5">
            <!-- Nome -->
            <div class="flex flex-col gap-1.5">
              <label class="text-[12px] font-bold text-[#374151] uppercase tracking-wider">Nome *</label>
              <input
                v-model="formEtapa.label"
                class="w-full px-3 py-2.5 border rounded-lg text-[14px] text-[#111827] outline-none focus:border-[#6A42C2] transition-colors bg-white"
                :class="errosEtapa.label ? 'border-red-300' : 'border-[#D1D5DB]'"
                placeholder="Ex: Anos Iniciais, EJA..."
                @keydown.enter="salvarEtapa"
              />
              <p v-if="errosEtapa.label" class="text-[12px] text-red-500 m-0">{{ errosEtapa.label }}</p>
            </div>

            <!-- Ordem -->
            <div class="flex flex-col gap-1.5">
              <label class="text-[12px] font-bold text-[#374151] uppercase tracking-wider">Ordem de exibição</label>
              <input
                v-model.number="formEtapa.ordem"
                type="number"
                min="1"
                class="w-full px-3 py-2.5 border border-[#D1D5DB] rounded-lg text-[14px] text-[#111827] outline-none focus:border-[#6A42C2] transition-colors bg-white"
              />
              <p class="text-[11px] text-[#9CA3AF] m-0">Define a sequência na listagem e nos formulários</p>
            </div>

            <!-- Ativa -->
            <div class="flex items-center justify-between py-3 border-t border-[#F3F4F6]">
              <div>
                <p class="text-[14px] font-semibold text-[#111827] m-0">Ativa</p>
                <p class="text-[12px] text-[#9CA3AF] m-0 mt-0.5">Aparece nas opções do formulário de jornadas</p>
              </div>
              <button
                class="relative w-10 h-6 rounded-full transition-colors cursor-pointer border-none"
                :class="formEtapa.ativa ? 'bg-[#6A42C2]' : 'bg-[#E5E7EB]'"
                @click="formEtapa.ativa = !formEtapa.ativa"
              >
                <span class="absolute top-1 w-4 h-4 bg-white rounded-full shadow transition-all duration-200"
                  :class="formEtapa.ativa ? 'left-5' : 'left-1'" />
              </button>
            </div>
          </div>

          <div class="flex gap-2 px-6 py-4 border-t border-[#F3F4F6] bg-[#FAFAFA]">
            <button class="flex-1 py-2.5 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[14px] font-semibold rounded-lg border-none cursor-pointer transition-colors" @click="salvarEtapa">
              {{ editandoEtapa !== null ? 'Salvar alterações' : 'Criar etapa' }}
            </button>
            <button class="px-4 py-2.5 border border-[#E5E7EB] text-[14px] text-[#6B7280] rounded-lg bg-white cursor-pointer hover:bg-gray-50 transition-colors" @click="modalEtapaAberto = false">
              Cancelar
            </button>
          </div>
        </div>
      </div>
    </Transition>
    <!-- ══════ MODAL: TIPO DE ESCOLA ══════ -->
    <Transition
      enter-active-class="transition-all duration-200"
      enter-from-class="opacity-0"
      leave-active-class="transition-all duration-150"
      leave-to-class="opacity-0"
    >
      <div v-if="modalTipoEscolaAberto" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/40" @click="modalTipoEscolaAberto = false" />

        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-[420px] flex flex-col overflow-hidden">
          <div class="flex items-center justify-between px-6 py-4 border-b border-[#F3F4F6]">
            <h2 class="text-[16px] font-bold text-[#111827] m-0">
              {{ editandoTipoEscola !== null ? 'Editar tipo de escola' : 'Novo tipo de escola' }}
            </h2>
            <button class="w-8 h-8 flex items-center justify-center rounded-lg text-[#6B7280] hover:bg-gray-100 bg-transparent border-none cursor-pointer" @click="modalTipoEscolaAberto = false">
              <i class="pi pi-times text-[14px]" />
            </button>
          </div>

          <div class="px-6 py-5 flex flex-col gap-5">
            <!-- Nome -->
            <div class="flex flex-col gap-1.5">
              <label class="text-[12px] font-bold text-[#374151] uppercase tracking-wider">Nome *</label>
              <input
                v-model="formTipoEscola.label"
                class="w-full px-3 py-2.5 border rounded-lg text-[14px] text-[#111827] outline-none focus:border-[#6A42C2] transition-colors bg-white"
                :class="errosTipoEscola.label ? 'border-red-300' : 'border-[#D1D5DB]'"
                placeholder="Ex: CEMEI, EM, EJA..."
                @keydown.enter="salvarTipoEscola"
              />
              <p v-if="errosTipoEscola.label" class="text-[12px] text-red-500 m-0">{{ errosTipoEscola.label }}</p>
            </div>

            <!-- Ativo -->
            <div class="flex items-center justify-between py-3 border-t border-[#F3F4F6]">
              <div>
                <p class="text-[14px] font-semibold text-[#111827] m-0">Ativo</p>
                <p class="text-[12px] text-[#9CA3AF] m-0 mt-0.5">Aparece nas opções do formulário de escolas</p>
              </div>
              <button
                class="relative w-10 h-6 rounded-full transition-colors cursor-pointer border-none"
                :class="formTipoEscola.ativa ? 'bg-[#6A42C2]' : 'bg-[#E5E7EB]'"
                @click="formTipoEscola.ativa = !formTipoEscola.ativa"
              >
                <span class="absolute top-1 w-4 h-4 bg-white rounded-full shadow transition-all duration-200"
                  :class="formTipoEscola.ativa ? 'left-5' : 'left-1'" />
              </button>
            </div>
          </div>

          <div class="flex gap-2 px-6 py-4 border-t border-[#F3F4F6] bg-[#FAFAFA]">
            <button class="flex-1 py-2.5 bg-[#6A42C2] hover:bg-[#5A34AD] text-white text-[14px] font-semibold rounded-lg border-none cursor-pointer transition-colors" @click="salvarTipoEscola">
              {{ editandoTipoEscola !== null ? 'Salvar alterações' : 'Criar tipo' }}
            </button>
            <button class="px-4 py-2.5 border border-[#E5E7EB] text-[14px] text-[#6B7280] rounded-lg bg-white cursor-pointer hover:bg-gray-50 transition-colors" @click="modalTipoEscolaAberto = false">
              Cancelar
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </div>
</template>
