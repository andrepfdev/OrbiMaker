import { defineStore } from 'pinia'
import { ref } from 'vue'
import { api } from '@/services/api'

export interface Certificado {
  codigo_certificado: string
  tipo: 'evento' | 'jornada'
  titulo: string
  carga_horaria: number | null
  data_emissao: string
  download_url: string
}

export interface CertificadoVerificacao {
  valido: boolean
  tipo?: 'evento' | 'jornada'
  nome?: string
  titulo?: string
  carga_horaria?: number | null
  data_emissao?: string
}

export const useCertificadosStore = defineStore('certificados', () => {
  const meusCertificados = ref<Certificado[]>([])
  const verificacao      = ref<CertificadoVerificacao | null>(null)
  const emitindo         = ref(false)
  const erro             = ref<string | null>(null)

  async function emitirCertificadoEvento(eventoHash: string): Promise<Certificado> {
    emitindo.value = true
    erro.value     = null
    try {
      const cert = await api.post<Certificado>(`/eventos/${eventoHash}/certificado`, {})
      return cert
    } catch (e: unknown) {
      erro.value = e instanceof Error ? e.message : 'Erro ao emitir certificado.'
      throw e
    } finally {
      emitindo.value = false
    }
  }

  async function emitirCertificadoJornada(jornadaHash: string): Promise<Certificado> {
    emitindo.value = true
    erro.value     = null
    try {
      const cert = await api.post<Certificado>(`/jornadas/${jornadaHash}/certificado`, {})
      return cert
    } catch (e: unknown) {
      erro.value = e instanceof Error ? e.message : 'Erro ao emitir certificado.'
      throw e
    } finally {
      emitindo.value = false
    }
  }

  async function carregarMeusCertificados(): Promise<void> {
    try {
      const lista = await api.get<Certificado[]>('/meus-certificados')
      meusCertificados.value = lista
    } catch (e: unknown) {
      erro.value = e instanceof Error ? e.message : 'Erro ao carregar certificados.'
    }
  }

  async function verificarCertificado(codigo: string): Promise<CertificadoVerificacao> {
    try {
      const resultado = await fetch(`/api/certificados/${codigo}/verificar`).then((r) => r.json())
      verificacao.value = resultado
      return resultado
    } catch (e: unknown) {
      erro.value = e instanceof Error ? e.message : 'Erro ao verificar certificado.'
      throw e
    }
  }

  async function downloadCertificado(codigo: string, titulo: string): Promise<void> {
    const token = localStorage.getItem('token')
    const res   = await fetch(`/api/certificados/${codigo}/download`, {
      headers: token ? { Authorization: `Bearer ${token}` } : {},
    })

    if (!res.ok) {
      const err = await res.json().catch(() => ({}))
      throw new Error(err?.error ?? 'Erro ao baixar certificado.')
    }

    const blob = await res.blob()
    const url  = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href     = url
    link.download = `certificado-${titulo.replace(/[^a-z0-9]/gi, '-').toLowerCase()}.pdf`
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
    URL.revokeObjectURL(url)
  }

  return {
    meusCertificados,
    verificacao,
    emitindo,
    erro,
    emitirCertificadoEvento,
    emitirCertificadoJornada,
    carregarMeusCertificados,
    verificarCertificado,
    downloadCertificado,
  }
})
