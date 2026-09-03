import { defineStore } from 'pinia'
import { api } from '@/services/api'

export interface RankingAluno {
  posicao: number
  hash: string
  nome: string
  personagem: string | null
  escola: string | null
  escola_hash: string | null
  municipio: string | null
  municipio_hash: string | null
  ano: string | null
  ano_label: string | null
  xp: number
  eu: boolean
}

export interface RankingOpcaoMunicipio {
  hash: string
  nome: string
  uf: string
}

export interface RankingOpcaoEscola {
  hash: string
  nome: string
  municipio_hash: string | null
}

interface RankingResposta {
  atual_hash: string | null
  total: number
  dados: RankingAluno[]
  filtros: {
    municipios: RankingOpcaoMunicipio[]
    escolas: RankingOpcaoEscola[]
  }
}

export const useRankingStore = defineStore('ranking', {
  state: () => ({
    atualHash: null as string | null,
    total: 0,
    dados: [] as RankingAluno[],
    municipios: [] as RankingOpcaoMunicipio[],
    escolas: [] as RankingOpcaoEscola[],
    carregando: false,
    erro: '',
  }),
  actions: {
    async carregar() {
      this.carregando = true
      this.erro = ''
      try {
        const r = await api.get<RankingResposta>('/ranking')
        this.atualHash = r.atual_hash
        this.total = r.total
        this.dados = r.dados
        this.municipios = r.filtros.municipios
        this.escolas = r.filtros.escolas
      } catch (e: unknown) {
        const err = e as { error?: string }
        this.erro = err?.error ?? 'Não foi possível carregar o ranking.'
        this.dados = []
      } finally {
        this.carregando = false
      }
    },
  },
})
