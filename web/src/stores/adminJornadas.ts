import { defineStore } from 'pinia'
import { ref } from 'vue'
import { api } from '@/services/api'

// ── Tipos ──────────────────────────────────────────────────────────────────

export interface AdminMaterial {
  hash: string
  missaoHash: string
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

export interface AdminMissao {
  hash: string
  jornadaHash: string
  titulo: string
  descricao: string | null
  ordem_exibicao: number
  status: 'ativo' | 'inativo'
  created_at: string
  updated_at: string
  materiais?: AdminMaterial[]
  avaliacao?: AdminAvaliacaoResumo | null
}

export interface AdminJornada {
  hash: string
  titulo: string
  descricao: string | null
  // Presentes apenas na resposta de GET /admin/jornadas/:hash (edição)
  areaHash?: string | null
  etapaHash?: string | null
  criadoHash?: string | null
  // Presentes apenas na resposta de GET /admin/jornadas (listagem)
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
  totalMissoes?: number
  totalInscritos?: number
  progressoMedio?: number
  missoes?: AdminMissao[]
}

export type JornadaFormData = {
  titulo: string
  descricao?: string
  area_conhecimento_id?: number | null
  etapa_ensino_id?: number | null
  duracao?: string
  publicada?: boolean
  restrita?: boolean
  status?: string
}

export type MissaoFormData = {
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

export const useAdminJornadasStore = defineStore('adminJornadas', () => {
  const jornadas = ref<AdminJornada[]>([])
  const jornadaAtual = ref<AdminJornada | null>(null)
  const loading = ref(false)
  const error = ref<string | null>(null)

  // ── Jornadas ──────────────────────────────────────────────────────────────

  async function carregarJornadas() {
    loading.value = true
    error.value = null
    try {
      jornadas.value = await api.get<AdminJornada[]>('/admin/jornadas')
    } catch (err: any) {
      error.value = err.message || 'Erro ao carregar jornadas'
      throw err
    } finally {
      loading.value = false
    }
  }

  async function carregarJornada(hash: string) {
    loading.value = true
    error.value = null
    try {
      jornadaAtual.value = await api.get<AdminJornada>(`/admin/jornadas/${hash}`)
      return jornadaAtual.value
    } catch (err: any) {
      error.value = err.message || 'Erro ao carregar jornada'
      throw err
    } finally {
      loading.value = false
    }
  }

  async function criar(dados: JornadaFormData) {
    const jornada = await api.post<AdminJornada>('/jornadas', dados)
    jornadas.value.unshift(jornada)
    jornadaAtual.value = jornada
    return jornada
  }

  async function atualizar(hash: string, dados: JornadaFormData) {
    const atualizada = await api.put<AdminJornada>(`/jornadas/${hash}`, dados)
    const idx = jornadas.value.findIndex((t) => t.hash === hash)
    if (idx !== -1) jornadas.value[idx] = { ...jornadas.value[idx], ...atualizada }
    if (jornadaAtual.value?.hash === hash) {
      jornadaAtual.value = { ...jornadaAtual.value, ...atualizada }
    }
    return atualizada
  }

  async function remover(hash: string) {
    await api.delete(`/jornadas/${hash}`)
    jornadas.value = jornadas.value.filter((t) => t.hash !== hash)
    if (jornadaAtual.value?.hash === hash) jornadaAtual.value = null
  }

  async function uploadCapa(hash: string, arquivo: File) {
    const formData = new FormData()
    formData.append('capa', arquivo)
    const res = await api.upload<{ capa_url: string; capa_url_publica: string }>(`/jornadas/${hash}/capa`, formData)
    const url = res.capa_url_publica || `/uploads/jornadas/${res.capa_url}`
    const idx = jornadas.value.findIndex((t) => t.hash === hash)
    if (idx !== -1) jornadas.value[idx]!.capa_url = url
    if (jornadaAtual.value?.hash === hash) jornadaAtual.value.capa_url = url
    return url
  }

  async function removerCapa(hash: string) {
    await api.delete(`/jornadas/${hash}/capa`)
    if (jornadaAtual.value?.hash === hash) jornadaAtual.value.capa_url = null
    const t = jornadas.value.find((t) => t.hash === hash)
    if (t) t.capa_url = null
  }

  async function togglePublicada(hash: string) {
    const jornada = jornadas.value.find((t) => t.hash === hash)
    if (!jornada) return
    const novaPublicada = !jornada.publicada
    await api.put(`/jornadas/${hash}`, { publicada: novaPublicada })
    jornada.publicada = novaPublicada
  }

  // ── Missões ──────────────────────────────────────────────────────────────

  async function adicionarMissao(jornadaHash: string, dados: MissaoFormData) {
    const missao = await api.post<AdminMissao>(`/jornadas/${jornadaHash}/missoes`, dados)
    if (jornadaAtual.value?.hash === jornadaHash) {
      if (!jornadaAtual.value.missoes) jornadaAtual.value.missoes = []
      missao.materiais = []
      jornadaAtual.value.missoes.push(missao)
    }
    return missao
  }

  async function atualizarMissao(missaoHash: string, dados: MissaoFormData) {
    const atualizado = await api.put<AdminMissao>(`/missoes/${missaoHash}`, dados)
    if (jornadaAtual.value?.missoes) {
      const idx = jornadaAtual.value.missoes.findIndex((m) => m.hash === missaoHash)
      if (idx !== -1) {
        jornadaAtual.value.missoes[idx] = {
          ...jornadaAtual.value.missoes[idx],
          ...atualizado,
        }
      }
    }
    return atualizado
  }

  async function removerMissao(missaoHash: string) {
    await api.delete(`/missoes/${missaoHash}`)
    if (jornadaAtual.value?.missoes) {
      jornadaAtual.value.missoes = jornadaAtual.value.missoes.filter((m) => m.hash !== missaoHash)
    }
  }

  // ── Materiais ─────────────────────────────────────────────────────────────

  async function adicionarMaterial(missaoHash: string, dados: MaterialFormData) {
    const material = await api.post<AdminMaterial>(`/missoes/${missaoHash}/materiais`, dados)
    if (jornadaAtual.value?.missoes) {
      const missao = jornadaAtual.value.missoes.find((m) => m.hash === missaoHash)
      if (missao) {
        if (!missao.materiais) missao.materiais = []
        missao.materiais.push(material)
      }
    }
    return material
  }

  async function atualizarMaterial(materialHash: string, dados: MaterialFormData) {
    const atualizado = await api.put<AdminMaterial>(`/materiais/${materialHash}`, dados)
    if (jornadaAtual.value?.missoes) {
      for (const missao of jornadaAtual.value.missoes) {
        if (missao.materiais) {
          const idx = missao.materiais.findIndex((m) => m.hash === materialHash)
          if (idx !== -1) {
            missao.materiais[idx] = atualizado
            break
          }
        }
      }
    }
    return atualizado
  }

  async function removerMaterial(materialHash: string) {
    await api.delete(`/materiais/${materialHash}`)
    if (jornadaAtual.value?.missoes) {
      for (const missao of jornadaAtual.value.missoes) {
        if (missao.materiais) {
          missao.materiais = missao.materiais.filter((m) => m.hash !== materialHash)
        }
      }
    }
  }

  async function uploadArquivoMaterial(materialHash: string, arquivo: File): Promise<string> {
    const formData = new FormData()
    formData.append('arquivo', arquivo)
    const res = await api.upload<{ url: string }>(`/materiais/${materialHash}/arquivo`, formData)
    if (jornadaAtual.value?.missoes) {
      for (const missao of jornadaAtual.value.missoes) {
        const mat = missao.materiais?.find((m) => m.hash === materialHash)
        if (mat) {
          mat.url = res.url
          break
        }
      }
    }
    return res.url
  }

  return {
    jornadas,
    jornadaAtual,
    loading,
    error,
    carregarJornadas,
    carregarJornada,
    criar,
    atualizar,
    remover,
    uploadCapa,
    removerCapa,
    togglePublicada,
    adicionarMissao,
    atualizarMissao,
    removerMissao,
    adicionarMaterial,
    atualizarMaterial,
    removerMaterial,
    uploadArquivoMaterial,
  }
})
