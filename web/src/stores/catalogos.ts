import { defineStore } from 'pinia'
import { ref } from 'vue'
import { api } from '@/services/api'

// ── Tipos ──────────────────────────────────────────────────────────────────

export interface AreaConhecimento {
  hash: string
  label: string
  color: string
  ativa: boolean
}

export interface EtapaEnsino {
  hash: string
  label: string
  ordem: number
  ativa: boolean
}

export interface TipoEscola {
  hash: string
  label: string
  ativa: boolean
}

// ── Cores disponíveis ──────────────────────────────────────────────────────

export const coresDisponiveis: { color: string; label: string; classes: string }[] = [
  { color: 'red',    label: 'Vermelho', classes: 'bg-red-100 border-red-300 text-red-700' },
  { color: 'orange', label: 'Laranja',  classes: 'bg-violet-100 border-violet-300 text-violet-700' },
  { color: 'amber',  label: 'Âmbar',   classes: 'bg-amber-100 border-amber-300 text-amber-700' },
  { color: 'yellow', label: 'Amarelo',  classes: 'bg-yellow-100 border-yellow-300 text-yellow-700' },
  { color: 'green',  label: 'Verde',    classes: 'bg-green-100 border-green-300 text-green-700' },
  { color: 'teal',   label: 'Teal',     classes: 'bg-teal-100 border-teal-300 text-teal-700' },
  { color: 'blue',   label: 'Azul',     classes: 'bg-blue-100 border-blue-300 text-blue-700' },
  { color: 'violet', label: 'Violeta',  classes: 'bg-violet-100 border-violet-300 text-violet-700' },
  { color: 'purple', label: 'Roxo',     classes: 'bg-purple-100 border-purple-300 text-purple-700' },
  { color: 'pink',   label: 'Rosa',     classes: 'bg-pink-100 border-pink-300 text-pink-700' },
  { color: 'slate',  label: 'Cinza',    classes: 'bg-slate-100 border-slate-300 text-slate-700' },
]

// ── Mapeamento API → store ─────────────────────────────────────────────────

interface AreaConhecimentoApi { hash: string; area: string; cor: string | null; status: string }
interface EtapaEnsinoApi      { hash: string; etapa: string; status: string }
interface TipoEscolaApi       { hash: string; tipo: string; status: string }

function areaFromApi(a: AreaConhecimentoApi): AreaConhecimento {
  return { hash: a.hash, label: a.area, color: a.cor ?? 'slate', ativa: a.status === 'active' }
}

function etapaFromApi(e: EtapaEnsinoApi, index: number): EtapaEnsino {
  return { hash: e.hash, label: e.etapa, ordem: index + 1, ativa: e.status === 'active' }
}

function tipoFromApi(t: TipoEscolaApi): TipoEscola {
  return { hash: t.hash, label: t.tipo, ativa: t.status === 'active' }
}

// ── Store ──────────────────────────────────────────────────────────────────

