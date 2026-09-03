import { defineStore } from 'pinia'
import { api } from '@/services/api'

export interface RankingEscola {
  nome: string
  alunos: number
  percentual_medio: number
  concluidas: number
}

export interface GestorResumo {
  total_professores: number
  total_alunos: number
  total_escolas: number
  jornadas_em_andamento: number
  jornadas_concluidas: number
  xp_total: number
  ranking_escolas: RankingEscola[]
}

export interface GestorProfessor {
  hash: string
  name: string
  email: string
  status: 'active' | 'inactive'
  escola_nome: string | null
  alunos: number
}

export interface GestorAluno {
  hash: string
  name: string
  email: string
  ano_escolar: string | null
  xp: number
  status: 'active' | 'inactive'
  escola_nome: string | null
  jornadas_total: number
  jornadas_concluidas: number
  percentual_medio: number
}

export type RelatorioPor = 'escola' | 'ano' | 'jornada'

export interface RelatorioLinha {
  rotulo: string
  alunos: number
  percentual_medio: number
  concluidas: number
}

export const useGestorStore = defineStore('gestor', {
  state: () => ({
    resumo: null as GestorResumo | null,
    professores: [] as GestorProfessor[],
    alunos: [] as GestorAluno[],
    relatorio: { por: 'escola' as RelatorioPor, dados: [] as RelatorioLinha[] },
    carregando: false,
    erro: null as string | null,
  }),

  actions: {
    async carregarResumo() {
      this.carregando = true
      this.erro = null
      try {
        this.resumo = await api.get<GestorResumo>('/gestor/resumo')
      } catch (e) {
        this.erro = e instanceof Error ? e.message : 'Falha ao carregar o resumo.'
      } finally {
        this.carregando = false
      }
    },

    async carregarProfessores() {
      this.carregando = true
      this.erro = null
      try {
        const res = await api.get<{ data: GestorProfessor[] }>('/gestor/professores')
        this.professores = res.data
      } catch (e) {
        this.erro = e instanceof Error ? e.message : 'Falha ao carregar professores.'
      } finally {
        this.carregando = false
      }
    },

    async carregarAlunos() {
      this.carregando = true
      this.erro = null
      try {
        const res = await api.get<{ data: GestorAluno[] }>('/gestor/alunos')
        this.alunos = res.data
      } catch (e) {
        this.erro = e instanceof Error ? e.message : 'Falha ao carregar alunos.'
      } finally {
        this.carregando = false
      }
    },

    async carregarRelatorio(por: RelatorioPor) {
      this.carregando = true
      this.erro = null
      try {
        this.relatorio = await api.get<{ por: RelatorioPor; dados: RelatorioLinha[] }>(
          `/gestor/relatorios?por=${por}`,
        )
      } catch (e) {
        this.erro = e instanceof Error ? e.message : 'Falha ao carregar o relatório.'
      } finally {
        this.carregando = false
      }
    },
  },
})
