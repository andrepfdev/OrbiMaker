import { defineStore } from 'pinia'
import { api } from '@/services/api'

export interface EscolaOpcao {
  hash: string
  nome: string
}

export interface TipoEscola {
  hash: string
  tipo: string
}

export interface EscolaFormData {
  nome: string
  municipioHash: string | null
  codigo: string
  inep: string | null
  tipoHash: string | null
  etapaHash: string | null
  diretor: string
  bairro: string
  endereco: string
  telefone: string
  totalAlunos: number
  ativo: boolean
}

export interface Escola {
  hash: string
  nome: string
  municipioHash?: string | null
  municipio_nome?: string
  escola_code: string | null
  inep_code: string | null
  tipoHash: string | null
  tipo_nome?: string
  etapaHash: string | null
  etapa_nome?: string
  total_estudantes: number
  status: 'active' | 'inactive'
  endereco: string | null
  regiao: string | null
  telefone: string | null
  gestor: string | null
}

export const useEscolasStore = defineStore('escolas', {
  state: () => ({
    escolas: [] as Escola[],
    opcoes: [] as EscolaOpcao[],
    carregando: false,
    erro: null as string | null,
  }),

  getters: {
    escolasAtivas: (state) => state.escolas.filter((e) => e.status === 'active'),
    escolasOrdenadas: (state) => [...state.escolas].sort((a, b) => a.nome.localeCompare(b.nome)),
    buscarPorHash: (state) => (hash: string) => state.escolas.find((e) => e.hash === hash) ?? null,
  },

  actions: {
    async carregarEscolas() {
      this.carregando = true
      this.erro = null
      try {
        const res = await api.get<{ data: Escola[] }>('/escolas?per_page=1000')
        this.escolas = res.data
      } catch (error) {
        this.erro = 'Não foi possível carregar as escolas.'
        throw error
      } finally {
        this.carregando = false
      }
    },

    async carregarOpcoes() {
      if (this.opcoes.length > 0) return
      this.carregando = true
      this.erro = null
      try {
        const res = await api.get<EscolaOpcao[]>('/escolas/opcoes')
        this.opcoes = res
      } catch (error) {
        this.erro = 'Não foi possível carregar as escolas.'
        throw error
      } finally {
        this.carregando = false
      }
    },

    async buscarEscola(hash: string) {
      this.carregando = true
      this.erro = null
      try {
        const escola = await api.get<Escola>(`/escolas/${hash}`)
        return escola
      } catch (error) {
        this.erro = 'Não foi possível carregar a escola.'
        throw error
      } finally {
        this.carregando = false
      }
    },

    async remover(hash: string) {
      await api.delete(`/escolas/${hash}`)
      this.escolas = this.escolas.filter((e) => e.hash !== hash)
    },

    async toggleAtivo(hash: string) {
      const escola = this.escolas.find((e) => e.hash === hash)
      if (!escola) return
      const novoStatus = escola.status === 'active' ? 'inactive' : 'active'
      await api.put(`/escolas/${hash}`, { ativo: novoStatus === 'active' })
      escola.status = novoStatus
    },

    async criar(dados: EscolaFormData) {
      const payload = {
        nome: dados.nome,
        municipioHash: dados.municipioHash,
        codigo: dados.codigo,
        inep: dados.inep,
        tipoHash: dados.tipoHash,
        etapaHash: dados.etapaHash,
        diretor: dados.diretor,
        bairro: dados.bairro,
        endereco: dados.endereco,
        telefone: dados.telefone,
        totalAlunos: dados.totalAlunos,
        ativo: dados.ativo,
      }
      const escola = await api.post<Escola>('/escolas', payload)
      this.escolas.push(escola)
      return escola
    },

    async atualizar(hash: string, dados: EscolaFormData) {
      const payload = {
        nome: dados.nome,
        municipioHash: dados.municipioHash,
        codigo: dados.codigo,
        inep: dados.inep,
        tipoHash: dados.tipoHash,
        etapaHash: dados.etapaHash,
        diretor: dados.diretor,
        bairro: dados.bairro,
        endereco: dados.endereco,
        telefone: dados.telefone,
        totalAlunos: dados.totalAlunos,
        ativo: dados.ativo,
      }
      const escola = await api.put<Escola>(`/escolas/${hash}`, payload)
      const idx = this.escolas.findIndex((e) => e.hash === hash)
      if (idx !== -1) this.escolas[idx] = escola
      return escola
    },
  },
})
