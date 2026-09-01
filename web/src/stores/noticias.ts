import { defineStore } from 'pinia'
import { ref } from 'vue'
import { api } from '@/services/api'

export interface Noticia {
  hash: string
  tipo: 'Evento' | 'Material novo' | 'Webinar gravado' | 'Aviso' | 'Resultado'
  titulo: string
  descricao: string | null
  corpo: string | null
  capa_url: string | null
  capa_url_publica: string | null
  publicada: boolean
  destaque: boolean
  data_publicacao: string | null
  criadoHash?: string
  anterior?: { hash: string; titulo: string } | null
  proximo?: { hash: string; titulo: string } | null
  created_at?: string
  updated_at?: string
}

interface NoticiaPaginada {
  data: Noticia[]
  meta: {
    current_page: number
    per_page: number
    total: number
    last_page: number
  }
}

export function tipoNoticiaColor(tipo: string): string {
  const map: Record<string, string> = {
    'Evento': 'orange',
    'Material novo': 'green',
    'Webinar gravado': 'amber',
    'Aviso': 'blue',
    'Resultado': 'purple',
  }
  return map[tipo] ?? 'gray'
}

export function formatarDataNoticia(data: string | null): string {
  if (!data) return ''
  return new Date(data + 'T00:00:00').toLocaleDateString('pt-BR', {
    day: '2-digit',
    month: 'long',
    year: 'numeric',
  })
}

export const useNoticiasStore = defineStore('noticias', () => {
  const noticias = ref<Noticia[]>([])
  const noticiaAtual = ref<Noticia | null>(null)
  const meta = ref({ current_page: 1, per_page: 12, total: 0, last_page: 1 })
  const carregando = ref(false)
  const erro = ref<string | null>(null)

  async function carregarNoticias(params: Record<string, string | number> = {}) {
    carregando.value = true
    erro.value = null
    try {
      const query = new URLSearchParams()
      for (const [k, v] of Object.entries(params)) query.set(k, String(v))
      const res = await api.get<NoticiaPaginada>(`/noticias?${query}`)
      noticias.value = res.data
      meta.value = res.meta
    } catch (e: any) {
      erro.value = e?.message ?? 'Erro ao carregar notícias.'
    } finally {
      carregando.value = false
    }
  }

  async function carregarNoticia(hash: string) {
    carregando.value = true
    erro.value = null
    try {
      noticiaAtual.value = await api.get<Noticia>(`/noticias/${hash}`)
    } catch (e: any) {
      erro.value = e?.message ?? 'Notícia não encontrada.'
      noticiaAtual.value = null
    } finally {
      carregando.value = false
    }
  }

  async function carregarNoticiasAdmin(params: Record<string, string | number> = {}) {
    carregando.value = true
    erro.value = null
    try {
      const query = new URLSearchParams()
      for (const [k, v] of Object.entries(params)) query.set(k, String(v))
      const res = await api.get<NoticiaPaginada>(`/admin/noticias?${query}`)
      noticias.value = res.data
      meta.value = res.meta
    } catch (e: any) {
      erro.value = e?.message ?? 'Erro ao carregar notícias.'
    } finally {
      carregando.value = false
    }
  }

  async function criar(dados: Partial<Noticia>): Promise<Noticia> {
    const res = await api.post<{ message: string; noticia: Noticia }>('/noticias', dados)
    noticias.value.unshift(res.noticia)
    return res.noticia
  }

  async function atualizar(hash: string, dados: Partial<Noticia>): Promise<Noticia> {
    const res = await api.put<{ message: string; noticia: Noticia }>(`/noticias/${hash}`, dados)
    const idx = noticias.value.findIndex((n) => n.hash === hash)
    if (idx !== -1) noticias.value[idx] = res.noticia
    if (noticiaAtual.value?.hash === hash) noticiaAtual.value = res.noticia
    return res.noticia
  }

  async function remover(hash: string) {
    await api.delete(`/noticias/${hash}`)
    noticias.value = noticias.value.filter((n) => n.hash !== hash)
  }

  async function uploadCapa(hash: string, arquivo: File): Promise<{ capa_url: string; capa_url_publica: string }> {
    const form = new FormData()
    form.append('capa', arquivo)
    const res = await api.upload<{ capa_url: string; capa_url_publica: string }>(`/noticias/${hash}/capa`, form)
    const idx = noticias.value.findIndex((n) => n.hash === hash)
    if (idx !== -1) {
      noticias.value[idx]!.capa_url = res.capa_url
      noticias.value[idx]!.capa_url_publica = res.capa_url_publica
    }
    return res
  }

  async function removerCapa(hash: string) {
    await api.delete(`/noticias/${hash}/capa`)
    const idx = noticias.value.findIndex((n) => n.hash === hash)
    if (idx !== -1) { noticias.value[idx]!.capa_url = null; noticias.value[idx]!.capa_url_publica = null }
    if (noticiaAtual.value?.hash === hash) { noticiaAtual.value.capa_url = null; noticiaAtual.value.capa_url_publica = null }
  }

  async function definirDestaque(hash: string) {
    await api.put(`/noticias/${hash}/destaque`, {})
    noticias.value.forEach((n) => { n.destaque = n.hash === hash })
  }

  return {
    noticias,
    noticiaAtual,
    meta,
    carregando,
    erro,
    carregarNoticias,
    carregarNoticia,
    carregarNoticiasAdmin,
    criar,
    atualizar,
    remover,
    uploadCapa,
    removerCapa,
    definirDestaque,
  }
})
