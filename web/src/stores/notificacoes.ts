import { defineStore } from 'pinia'
import { api } from '@/services/api'

export interface Notificacao {
  hash: string
  tipo: string
  titulo: string
  mensagem: string
  link: string | null
  lida: boolean
  lidaEm: string | null
  createdAt: string
}

interface NotificacaoApi {
  hash: string
  tipo: string
  titulo: string
  mensagem: string
  link: string | null
  lida: boolean
  lida_em: string | null
  created_at: string
}

interface MetaApi { current_page: number; per_page: number; total: number; last_page: number }

function mapItem(n: NotificacaoApi): Notificacao {
  return {
    hash: n.hash,
    tipo: n.tipo,
    titulo: n.titulo,
    mensagem: n.mensagem,
    link: n.link,
    lida: n.lida,
    lidaEm: n.lida_em,
    createdAt: n.created_at,
  }
}

export const useNotificacoesStore = defineStore('notificacoes', {
  state: () => ({
    itens: [] as Notificacao[],
    total: 0,
    contagem: 0,
    carregando: false,
  }),

  actions: {
    async carregarContagem() {
      try {
        const r = await api.get<{ contagem: number }>('/notificacoes/nao-lidas/contagem')
        this.contagem = r.contagem
      } catch {
        /* silencioso — é polling */
      }
    },

    async carregar(opts: { page?: number; apenasNaoLidas?: boolean } = {}) {
      this.carregando = true
      try {
        const qs = new URLSearchParams()
        qs.set('page', String(opts.page ?? 1))
        qs.set('per_page', '20')
        if (opts.apenasNaoLidas) qs.set('apenas_nao_lidas', '1')
        const r = await api.get<{ data: NotificacaoApi[]; meta: MetaApi }>(`/notificacoes?${qs}`)
        this.itens = r.data.map(mapItem)
        this.total = r.meta.total
      } catch {
        this.itens = []
      } finally {
        this.carregando = false
      }
    },

    async marcarLida(hash: string) {
      const item = this.itens.find((n) => n.hash === hash)
      if (item && item.lida) return
      try {
        await api.put(`/notificacoes/${hash}/lida`)
        if (item) item.lida = true
        this.contagem = Math.max(0, this.contagem - 1)
      } catch {
        /* mantém como não lida */
      }
    },

    async marcarTodasLidas() {
      try {
        await api.put('/notificacoes/lidas')
        this.itens.forEach((n) => (n.lida = true))
        this.contagem = 0
      } catch {
        /* noop */
      }
    },
  },
})
