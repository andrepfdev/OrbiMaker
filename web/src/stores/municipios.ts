import { defineStore } from 'pinia'
import { api } from '@/services/api'

export interface Municipio {
  hash: string
  nome: string
  uf: string
  secretaria: string | null
  status: 'active' | 'inactive'
}

export interface MunicipioOpcao {
  hash: string
  nome: string
  uf: string
}

export interface MunicipioFormData {
  nome: string
  uf: string
  secretaria: string
  ativo: boolean
}

export const useMunicipiosStore = defineStore('municipios', {
  state: () => ({
    municipios: [] as Municipio[],
    opcoes: [] as MunicipioOpcao[],
    carregando: false,
    erro: null as string | null,
  }),

  getters: {
    ordenados: (state) => [...state.municipios].sort((a, b) => a.nome.localeCompare(b.nome)),
  },

  actions: {
    /** Lista pública (para cascatas) — hash, nome, uf. */
    async carregarOpcoes() {
      this.opcoes = await api.get<MunicipioOpcao[]>('/municipios')
    },

    /** Lista completa (admin). */
    async carregar() {
      this.carregando = true
      this.erro = null
      try {
        this.municipios = await api.get<Municipio[]>('/admin/municipios')
      } catch (e) {
        this.erro = e instanceof Error ? e.message : 'Falha ao carregar municípios.'
      } finally {
        this.carregando = false
      }
    },

    async criar(dados: MunicipioFormData) {
      const res = await api.post<{ municipio: Municipio }>('/admin/municipios', dados)
      this.municipios.push(res.municipio)
      return res.municipio
    },

    async atualizar(hash: string, dados: Partial<MunicipioFormData>) {
      const res = await api.put<{ municipio: Municipio }>(`/admin/municipios/${hash}`, dados)
      const i = this.municipios.findIndex((m) => m.hash === hash)
      if (i >= 0) this.municipios[i] = res.municipio
      return res.municipio
    },

    async remover(hash: string) {
      await api.delete(`/admin/municipios/${hash}`)
      this.municipios = this.municipios.filter((m) => m.hash !== hash)
    },
  },
})
