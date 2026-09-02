import { defineStore } from 'pinia'
import { ref } from 'vue'
import { api } from '@/services/api'

export interface JornadaRegiao {
  hash: string
  titulo: string
  nivel: string | null
  duracao: string
  totalMissoes: number
  totalAulas: number
  progresso: number
  xpJornada: number
}

export interface ResumoRegiao {
  slug: string
  totalJornadas: number
  totalMissoes: number
  xpDisponivel: number
  missoesConcluidas: number
  xpConquistadoRegiao: number
  percentual: number
  jornadas: JornadaRegiao[]
}

export const useRegioesStore = defineStore('regioes', () => {
  const cache = ref<Record<string, ResumoRegiao>>({})
  const carregando = ref(false)

  async function carregarResumo(slug: string, forcar = false): Promise<ResumoRegiao | null> {
    if (!forcar && cache.value[slug]) return cache.value[slug]!
    carregando.value = true
    try {
      const data = await api.get<ResumoRegiao>(`/regioes/${encodeURIComponent(slug)}/resumo`)
      cache.value[slug] = data
      return data
    } catch {
      return null
    } finally {
      carregando.value = false
    }
  }

  return { cache, carregando, carregarResumo }
})
