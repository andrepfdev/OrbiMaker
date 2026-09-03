import { defineStore } from 'pinia'
import { api } from '@/services/api'

export interface Aluno {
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
  ultimo_acesso: string | null
}

export interface AlunoImportado {
  nome: string
  email: string
  senha_temporaria: string
}

export interface AlunoIgnorado {
  email: string
  motivo: string
}

export interface ImportacaoResultado {
  message: string
  criados: AlunoImportado[]
  ignorados: AlunoIgnorado[]
}

export interface AlunoNovo {
  nome: string
  email: string
  ano_escolar: string
}

export interface JornadaProgresso {
  jornada: string
  jornada_hash: string
  percentual_conclusao: number
  data_inscricao: string | null
  ultimo_acesso: string | null
}

export interface ProgressoAluno {
  aluno: { hash: string; name: string; email: string; ano_escolar: string | null; xp: number }
  jornadas: JornadaProgresso[]
}

export const useAlunosStore = defineStore('alunos', {
  state: () => ({
    alunos: [] as Aluno[],
    carregando: false,
    erro: null as string | null,
  }),

  getters: {
    ordenados: (state) => [...state.alunos].sort((a, b) => a.name.localeCompare(b.name)),
  },

  actions: {
    async carregar(filtros: { ano?: string | null; escola?: string | null } = {}) {
      this.carregando = true
      this.erro = null
      try {
        const params = new URLSearchParams()
        if (filtros.ano) params.set('ano', filtros.ano)
        if (filtros.escola) params.set('escola', filtros.escola)
        const qs = params.toString()
        const res = await api.get<{ data: Aluno[] }>(`/alunos${qs ? `?${qs}` : ''}`)
        this.alunos = res.data
      } catch (e) {
        this.erro = e instanceof Error ? e.message : 'Falha ao carregar alunos.'
      } finally {
        this.carregando = false
      }
    },

    async progresso(hash: string): Promise<ProgressoAluno> {
      return api.get<ProgressoAluno>(`/alunos/${hash}/progresso`)
    },

    async importar(alunos: AlunoNovo[]): Promise<ImportacaoResultado> {
      const res = await api.post<ImportacaoResultado>('/alunos/importar', { alunos })
      await this.carregar()
      return res
    },
  },
})
