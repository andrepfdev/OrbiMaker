import { defineStore } from 'pinia'
import { api } from '@/services/api'

export interface Inscrito {
  hash: string
  eventoHash: string
  usuarioHash: string
  data_inscricao: string | null
  presente: boolean
  nome: string
  email: string
}

export interface Evento {
  hash: string
  titulo: string
  descricao: string | null
  local: string | null
  modalidade: 'presencial' | 'online' | 'hibrido'
  data_inicio: string | null
  data_fim: string | null
  vagas: number | null
  carga_horaria: number | null
  status: 'rascunho' | 'publicado'
  criadoHash: string
  certificado: boolean
  capa_url?: string | null
  capa_url_publica?: string | null
  inscritos?: number
  inscrito?: boolean
  inscricaoHash?: string | null
  presente?: boolean
  created_at?: string
  updated_at?: string
}

export interface EventoPaginado {
  data: Evento[]
  meta: {
    current_page: number
    per_page: number
    total: number
    last_page: number
  }
}

export const useEventosStore = defineStore('eventos', {
  state: () => ({
    eventos: [] as Evento[],
    eventoAtual: null as Evento | null,
    inscritos: [] as Inscrito[],
    minhasInscricoes: [] as Evento[],
    meta: null as EventoPaginado['meta'] | null,
    carregando: false,
    erro: null as string | null,
  }),

  getters: {
    eventosPublicados: (state) => state.eventos.filter((e) => e.status === 'publicado'),
    eventosOrdenados: (state) =>
      [...state.eventos].sort((a, b) => {
        if (!a.data_inicio) return 1
        if (!b.data_inicio) return -1
        return new Date(a.data_inicio).getTime() - new Date(b.data_inicio).getTime()
      }),
  },

  actions: {
    async carregarEventos(params: Record<string, string | number> = {}) {
      this.carregando = true
      this.erro = null
      try {
        const query = new URLSearchParams(params as Record<string, string>).toString()
        const res = await api.get<EventoPaginado>(`/eventos${query ? `?${query}` : ''}`)
        this.eventos = res.data
        this.meta = res.meta
      } catch (error) {
        this.erro = 'Não foi possível carregar os eventos.'
        throw error
      } finally {
        this.carregando = false
      }
    },

    async carregarEventosAdmin(params: Record<string, string | number> = {}) {
      this.carregando = true
      this.erro = null
      try {
        const query = new URLSearchParams(params as Record<string, string>).toString()
        const res = await api.get<EventoPaginado>(`/admin/eventos${query ? `?${query}` : ''}`)
        this.eventos = res.data
        this.meta = res.meta
      } catch (error) {
        this.erro = 'Não foi possível carregar os eventos.'
        throw error
      } finally {
        this.carregando = false
      }
    },

    async carregarEvento(hash: string) {
      this.carregando = true
      this.erro = null
      try {
        const evento = await api.get<Evento>(`/eventos/${hash}`)
        this.eventoAtual = evento
        return evento
      } catch (error) {
        this.erro = 'Não foi possível carregar o evento.'
        throw error
      } finally {
        this.carregando = false
      }
    },

    async criar(dados: Partial<Evento>) {
      const res = await api.post<{ message: string; evento: Evento }>('/eventos', dados)
      this.eventos.unshift(res.evento)
      return res.evento
    },

    async atualizar(hash: string, dados: Partial<Evento>) {
      const res = await api.put<{ message: string; evento: Evento }>(`/eventos/${hash}`, dados)
      const idx = this.eventos.findIndex((e) => e.hash === hash)
      if (idx !== -1) this.eventos[idx] = res.evento
      if (this.eventoAtual?.hash === hash) this.eventoAtual = res.evento
      return res.evento
    },

    async remover(hash: string) {
      await api.delete(`/eventos/${hash}`)
      this.eventos = this.eventos.filter((e) => e.hash !== hash)
    },

    async toggleStatus(hash: string) {
      const evento = this.eventos.find((e) => e.hash === hash)
      if (!evento) return
      const novoStatus = evento.status === 'publicado' ? 'rascunho' : 'publicado'
      await this.atualizar(hash, { status: novoStatus })
    },

    async inscrever(eventoHash: string) {
      const res = await api.post<{ message: string; inscricao: { hash: string } }>(
        `/eventos/${eventoHash}/inscrever`,
      )
      await this.carregarEvento(eventoHash)
      return res
    },

    async cancelarInscricao(eventoHash: string) {
      await api.delete(`/eventos/${eventoHash}/cancelar`)
      await this.carregarEvento(eventoHash)
    },

    async carregarMinhasInscricoes() {
      this.carregando = true
      this.erro = null
      try {
        const res = await api.get<Evento[]>('/minhas-inscricoes-eventos')
        this.minhasInscricoes = res
      } catch (error) {
        this.erro = 'Não foi possível carregar suas inscrições.'
        throw error
      } finally {
        this.carregando = false
      }
    },

    async listarInscritos(eventoHash: string) {
      const res = await api.get<{ inscritos: Inscrito[]; total: number }>(
        `/eventos/${eventoHash}/inscritos`,
      )
      this.inscritos = res.inscritos
      return res
    },

    async marcarPresenca(inscritoHash: string) {
      const idx = this.inscritos.findIndex((i) => i.hash === inscritoHash)
      if (idx === -1) return

      const inscrito = this.inscritos[idx]!
      const anteriorPresente = inscrito.presente

      this.inscritos.splice(idx, 1, { ...inscrito, presente: !anteriorPresente })

      try {
        const res = await api.put<{ presente: boolean }>(`/inscritos/${inscritoHash}/presenca`)
        this.inscritos.splice(idx, 1, { ...this.inscritos[idx]!, presente: res.presente })
        return res
      } catch (e) {
        this.inscritos.splice(idx, 1, { ...this.inscritos[idx]!, presente: anteriorPresente })
        throw e
      }
    },

    async uploadCapa(hash: string, arquivo: File) {
      const formData = new FormData()
      formData.append('capa', arquivo)
      const res = await api.upload<{ capa_url: string; capa_url_publica: string }>(
        `/eventos/${hash}/capa`,
        formData,
      )
      const aplicar = (e: Evento) => {
        e.capa_url = res.capa_url
        e.capa_url_publica = res.capa_url_publica
      }
      const evento = this.eventos.find((e) => e.hash === hash)
      if (evento) aplicar(evento)
      if (this.eventoAtual?.hash === hash) aplicar(this.eventoAtual)
      return res
    },

    async removerCapa(hash: string) {
      await api.delete(`/eventos/${hash}/capa`)
      const limpar = (e: Evento) => {
        e.capa_url = null
        e.capa_url_publica = null
      }
      const evento = this.eventos.find((e) => e.hash === hash)
      if (evento) limpar(evento)
      if (this.eventoAtual?.hash === hash) limpar(this.eventoAtual)
    },
  },
})
