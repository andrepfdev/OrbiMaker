import { defineStore } from 'pinia'
import { ref } from 'vue'
import { api } from '@/services/api'
import { getHabilidade as getHabilidadeLocal } from '@/data/bncc-orbicity'

export interface HabilidadeBncc {
  codigo: string
  nivel: 'infantil' | 'fundamental' | 'medio' | string
  ano: number | null
  etapa: string
  eixo: string
  tema: string | null
  texto: string
}

/** "Ensino Fundamental" → "fundamental", etc. (usado para filtrar o seletor). */
export function nivelDaEtapa(etapa?: string | null): string {
  const e = (etapa ?? '').toLowerCase()
  if (e.includes('infantil')) return 'infantil'
  if (e.includes('médio') || e.includes('medio')) return 'medio'
  if (e.includes('fundamental')) return 'fundamental'
  return ''
}

export const useBnccStore = defineStore('bncc', () => {
  const habilidades = ref<HabilidadeBncc[]>([])
  const carregado = ref(false)
  let carregando: Promise<void> | null = null

  async function carregar(): Promise<void> {
    if (carregado.value) return
    if (carregando) return carregando
    carregando = api
      .get<HabilidadeBncc[]>('/bncc')
      .then((lista) => {
        habilidades.value = Array.isArray(lista) ? lista : []
        carregado.value = true
      })
      .catch(() => {
        /* offline / falha — o fallback local (bncc-orbicity) cobre os códigos usados hoje */
      })
      .finally(() => {
        carregando = null
      })
    return carregando
  }

  /** Habilidade por código — API primeiro, fallback no mapa local estático. */
  function getHabilidade(codigo: string): { eixo: string; texto: string } | undefined {
    const c = codigo.trim().toUpperCase()
    const remota = habilidades.value.find((h) => h.codigo === c)
    if (remota) return { eixo: remota.eixo, texto: remota.texto }
    const local = getHabilidadeLocal(c)
    return local ? { eixo: local.eixo, texto: local.texto } : undefined
  }

  /** Sugestões para o autocomplete, filtradas pelo nível (etapa da jornada). */
  function porNivel(nivel: string): HabilidadeBncc[] {
    if (!nivel) return habilidades.value
    return habilidades.value.filter((h) => h.nivel === nivel)
  }

  return { habilidades, carregado, carregar, getHabilidade, porNivel }
})
