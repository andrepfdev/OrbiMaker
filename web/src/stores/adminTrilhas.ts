import { defineStore } from 'pinia'
import { ref } from 'vue'
import { api } from '@/services/api'

// ── Tipos ──────────────────────────────────────────────────────────────────

export interface AdminMaterial {
  hash: string
  moduloHash: string
  titulo: string
  descricao: string | null
  tipo: 'video' | 'texto' | 'arquivo'
  url: string | null
  conteudo_html: string | null
  duracao: string | null
  ordem_exibicao: number
  created_at: string
  updated_at: string
}

export interface AdminAvaliacaoResumo {
  hash: string
  titulo: string
  nota_minima: number
  tentativas_max: number
  tipo: 'quiz' | 'prova'
  total_questoes: number
}

export interface AdminModulo {
  hash: string
  trilhaHash: string
  titulo: string
  descricao: string | null
  ordem_exibicao: number
  status: 'ativo' | 'inativo'
  created_at: string
  updated_at: string
  materiais?: AdminMaterial[]
  avaliacao?: AdminAvaliacaoResumo | null
}

export interface AdminTrilha {
  hash: string
  titulo: string
  descricao: string | null
  // Presentes apenas na resposta de GET /admin/trilhas/:hash (edição)
  areaHash?: string | null
  etapaHash?: string | null
  criadoHash?: string | null
  // Presentes apenas na resposta de GET /admin/trilhas (listagem)
  area?: string
  etapa?: string
  areaColor?: string | null
  formador?: string
  formadorId?: string | null
  area_conhecimento_id?: number
  etapa_ensino_id?: number
  totalAulas?: number
  slug: string
  area_color: string | null
  publicada: boolean | number
  restrita: boolean | number
  duracao: string | null
  capa_url: string | null
  created_at: string
  updated_at: string
  totalModulos?: number
  totalInscritos?: number
  progressoMedio?: number
  modulos?: AdminModulo[]
}

export type TrilhaFormData = {
  titulo: string
  descricao?: string
  area_conhecimento_id?: number | null
  etapa_ensino_id?: number | null
  duracao?: string
  publicada?: boolean
  restrita?: boolean
  status?: string
}

export type ModuloFormData = {
  titulo: string
  descricao?: string
  status?: string
}

export type MaterialFormData = {
  titulo: string
  tipo: 'video' | 'texto' | 'arquivo'
  url?: string
  conteudo_html?: string
  duracao?: string
  descricao?: string
}

// ── Store ──────────────────────────────────────────────────────────────────

