import { defineStore } from 'pinia'
import { ref } from 'vue'
import { api } from '@/services/api'

export interface AuditLog {
  hash: string
  usuarioHash: string | null
  usuario_nome: string | null
  usuario_email: string | null
  acao: 'create' | 'update' | 'delete'
  entidade: string
  entidadeHash: string
  dados_antes: Record<string, unknown> | null
  dados_depois: Record<string, unknown> | null
  ip: string | null
  user_agent: string | null
  created_at: string | null
}

export interface AuditoriaUsuario {
  hash: string
  name: string
  email: string
}

export interface AuditoriaPager {
  page: number
  per_page: number
  total: number
  total_pages: number
}

export interface AuditoriaFiltros {
  page?: number
  per_page?: number
  usuarioHash?: string
  acao?: string
  entidade?: string
  data_inicio?: string
  data_fim?: string
  busca?: string
}

export const useAuditLogsStore = defineStore('auditLogs', () => {
  const logs = ref<AuditLog[]>([])
  const usuarios = ref<AuditoriaUsuario[]>([])
  const pager = ref<AuditoriaPager>({
    page: 1,
    per_page: 20,
    total: 0,
    total_pages: 0,
  })
  const loading = ref(false)
  const error = ref<string | null>(null)

  async function fetchLogs(filtros: AuditoriaFiltros = {}) {
    loading.value = true
    error.value = null
    try {
      const params = new URLSearchParams()
      if (filtros.page) params.set('page', String(filtros.page))
      if (filtros.per_page) params.set('per_page', String(filtros.per_page))
      if (filtros.usuarioHash) params.set('usuario_id', String(filtros.usuarioHash))
      if (filtros.acao) params.set('acao', filtros.acao)
      if (filtros.entidade) params.set('entidade', filtros.entidade)
      if (filtros.data_inicio) params.set('data_inicio', filtros.data_inicio)
      if (filtros.data_fim) params.set('data_fim', filtros.data_fim)
      if (filtros.busca) params.set('busca', filtros.busca)

      const queryString = params.toString()
      const url = `/audit-logs${queryString ? `?${queryString}` : ''}`
      const res = await api.get<{
        data: AuditLog[]
        pager: AuditoriaPager
        usuarios: AuditoriaUsuario[]
      }>(url)

      logs.value = res.data
      pager.value = res.pager
      usuarios.value = res.usuarios
    } catch (e: unknown) {
      error.value = e instanceof Error ? e.message : 'Erro ao carregar logs'
    } finally {
      loading.value = false
    }
  }

  async function fetchLog(hash: string): Promise<AuditLog | null> {
    try {
      const res = await api.get<AuditLog>(`/audit-logs/${hash}`)
      return res
    } catch {
      return null
    }
  }

  return {
    logs,
    usuarios,
    pager,
    loading,
    error,
    fetchLogs,
    fetchLog,
  }
})
