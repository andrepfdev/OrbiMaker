import { defineStore } from 'pinia'
import { ref } from 'vue'
import { api } from '@/services/api'

export interface BannerCta {
  label: string
  href: string
  primary: boolean
}

export interface Banner {
  hash: string
  badge: string | null
  titulo_linha1: string
  titulo_destaque: string
  titulo_linha3: string
  descricao: string | null
  imagem: string | null
  imagem_url: string | null
  gradient_overlay: string
  ctas: BannerCta[] | null
  ordem: number
  ativo: boolean
}

export const useBannersStore = defineStore('banners', () => {
  const banners = ref<Banner[]>([])
  const loading = ref(false)
  const error = ref<string | null>(null)

  async function fetchTodos() {
    loading.value = true
    error.value = null
    try {
      banners.value = await api.get<Banner[]>('/banners/todos')
    } catch (err: any) {
      error.value = err.message || 'Erro ao carregar banners'
      throw err
    } finally {
      loading.value = false
    }
  }

  async function fetchAtivos() {
    loading.value = true
    error.value = null
    try {
      banners.value = await api.get<Banner[]>('/banners')
    } catch (err: any) {
      error.value = err.message || 'Erro ao carregar banners'
      throw err
    } finally {
      loading.value = false
    }
  }

  async function criar(dados: Omit<Banner, 'hash' | 'imagem_url'>) {
    const novoBanner = await api.post<Banner>('/banners', dados)
    banners.value.push(novoBanner)
    reordenar()
    return novoBanner
  }

  async function atualizar(hash: string, dados: Omit<Banner, 'hash' | 'imagem_url'>) {
    const bannerAtualizado = await api.put<Banner>(`/banners/${hash}`, dados)
    const idx = banners.value.findIndex((b) => b.hash === hash)
    if (idx !== -1) {
      banners.value[idx] = bannerAtualizado
      reordenar()
    }
    return bannerAtualizado
  }

  async function remover(hash: string) {
    await api.delete(`/banners/${hash}`)
    banners.value = banners.value.filter((b) => b.hash !== hash)
  }

  async function removerImagem(hash: string) {
    await api.delete(`/banners/${hash}/imagem`)
    const banner = banners.value.find((b) => b.hash === hash)
    if (banner) {
      banner.imagem = null
      banner.imagem_url = null
    }
  }

  async function uploadImagem(formData: FormData) {
    return await api.upload<{ imagem: string; imagem_url: string }>('/banners/upload', formData)
  }

  async function toggleAtivo(hash: string) {
    const banner = banners.value.find((b) => b.hash === hash)
    if (banner) {
      await atualizar(hash, { ...banner })
    }
  }

  function reordenar() {
    banners.value.sort((a, b) => a.ordem - b.ordem)
  }

  return {
    banners,
    loading,
    error,
    fetchTodos,
    fetchAtivos,
    criar,
    atualizar,
    remover,
    removerImagem,
    uploadImagem,
    toggleAtivo,
  }
})