export const useAdminTrilhasStore = defineStore('adminTrilhas', () => {
  const trilhas = ref<AdminTrilha[]>([])
  const trilhaAtual = ref<AdminTrilha | null>(null)
  const loading = ref(false)
  const error = ref<string | null>(null)

  // ── Trilhas ──────────────────────────────────────────────────────────────

  async function carregarTrilhas() {
    loading.value = true
    error.value = null
    try {
      trilhas.value = await api.get<AdminTrilha[]>('/admin/trilhas')
    } catch (err: any) {
      error.value = err.message || 'Erro ao carregar trilhas'
      throw err
    } finally {
      loading.value = false
    }
  }

  async function carregarTrilha(hash: string) {
    loading.value = true
    error.value = null
    try {
      trilhaAtual.value = await api.get<AdminTrilha>(`/admin/trilhas/${hash}`)
      return trilhaAtual.value
    } catch (err: any) {
      error.value = err.message || 'Erro ao carregar trilha'
      throw err
    } finally {
      loading.value = false
    }
  }

  async function criar(dados: TrilhaFormData) {
    const trilha = await api.post<AdminTrilha>('/trilhas', dados)
    trilhas.value.unshift(trilha)
    trilhaAtual.value = trilha
    return trilha
  }

  async function atualizar(hash: string, dados: TrilhaFormData) {
    const atualizada = await api.put<AdminTrilha>(`/trilhas/${hash}`, dados)
    const idx = trilhas.value.findIndex((t) => t.hash === hash)
    if (idx !== -1) trilhas.value[idx] = { ...trilhas.value[idx], ...atualizada }
    if (trilhaAtual.value?.hash === hash) {
      trilhaAtual.value = { ...trilhaAtual.value, ...atualizada }
    }
    return atualizada
  }

  async function remover(hash: string) {
    await api.delete(`/trilhas/${hash}`)
    trilhas.value = trilhas.value.filter((t) => t.hash !== hash)
    if (trilhaAtual.value?.hash === hash) trilhaAtual.value = null
  }

  async function uploadCapa(hash: string, arquivo: File) {
    const formData = new FormData()
    formData.append('capa', arquivo)
    const res = await api.upload<{ capa_url: string; capa_url_publica: string }>(`/trilhas/${hash}/capa`, formData)
    const url = res.capa_url_publica || `/uploads/trilhas/${res.capa_url}`
    const idx = trilhas.value.findIndex((t) => t.hash === hash)
    if (idx !== -1) trilhas.value[idx]!.capa_url = url
    if (trilhaAtual.value?.hash === hash) trilhaAtual.value.capa_url = url
    return url
  }

  async function removerCapa(hash: string) {
    await api.delete(`/trilhas/${hash}/capa`)
    if (trilhaAtual.value?.hash === hash) trilhaAtual.value.capa_url = null
    const t = trilhas.value.find((t) => t.hash === hash)
    if (t) t.capa_url = null
  }

  async function togglePublicada(hash: string) {
    const trilha = trilhas.value.find((t) => t.hash === hash)
    if (!trilha) return
    const novaPublicada = !trilha.publicada
    await api.put(`/trilhas/${hash}`, { publicada: novaPublicada })
    trilha.publicada = novaPublicada
  }

  // ── Módulos ──────────────────────────────────────────────────────────────

  async function adicionarModulo(trilhaHash: string, dados: ModuloFormData) {
    const modulo = await api.post<AdminModulo>(`/trilhas/${trilhaHash}/modulos`, dados)
    if (trilhaAtual.value?.hash === trilhaHash) {
      if (!trilhaAtual.value.modulos) trilhaAtual.value.modulos = []
      modulo.materiais = []
      trilhaAtual.value.modulos.push(modulo)
    }
    return modulo
  }

  async function atualizarModulo(moduloHash: string, dados: ModuloFormData) {
    const atualizado = await api.put<AdminModulo>(`/modulos/${moduloHash}`, dados)
    if (trilhaAtual.value?.modulos) {
      const idx = trilhaAtual.value.modulos.findIndex((m) => m.hash === moduloHash)
      if (idx !== -1) {
        trilhaAtual.value.modulos[idx] = {
          ...trilhaAtual.value.modulos[idx],
          ...atualizado,
        }
      }
    }
    return atualizado
  }

  async function removerModulo(moduloHash: string) {
    await api.delete(`/modulos/${moduloHash}`)
    if (trilhaAtual.value?.modulos) {
      trilhaAtual.value.modulos = trilhaAtual.value.modulos.filter((m) => m.hash !== moduloHash)
    }
  }

  // ── Materiais ─────────────────────────────────────────────────────────────

  async function adicionarMaterial(moduloHash: string, dados: MaterialFormData) {
    const material = await api.post<AdminMaterial>(`/modulos/${moduloHash}/materiais`, dados)
    if (trilhaAtual.value?.modulos) {
      const modulo = trilhaAtual.value.modulos.find((m) => m.hash === moduloHash)
      if (modulo) {
        if (!modulo.materiais) modulo.materiais = []
        modulo.materiais.push(material)
      }
    }
    return material
  }

  async function atualizarMaterial(materialHash: string, dados: MaterialFormData) {
    const atualizado = await api.put<AdminMaterial>(`/materiais/${materialHash}`, dados)
    if (trilhaAtual.value?.modulos) {
      for (const modulo of trilhaAtual.value.modulos) {
        if (modulo.materiais) {
          const idx = modulo.materiais.findIndex((m) => m.hash === materialHash)
          if (idx !== -1) {
            modulo.materiais[idx] = atualizado
            break
          }
        }
      }
    }
    return atualizado
  }

  async function removerMaterial(materialHash: string) {
    await api.delete(`/materiais/${materialHash}`)
    if (trilhaAtual.value?.modulos) {
      for (const modulo of trilhaAtual.value.modulos) {
        if (modulo.materiais) {
          modulo.materiais = modulo.materiais.filter((m) => m.hash !== materialHash)
        }
      }
    }
  }

  async function uploadArquivoMaterial(materialHash: string, arquivo: File): Promise<string> {
    const formData = new FormData()
    formData.append('arquivo', arquivo)
    const res = await api.upload<{ url: string }>(`/materiais/${materialHash}/arquivo`, formData)
    if (trilhaAtual.value?.modulos) {
      for (const modulo of trilhaAtual.value.modulos) {
        const mat = modulo.materiais?.find((m) => m.hash === materialHash)
        if (mat) {
          mat.url = res.url
          break
        }
      }
    }
    return res.url
  }

  return {
    trilhas,
    trilhaAtual,
    loading,
    error,
    carregarTrilhas,
    carregarTrilha,
    criar,
    atualizar,
    remover,
    uploadCapa,
    removerCapa,
    togglePublicada,
    adicionarModulo,
    atualizarModulo,
    removerModulo,
    adicionarMaterial,
    atualizarMaterial,
    removerMaterial,
    uploadArquivoMaterial,
  }
})