export const useCatalogosStore = defineStore('catalogos', () => {
  const areas        = ref<AreaConhecimento[]>([])
  const etapas       = ref<EtapaEnsino[]>([])
  const tiposEscola  = ref<TipoEscola[]>([])
  const loadingAreas  = ref(false)
  const loadingEtapas = ref(false)
  const loadingTipos  = ref(false)

  const areasAtivas       = () => areas.value.filter(a => a.ativa)
  const etapasAtivas      = () => etapas.value.filter(e => e.ativa).sort((a, b) => a.ordem - b.ordem)
  const tiposEscolaAtivos = () => tiposEscola.value.filter(t => t.ativa)

  // ── Áreas de Conhecimento (API) ────────────────────────────────────────
  async function carregarAreas() {
    loadingAreas.value = true
    try {
      const lista = await api.get<AreaConhecimentoApi[]>('/areas-conhecimento')
      areas.value = lista.map(areaFromApi)
    } finally {
      loadingAreas.value = false
    }
  }

  async function criarArea(payload: Omit<AreaConhecimento, 'hash'>) {
    const criada = await api.post<AreaConhecimentoApi>('/areas-conhecimento', {
      area:   payload.label,
      cor:    payload.color,
      status: payload.ativa ? 'active' : 'inactive',
    })
    areas.value.push(areaFromApi(criada))
  }

  async function atualizarArea(hash: string, payload: Partial<Omit<AreaConhecimento, 'hash'>>) {
    const body: Record<string, unknown> = {}
    if (payload.label !== undefined) body.area   = payload.label
    if (payload.color !== undefined) body.cor    = payload.color
    if (payload.ativa !== undefined) body.status = payload.ativa ? 'active' : 'inactive'

    const atualizada = await api.put<AreaConhecimentoApi>(`/areas-conhecimento/${hash}`, body)
    const idx = areas.value.findIndex(a => a.hash === hash)
    if (idx !== -1) areas.value[idx] = areaFromApi(atualizada)
  }

  async function removerArea(hash: string) {
    await api.delete(`/areas-conhecimento/${hash}`)
    areas.value = areas.value.filter(a => a.hash !== hash)
  }

  async function toggleArea(hash: string) {
    const area = areas.value.find(a => a.hash === hash)
    if (!area) return
    await atualizarArea(hash, { ativa: !area.ativa })
  }

  // ── Etapas de Ensino (API) ─────────────────────────────────────────────
  async function carregarEtapas() {
    loadingEtapas.value = true
    try {
      const lista = await api.get<EtapaEnsinoApi[]>('/etapas-ensino')
      etapas.value = lista.map(etapaFromApi)
    } finally {
      loadingEtapas.value = false
    }
  }

  async function criarEtapa(payload: Omit<EtapaEnsino, 'hash'>) {
    const criada = await api.post<EtapaEnsinoApi>('/etapas-ensino', {
      etapa:  payload.label,
      status: payload.ativa ? 'active' : 'inactive',
    })
    const ordem = etapas.value.length + 1
    etapas.value.push(etapaFromApi(criada, ordem - 1))
  }

  async function atualizarEtapa(hash: string, payload: Partial<Omit<EtapaEnsino, 'hash'>>) {
    const body: Record<string, unknown> = {}
    if (payload.label !== undefined) body.etapa  = payload.label
    if (payload.ativa !== undefined) body.status = payload.ativa ? 'active' : 'inactive'

    const atualizada = await api.put<EtapaEnsinoApi>(`/etapas-ensino/${hash}`, body)
    const idx = etapas.value.findIndex(e => e.hash === hash)
    if (idx !== -1) etapas.value[idx] = { ...etapas.value[idx]!, ...etapaFromApi(atualizada, idx) }
  }

  async function removerEtapa(hash: string) {
    await api.delete(`/etapas-ensino/${hash}`)
    etapas.value = etapas.value.filter(e => e.hash !== hash)
  }

  async function toggleEtapa(hash: string) {
    const etapa = etapas.value.find(e => e.hash === hash)
    if (!etapa) return
    await atualizarEtapa(hash, { ativa: !etapa.ativa })
  }

  // ── Tipos de Escola (API) ──────────────────────────────────────────────
  async function carregarTiposEscola() {
    loadingTipos.value = true
    try {
      const lista = await api.get<TipoEscolaApi[]>('/tipo-escolas')
      tiposEscola.value = lista.map(tipoFromApi)
    } finally {
      loadingTipos.value = false
    }
  }

  async function criarTipoEscola(payload: Omit<TipoEscola, 'hash'>) {
    const criado = await api.post<TipoEscolaApi>('/tipo-escolas', {
      tipo:   payload.label,
      status: payload.ativa ? 'active' : 'inactive',
    })
    tiposEscola.value.push(tipoFromApi(criado))
  }

  async function atualizarTipoEscola(hash: string, payload: Partial<Omit<TipoEscola, 'hash'>>) {
    const body: Record<string, unknown> = {}
    if (payload.label  !== undefined) body.tipo   = payload.label
    if (payload.ativa  !== undefined) body.status = payload.ativa ? 'active' : 'inactive'

    const atualizado = await api.put<TipoEscolaApi>(`/tipo-escolas/${hash}`, body)
    const idx = tiposEscola.value.findIndex(t => t.hash === hash)
    if (idx !== -1) tiposEscola.value[idx] = tipoFromApi(atualizado)
  }

  async function removerTipoEscola(hash: string) {
    await api.delete(`/tipo-escolas/${hash}`)
    tiposEscola.value = tiposEscola.value.filter(t => t.hash !== hash)
  }

  async function toggleTipoEscola(hash: string) {
    const tipo = tiposEscola.value.find(t => t.hash === hash)
    if (!tipo) return
    await atualizarTipoEscola(hash, { ativa: !tipo.ativa })
  }

  return {
    areas, etapas, tiposEscola,
    loadingAreas, loadingEtapas, loadingTipos,
    areasAtivas, etapasAtivas, tiposEscolaAtivos,
    carregarAreas, criarArea, atualizarArea, removerArea, toggleArea,
    carregarEtapas, criarEtapa, atualizarEtapa, removerEtapa, toggleEtapa,
    carregarTiposEscola, criarTipoEscola, atualizarTipoEscola, removerTipoEscola, toggleTipoEscola,
  }
})
